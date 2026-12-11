<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::with('tenant:id,name')
            ->when($request->query('q'), fn ($q, $t) => $q->where(fn ($w) => $w->where('name', 'like', "%{$t}%")->orWhere('email', 'like', "%{$t}%")))
            ->orderByDesc('is_superadmin')->latest()->paginate(30)->withQueryString();

        return view('admin.users', compact('users'));
    }

    public function toggle(Request $request, User $user)
    {
        abort_if($user->is($request->user()), 422, __('You cannot deactivate your own user.'));
        $user->forceFill(['is_active' => ! $user->is_active])->save();
        audit('admin.user_toggled', $user, ['is_active' => $user->is_active], $user->tenant_id);

        return back()->with('success', $user->is_active ? __('User activated.') : __('User deactivated (their sessions stop being valid on the next request).'));
    }

    /**
     * Autologin («Entrar como»): el superadmin inicia sesión con la cuenta de un usuario de un comercio y ve y hace lo mismo
     * que esa persona. Pide la contraseña reciente; inicio, fin y todo lo que haga mientras tanto quedan en la auditoría.
     */
    public function impersonate(Request $request, User $user)
    {
        abort_if($user->is_superadmin || ! $user->is_active || $user->tenant_id === null, 422, __('You can only log in as an active user of a business.'));

        // Como password.confirm, pero en un POST: sin contraseña reciente se confirma y se vuelve a la lista para pulsar otra vez.
        if (time() - (int) $request->session()->get('auth.password_confirmed_at', 0) > (int) config('auth.password_timeout', 10800)) {
            $request->session()->put('url.intended', url()->previous());

            return redirect()->route('password.confirm');
        }

        audit('support.impersonation_started', $user, ['email' => $user->email], $user->tenant_id);
        // La confirmación de contraseña del superadmin no pasa a la cuenta del comercio (se devuelve al salir).
        $request->session()->put('impersonator', ['id' => $request->user()->id, 'confirmed_at' => $request->session()->pull('auth.password_confirmed_at')]);
        $request->session()->forget(['support_tenant_id', 'acting_tenant_id']);
        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect($user->homeUrl())->with('success', __('You are logged in as :name. To go back, use “Back to superadmin” in the red bar.', ['name' => $user->name]));
    }

    /** Fin del autologin: vuelve a la sesión del superadmin que entró (si ya no es superadmin activo, cierra la sesión). */
    public function leaveImpersonation(Request $request)
    {
        $impersonator = $request->session()->pull('impersonator');
        abort_if($impersonator === null, 403, __('You are not logged in as another user.'));
        $user = $request->user();
        $admin = User::where('is_superadmin', true)->where('is_active', true)->find($impersonator['id']);

        $request->session()->forget(['acting_tenant_id', 'support_tenant_id', 'auth.password_confirmed_at']);
        if ($admin === null) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login');
        }
        Auth::guard('web')->login($admin);
        $request->session()->regenerate();
        if ($impersonator['confirmed_at']) {
            $request->session()->put('auth.password_confirmed_at', $impersonator['confirmed_at']);
        }
        audit('support.impersonation_ended', $user, ['email' => $user->email], $user->tenant_id);

        return redirect()->route('admin.tenants.show', $user->tenant_id)->with('success', __('You are back in superadmin (you left the account of :name).', ['name' => $user->name]));
    }
}
