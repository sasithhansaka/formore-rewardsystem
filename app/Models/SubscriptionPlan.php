<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubscriptionPlan extends Model
{
    public const FEATURES = [
        'rfm' => 'RFM segments',
        'campaigns' => 'Campaigns',
        'automations' => 'Automations',
        'referrals' => 'Referral program',
        'games' => 'Prize game',
        'whatsapp' => 'WhatsApp',
        'api' => 'API & webhooks',
        'export' => 'CSV/Excel export',
    ];

    public const LIMITS = [
        'programs' => 'Active programs',
        'branches' => 'Branches',
        'staff' => 'Team users',
        'customers' => 'Customers',
    ];

    /**
     * Límites de los planes de agencia. Van aparte de LIMITS porque cada clave de LIMITS tiene su uso medido en
     * PlanLimits::usage() (facturación y superadmin lo recorren). null o 0 = el plan no es de agencia.
     */
    public const AGENCY_LIMITS = [
        'subaccounts' => 'Sub-account seats',
        'extra_subaccount_price' => 'Price per extra sub-account (cents)',
    ];

    /** Funciones que un plan puede incluir: las de Fidelia y las de los módulos encendidos (module.json "features"). */
    public static function features(): array
    {
        return self::FEATURES + app(\App\Modules\ModuleManager::class)->features();
    }

    protected $attributes = ['is_active' => true];

    protected $fillable = ['code', 'name', 'price', 'currency', 'interval', 'trial_days', 'limits', 'features', 'is_active', 'sort'];

    protected function casts(): array
    {
        return ['limits' => 'array', 'features' => 'array', 'is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        // Quien actualice los límites sin las claves de agencia (p. ej. solo LIMITS) no borra los asientos del plan.
        static::updating(function (self $plan) {
            if ($plan->isDirty('limits')) {
                $plan->limits = ($plan->limits ?? []) + array_intersect_key($plan->getOriginal('limits') ?? [], self::AGENCY_LIMITS);
            }
        });
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SubscriptionPayment::class);
    }

    /** null = ilimitado */
    public function limit(string $key): ?int
    {
        $value = $this->limits[$key] ?? null;

        return $value === null || $value === '' ? null : (int) $value;
    }
}
