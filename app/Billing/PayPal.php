<?php

namespace App\Billing;

use App\Models\SubscriptionPayment;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Cobro de planes con PayPal Orders v2 (captura única). Los botones de PayPal ofrecen cuenta PayPal y tarjeta de
 * débito/crédito: el formulario de tarjeta es de PayPal y sus datos nunca pasan por este servidor.
 * Credenciales en /admin/settings (Secret cifrado con APP_KEY). Los planes se cobran en USD.
 * Cada pago tiene una clave aleatoria (provider_key, ULID) que va como custom_id e invoice_id: PayPal rechaza facturas
 * repetidas y la captura solo cuenta si devuelve esa clave, ese monto y esa moneda.
 */
class PayPal
{
    public const CURRENCY = 'USD';

    /** Resultado de capture(): completed (cobrado), pending (PayPal lo revisa), declined (tarjeta rechazada: puede
     *  probar otra en la misma orden), failed (PayPal rechazó o anuló la captura: hace falta un resumen nuevo),
     *  retry (aún sin aprobar o en curso), mismatch (monto/moneda/clave no coinciden: no se acredita). */
    public const STATES = ['completed', 'pending', 'declined', 'failed', 'retry', 'mismatch'];

    public static function enabled(): bool
    {
        return (bool) platform_setting('paypal_enabled') && platform_setting('paypal_client_id') && self::secret();
    }

    /** Lo que el navegador necesita para cargar el SDK de PayPal (el Client ID es público). */
    public static function public(): ?array
    {
        return self::enabled() ? ['client_id' => platform_setting('paypal_client_id'), 'currency' => self::CURRENCY] : null;
    }

    public static function secret(): ?string
    {
        try {
            return ($v = platform_setting('paypal_secret')) ? Crypt::decryptString($v) : null;
        } catch (\Throwable) {
            return null; // cifrado con otra APP_KEY: hay que volver a guardarlo
        }
    }

    private static function base(): string
    {
        return platform_setting('paypal_mode') === 'live' ? 'https://api-m.paypal.com' : 'https://api-m.sandbox.paypal.com';
    }

    private static function tokenKey(): string
    {
        return 'paypal:token:'.md5(platform_setting('paypal_client_id').self::base());
    }

    /** Token OAuth en caché, cifrado y por menos tiempo del que PayPal lo da. */
    private static function token(): string
    {
        if ($cached = Cache::get(self::tokenKey())) {
            try {
                return Crypt::decryptString($cached);
            } catch (\Throwable) {
                // otra APP_KEY: se pide uno nuevo
            }
        }
        $res = Http::asForm()->timeout(20)->withBasicAuth(platform_setting('paypal_client_id'), (string) self::secret())
            ->post(self::base().'/v1/oauth2/token', ['grant_type' => 'client_credentials'])->throw()->json();
        Cache::put(self::tokenKey(), Crypt::encryptString($res['access_token']), max(60, (int) ($res['expires_in'] ?? 3000) - 120));

        return $res['access_token'];
    }

    /** Llama a PayPal; si el token quedó inválido (401: credenciales cambiadas o revocadas) lo renueva una vez. */
    private static function send(callable $call): Response
    {
        $http = fn () => Http::withToken(self::token())->baseUrl(self::base())->timeout(30)->acceptJson();
        $response = $call($http());
        if ($response->status() === 401) {
            Cache::forget(self::tokenKey());
            $response = $call($http());
        }

        return $response;
    }

    private static function value(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }

    /** Crea la orden de PayPal de un pago local pendiente y devuelve su id. */
    public static function createOrder(SubscriptionPayment $payment, string $description): string
    {
        return self::send(fn (PendingRequest $http) => $http->withHeaders(['PayPal-Request-Id' => 'fidelia-order-'.$payment->provider_key])->post('/v2/checkout/orders', [
            'intent' => 'CAPTURE',
            'purchase_units' => [[
                'custom_id' => $payment->provider_key,
                'invoice_id' => 'FID-'.$payment->provider_key,
                'description' => mb_substr($description, 0, 127),
                'amount' => ['currency_code' => self::CURRENCY, 'value' => self::value($payment->amount)],
            ]],
            'application_context' => ['brand_name' => mb_substr(platform_name(), 0, 127), 'shipping_preference' => 'NO_SHIPPING', 'user_action' => 'PAY_NOW'],
        ]))->throw()->json('id');
    }

