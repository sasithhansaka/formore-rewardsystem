<?php

namespace App\Marketing;

use App\Jobs\SendCampaignChunk;
use App\Loyalty\LoyaltyException;
use App\Loyalty\LoyaltyService;
use App\Loyalty\OperationContext;
use App\Models\Campaign;
use App\Models\CampaignRecipient;
use App\Models\Customer;
use App\Models\LoyaltyCard;
use App\Models\LoyaltyTransaction;
use App\Models\Purchase;
use App\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Builder;

/**
 * Campañas segmentadas con grupo de control opcional. El rendimiento compara compras de los destinatarios
 * contra el grupo de control (mismo periodo): sin grupo de control suficiente no se calcula impacto incremental.
 */
class CampaignService
{
    public const MIN_CONTROL_SIZE = 30;

    public function __construct(private MessageSender $sender, private LoyaltyService $loyalty) {}

    public function audience(array $audience, string $channel): Builder
    {
        return Customer::query()->whereNull('anonymized_at')
            ->when($audience['segments'] ?? null, fn ($q, $s) => $q->whereIn('rfm_segment', $s))
            ->when($audience['tags'] ?? null, fn ($q, $tags) => $q->where(fn ($w) => collect($tags)->each(fn ($t) => $w->orWhereJsonContains('tags', $t))))
            ->when($audience['loyalty_program_id'] ?? null, fn ($q, $id) => $q->whereHas('cards', fn ($c) => $c->where('loyalty_program_id', $id)->where('status', 'active')))
            ->when($audience['branch_id'] ?? null, fn ($q, $id) => $q->where(fn ($w) => $w->where('branch_id', $id)->orWhereHas('purchases', fn ($p) => $p->where('branch_id', $id))))
            ->when($channel === 'email', fn ($q) => $q->where('marketing_email', true)->whereNotNull('email'))
            ->when($channel === 'whatsapp', fn ($q) => $q->where('marketing_whatsapp', true)->whereNotNull('phone'))
            ->when($channel === 'wallet', fn ($q) => $q->whereHas('cards.walletPasses', fn ($p) => $p->where('status', 'issued')));
    }

    /** Crea los destinatarios (asignando el grupo de control al azar) y encola los envíos por lotes. */
    public function launch(Campaign $campaign): int
    {
        if (! in_array($campaign->status, ['draft', 'scheduled'], true)) {
            return 0;
        }
        // Cuenta en solo lectura: no se envía; la programada queda en espera hasta que la cuenta vuelva a operar.
        if (! $campaign->tenant?->subscription?->isOperational()) {
            return 0;
        }
        $campaign->forceFill(['status' => 'sending'])->save();

        app(TenantContext::class)->run($campaign->tenant, function () use ($campaign) {
            $this->audience($campaign->audience ?? [], $campaign->channel)->select('id')->chunkById(500, function ($customers) use ($campaign) {
                $rows = $customers->map(function ($c) use ($campaign) {
                    $control = $campaign->holdout_percent > 0 && random_int(1, 100) <= $campaign->holdout_percent;

                    return ['campaign_id' => $campaign->id, 'customer_id' => $c->id, 'is_control' => $control,
                        'status' => $control ? 'control' : 'pending', 'created_at' => now(), 'updated_at' => now()];
                })->all();
                CampaignRecipient::insertOrIgnore($rows);
            });
        });

        $pending = CampaignRecipient::where('campaign_id', $campaign->id)->where('status', 'pending')->pluck('id');
        $pending->chunk(200)->each(fn ($ids) => SendCampaignChunk::dispatch($campaign->id, $ids->values()->all()));
        if ($pending->isEmpty()) {
            $campaign->forceFill(['status' => 'sent', 'sent_at' => now()])->save();
        }
        audit('campaign.launched', $campaign, ['recipients' => $pending->count()], $campaign->tenant_id);

        return $pending->count();
    }

