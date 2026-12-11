<?php

namespace App\Http\Controllers\Api\V1;

use App\Billing\PlanLimits;
use App\Loyalty\LoyaltyException;
use App\Models\Branch;
use App\Models\LoyaltyTransaction;
use App\Models\Purchase;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Sucursales (locations). La latitud/longitud alimenta la ubicación del pase Wallet. */
class LocationController extends ApiController
{
    public function index(Request $request)
    {
        $f = $request->validate(['is_active' => ['nullable', 'boolean']] + self::PER_PAGE);
        $page = Branch::when(isset($f['is_active']), fn ($q) => $q->where('is_active', (bool) $f['is_active']))->orderBy('name')->paginate($f['per_page'] ?? 25);

        return $this->paginated($page, fn ($b) => self::present($b));
    }

    public function show(Branch $location)
    {
        return response()->json(['data' => self::present($location)]);
    }

    public function store(Request $request, PlanLimits $limits)
    {
        $limits->assertCanAdd(tenant(), 'branches');
        $branch = Branch::create($this->data($request));
        audit('branch.created', $branch);

        return response()->json(['data' => self::present($branch->refresh())], 201);
    }

    public function update(Request $request, Branch $location)
    {
        $location->update($this->data($request, $location));
        audit('branch.updated', $location, ['changes' => array_keys($location->getChanges())]);

        return response()->json(['data' => self::present($location)]);
    }

    /** Solo sin historial (compras o movimientos) y nunca la última; si no, desactívala con is_active=false. */
    public function destroy(Branch $location)
    {
        if (Branch::count() <= 1) {
            throw new LoyaltyException(__('The business must keep at least one branch.'), 'last_location');
        }
        if (Purchase::where('branch_id', $location->id)->exists() || LoyaltyTransaction::where('branch_id', $location->id)->exists()) {
            throw new LoyaltyException(__('The branch has history: deactivate it with is_active=false.'), 'location_in_use', 409);
        }
        audit('branch.deleted', $location, ['name' => $location->name, 'code' => $location->code]);
        $location->delete();

        return response()->json(['data' => ['id' => $location->id, 'deleted' => true]]);
    }

    public static function present(Branch $b): array
    {
        return [
            'id' => $b->id, 'name' => $b->name, 'code' => $b->code, 'address' => $b->address, 'city' => $b->city, 'phone' => $b->phone,
            'latitude' => $b->latitude, 'longitude' => $b->longitude, 'is_active' => (bool) $b->is_active, 'created_at' => $b->created_at?->toIso8601String(),
        ];
    }

    private function data(Request $request, ?Branch $branch = null): array
    {
        if ($request->has('code')) {
            $request->merge(['code' => Str::upper(Str::slug((string) $request->input('code'), ''))]);
        }
        $required = $branch ? 'sometimes' : 'required';

        return $request->validate([
            'name' => [$required, 'string', 'max:120'],
            'code' => [$required, 'alpha_num', 'max:20', Rule::unique('branches')->where('tenant_id', tenant()->id)->ignore($branch?->id)],
            'address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'city' => ['sometimes', 'nullable', 'string', 'max:100'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            // Sin 'sometimes': latitud y longitud siempre van juntas (también en PATCH).
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
    }
}
