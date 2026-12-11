<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Demo pública (APP_DEMO=true): el panel de superadministración es de solo lectura y las cuentas de prueba no se pueden
 * bloquear (contraseña, 2FA, editar o desactivar al equipo). El panel del comercio sí permite probar todo lo demás.
 */
class DemoMode
{
    /** Acciones del superadmin que solo leen o cambian de vista (entrar como un comercio, modo soporte). */
    private const ADMIN_ALLOWED = ['admin.users.impersonate', 'admin.tenants.support', 'admin.support.end'];

    /** Cambios que dejarían fuera a los siguientes visitantes de la demo. */
    private const ACCOUNT_LOCKS = ['user-password.update', 'two-factor.*', 'app.staff.update'];

    public function handle(Request $request, Closure $next): Response
    {
        if (! config('app.demo') || $request->isMethodSafe()) {
            return $next($request);
        }
        $adminWrite = $request->is('admin', 'admin/*') && ! $request->routeIs(...self::ADMIN_ALLOWED);
        if (! $adminWrite && ! $request->routeIs(...self::ACCOUNT_LOCKS)) {
            return $next($request);
        }

        $message = __('Demo mode: the superadmin panel is read-only and the test accounts cannot be changed.');
        if ($request->expectsJson()) {
            return response()->json(['ok' => false, 'message' => $message, 'output' => $message], 403);
        }

        return back()->with('warning', $message);
    }
}
