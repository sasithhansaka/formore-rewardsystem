<?php

namespace App\Http\Controllers\Api\V1;

use App\Integrations\WebhookDispatcher;
use App\Loyalty\LoyaltyException;
use App\Loyalty\LoyaltyService;
use App\Models\Customer;
use App\Models\LoyaltyCard;
use App\Models\LoyaltyProgram;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CardController extends ApiController
{
    public function programs()
    {
        return response()->json(['data' => LoyaltyProgram::where('status', 'active')->with('rewards', 'tenant')->get()->map(fn ($p) => [
            'id' => $p->id, 'name' => $p->name, 'type' => $p->type, 'unit' => $p->engine()->unit(), 'config' => $p->config,
            'rewards' => $p->rewards->where('is_active', true)->map->only(['id', 'name', 'cost', 'stock'])->values(),
            'enrollment_url' => $p->enrollmentUrl(),
        ])]);
    }

    public function index(Request $request)
    {
        $f = $request->validate([
            'program_id' => ['nullable', 'integer'],
            'customer_id' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::in(array_keys(LoyaltyCard::STATUSES))],
        ] + self::PER_PAGE);
        $page = LoyaltyCard::with('program.tenant', 'walletPasses')
            ->when($f['program_id'] ?? null, fn ($q, $id) => $q->where('loyalty_program_id', $id))
            ->when($f['customer_id'] ?? null, fn ($q, $id) => $q->where('customer_id', $id))
            ->when($f['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->orderBy('id')->paginate($f['per_page'] ?? 25);

        return $this->paginated($page, fn ($c) => self::present($c));
    }

    /** Emite la tarjeta (o devuelve la existente: nunca duplica cliente+programa). */
    public function store(Request $request, LoyaltyService $loyalty)
    {
        $data = $request->validate([
            'customer_id' => ['required', 'integer'],
            'program_id' => ['required', 'integer'],
            'initial_amount' => ['nullable', 'integer', 'min:0', 'max:100000000'],
        ]);
        $customer = Customer::whereNull('anonymized_at')->findOrFail($data['customer_id']);
        $program = LoyaltyProgram::with('tenant.subscription')->findOrFail($data['program_id']);
        $initial = $program->type === 'gift_card' ? (int) ($data['initial_amount'] ?? 0) : 0;
        // Mismo tope que una carga (LoyaltyService::loadGiftCard): el saldo inicial no puede superarlo.
        if ($initial > $program->cfg('max_balance')) {
            throw new LoyaltyException(__('The initial balance exceeds the maximum allowed balance of :max.', ['max' => money($program->cfg('max_balance'), $program->tenant->currency)]), 'max_balance');
        }
        $existing = LoyaltyCard::where('loyalty_program_id', $program->id)->where('customer_id', $customer->id)->exists();
        $ctx = $this->ctx($request, reference: $request->hasHeader('Idempotency-Key') ? null : 'api:issue:'.$program->id.':'.$customer->id);
        $card = $loyalty->issueCard($program, $customer, $ctx, $initial);

        return response()->json(['data' => self::present($card->fresh(['program', 'walletPasses']))], $existing ? 200 : 201);
    }

    public function show(string $serial)
    {
        return response()->json(['data' => self::present($this->card($serial)->load('walletPasses'))]);
    }

    /** Suspende o reactiva la tarjeta y/o cambia su vencimiento. No modifica el saldo. */
    public function update(Request $request, string $serial, LoyaltyService $loyalty)
    {
        $data = $request->validate([
            'status' => ['sometimes', Rule::in(['active', 'suspended'])],
            'expires_at' => ['sometimes', 'nullable', 'date', 'after_or_equal:'.now(tenant()->timezone)->toDateString()],
            'reason' => ['nullable', 'string', 'max:200'],
        ]);
        $card = $this->card($serial);
        if (array_key_exists('expires_at', $data)) {
            $card = $loyalty->setExpiration($card, $this->localDate($data['expires_at'], endOfDay: true));
        }
        if (isset($data['status'])) {
            $card = $loyalty->setStatus($card, $data['status'], $data['reason'] ?? 'API');
        }

        return response()->json(['data' => self::present($card->load('walletPasses'))]);
    }

    /** Revoca la tarjeta (estado final). El libro mayor se conserva; no se borra nada. */
    public function destroy(Request $request, string $serial, LoyaltyService $loyalty)
    {
        $reason = $request->validate(['reason' => ['nullable', 'string', 'max:200']])['reason'] ?? __('Revoked via API');
        $card = $loyalty->setStatus($this->card($serial), 'revoked', $reason);

        return response()->json(['data' => self::present($card->load('walletPasses'))]);
    }

    public function rewards(string $serial)
    {
        $card = $this->card($serial);

        return response()->json(['data' => $card->program->rewards->where('is_active', true)->map(fn ($r) => [
            'id' => $r->id, 'name' => $r->name, 'cost' => $r->cost, 'stock' => $r->stock,
            'available' => $card->isUsable() && $card->balance >= $r->cost && ($r->stock === null || $r->stock > 0),
        ])->values()]);
    }

    public function transactions(Request $request, string $serial)
    {
        $f = $request->validate(self::PER_PAGE);
        $page = $this->card($serial)->transactions()->latest('id')->paginate($f['per_page'] ?? 25);

        return $this->paginated($page, fn ($t) => WebhookDispatcher::transactionPayload($t));
    }

    public static function present(LoyaltyCard $card): array
    {
        return WebhookDispatcher::cardPayload($card) + [
            'public_url' => $card->publicUrl(),
            'wallet' => $card->relationLoaded('walletPasses') ? $card->walletPasses->mapWithKeys(fn ($p) => [$p->platform => $p->status]) : null,
            'balance_display' => $card->engine()->formatUnits((int) $card->balance, $card->program->tenant->currency),
        ];
    }
}
