<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * App móvil: `staff.can:customers.view`. Exige un negocio activo y el permiso del empleado.
 * El superadmin en modo soporte solo consulta (GET), nunca modifica.
 */
class StaffCan
{
    public function handle(Request $request, Closure $next, string $ability): Response
    {
        if (tenant() === null) {
            return response()->json(['error' => ['code' => 'no_business', 'message' => __('Choose a business first.')]], 409);
        }
        $user = $request->user();
        if (! ($user->is_superadmin ? $request->isMethodSafe() : $user->hasAbility($ability))) {
            return response()->json(['error' => ['code' => 'forbidden', 'message' => __("You don't have permission for this.")]], 403);
        }

        return $next($request);
    }
}
