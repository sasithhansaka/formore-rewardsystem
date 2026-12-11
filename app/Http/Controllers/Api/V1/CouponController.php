<?php

namespace App\Http\Controllers\Api\V1;

use App\Loyalty\LoyaltyException;
use App\Models\Coupon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Cupones promocionales (códigos). `value`: porcentaje ×100 (1500 = 15 %) o centavos; `min_purchase` en centavos. */
class CouponController extends ApiController
{
    public function index(Request $request)
    {
        $f = $request->validate(['code' => ['nullable', 'string', 'max:40'], 'is_active' => ['nullable', 'boolean']] + self::PER_PAGE);
        $page = Coupon::when($f['code'] ?? null, fn ($q, $c) => $q->where('code', Str::upper($c)))
            ->when(isset($f['is_active']), fn ($q) => $q->where('is_active', (bool) $f['is_active']))
            ->latest('id')->paginate($f['per_page'] ?? 25);

        return $this->paginated($page, fn ($c) => self::present($c));
    }

    public function show(Coupon $coupon)
    {
        return response()->json(['data' => self::present($coupon)]);
    }

    public function store(Request $request)
    {
        $coupon = Coupon::create($this->data($request));
        audit('coupon.created', $coupon);

        return response()->json(['data' => self::present($coupon->refresh())], 201);
    }

    public function update(Request $request, Coupon $coupon)
    {
        $coupon->update($this->data($request, $coupon));
        audit('coupon.updated', $coupon, ['changes' => array_keys($coupon->getChanges())]);

        return response()->json(['data' => self::present($coupon)]);
    }

    /** Solo sin canjes; si ya se usó, desactívalo con is_active=false (el historial se conserva). */
    public function destroy(Coupon $coupon)
    {
        if ($coupon->redemptions()->exists()) {
            throw new LoyaltyException(__('The coupon already has redemptions: deactivate it with is_active=false.'), 'coupon_in_use', 409);
        }
        audit('coupon.deleted', $coupon, ['code' => $coupon->code]);
        $coupon->delete();

        return response()->json(['data' => ['id' => $coupon->id, 'deleted' => true]]);
    }

    public static function present(Coupon $c): array
    {
        return [
            'id' => $c->id, 'code' => $c->code, 'name' => $c->name, 'discount_type' => $c->discount_type, 'value' => (int) $c->value,
            'value_display' => $c->describe(), 'min_purchase' => (int) $c->min_purchase, 'max_uses' => $c->max_uses,
            'max_uses_per_customer' => (int) $c->max_uses_per_customer, 'uses_count' => (int) $c->uses_count, 'customer_id' => $c->customer_id,
            'starts_at' => $c->starts_at?->toIso8601String(), 'ends_at' => $c->ends_at?->toIso8601String(), 'is_active' => (bool) $c->is_active,
            'created_at' => $c->created_at?->toIso8601String(),
        ];
    }

    private function data(Request $request, ?Coupon $coupon = null): array
    {
        if ($request->has('code')) {
            $request->merge(['code' => Str::upper(trim((string) $request->input('code')))]);
        }
        $required = $coupon ? 'sometimes' : 'required';
        $type = $request->input('discount_type', $coupon?->discount_type);
        // En PATCH las reglas cruzadas (tope del porcentaje, fin >= inicio) se validan contra el valor efectivo.
        if ($coupon) {
            $request->merge(['value' => $request->input('value', $coupon->value)]);
        }

        $data = $request->validate([
            'code' => [$required, 'alpha_dash', 'max:40', Rule::unique('coupons')->where('tenant_id', tenant()->id)->ignore($coupon?->id)],
            'name' => [$required, 'string', 'max:120'],
            'discount_type' => [$required, Rule::in(array_keys(Coupon::DISCOUNT_TYPES))],
            'value' => [$type === 'product' ? 'sometimes' : $required, 'integer', 'min:0', $type === 'percent' ? 'max:10000' : 'max:1000000000'],
            'min_purchase' => ['sometimes', 'integer', 'min:0', 'max:1000000000'],
            'max_uses' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'max_uses_per_customer' => ['sometimes', 'integer', 'min:1', 'max:1000'],
            'customer_id' => ['sometimes', 'nullable', 'integer', Rule::exists('customers', 'id')->where('tenant_id', tenant()->id)->whereNull('anonymized_at')],
            'starts_at' => ['sometimes', 'nullable', 'date'],
            'ends_at' => ['sometimes', 'nullable', 'date'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        // Fechas locales de la empresa → UTC: AAAA-MM-DD vale desde el inicio hasta el fin de ese día.
        foreach (['starts_at' => false, 'ends_at' => true] as $field => $endOfDay) {
            if (array_key_exists($field, $data)) {
                $data[$field] = $this->localDate($data[$field], $endOfDay);
            }
        }
        $starts = array_key_exists('starts_at', $data) ? $data['starts_at'] : $coupon?->starts_at;
        $ends = array_key_exists('ends_at', $data) ? $data['ends_at'] : $coupon?->ends_at;
        if ($starts && $ends && $ends->lt($starts)) {
            throw ValidationException::withMessages(['ends_at' => __('The end date must be the same as or later than the start date.')]);
        }

        return $data;
    }
}
