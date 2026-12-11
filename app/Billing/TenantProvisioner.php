<?php

namespace App\Billing;

use App\Models\Branch;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Alta de una empresa: tenant + suscripción + (opcional) propietario + sucursal principal.
 * Lo usan el registro (Fortify), el creador de tarjetas de la página pública y las subcuentas de agencias.
 */
class TenantProvisioner
{
    /**
     * @param  array{name: string, email?: ?string, phone?: ?string, country?: string, currency?: string, timezone?: string, parent_tenant_id?: ?int}  $tenantData
     * @param  array{name: string, email: string, password: string}|null  $owner
     * @return array{0: Tenant, 1: ?User}
     */
    public function provision(array $tenantData, ?array $owner, ?SubscriptionPlan $plan = null, string $status = 'trial', ?string $billingCycle = null): array
    {
        $plan ??= $this->defaultTrialPlan();

        return DB::transaction(function () use ($tenantData, $owner, $plan, $status, $billingCycle) {
            $tenant = new Tenant(collect($tenantData)->only(['name', 'email', 'phone', 'country', 'currency', 'timezone'])->filter()->all());
            $tenant->slug = $this->uniqueSlug($tenantData['name']);
            if (array_key_exists('parent_tenant_id', $tenantData)) {
                $tenant->parent_tenant_id = $tenantData['parent_tenant_id'];
            }
            $tenant->save();

            $subscription = $tenant->subscription()->make([
                'subscription_plan_id' => $plan->id,
                'status' => $status,
                'trial_ends_at' => $status === 'trial' ? now()->addDays((int) platform_setting('trial_days', $plan->trial_days)) : null,
            ]);
            if ($billingCycle !== null) {
                $subscription->billing_cycle = $billingCycle;
            }
            $subscription->save();

            $user = null;
            if ($owner) {
                $user = new User(['name' => $owner['name'], 'email' => Str::lower($owner['email']), 'password' => $owner['password']]);
                $user->tenant_id = $tenant->id;
                $user->role = 'owner';
                $user->save();
            }

            $branch = new Branch(['name' => __('Main'), 'code' => 'PRINCIPAL']);
            $branch->tenant_id = $tenant->id;
            $branch->save();

            audit('tenant.registered', $tenant, ['plan' => $plan->code, 'status' => $status], $tenant->id);

            return [$tenant->load('subscription.plan'), $user];
        });
    }

    public function defaultTrialPlan(): SubscriptionPlan
    {
        return SubscriptionPlan::where('is_active', true)->where('code', platform_setting('trial_plan_code', 'pro'))->first()
            ?? SubscriptionPlan::where('is_active', true)->orderBy('sort')->first()
            ?? throw ValidationException::withMessages(['business_name' => __('The platform has no plans set up yet. Contact the administrator.')]);
    }

    public function uniqueSlug(string $name): string
    {
        $base = Str::limit(Str::slug($name) ?: 'negocio', 50, '');
        $slug = $base;
        for ($i = 2; Tenant::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }
}
