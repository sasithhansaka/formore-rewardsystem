<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Tenant extends Model
{
    protected $attributes = [
        'country' => 'HN', 'currency' => 'HNL', 'timezone' => 'America/Tegucigalpa', 'brand_color' => '#4F46E5', 'is_agency' => false,
    ];

    protected static function booted(): void
    {
        // Idioma de sus clientes (tarjeta, pases de Wallet, mensajes): por defecto el de la plataforma.
        static::creating(fn (self $tenant) => $tenant->locale ??= default_locale());
    }

    protected $fillable = [
        'name', 'slug', 'legal_name', 'email', 'phone', 'website', 'address', 'country', 'currency',
        'timezone', 'locale', 'brand_color', 'logo_path', 'custom_domain', 'settings',
    ];

    protected function casts(): array
    {
        return ['settings' => 'array', 'is_agency' => 'boolean'];
    }

    /** Agencia o franquicia que administra esta empresa (subcuenta). */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_tenant_id');
    }

    /** Subcuentas de esta agencia. */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_tenant_id');
    }

    /** Agencia: marcada por la plataforma o con un plan que incluye subcuentas. */
    public function isAgency(): bool
    {
        return $this->is_agency || $this->subaccountSeats() > 0;
    }

    /** Asientos de subcuenta: los incluidos en el plan (0 si no es de agencia) más los adicionales pagados del periodo. */
    public function subaccountSeats(): int
    {
        return (int) $this->subscription?->plan?->limit('subaccounts') + (int) $this->subscription?->extra_seats;
    }

    public function seatsUsed(): int
    {
        return $this->children()->count();
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    /**
     * Sin el scope de empresa activa: la relación ya filtra por esta empresa (la agencia lee la de sus subcuentas).
     * chaperone: la suscripción conoce su empresa sin otra consulta (Subscription::isOperational() mira si es subcuenta).
     */
    public function subscription(): HasOne
    {
        return $this->hasOne(Subscription::class)->withoutGlobalScope('tenant')->chaperone('tenant');
    }

    public function programs(): HasMany
    {
        return $this->hasMany(LoyaltyProgram::class);
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    /** Configuración de la empresa con valores por defecto de config/loyalty.php. */
    public function setting(string $key, mixed $default = null): mixed
    {
        return data_get($this->settings, $key, data_get(config('loyalty.tenant_defaults'), $key, $default));
    }

    public function hasFeature(string $feature): bool
    {
        return in_array($feature, $this->subscription?->plan?->features ?? [], true);
    }

    public function logoUrl(): ?string
    {
        return $this->logo_path ? asset('storage/'.$this->logo_path) : null;
    }
}
