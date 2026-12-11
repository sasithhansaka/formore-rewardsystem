<?php

namespace App\Http\Controllers\Api\V1;

use App\Crm\CustomerService;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['phone' => ['nullable', 'string', 'max:20'], 'email' => ['nullable', 'email'], 'per_page' => ['nullable', 'integer', 'min:1', 'max:100']]);
        $page = Customer::whereNull('anonymized_at')
            ->when($request->query('phone'), fn ($q, $p) => $q->where('phone', Customer::normalizePhone($p, tenant()->country)))
            ->when($request->query('email'), fn ($q, $e) => $q->where('email', Str::lower($e)))
            ->orderBy('id')->paginate($request->integer('per_page', 25));

        return response()->json(['data' => $page->getCollection()->map(fn ($c) => self::present($c)), 'meta' => [
            'current_page' => $page->currentPage(), 'per_page' => $page->perPage(), 'total' => $page->total(), 'last_page' => $page->lastPage(),
        ]]);
    }

    public function show(Customer $customer)
    {
        return response()->json(['data' => self::present($customer->load('cards.program.tenant', 'cards.walletPasses'), withCards: true)]);
    }

    /** Crea o devuelve el cliente existente (deduplicado por teléfono o correo dentro de la empresa). */
    public function store(Request $request, CustomerService $service)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required_without:email', 'nullable', 'string', 'max:20'],
            'email' => ['required_without:phone', 'nullable', 'email', 'max:150'],
            'birthday' => ['nullable', 'date', 'before:today'],
            'tags' => ['nullable', 'array'], 'tags.*' => ['string', 'max:30'],
            'consents' => ['nullable', 'array'],
            'consents.marketing_email' => ['boolean'], 'consents.marketing_whatsapp' => ['boolean'], 'consents.terms' => ['boolean'],
        ]);
        [$customer, $created] = $service->findOrCreate(tenant(), $data, 'api', $request->attributes->get('api_key')->name);
        foreach ($data['consents'] ?? [] as $type => $granted) {
            $service->recordConsent($customer, $type, (bool) $granted, 'api', $request->ip());
        }

        return response()->json(['data' => self::present($customer->refresh()), 'created' => $created], $created ? 201 : 200);
    }

    public function update(Request $request, Customer $customer)
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:120'],
            'email' => ['sometimes', 'nullable', 'email', 'max:150', Rule::unique('customers')->where('tenant_id', tenant()->id)->ignore($customer->id)],
            'birthday' => ['sometimes', 'nullable', 'date', 'before:today'],
            'tags' => ['sometimes', 'nullable', 'array'], 'tags.*' => ['string', 'max:30'],
        ]);
        $customer->update($data);
        audit('customer.updated', $customer, ['changes' => array_keys($customer->getChanges())]);

        return response()->json(['data' => self::present($customer)]);
    }

    /** Derecho de supresión: anonimiza los datos personales y revoca sus tarjetas (el libro mayor se conserva). */
    public function destroy(Customer $customer, CustomerService $service)
    {
        if (! $customer->anonymized_at) {
            $service->anonymize($customer);
        }

        return response()->json(['data' => ['id' => $customer->id, 'anonymized' => true, 'anonymized_at' => $customer->anonymized_at?->toIso8601String()]]);
    }

    public static function present(Customer $c, bool $withCards = false): array
    {
        return [
            'id' => $c->id, 'name' => $c->name, 'phone' => $c->phone, 'email' => $c->email, 'birthday' => $c->birthday?->toDateString(),
            'tags' => $c->tags ?? [], 'rfm_segment' => $c->rfm_segment,
            'consents' => ['marketing_email' => $c->marketing_email, 'marketing_whatsapp' => $c->marketing_whatsapp],
            'created_at' => $c->created_at?->toIso8601String(),
        ] + ($withCards ? ['cards' => $c->cards->map(fn ($card) => CardController::present($card))] : []);
    }
}
