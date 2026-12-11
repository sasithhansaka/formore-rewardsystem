<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

class Subscription extends Model
{
    use BelongsToTenant;

    public const STATUSES = ['trial' => 'Trial', 'active' => 'Active', 'suspended' => 'Suspended', 'canceled' => 'Canceled'];

    protected $fillable = ['subscription_plan_id', 'status', 'trial_ends_at', 'current_period_start', 'current_period_end', 'suspended_at', 'suspended_reason', 'canceled_at'];

    protected function casts(): array
    {
        return [
            'trial_ends_at' => 'datetime', 'current_period_start' => 'datetime', 'current_period_end' => 'datetime',
            'suspended_at' => 'datetime', 'canceled_at' => 'datetime', 'extra_seats' => 'integer', 'reminders_sent' => 'array',
        ];
    }

    /** «Cancelar mi plan»: sigue activa hasta current_period_end y después pasa a solo lectura (subscriptions:check). */
    public function cancelsAtPeriodEnd(): bool
    {
        return $this->status === 'active' && $this->canceled_at !== null;
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SubscriptionPayment::class);
    }

    /** Suscripción de la agencia cuando la empresa es una subcuenta (tenants.parent_tenant_id). */
    public function agencySubscription(): HasOneThrough
    {
        return $this->hasOneThrough(self::class, Tenant::class, 'id', 'tenant_id', 'tenant_id', 'parent_tenant_id')->withoutGlobalScope('tenant');
    }

    /**
     * Puede operar: acumular, canjear e inscribir clientes. Todo el sistema pasa por aquí (middleware, API, motor de
     * lealtad, automatizaciones, inscripción pública): una subcuenta no paga aparte, opera solo mientras su agencia opere.
     */
    public function isOperational(): bool
    {
        return $this->isOwnOperational() && ($this->agencyIfSubaccount()?->isOperational() ?? true);
    }

    /** Subcuenta al día con su propio estado, pero en solo lectura porque su agencia no opera. */
    public function blockedByAgency(): bool
    {
        return $this->isOwnOperational() && ! $this->isOperational();
    }

    private function isOwnOperational(): bool
    {
        return match ($this->status) {
            'trial' => $this->trial_ends_at === null || $this->trial_ends_at->isFuture(),
            'active' => true,
            default => false,
        };
    }

    private function agencyIfSubaccount(): ?self
    {
        if ($this->relationLoaded('tenant') && $this->tenant?->parent_tenant_id === null) {
            return null; // empresa independiente: sin consulta
        }
        if (! $this->relationLoaded('agencySubscription')) { // consulta explícita (no carga diferida), una vez por instancia
            $this->setRelation('agencySubscription', $this->agencySubscription()->first());
        }

        return $this->agencySubscription;
    }

    public function statusLabel(): string
    {
        return $this->blockedByAgency() ? __('Suspended by the agency') : __(self::STATUSES[$this->status] ?? $this->status);
    }
}