    public function sendChunk(Campaign $campaign, array $recipientIds): void
    {
        $recipients = CampaignRecipient::with(['customer' => fn ($q) => $q->withoutGlobalScopes()->with('tenant')])
            ->whereIn('id', $recipientIds)->where('status', 'pending')->get();

        foreach ($recipients as $recipient) {
            // Reserva atómica para no enviar dos veces si el lote se reintenta.
            if (CampaignRecipient::whereKey($recipient->id)->where('status', 'pending')->update(['status' => 'sending']) === 0) {
                continue;
            }
            $this->gift($campaign, $recipient->customer_id);
            $result = $this->sender->send($recipient->customer, $campaign->channel, $campaign->subject, $campaign->message, null, marketing: true);
            $recipient->forceFill([
                'status' => match ($result['status']) {
                    'sent' => 'sent', 'failed' => 'failed', default => 'skipped'
                },
                'skip_reason' => $result['status'] === 'skipped' ? $result['reason'] : null,
                'error' => $result['status'] === 'failed' ? $result['reason'] : null,
                'sent_at' => $result['status'] === 'sent' ? now() : null,
            ])->save();
        }

        if (! CampaignRecipient::where('campaign_id', $campaign->id)->whereIn('status', ['pending', 'sending'])->exists()) {
            $campaign->forceFill(['status' => 'sent', 'sent_at' => $campaign->sent_at ?? now()])->save();
        }
    }

    /**
     * Regalo de la campaña en la tarjeta del programa de la audiencia, antes del mensaje (así el pase ya muestra el saldo nuevo).
     * Idempotente por referencia: reintentar el lote no lo duplica. Si no hay tarjeta activa, no hay regalo.
     */
    private function gift(Campaign $campaign, int $customerId): void
    {
        $card = $campaign->gift_amount ? LoyaltyCard::with('program')->where('loyalty_program_id', $campaign->audience['loyalty_program_id'] ?? 0)
            ->where('customer_id', $customerId)->where('status', 'active')->first() : null;
        if (! $card) {
            return;
        }
        try {
            $this->loyalty->bonus($card, $campaign->gift_amount, OperationContext::system("campaign:{$campaign->id}:{$customerId}"), $campaign->name);
        } catch (LoyaltyException $e) {
            report($e); // una tarjeta con problema no detiene el envío al resto
        }
    }

    /** Destinatarios que ya recibieron el regalo. */
    public function gifted(Campaign $campaign): int
    {
        return $campaign->gift_amount ? LoyaltyTransaction::where('reference', 'like', "campaign:{$campaign->id}:%")->count() : 0;
    }

    /** Medición: destinatarios vs. grupo de control en la ventana de atribución, y antes vs. después. */
    public function performance(Campaign $campaign): array
    {
        $counts = CampaignRecipient::where('campaign_id', $campaign->id)->selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status');
        $start = $campaign->sent_at ?? $campaign->updated_at;
        $end = $start->copy()->addDays($campaign->attribution_days);
        $before = [$start->copy()->subDays($campaign->attribution_days), $start];

        $group = function (bool $control, array $window) use ($campaign) {
            $ids = CampaignRecipient::where('campaign_id', $campaign->id)->where('is_control', $control)
                ->when(! $control, fn ($q) => $q->where('status', 'sent'))->select('customer_id');
            $row = Purchase::where('status', 'completed')->whereIn('customer_id', $ids)->whereBetween('purchased_at', $window)
                ->selectRaw('COUNT(DISTINCT customer_id) as buyers, COUNT(*) as n, COALESCE(SUM(amount),0) as total')->first();

            return ['buyers' => (int) $row->buyers, 'purchases' => (int) $row->n, 'revenue' => (int) $row->total];
        };

        $sent = (int) ($counts['sent'] ?? 0);
        $controlSize = (int) ($counts['control'] ?? 0);
        $treatment = $group(false, [$start, $end]);
        $control = $group(true, [$start, $end]);
        $treatmentRate = $sent > 0 ? $treatment['buyers'] / $sent : null;
        $controlRate = $controlSize > 0 ? $control['buyers'] / $controlSize : null;
        $enoughControl = $controlSize >= self::MIN_CONTROL_SIZE && $sent > 0;

        return [
            'counts' => ['sent' => $sent, 'control' => $controlSize, 'skipped' => (int) ($counts['skipped'] ?? 0), 'failed' => (int) ($counts['failed'] ?? 0), 'pending' => (int) (($counts['pending'] ?? 0) + ($counts['sending'] ?? 0))],
            'window' => [$start, $end],
            'window_closed' => $end->isPast(),
            'treatment' => $treatment + ['rate' => $treatmentRate],
            'control' => $control + ['rate' => $controlRate],
            'before' => $group(false, $before),
            'lift_points' => $enoughControl ? round(($treatmentRate - $controlRate) * 100, 1) : null,
            'incremental_revenue' => $enoughControl ? (int) round(($treatment['revenue'] / $sent - $control['revenue'] / $controlSize) * $sent) : null,
            'enough_control' => $enoughControl,
        ];
    }
}
