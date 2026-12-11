<?php

namespace App\Http\Controllers\Api\V1;

use App\Loyalty\LoyaltyService;
use App\Models\LoyaltyTransaction;
use App\Models\Reward;
use Illuminate\Http\Request;

/**
 * Operaciones de fidelización por API. El backend calcula siempre los importes, saldos y descuentos:
 * el cliente de la API solo envía el monto de la compra y el identificador de la tarjeta.
 */
class OperationController extends ApiController
{
    public function purchase(Request $request, LoyaltyService $loyalty)
    {
        $data = $request->validate([
            'card_serial' => ['required', 'string', 'size:20'],
            'amount' => ['required', 'integer', 'min:1', 'max:100000000'],
            'external_reference' => ['nullable', 'string', 'max:100'],
            'branch_code' => ['nullable', 'string', 'max:20'],
            'items' => ['nullable', 'array', 'max:200'],
            'items.*.sku' => ['nullable', 'string', 'max:60'],
            'items.*.name' => ['required_with:items', 'string', 'max:255'],
            'items.*.category' => ['nullable', 'string', 'max:60'],
            'items.*.quantity' => ['required_with:items', 'integer', 'min:1'],
            'items.*.unit_price' => ['required_with:items', 'integer', 'min:0'],
        ]);
        $card = $this->card($data['card_serial']);
        $reference = null;
        if (($ref = $data['external_reference'] ?? null) !== null) {
            // La referencia del libro mayor admite 100 bytes: las largas (o multibyte) se resumen de forma determinista.
            $reference = 'purchase:'.(strlen($ref) <= 91 ? $ref : hash('sha256', $ref));
        }
        $result = $loyalty->recordPurchase($card, $data['amount'], $this->ctx($request, $data['branch_code'] ?? null, $reference), $data['external_reference'] ?? null, $data['items'] ?? []);

        return $this->operation($result, 201);
    }

    /** Carga de tarjeta de regalo, nuevo paquete de visitas o renovación de membresía. */
    public function credit(Request $request, string $serial, LoyaltyService $loyalty)
    {
        $data = $request->validate(['amount' => ['nullable', 'integer', 'min:1', 'max:100000000'], 'branch_code' => ['nullable', 'string', 'max:20']]);
        $card = $this->card($serial);
        $ctx = $this->ctx($request, $data['branch_code'] ?? null);
        $result = $card->program->type === 'gift_card'
            ? $loyalty->loadGiftCard($card, (int) ($data['amount'] ?? 0), $ctx)
            : $loyalty->renew($card, $ctx);

        return $this->operation($result, 201);
    }

    public function debit(Request $request, string $serial, LoyaltyService $loyalty)
    {
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1', 'max:100000000'],
            'purchase_amount' => ['nullable', 'integer', 'min:1'],
            'description' => ['nullable', 'string', 'max:120'],
            'branch_code' => ['nullable', 'string', 'max:20'],
        ]);
        $card = $this->card($serial);
        $result = $loyalty->debit($card, $data['amount'], $this->ctx($request, $data['branch_code'] ?? null), $data['description'] ?? __('Spend (API)'), $data['purchase_amount'] ?? null);

        return $this->operation($result, 201);
    }

    /** Canje de recompensa. Con dry_run=true solo valida (no modifica nada). */
    public function redeem(Request $request, string $serial, LoyaltyService $loyalty)
    {
        $data = $request->validate(['reward_id' => ['required', 'integer'], 'dry_run' => ['boolean'], 'branch_code' => ['nullable', 'string', 'max:20']]);
        $card = $this->card($serial);
        $reward = Reward::where('loyalty_program_id', $card->loyalty_program_id)->findOrFail($data['reward_id']);

        if ($request->boolean('dry_run')) {
            $reason = match (true) {
                ! $card->isUsable() => 'card_inactive',
                ! $reward->is_active => 'reward_unavailable',
                $reward->stock !== null && $reward->stock < 1 => 'out_of_stock',
                $card->balance < $reward->cost => 'insufficient_balance',
                default => null,
            };

            return response()->json(['data' => ['valid' => $reason === null, 'reason' => $reason, 'cost' => $reward->cost, 'balance' => (int) $card->balance]]);
        }

        return $this->operation($loyalty->redeemReward($card, $reward, $this->ctx($request, $data['branch_code'] ?? null)), 201);
    }

    public function reverse(Request $request, LoyaltyTransaction $transaction, LoyaltyService $loyalty)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:200']]);
        $result = $loyalty->reverse($transaction->load('card.program.tenant.subscription', 'card.customer'), $this->ctx($request), $data['reason']);

        return $this->operation($result, $result->replayed ? 200 : 201);
    }
}
