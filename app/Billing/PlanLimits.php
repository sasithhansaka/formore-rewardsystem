<?php

namespace App\Billing;

use App\Loyalty\LoyaltyException;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\LoyaltyProgram;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\User;

/** Límites y funciones del plan contratado. null en un límite = ilimitado. */
class PlanLimits
{
    public function usage(Tenant $tenant): array
    {
        return [
            'programs' => LoyaltyProgram::withoutGlobalScopes()->where('tenant_id', $tenant->id)->whereIn('status', ['active', 'paused'])->count(),
            'branches' => Branch::withoutGlobalScopes()->where('tenant_id', $tenant->id)->count(),
            'staff' => User::withoutGlobalScopes()->where('tenant_id', $tenant->id)->where('is_active', true)->count(),
            'customers' => Customer::withoutGlobalScopes()->where('tenant_id', $tenant->id)->whereNull('anonymized_at')->count(),
            'subaccounts' => $tenant->seatsUsed(), // asientos de agencia (SubscriptionPlan::AGENCY_LIMITS)
        ];
    }

    public function assertCanAdd(Tenant $tenant, string $resource): void
    {
        $limit = $tenant->subscription?->plan?->limit($resource);
        if ($limit !== null && $this->usage($tenant)[$resource] >= $limit) {
            $label = mb_strtolower(__(SubscriptionPlan::LIMITS[$resource]));
            throw new LoyaltyException(__('Your plan allows up to :limit :resource. Upgrade your plan to add more.', ['limit' => $limit, 'resource' => $label]), 'plan_limit', 403);
        }
    }

    public function assertFeature(Tenant $tenant, string $feature): void
    {
        if (! $tenant->hasFeature($feature)) {
            throw new LoyaltyException(__('Your plan does not include: :feature.', ['feature' => __(SubscriptionPlan::features()[$feature] ?? $feature)]), 'plan_feature_missing', 403);
        }
    }
}
