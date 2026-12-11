<?php

namespace App\Marketing;

use App\Jobs\SendReviewRequest;
use App\Models\Customer;
use App\Models\LoyaltyCard;
use App\Models\LoyaltyTransaction;
use App\Models\Tenant;
use App\Wallet\WalletSyncService;

/**
 * Reseñas de Google (Configuración › Reseñas de Google, en el panel y en la app). Después de una visita en la que el
 * cliente acumula (sello, puntos o compra) y desde la visita N, se le pide una sola vez que deje una reseña: un aviso en
 * su pase de Wallet, un rato después. El reverso del pase y la página de su tarjeta muestran el botón mientras esté
 * activo; cada toque pasa por /card/{token}/review para contarlo.
 */
class ReviewRequests
{
    /** Ajustes de reseñas del negocio, con los valores por defecto. */
    public static function settings(Tenant $tenant): array
    {
        return [
            'enabled' => (bool) $tenant->setting('reviews.enabled'),
            'url' => $tenant->setting('reviews.url'),
            'after_visits' => (int) $tenant->setting('reviews.after_visits', 2),
            'delay_minutes' => (int) $tenant->setting('reviews.delay_minutes', 60),
            'message' => $tenant->setting('reviews.message'),
        ];
    }

    /** Esperas que se ofrecen después de la visita (minutos => etiqueta en inglés). */
    public const DELAYS = [0 => 'Right away', 30 => '30 minutes later', 60 => '1 hour later', 120 => '2 hours later', 240 => '4 hours later', 1440 => 'The next day'];

    /** Valida y guarda los ajustes (panel y API de la app usan las mismas reglas). Devuelve los ajustes guardados. */
    public static function save(Tenant $tenant, array $input): array
    {
        $data = validator($input, [
            'enabled' => ['required', 'boolean'],
            'url' => ['nullable', 'required_if:enabled,true,1', 'url:https', 'max:500'],
            'after_visits' => ['required', 'integer', 'min:1', 'max:50'],
            'delay_minutes' => ['required', 'integer', \Illuminate\Validation\Rule::in(array_keys(self::DELAYS))],
            'message' => ['nullable', 'string', 'max:150'],
        ], ['url.required_if' => __('Paste your Google review link to turn on review requests.')], [
            'url' => __('Google review link'), 'after_visits' => __('visit'), 'delay_minutes' => __('wait'), 'message' => __('message'),
        ])->validate();
        $data['enabled'] = (bool) $data['enabled'];
        $data['message'] = trim((string) ($data['message'] ?? '')) ?: null;
        $tenant->update(['settings' => array_replace_recursive($tenant->settings ?? [], ['reviews' => $data])]);
        audit('tenant.reviews_updated', $tenant, ['enabled' => $data['enabled'], 'after_visits' => $data['after_visits']]);

        return self::settings($tenant->fresh());
    }

    /** Enlace de reseñas si está activo (si no, null): lo usan el pase y la página de la tarjeta. */
    public static function url(Tenant $tenant): ?string
    {
        $settings = self::settings($tenant);

        return $settings['enabled'] && $settings['url'] ? $settings['url'] : null;
    }

    /** Texto del aviso: el del negocio o el predeterminado, en el idioma de sus clientes. */
    public static function message(Tenant $tenant): string
    {
        return self::settings($tenant)['message'] ?: self::defaultMessage($tenant);
    }

    /** Texto sugerido del aviso, en el idioma de los clientes del negocio. */
    public static function defaultMessage(Tenant $tenant): string
    {
        return with_locale($tenant->locale, fn () => __('Thank you for your visit! Would you leave us a review on Google? Open your card and tap “Review us on Google”.'));
    }

    /** Visitas en las que el cliente acumuló (no cuentan bonos, canjes ni reversiones). */
    public static function visits(Customer $customer): int
    {
        return LoyaltyTransaction::withoutGlobalScopes()
            ->whereIn('loyalty_card_id', LoyaltyCard::withoutGlobalScopes()->where('customer_id', $customer->id)->select('id'))
            ->where('type', 'earn')->where('amount', '>', 0)->count();
    }

    /**
     * Tras cada acumulación (DomainEventSubscriber::onTransaction). Reserva el pedido marcando review_requested_at
     * (una sola vez por cliente, aunque lleguen dos acumulaciones a la vez) y lo envía con la espera configurada.
     */
    public function onEarn(LoyaltyTransaction $tx): void
    {
        if ($tx->type !== 'earn' || $tx->amount <= 0) {
            return;
        }
        $card = $tx->card;
        $customer = $card->customer;
        $tenant = $card->program->loadMissing('tenant')->tenant;
        $settings = self::settings($tenant);
        if (! $settings['enabled'] || ! $settings['url'] || $customer->review_requested_at || $customer->anonymized_at) {
            return;
        }
        if (self::visits($customer) < max(1, $settings['after_visits'])) {
            return;
        }

        $claimed = Customer::withoutGlobalScopes()->whereKey($customer->id)->whereNull('review_requested_at')
            ->update(['review_requested_at' => now()]);
        if ($claimed) {
            SendReviewRequest::dispatch($card->id)->delay(now()->addMinutes(max(0, $settings['delay_minutes'])));
        }
    }

    /** El aviso en el pase (SendReviewRequest). Si el negocio lo desactivó mientras tanto, no se envía. */
    public function send(LoyaltyCard $card): int
    {
        $tenant = $card->program->loadMissing('tenant')->tenant;
        if (! self::url($tenant) || $card->customer->anonymized_at) {
            return 0;
        }

        return app(WalletSyncService::class)->message(
            $card,
            with_locale($tenant->locale, fn () => __('Your opinion matters')),
            self::message($tenant),
        );
    }

    /** Pedidos enviados y clientes que tocaron el enlace (para Configuración y la app). */
    public static function stats(Tenant $tenant): array
    {
        $customers = Customer::withoutGlobalScopes()->where('tenant_id', $tenant->id);

        return [
            'requested' => (clone $customers)->whereNotNull('review_requested_at')->count(),
            'clicked' => (clone $customers)->whereNotNull('review_clicked_at')->count(),
        ];
    }
}
