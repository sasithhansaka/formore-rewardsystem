<?php

namespace App\Loyalty\Types;

use App\Loyalty\EarnResult;
use App\Loyalty\OperationContext;
use App\Models\LoyaltyCard;

/**
 * Cashback promocional: saldo de descuento para compras futuras en el mismo comercio.
 * No es dinero real: no se retira, no se transfiere y no existe ninguna operación de pago al cliente.
 */
class CashbackType extends ProgramType
{
    public function key(): string
    {
        return 'cashback';
    }

    public function label(): string
    {
        return __('Cashback');
    }

    public function description(): string
    {
        return __('Returns a percentage of each purchase as promotional balance for the next visit. Not withdrawable or transferable.');
    }

    public function unit(): string
    {
        return 'money';
    }

    public function fields(): array
    {
        return [
            'percent' => ['label' => __('Cashback percentage'), 'type' => 'percent', 'default' => 5],
            'min_purchase' => ['label' => __('Minimum purchase'), 'type' => 'money', 'default' => 0],
            'max_per_purchase' => ['label' => __('Maximum per purchase (0 = no limit)'), 'type' => 'money', 'default' => 0],
            'max_redeem_percent' => ['label' => __('Maximum percentage of a purchase payable with balance'), 'type' => 'percent', 'default' => 50],
            'expiration_days' => ['label' => __('Balance expires after days without activity (0 = never)'), 'type' => 'int', 'default' => 180, 'max' => 3650],
        ];
    }

    public function operations(): array
    {
        return ['purchase', 'debit'];
    }

    public function usesTiers(): bool
    {
        return true;
    }

    public function earnForPurchase(LoyaltyCard $card, int $amount, OperationContext $ctx): EarnResult
    {
        $p = $card->program;
        if ($amount < $p->cfg('min_purchase')) {
            return new EarnResult(0, 0, ['type' => 'cashback', 'reason' => 'below_min_purchase']);
        }
        // El nivel VIP multiplica la devolución (mismo «Multiplicador» que en puntos).
        $multiplier = $card->tier?->points_multiplier ?? 1.0;
        $base = (int) floor($amount * $p->cfg('percent') / 100 * $multiplier);
        [$units, $rules] = $this->applyRules($card, $base, $amount, $ctx);
        $cap = (int) $p->cfg('max_per_purchase');
        if ($cap > 0) {
            $units = min($units, $cap);
        }

        return new EarnResult($units, 0, ['type' => 'cashback', 'percent' => $p->cfg('percent'), 'tier_multiplier' => $multiplier, 'base' => $base, 'rules' => $rules, 'cap' => $cap ?: null]);
    }

    /** Máximo de saldo aplicable a una compra. */
    public function maxRedeemable(LoyaltyCard $card, int $purchaseAmount): int
    {
        return min($card->balance, (int) floor($purchaseAmount * $card->program->cfg('max_redeem_percent') / 100));
    }

    public function walletFields(LoyaltyCard $card): array
    {
        $currency = $card->program->tenant->currency;

        return [
            'primary' => [$this->field('balance', __('Balance'), money($card->balance, $currency))],
            'secondary' => [$this->field('percent', __('Cashback rate'), rtrim(rtrim(number_format($card->program->cfg('percent'), 2), '0'), '.').' %')],
            'auxiliary' => array_values(array_filter([
                $card->tier ? $this->field('tier', __('Tier'), $card->tier->name) : null,
                $this->field('note', __('Balance'), __('Promotional, not withdrawable')),
            ])),
        ];
    }
}
