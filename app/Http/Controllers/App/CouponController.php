<?php

namespace App\Http\Controllers\App;

use App\Crm\CustomerService;
use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\Customer;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CouponController extends Controller
{
    public function index()
    {
        // Los códigos WIN- de los juegos de premios se ven en el reporte de cada juego, no aquí.
        return view('app.coupons.index', ['coupons' => Coupon::with('customer:id,name')->withCount('redemptions')
            ->whereNotIn('id', \App\Models\PrizePlay::whereNotNull('coupon_id')->select('coupon_id'))->latest()->paginate(25)]);
    }

    /** ?customer={id} (desde la ficha del cliente) deja el cupón como personal de ese cliente. */
    public function create(Request $request)
    {
        $coupon = new Coupon(['code' => Str::upper(Str::random(8)), 'discount_type' => 'percent', 'max_uses_per_customer' => 1]);
        $coupon->setRelation('customer', $request->filled('customer') ? Customer::find($request->integer('customer')) : null);

        return view('app.coupons.form', compact('coupon'));
    }

    public function store(Request $request)
    {
        $coupon = Coupon::create($this->data($request));
        audit('coupon.created', $coupon);

        return redirect()->route('app.coupons.index')->with('success', __('Coupon created.'));
    }

    public function edit(Coupon $coupon)
    {
        return view('app.coupons.form', compact('coupon'));
    }

    public function update(Request $request, Coupon $coupon)
    {
        $coupon->update($this->data($request, $coupon));
        audit('coupon.updated', $coupon, ['changes' => array_keys($coupon->getChanges())]);

        return redirect()->route('app.coupons.index')->with('success', __('Coupon updated.'));
    }

    public static function data(Request $request, ?Coupon $coupon = null): array
    {
        $request->merge(['code' => Str::upper(trim((string) $request->input('code')))]);
        $data = $request->validate([
            'code' => ['required', 'alpha_dash', 'max:40', Rule::unique('coupons')->where('tenant_id', tenant()->id)->ignore($coupon?->id)],
            'name' => ['required', 'string', 'max:120'],
            'discount_type' => ['required', Rule::in(array_keys(Coupon::DISCOUNT_TYPES))],
            'value' => ['required_unless:discount_type,product', 'nullable', 'numeric', 'min:0', $request->input('discount_type') === 'percent' ? 'max:100' : 'max:10000000'],
            'min_purchase' => ['nullable', 'numeric', 'min:0'],
            'max_uses' => ['nullable', 'integer', 'min:1'],
            'max_uses_per_customer' => ['required', 'integer', 'min:1', 'max:1000'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['boolean'],
            'customer' => ['nullable', 'string', 'max:150'],
        ]);
        // Cupón personal: teléfono completo o correo del cliente (búsqueda exacta, como en caja). Vacío = para todos.
        $data['customer_id'] = null;
        if ($contact = trim((string) ($data['customer'] ?? ''))) {
            $isEmail = str_contains($contact, '@');
            $data['customer_id'] = app(CustomerService::class)->find(tenant(), $isEmail ? null : $contact, $isEmail ? $contact : null)?->id
                ?? throw ValidationException::withMessages(['customer' => __('There is no customer with that phone or email.')]);
        }
        unset($data['customer']);
        $data['value'] = (int) round(((float) ($data['value'] ?? 0)) * 100); // % ×100 o centavos
        $data['min_purchase'] = (int) round(((float) ($data['min_purchase'] ?? 0)) * 100);
        // Días locales de la empresa → instantes UTC (igual que la API): desde el inicio del primer día hasta el fin del último.
        foreach (['starts_at' => 'startOfDay', 'ends_at' => 'endOfDay'] as $key => $edge) {
            $data[$key] = empty($data[$key]) ? null : CarbonImmutable::parse($data[$key], tenant()->timezone)->{$edge}()->utc();
        }

        return $data;
    }
}
