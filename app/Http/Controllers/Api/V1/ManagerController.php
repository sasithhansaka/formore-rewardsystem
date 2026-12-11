<?php

namespace App\Http\Controllers\Api\V1;

use App\Billing\PlanLimits;
use App\Loyalty\LoyaltyException;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Usuarios del equipo (managers). La API no gestiona propietarios, administradores ni contraseñas: al crear un usuario
 * se le envía un correo para que defina la suya. "Eliminar" desactiva el usuario para conservar el historial.
 * Solo asigna roles operativos: un administrador puede crear claves API, así que una clave no puede fabricar uno.
 */
class ManagerController extends ApiController
{
    private const API_ROLES = ['manager', 'cashier'];

    public function permissions()
    {
        $labels = config('roles.abilities');

        return response()->json(['data' => collect(config('roles.roles'))->map(fn ($role, $key) => [
            'role' => $key,
            'label' => __($role['label']),
            'all_branches' => in_array($key, config('roles.all_branches', []), true),
            'abilities' => collect(in_array('*', $role['abilities'], true) ? array_keys($labels) : $role['abilities'])
                ->map(fn ($a) => ['key' => $a, 'label' => isset($labels[$a]) ? __($labels[$a]) : $a])->values(),
            'assignable_by_api' => in_array($key, self::API_ROLES, true),
        ])->values()]);
    }

    public function index(Request $request)
    {
        $f = $request->validate(['role' => ['nullable', 'string', 'max:30'], 'is_active' => ['nullable', 'boolean']] + self::PER_PAGE);
        $page = User::with('branches:id')
            ->when($f['role'] ?? null, fn ($q, $r) => $q->where('role', $r))
            ->when(isset($f['is_active']), fn ($q) => $q->where('is_active', (bool) $f['is_active']))
            ->orderBy('name')->paginate($f['per_page'] ?? 25);

        return $this->paginated($page, fn ($u) => self::present($u));
    }

    public function show(User $manager)
    {
        return response()->json(['data' => self::present($manager->load('branches:id'))]);
    }

    public function store(Request $request, PlanLimits $limits)
    {
        $limits->assertCanAdd(tenant(), 'staff');
        $data = $this->data($request);
        $user = new User(['name' => $data['name'], 'email' => Str::lower($data['email']), 'password' => Str::password(32), 'is_active' => true]);
        $user->role = $data['role'];
        $user->save();
        $user->branches()->sync($data['branch_ids'] ?? []);
        $status = Password::sendResetLink(['email' => $user->email]);
        audit('staff.created', $user, ['role' => $user->role]);

        return response()->json(['data' => self::present($user->load('branches:id')) + ['invitation_sent' => $status === Password::RESET_LINK_SENT]], 201);
    }

    public function update(Request $request, User $manager, PlanLimits $limits)
    {
        $this->assertManageable($manager);
        $data = $this->data($request, $manager);
        if (($data['is_active'] ?? false) && ! $manager->is_active) {
            $limits->assertCanAdd(tenant(), 'staff');
        }
        $manager->fill(collect($data)->only(['name', 'is_active'])->all());
        if (isset($data['email'])) {
            $manager->email = Str::lower($data['email']);
        }
        if (isset($data['role'])) {
            $manager->role = $data['role'];
        }
        $manager->save();
        if (array_key_exists('branch_ids', $data)) {
            $manager->branches()->sync($data['branch_ids'] ?? []);
        }
        audit('staff.updated', $manager, ['role' => $manager->role, 'is_active' => $manager->is_active, 'branches' => $data['branch_ids'] ?? null]);

        return response()->json(['data' => self::present($manager->load('branches:id'))]);
    }

    public function destroy(User $manager)
    {
        $this->assertManageable($manager);
        $manager->forceFill(['is_active' => false])->save();
        audit('staff.deactivated', $manager);

        return response()->json(['data' => self::present($manager->load('branches:id'))]);
    }

    public static function present(User $u): array
    {
        return [
            'id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->role, 'role_label' => $u->roleLabel(),
            'is_active' => (bool) $u->is_active, 'branch_ids' => $u->branches->pluck('id')->values(),
            'last_login_at' => $u->last_login_at?->toIso8601String(), 'created_at' => $u->created_at?->toIso8601String(),
        ];
    }

    /** Propietarios y administradores solo se gestionan desde el panel. */
    private function assertManageable(User $user): void
    {
        if ($user->role === 'owner') {
            throw new LoyaltyException(__('Owners can only be managed from the dashboard.'), 'owner_protected', 403);
        }
        if (! in_array($user->role, self::API_ROLES, true)) {
            throw new LoyaltyException(__('This user can only be managed from the dashboard.'), 'role_protected', 403);
        }
    }

    private function data(Request $request, ?User $user = null): array
    {
        $required = $user ? 'sometimes' : 'required';

        return $request->validate([
            'name' => [$required, 'string', 'max:120'],
            'email' => [$required, 'email', 'max:255', Rule::unique('users')->ignore($user?->id)],
            'role' => [$required, Rule::in(self::API_ROLES)],
            'branch_ids' => ['sometimes', 'nullable', 'array'],
            'branch_ids.*' => ['integer', Rule::exists('branches', 'id')->where('tenant_id', tenant()->id)],
            'is_active' => ['sometimes', 'boolean'],
        ]);
    }
}