    /**
     * Captura (o, si ya estaba capturada, lee) la orden del pago y comprueba que el cobro es de este pago exacto.
     *
     * @return array{state: string, id: ?string}
     */
    public static function capture(SubscriptionPayment $payment): array
    {
        $orderId = $payment->reference;
        // Request-Id por intento: tras una tarjeta rechazada el cliente prueba otra y PayPal no debe repetir el rechazo.
        // return=representation: la respuesta trae custom_id y monto (con «minimal» solo vendrían id y estado).
        $r = self::send(fn (PendingRequest $http) => $http->withHeaders([
            'PayPal-Request-Id' => 'fidelia-capture-'.$payment->provider_key.'-'.Str::random(8), 'Prefer' => 'return=representation',
        ])->withBody('{}', 'application/json')->post("/v2/checkout/orders/{$orderId}/capture"));

        if ($r->status() === 422) {
            $issue = $r->json('details.0.issue');
            if ($issue === 'INSTRUMENT_DECLINED') {
                return ['state' => 'declined', 'id' => null]; // el cliente puede elegir otra tarjeta en la misma orden
            }
            if ($issue !== 'ORDER_ALREADY_CAPTURED') {
                return ['state' => 'retry', 'id' => null]; // ORDER_NOT_APPROVED, PREVIOUS_REQUEST_IN_PROGRESS…
            }
            $r = self::send(fn (PendingRequest $http) => $http->get("/v2/checkout/orders/{$orderId}"));
        }

        $order = $r->throw()->json();
        $unit = $order['purchase_units'][0] ?? [];
        $cap = $unit['payments']['captures'][0] ?? null;

        return $cap ? self::judge($payment, $cap, $unit['custom_id'] ?? null) : ['state' => 'retry', 'id' => null];
    }

    /** Estado de una orden sin capturar todavía (CREATED, APPROVED, COMPLETED…), para no capturar a ciegas. */
    public static function orderStatus(SubscriptionPayment $payment): ?string
    {
        return self::send(fn (PendingRequest $http) => $http->get("/v2/checkout/orders/{$payment->reference}"))->throw()->json('status');
    }

    /**
     * Estado actual de una captura que PayPal dejó en revisión (PENDING), leída directamente.
     *
     * @return array{state: string, id: ?string}
     */
    public static function captureStatus(SubscriptionPayment $payment): array
    {
        $cap = self::send(fn (PendingRequest $http) => $http->get("/v2/payments/captures/{$payment->provider_capture_id}"))->throw()->json();

        return self::judge($payment, $cap, null);
    }

    /** Credenciales completas, aunque el cobro esté apagado: la conciliación sigue confirmando lo ya cobrado. */
    public static function configured(): bool
    {
        return platform_setting('paypal_client_id') && self::secret();
    }

    /**
     * ¿La captura es de este pago (clave, monto, moneda)? y en qué estado está.
     * failed = PayPal la rechazó o anuló (terminal: hace falta un resumen nuevo).
     *
     * @return array{state: string, id: ?string}
     */
    private static function judge(SubscriptionPayment $payment, array $cap, ?string $unitCustomId): array
    {
        $matches = hash_equals((string) $payment->provider_key, (string) ($unitCustomId ?? $cap['custom_id'] ?? ''))
            && ($cap['amount']['currency_code'] ?? null) === self::CURRENCY
            && (int) round((float) ($cap['amount']['value'] ?? 0) * 100) === (int) $payment->amount;
        if (! $matches) {
            return ['state' => 'mismatch', 'id' => $cap['id'] ?? null];
        }

        return match ($cap['status'] ?? null) {
            'COMPLETED' => ['state' => 'completed', 'id' => $cap['id'] ?? null],
            'PENDING' => ['state' => 'pending', 'id' => $cap['id'] ?? null],
            'DECLINED', 'FAILED', 'VOIDED' => ['state' => 'failed', 'id' => $cap['id'] ?? null],
            default => ['state' => 'retry', 'id' => null],
        };
    }
}
