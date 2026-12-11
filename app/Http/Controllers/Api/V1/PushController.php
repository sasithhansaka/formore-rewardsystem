<?php

namespace App\Http\Controllers\Api\V1;

use App\Billing\PlanLimits;
use App\Loyalty\LoyaltyException;
use App\Marketing\CampaignService;
use App\Marketing\MessageSender;
use App\Models\Campaign;
use App\Models\CampaignRecipient;
use App\Models\Customer;
use App\Models\LoyaltyCard;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Mensajes al pase Wallet ("push"): cada envío es una campaña del canal wallet, visible también en el panel.
 * Apple lo muestra como aviso al actualizar el pase; Google limita los avisos a 3 por pase cada 24 h.
 */
class PushController extends ApiController
{
    /** Segmentos RFM con su número de clientes (según el último cálculo). */
    public function segments()
    {
        $counts = Customer::whereNull('anonymized_at')->whereNotNull('rfm_segment')
            ->selectRaw('rfm_segment, COUNT(*) as n')->groupBy('rfm_segment')->pluck('n', 'rfm_segment');
        $calculatedAt = Customer::max('rfm_calculated_at');

        return response()->json([
            'data' => collect(config('loyalty.rfm_segments'))->map(fn ($label, $key) => ['key' => $key, 'label' => __($label), 'customers' => (int) ($counts[$key] ?? 0)])->values(),
            'meta' => [
                'calculated_at' => $calculatedAt ? Carbon::parse($calculatedAt)->toIso8601String() : null,
                'not_calculated' => Customer::whereNull('anonymized_at')->whereNull('rfm_segment')->count(),
            ],
        ]);
    }

