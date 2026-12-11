<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Fija la empresa de la sesión. El superadmin solo entra en modo soporte (lectura, auditado).
 * Una agencia puede "entrar" a una de sus subcuentas (sesión acting_tenant_id, auditado).
 */
class SetTenantContext
{
    public function __construct(private TenantContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user->is_active) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();

            return redirect()->route('login')->with('error', __('Your user is deactivated.'));
        }

        $tenant = $user->is_superadmin
            ? Tenant::find($request->session()->get('support_tenant_id'))
            : $user->tenant;

        abort_if($tenant === null, 403, __('No business assigned.'));

        // Agencia administrando una subcuenta: solo propietario/administrador, solo subcuentas directas de su agencia
        // y solo con la suscripción de la agencia operativa (si no, la agencia en solo lectura seguiría escribiendo
        // en sus subcuentas). Las pantallas de franquicia (app.agency.*) siempre trabajan sobre la agencia.
        $tenant->loadMissing('subscription.plan');
        $acting = null;
        if (! $user->is_superadmin && ($actingId = $request->session()->get('acting_tenant_id'))) {
            $acting = $user->hasAbility('agency.manage') && $tenant->isAgency() && $tenant->subscription?->isOperational()
                ? Tenant::where('parent_tenant_id', $tenant->id)->find($actingId)
                : null;
            if ($acting === null) {
                $request->session()->forget('acting_tenant_id');
            } elseif (! $request->routeIs('app.agency.*')) {
                $tenant = $acting;
            }
        }
        view()->share('actingTenant', $acting);

        $tenant->loadMissing('subscription.plan');
        $this->context->set($tenant);
        view()->share('currentTenant', $tenant);

        return $next($request);
    }
}
