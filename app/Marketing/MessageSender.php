<?php

namespace App\Marketing;

use App\Mail\CustomerMessage;
use App\Models\AutomationExecution;
use App\Models\AutomationRule;
use App\Models\CampaignRecipient;
use App\Models\Customer;
use App\Models\LoyaltyCard;
use App\Wallet\WalletSyncService;
use Illuminate\Support\Facades\URL;
use Throwable;

/**
 * Envío por canal con las reglas comunes: consentimiento, tope semanal de marketing y registro del resultado.
 * Canales: email (SMTP/proveedor de Laravel Mail), whatsapp (WhatsApp Cloud API, con costo por conversación),
 * wallet (actualiza el pase: Apple muestra el aviso por changeMessage; Google por addMessage, máx. 3/día).
 */
class MessageSender
{
    public function __construct(private WhatsAppChannel $whatsapp, private WalletSyncService $wallet, private TenantMailer $mailer) {}

    /** @return array{status: string, reason?: string} status: sent|skipped|failed */
    public function send(Customer $customer, string $channel, ?string $subject, string $message, ?LoyaltyCard $card, bool $marketing): array
    {
        // Correo, WhatsApp y pase en el idioma de la empresa, aunque lo envíe la cola.
        return with_locale($customer->tenant->locale, fn () => $this->deliver($customer, $channel, $subject, $message, $card, $marketing));
    }

    private function deliver(Customer $customer, string $channel, ?string $subject, string $message, ?LoyaltyCard $card, bool $marketing): array
    {
        if ($customer->anonymized_at) {
            return ['status' => 'skipped', 'reason' => 'anonymized'];
        }
        if ($channel !== 'wallet' && ! $customer->canReceive($channel)) {
            return ['status' => 'skipped', 'reason' => 'no_consent'];
        }
        if ($marketing && $this->weeklyCapReached($customer)) {
            return ['status' => 'skipped', 'reason' => 'frequency_cap'];
        }

        $card ??= $customer->cards()->where('status', 'active')->latest('id')->first();
        $text = $this->render($message, $customer, $card);

        try {
            switch ($channel) {
                case 'email':
                    $this->mailer->for($customer->tenant_id)->to($customer->email)->send(new CustomerMessage($customer, $subject ?: $customer->tenant->name, $text, $this->unsubscribeUrl($customer, 'email')));
                    break;
                case 'whatsapp':
                    $this->whatsapp->send($customer, $marketing ? $this->withOptOut($text, $customer) : $text);
                    break;
                case 'wallet':
                    if (! $card || $this->wallet->message($card, $subject ?: $card->program->name, $text) === 0) {
                        return ['status' => 'skipped', 'reason' => 'no_wallet_pass'];
                    }
                    break;
                default:
                    return ['status' => 'skipped', 'reason' => 'unknown_channel'];
            }
        } catch (Throwable $e) {
            report($e);

            return ['status' => 'failed', 'reason' => mb_substr($e->getMessage(), 0, 250)];
        }

        return ['status' => 'sent'];
    }

    /** Variables: {nombre}, {negocio}, {programa}, {saldo}, {faltan}, {enlace} */
    public function render(string $message, Customer $customer, ?LoyaltyCard $card): string
    {
        $values = [
            'name' => explode(' ', trim($customer->name))[0],
            'business' => $customer->tenant->name,
            'program' => $card?->program->name ?? '',
            'balance' => $card ? $card->engine()->formatUnits((int) $card->balance, $customer->tenant->currency) : '',
            'missing' => $card ? $this->missing($card) : '',
            'link' => $card?->publicUrl() ?? '',
        ];
        // Variables en inglés ({name}) y sus equivalentes en español ({nombre}) de las plantillas existentes.
        $spanish = ['name' => 'nombre', 'business' => 'negocio', 'program' => 'programa', 'balance' => 'saldo', 'missing' => 'faltan', 'link' => 'enlace'];

        return strtr($message, collect($values)->flatMap(fn ($v, $k) => ['{'.$k.'}' => $v, '{'.$spanish[$k].'}' => $v])->all());
    }

    /** Lo que falta para el próximo premio: sellos para completar la tarjeta o puntos para el siguiente premio activo. */
    private function missing(LoyaltyCard $card): string
    {
        $balance = max(0, (int) $card->balance);

        return match ($card->program->type) {
            'stamps' => (string) (($target = max(1, (int) $card->program->cfg('stamps_target'))) - $balance % $target),
            'points' => ($next = $card->program->rewards->where('is_active', true)->firstWhere('cost', '>', $balance))
                ? (string) ($next->cost - $balance) : '',
            default => '',
        };
    }

    /** Promoción por WhatsApp: el enlace de baja va al final y no se corta (la plantilla admite 1000 caracteres, sin saltos de línea). */
    private function withOptOut(string $text, Customer $customer): string
    {
        $suffix = ' · '.__('To stop receiving promotions: :url', ['url' => $this->unsubscribeUrl($customer, 'whatsapp')]);

        return mb_substr($text, 0, 1000 - mb_strlen($suffix)).$suffix;
    }

    public function unsubscribeUrl(Customer $customer, string $channel): string
    {
        return URL::signedRoute('public.unsubscribe', ['customer' => $customer->id, 'channel' => $channel]);
    }

    /** Campañas enviadas + automatizaciones promocionales de los últimos 7 días. */
    public function weeklyCapReached(Customer $customer): bool
    {
        $max = (int) $customer->tenant->setting('messaging.max_marketing_per_week');
        if ($max <= 0) {
            return false;
        }
        $since = now()->subDays(7);
        $campaigns = CampaignRecipient::where('customer_id', $customer->id)->where('status', 'sent')->where('sent_at', '>=', $since)->count();
        $automations = AutomationExecution::withoutGlobalScopes()->where('customer_id', $customer->id)->where('status', 'done')
            ->where('result', 'sent')->where('executed_at', '>=', $since)
            ->whereHas('rule', fn ($q) => $q->withoutGlobalScopes()->where('action', 'send_message')->whereNotIn('trigger', AutomationRule::TRANSACTIONAL))
            ->count();

        return $campaigns + $automations >= $max;
    }
}
