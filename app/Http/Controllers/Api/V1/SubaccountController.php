<?php

namespace App\Http\Controllers\Api\V1;

use App\Loyalty\LoyaltyException;
use App\Models\Tenant;
use Illuminate\Http\Request;

/** Subcuentas de una agencia, solo lectura: se crean y administran desde el panel de agencia. */
class SubaccountController extends ApiController
{
    public function index(Request $request)
    {
        $agency = tenant();
        if (! $agency->isAgency()) {
            throw new LoyaltyException(__('This business is not an agency: it has no sub-accounts.'), 'not_agency', 403);
        }
        $f = $request->validate(self::PER_PAGE);
        $page = $agency->children()->with('subscription.plan')->orderBy('name')->paginate($f['per_page'] ?? 25);

        return $this->paginated($page, fn ($t) => self::present($t));
    }

    public static function present(Tenant $t): array
    {
        return [
            'id' => $t->id, 'name' => $t->name, 'slug' => $t->slug, 'email' => $t->email, 'phone' => $t->phone,
            'country' => $t->country, 'currency' => $t->currency, 'timezone' => $t->timezone,
            'plan' => $t->subscription?->plan?->name, 'subscription_status' => $t->subscription?->status,
            'created_at' => $t->created_at?->toIso8601String(),
        ];
    }
}
