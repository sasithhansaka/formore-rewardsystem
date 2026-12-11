<?php

namespace App\Billing;

use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

/**
 * Token del resumen de pago: el servidor fija plan, ciclo y monto y los entrega cifrados y firmados (AES-256 + HMAC con
 * APP_KEY). Va atado a la empresa, el usuario y la sesión, vence en 15 minutos y su clave aleatoria es la del pago
 * (subscription_payments.provider_key, única): un token = un solo pago. El navegador no puede cambiar nada sin
 * invalidarlo. JSON, nunca unserialize.
 */
class CheckoutToken
{
    public const TTL_SECONDS = 900;

    /** $seats: asientos de subcuenta adicionales que cubre el pago (cycle «seats» = solo asientos, sin periodo nuevo). */
    public static function issue(Tenant $tenant, User $user, SubscriptionPlan $plan, string $cycle, int $amount, bool $planChange, int $seats = 0): string
    {
        return Crypt::encryptString(json_encode([
            'k' => (string) Str::ulid(),          // clave del pago ante PayPal (custom_id / invoice_id)
            't' => $tenant->id, 'u' => $user->id, 's' => self::sessionHash(),
            'p' => $plan->id, 'c' => $cycle, 'a' => $amount, 'x' => $planChange, 'n' => $seats,
            'e' => now()->addSeconds(self::TTL_SECONDS)->timestamp,
        ]));
    }

    /** Datos del token si es válido para esta empresa, usuario y sesión y no venció; null en cualquier otro caso. */
    public static function read(?string $token, Tenant $tenant, User $user): ?array
    {
        if (! is_string($token) || strlen($token) > 2000) {
            return null;
        }
        try {
            $data = json_decode(Crypt::decryptString($token), true, 4, JSON_THROW_ON_ERROR);
        } catch (DecryptException|\JsonException) {
            return null;
        }

        $valid = is_array($data)
            && ($data['t'] ?? null) === $tenant->id && ($data['u'] ?? null) === $user->id
            && hash_equals(self::sessionHash(), (string) ($data['s'] ?? ''))
            && (int) ($data['e'] ?? 0) >= now()->timestamp
            && is_string($data['k'] ?? null) && preg_match('/^[0-9A-HJKMNP-TV-Z]{26}$/', $data['k'])
            && is_int($data['p'] ?? null) && is_int($data['a'] ?? null) && is_string($data['c'] ?? null) && is_int($data['n'] ?? 0);

        return $valid ? $data + ['n' => 0] : null;
    }

    /** Secreto aleatorio guardado en la sesión (sobrevive al cambio de id al iniciar sesión; otra sesión no lo tiene). */
    private static function sessionHash(): string
    {
        $secret = session()->get('_checkout_binding');
        if (! is_string($secret)) {
            session()->put('_checkout_binding', $secret = Str::random(40));
        }

        return hash_hmac('sha256', $secret, (string) config('app.key'));
    }
}
