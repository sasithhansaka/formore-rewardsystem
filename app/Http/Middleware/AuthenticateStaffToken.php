<?php

namespace App\Http\Middleware;

use App\Models\StaffToken;
use App\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * App móvil del equipo: `Authorization: Bearer fs_...`. En cada petición vuelve a exigir usuario activo y,
 * para el equipo de un negocio, al menos un permiso: desactivar al empleado o quitarle permisos corta la app al instante.
 * Cada ruta pide además su permiso (middleware staff.can). El superadmin entra sin negocio y, en modo soporte,
 * ve el negocio que eligió (solo lectura).
 */
class AuthenticateStaffToken
{
    public function __construct(private TenantContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        $token = StaffToken::findValid((string) $request->bearerToken());
        $user = $token?->user;

        if (! $user || ! $user->is_active || (! $user->is_superadmin && ! $user->tenant_id)) {
            return response()->json(['error' => ['code' => 'unauthenticated', 'message' => __('Your session expired. Log in again.')]], 401);
        }
        if (! $user->is_superadmin && $user->abilityList() === []) {
            return response()->json(['error' => ['code' => 'forbidden', 'message' => __('Your user has no permissions in the app. Ask an administrator to give you some.')]], 403);
        }

        $tenant = $user->is_superadmin ? $token->supportTenant : $user->tenant;
        if ($tenant !== null) {
            $tenant->loadMissing('subscription.plan');
            $this->context->set($tenant);
        }
        Auth::setUser($user);
        app()->setLocale(self::locale($request, $user->preferredLocale()));
        $request->attributes->set('staff_token', $token);

        if ($token->last_used_at === null || $token->last_used_at->lt(now()->subMinute())) {
            $token->forceFill(['last_used_at' => now()])->saveQuietly();
        }

        return $next($request);
    }

    /** Idioma de los mensajes: el de la app (cabecera X-Locale: es|en) o, si no lo manda, el del usuario. */
    public static function locale(Request $request, string $fallback): string
    {
        $locale = (string) $request->header('X-Locale');

        return isset(available_locales()[$locale]) ? $locale : $fallback;
    }
}