    public function index(Request $request)
    {
        $f = $request->validate([
            'program_id' => ['nullable', 'integer'],
            'card_serial' => ['nullable', 'string', 'max:32'],
            'status' => ['nullable', Rule::in(array_keys(Campaign::STATUSES))],
        ] + self::PER_PAGE);
        $page = Campaign::where('channel', 'wallet')->withCount($this->counts())
            ->when($f['program_id'] ?? null, fn ($q, $id) => $q->where('audience->loyalty_program_id', (int) $id))
            ->when($f['card_serial'] ?? null, fn ($q, $s) => $q->where('audience->card_serial', Str::upper($s)))
            ->when($f['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->latest('id')->paginate($f['per_page'] ?? 25);

        return $this->paginated($page, fn ($c) => self::present($c));
    }

    public function show(Campaign $push)
    {
        abort_unless($push->channel === 'wallet', 404);

        return response()->json(['data' => self::present($push->loadCount($this->counts()))]);
    }

    /**
     * Envía a una tarjeta, a un segmento o a todos (opcionalmente solo clientes de un programa). Requiere la función Campañas.
     * Con `scheduled_at` (solo segmento o todos) queda programada y la lanza `campaigns:dispatch`.
     */
    public function store(Request $request, PlanLimits $limits, CampaignService $campaigns, MessageSender $sender)
    {
        $limits->assertFeature(tenant(), 'campaigns');
        $data = $request->validate([
            'target' => ['required', Rule::in(['card', 'segment', 'all'])],
            'card_serial' => ['required_if:target,card', 'nullable', 'string', 'max:32'],
            'segment' => ['required_if:target,segment', 'nullable', Rule::in(array_keys(config('loyalty.rfm_segments')))],
            'program_id' => ['nullable', 'integer', Rule::exists('loyalty_programs', 'id')->where('tenant_id', tenant()->id)],
            'title' => ['nullable', 'string', 'max:60'],
            'message' => ['required', 'string', 'max:190'],
            'name' => ['nullable', 'string', 'max:120'],
            // El envío programado usa la audiencia de la campaña, que no filtra por tarjeta.
            'scheduled_at' => ['nullable', 'date', 'prohibited_if:target,card'],
        ]);
        $scheduledAt = $this->localDate($data['scheduled_at'] ?? null);
        if ($scheduledAt && ! $scheduledAt->isFuture()) {
            throw ValidationException::withMessages(['scheduled_at' => __('The send date must be in the future.')]);
        }
        $card = $data['target'] === 'card' ? $this->card($data['card_serial']) : null;
        if ($card && ! $card->isUsable()) {
            throw new LoyaltyException(__('The card is not active.'), 'card_inactive');
        }

        $campaign = new Campaign([
            'name' => $data['name'] ?? 'API: '.Str::limit($data['message'], 60),
            'channel' => 'wallet',
            'subject' => $data['title'] ?? null,
            'message' => $data['message'],
            'holdout_percent' => 0,
            'attribution_days' => 14,
            'audience' => array_filter([
                'segments' => $data['target'] === 'segment' ? [$data['segment']] : null,
                'loyalty_program_id' => $card?->loyalty_program_id ?? ($data['program_id'] ?? null),
                'card_serial' => $card?->serial,
            ]),
            'scheduled_at' => $scheduledAt,
        ]);
        $campaign->status = $scheduledAt ? 'scheduled' : 'draft';
        $campaign->save();
        audit('campaign.created', $campaign, ['channel' => 'wallet', 'target' => $data['target'], 'scheduled_at' => $scheduledAt?->toIso8601String()]);

        if ($card) {
            $this->sendToCard($campaign, $card, $sender);
        } elseif (! $scheduledAt) {
            $campaigns->launch($campaign);
        }

        return response()->json(['data' => self::present($campaign->refresh()->loadCount($this->counts()))], 201);
    }

    public static function present(Campaign $c): array
    {
        return [
            'id' => $c->id, 'name' => $c->name, 'title' => $c->subject, 'message' => $c->message, 'status' => $c->status,
            'audience' => $c->audience ?: (object) [],
            'counts' => ['recipients' => (int) $c->recipients_count, 'sent' => (int) $c->sent_count, 'skipped' => (int) $c->skipped_count,
                'failed' => (int) $c->failed_count, 'pending' => (int) $c->pending_count],
            'created_at' => $c->created_at?->toIso8601String(), 'scheduled_at' => $c->scheduled_at?->toIso8601String(), 'sent_at' => $c->sent_at?->toIso8601String(),
        ];
    }

    /** Envío inmediato al pase de ESA tarjeta (la campaña general usaría la tarjeta activa más reciente del cliente). */
    private function sendToCard(Campaign $campaign, LoyaltyCard $card, MessageSender $sender): void
    {
        $campaign->forceFill(['status' => 'sending'])->save();
        $recipient = CampaignRecipient::create(['campaign_id' => $campaign->id, 'customer_id' => $card->customer_id, 'is_control' => false, 'status' => 'sending']);
        $result = $sender->send($card->customer->loadMissing('tenant'), 'wallet', $campaign->subject, $campaign->message, $card, marketing: true);
        $recipient->forceFill([
            'status' => match ($result['status']) {
                'sent' => 'sent', 'failed' => 'failed', default => 'skipped'
            },
            'skip_reason' => $result['status'] === 'skipped' ? $result['reason'] : null,
            'error' => $result['status'] === 'failed' ? $result['reason'] : null,
            'sent_at' => $result['status'] === 'sent' ? now() : null,
        ])->save();
        $campaign->forceFill(['status' => 'sent', 'sent_at' => now()])->save();
        audit('campaign.launched', $campaign, ['recipients' => 1]);
    }

    private function counts(): array
    {
        return [
            'recipients' => fn ($q) => $q->where('is_control', false),
            'recipients as sent_count' => fn ($q) => $q->where('status', 'sent'),
            'recipients as skipped_count' => fn ($q) => $q->where('status', 'skipped'),
            'recipients as failed_count' => fn ($q) => $q->where('status', 'failed'),
            'recipients as pending_count' => fn ($q) => $q->whereIn('status', ['pending', 'sending']),
        ];
    }
}
