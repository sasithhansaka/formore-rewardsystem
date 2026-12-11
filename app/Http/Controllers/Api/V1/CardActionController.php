<?php

namespace App\Http\Controllers\Api\V1;

use App\Loyalty\LoyaltyException;
use App\Loyalty\LoyaltyService;
use App\Models\LoyaltyCard;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Acciones puntuales sobre una tarjeta (equivalentes a "agregar/restar sello, punto, monto, visita", vencimiento y
 * membresía). Todo cambio de saldo pasa por LoyaltyService y queda en el libro mayor con su referencia.
 */
class CardActionController extends ApiController
{
    /** Ruta (defaults 'unit') → tipos de programa que la admiten. */
    private const UNITS = [
        'stamps' => ['stamps'],
        'points' => ['points'],
        'amount' => ['cashback', 'gift_card'],
        'visits' => ['visits'],
    ];

    /** Acredita sin compra: sellos (con el tope por operación del programa), puntos, cashback, saldo de regalo o visitas. */
    public function add(Request $request, string $serial, LoyaltyService $loyalty)
    {
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1', 'max:100000000'],
            'description' => ['nullable', 'string', 'max:120'],
            'branch_code' => ['nullable', 'string', 'max:20'],
        ]);
        $card = $this->unitCard($serial, $request->route('unit'));
        $ctx = $this->ctx($request, $data['branch_code'] ?? null);
        $description = $data['description'] ?? __('Credit (API)');

        return $this->operation(match ($card->program->type) {
            'stamps' => $loyalty->addUnits($card, $data['amount'], $ctx, $description),
            'gift_card' => $loyalty->loadGiftCard($card, $data['amount'], $ctx),
            default => $loyalty->grant($card, $data['amount'], $ctx, $description),
        });
    }

    /** Resta como ajuste auditado con motivo obligatorio. Para consumos normales usar /debit o /redemptions. */
    public function subtract(Request $request, string $serial, LoyaltyService $loyalty)
    {
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1', 'max:100000000'],
            'reason' => ['required', 'string', 'min:5', 'max:200'],
            'branch_code' => ['nullable', 'string', 'max:20'],
        ]);
        $card = $this->unitCard($serial, $request->route('unit'));

        return $this->operation($loyalty->adjust($card, -$data['amount'], $this->ctx($request, $data['branch_code'] ?? null), $data['reason']));
    }

    /** Usa una tarjeta tipo cupón sobre una compra y devuelve el descuento a aplicar. */
    public function redeemCoupon(Request $request, string $serial, LoyaltyService $loyalty)
    {
        $data = $request->validate([
            'purchase_amount' => ['required', 'integer', 'min:1', 'max:100000000'],
            'branch_code' => ['nullable', 'string', 'max:20'],
        ]);

        return $this->operation($loyalty->useCoupon($this->card($serial), $data['purchase_amount'], $this->ctx($request, $data['branch_code'] ?? null)));
    }

    public function expiration(Request $request, string $serial, LoyaltyService $loyalty)
    {
        $data = $request->validate(['expires_at' => ['present', 'nullable', 'date', 'after_or_equal:'.now(tenant()->timezone)->toDateString()]]);
        $card = $loyalty->setExpiration($this->card($serial), $this->localDate($data['expires_at'], endOfDay: true));

        return response()->json(['data' => CardController::present($card)]);
    }

    public function tier(Request $request, string $serial, LoyaltyService $loyalty)
    {
        $card = $this->card($serial);
        $data = $request->validate([
            'tier_id' => ['present', 'nullable', 'integer', Rule::in($card->program->tiers->pluck('id'))],
            'period_days' => ['nullable', 'integer', 'min:1', 'max:3660'],
        ], ['tier_id.in' => __("The tier does not belong to the card's program.")]);
        $tier = $card->program->tiers->firstWhere('id', $data['tier_id']);

        return response()->json(['data' => CardController::present($loyalty->setTier($card, $tier, $data['period_days'] ?? null))]);
    }

    /** Membresía: nuevo periodo desde hoy con los usos del nivel (los usos restantes vencen). */
    public function renew(Request $request, string $serial, LoyaltyService $loyalty)
    {
        $card = $this->membership($serial);

        return $this->operation($loyalty->renew($card, $this->ctx($request)));
    }

    public function restoreUses(Request $request, string $serial, LoyaltyService $loyalty)
    {
        return $this->operation($loyalty->restoreUses($this->membership($serial), $this->ctx($request)));
    }

    private function unitCard(string $serial, string $unit): LoyaltyCard
    {
        $card = $this->card($serial);
        if (! in_array($card->program->type, self::UNITS[$unit], true)) {
            throw new LoyaltyException(__('Operation not available for :type.', ['type' => mb_strtolower($card->engine()->label())]), 'operation_not_supported');
        }

        return $card;
    }

    private function membership(string $serial): LoyaltyCard
    {
        $card = $this->card($serial);
        if ($card->program->type !== 'membership') {
            throw new LoyaltyException(__('Operation only available for memberships.'), 'operation_not_supported');
        }

        return $card;
    }
}
