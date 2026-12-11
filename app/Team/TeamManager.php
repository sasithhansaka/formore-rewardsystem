<?php

namespace App\Team;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;

/**
 * Alta y edición del equipo (panel web y app móvil): rol, permisos por empleado y sucursales.
 * Nadie concede permisos que no tiene; los que no puede tocar se conservan como estaban.
 */
class TeamManager
{
    public function validate(Request $request, ?User $user = null): array
    {
        $roles = array_keys(config('roles.roles'));
        if ($request->user()->role !== 'owner') {
            $roles = array_diff($roles, ['owner']); // solo un propietario asigna propietarios
        }

        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user?->id)],
            'role' => ['required', Rule::in($roles)],
            // Siempre llega (el formulario web manda un campo vacío): ninguna casilla = ningún permiso.
            'abilities' => ['nullable', 'array'],
            'abilities.*' => ['nullable', 'string', Rule::in(array_keys(config('roles.abilities')))],
            'password' => ['nullable', PasswordRule::min(10)->letters()->numbers()],
            'branch_ids' => ['nullable', 'array'],
            'branch_ids.*' => [Rule::exists('branches', 'id')->where('tenant_id', tenant()->id)],
            'is_active' => ['boolean'],
        ]);
    }

    public function create(array $data, User $actor): User
    {
        $user = new User(['name' => $data['name'], 'email' => Str::lower($data['email']), 'password' => $data['password'] ?? Str::password(32), 'is_active' => true]);
        $user->role = $data['role'];
        $user->abilities = $this->abilities($data, $actor);
        $user->save();
        $user->branches()->sync($data['branch_ids'] ?? []);
        if (empty($data['password'])) {
            Password::sendResetLink(['email' => $user->email]); // el usuario define su contraseña
        }
        audit('staff.created', $user, ['role' => $user->role, 'abilities' => $user->abilities]);

        return $user;
    }

    /** @return string|null mensaje si el cambio no se permite (nada se guarda) */
    public function update(User $user, array $data, bool $active, User $actor): ?string
    {
        if ($user->role === 'owner' && $actor->role !== 'owner') {
            return __('Only an owner can edit another owner.');
        }
        if ($user->role === 'owner' && ($data['role'] !== 'owner' || ! $active)
            && User::where('role', 'owner')->where('is_active', true)->count() === 1) {
            return __('There must be at least one active owner.');
        }
        if ($user->is($actor) && ! $active) {
            return __('You cannot deactivate your own user.');
        }

        $user->fill(['name' => $data['name'], 'email' => Str::lower($data['email']), 'is_active' => $active]);
        $user->role = $data['role'];
        $user->abilities = $this->abilities($data, $actor, $user);
        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }
        $user->save();
        $user->branches()->sync($data['branch_ids'] ?? []);
        audit('staff.updated', $user, ['role' => $user->role, 'abilities' => $user->abilities, 'is_active' => $user->is_active, 'branches' => $data['branch_ids'] ?? []]);

        return null;
    }

    /** Permisos a guardar: null si coinciden con los del rol (así siguen al rol si el catálogo cambia). */
    private function abilities(array $data, User $actor, ?User $user = null): ?array
    {
        if ($data['role'] === 'owner' || ! array_key_exists('abilities', $data)) {
            return null;
        }
        $all = array_keys(config('roles.abilities'));
        $mine = $actor->abilityList();
        $wanted = array_intersect(array_filter((array) $data['abilities']), $mine);
        $kept = $user ? array_diff($user->abilityList(), $mine) : [];
        $final = array_values(array_intersect($all, [...$wanted, ...$kept]));
        $preset = (new User)->forceFill(['role' => $data['role']])->abilityList();

        return $final === $preset ? null : $final;
    }
}
