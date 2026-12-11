<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

/**
 * Abre el panel web desde la app móvil con un enlace de un solo uso (POST api/staff/v1/web-link, válido 2 minutos).
 * El usuario ya entró en la app con su contraseña (y su código de dos pasos); el panel revisa los permisos de cada pantalla.
 */
class AppLoginController extends Controller
{
    public function __invoke(Request $request, string $token)
    {
        $data = strlen($token) === 48 ? Cache::pull('app-login:'.hash('sha256', $token)) : null;
        $user = $data ? User::withoutGlobalScopes()->find($data['user_id']) : null;
        if (! $user || ! $user->is_active) {
            return redirect()->route('login')->with('error', __('The link from the app expired. Open it again from the app.'));
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $request->session()->forget(['support_tenant_id', 'acting_tenant_id']);
        if ($user->is_superadmin && $data['support_tenant_id']) {
            $request->session()->put('support_tenant_id', $data['support_tenant_id']); // ya auditado al entrar en soporte desde la app
        }

        return redirect(url($data['path']));
    }
}
