<?php

namespace App\Http\Controllers;

use App\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Mi cuenta: foto de perfil, contraseña y verificación en dos pasos (endpoints de Fortify). */
class ProfileController extends Controller
{
    public function security(Request $request)
    {
        $user = $request->user();
        if (! $user->is_superadmin && $user->tenant) {
            app(TenantContext::class)->set($user->tenant->load('subscription.plan'));
        }

        return view('profile.security', ['user' => $user]);
    }

    public function photo(Request $request)
    {
        $request->validate(['photo' => ['required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:1024']]);
        $user = $request->user();
        $old = $user->avatar_path;

        $user->forceFill(['avatar_path' => $request->file('photo')->storeAs(
            "users/{$user->id}", 'avatar-'.Str::random(10).'.'.$request->file('photo')->extension(), 'public'
        )])->save();
        if ($old) {
            Storage::disk('public')->delete($old);
        }

        return back()->with('success', __('Photo updated.'));
    }

    public function removePhoto(Request $request)
    {
        $user = $request->user();
        if ($user->avatar_path) {
            Storage::disk('public')->delete($user->avatar_path);
            $user->forceFill(['avatar_path' => null])->save();
        }

        return back()->with('success', __('Photo removed.'));
    }
}
