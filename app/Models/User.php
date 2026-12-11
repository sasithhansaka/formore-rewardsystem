<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;

class User extends Authenticatable implements \Illuminate\Contracts\Translation\HasLocalePreference
{
    /** @use HasFactory<UserFactory> */
    use BelongsToTenant, HasFactory, Notifiable, TwoFactorAuthenticatable;

    protected $attributes = ['is_active' => true, 'is_superadmin' => false];

    // tenant_id, is_superadmin y role no se asignan masivamente desde formularios (se fijan explícitamente).
    protected $fillable = ['name', 'email', 'password', 'is_active'];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
            'password' => 'hashed',
            'is_superadmin' => 'boolean',
            'is_active' => 'boolean',
            'abilities' => 'array',
        ];
    }

    protected static function booted(): void
    {
        // Cambiar la contraseña o desactivar al usuario cierra sus sesiones en la app de escaneo.
        static::updated(function (self $user) {
            if ($user->wasChanged('password') || ($user->wasChanged('is_active') && ! $user->is_active)) {
                StaffToken::where('user_id', $user->id)->delete();
            }
        });
    }

    /** Idioma de sus correos y notificaciones: el que eligió con el selector o el de la plataforma. */
    public function preferredLocale(): string
    {
        return $this->locale ?: default_locale();
    }

    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(Branch::class);
    }

    public function hasAbility(string $ability): bool
    {
        if (! $this->is_active) {
            return false;
        }

        // El superadministrador solo lee datos de un comercio en modo soporte (auditado), nunca opera.
        if ($this->is_superadmin) {
            return session()->has('support_tenant_id') && str_ends_with($ability, '.view');
        }

        return in_array($ability, $this->abilityList(), true);
    }

    /**
     * Permisos efectivos: los marcados para este empleado en Equipo o, si no tiene marcados, los de su rol.
     * El propietario siempre los tiene todos.
     */
    public function abilityList(): array
    {
        $all = array_keys(config('roles.abilities'));
        $granted = $this->role !== 'owner' && is_array($this->abilities) ? $this->abilities : config("roles.roles.{$this->role}.abilities", []);

        return in_array('*', $granted, true) ? $all : array_values(array_intersect($all, $granted));
    }

    /** Tiene permisos marcados a mano (distintos de los de su rol). */
    public function hasCustomAbilities(): bool
    {
        return $this->role !== 'owner' && is_array($this->abilities);
    }

    /** Propietario y administrador operan en todas las sucursales; el superadmin (soporte) las ve todas. */
    public function worksInAllBranches(): bool
    {
        return $this->is_superadmin || in_array($this->role, config('roles.all_branches'), true);
    }

    public function canAccessBranch(?int $branchId): bool
    {
        if ($branchId === null || $this->worksInAllBranches()) {
            return true;
        }

        return $this->branches()->whereKey($branchId)->exists();
    }

    /** Sucursales activas en las que puede operar. */
    public function allowedBranches()
    {
        return $this->worksInAllBranches()
            ? Branch::where('is_active', true)->orderBy('name')->get()
            : $this->branches()->where('is_active', true)->orderBy('name')->get();
    }

    /** Sucursales a las que se limitan sus reportes (incluye inactivas por el historial); null = todas. */
    public function reportBranchIds(): ?array
    {
        return $this->worksInAllBranches() ? null : $this->branches()->pluck('branches.id')->all();
    }

    public function avatarUrl(): ?string
    {
        return $this->avatar_path ? asset('storage/'.$this->avatar_path) : null;
    }

    public function roleLabel(): string
    {
        return $this->is_superadmin ? __('Superadmin') : __(config("roles.roles.{$this->role}.label", (string) $this->role));
    }

    public function homeUrl(): string
    {
        return match (true) {
            $this->is_superadmin => route('admin.dashboard'),
            $this->role === 'cashier' => route('staff.scan'),
            default => route('app.dashboard'),
        };
    }
}
