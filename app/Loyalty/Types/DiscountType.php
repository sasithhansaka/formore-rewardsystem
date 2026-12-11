<?php

namespace App\Loyalty\Types;

use App\Loyalty\EarnResult;
use App\Loyalty\OperationContext;
use App\Models\LoyaltyCard;

/** Descuento permanente que sube de nivel según el gasto acumulado (niveles en program_tiers). */
class DiscountType extends ProgramType
{
    public function key(): string
    {
        return 'discount';
    }

    public function label(): string
    {
        return __('Discount card');
    }

    public function description(): string
    {
        return __('A percentage off every purchase that moves up a tier as the customer spends.');
    }

    public function unit(): string
    {
        return 'none';
    }

    public function fields(): array
    {
        return [
            'base_percent' => ['label' => __('Base discount'), 'type' => 'percent', 'default' => 5],
            'min_purchase' => ['label' => __('Minimum purchase to apply the discount'), 'type' => 'money', 'default' => 0],
            'max_discount' => ['label' => __('Maximum discount per purchase (0 = no limit)'), 'type' => 'money', 'default' => 0],
        ];
    }

    public function usesTiers(): bool
    {
        return true;
    }

    public function percentFor(LoyaltyCard $card): float
    {
        return $card->tier?->discount_percent ?: (float) $card->program->cfg('base_percent');
    }

    public function discountFor(LoyaltyCard $card, int $amount): int
    {
        if ($amount < $card->program->cfg('min_purchase')) {
            return 0;
        }
        $discount = (int) floor($amount * $this->percentFor($card) / 100);
        $cap = (int) $card->program->cfg('max_discount');

        return $cap > 0 ? min($discount, $cap) : $discount;
    }

    public function earnForPurchase(LoyaltyCard $card, int $amount, OperationContext $ctx): EarnResult
    {
        return new EarnResult(0, $this->discountFor($card, $amount), [
            'type' => 'discount', 'percent' => $this->percentFor($card), 'tier' => $card->tier?->name,
        ]);
    }

    public function walletFields(LoyaltyCard $card): array
    {
        return [
            'primary' => [$this->field('discount', __('Discount'), rtrim(rtrim(number_format($this->percentFor($card), 2), '0'), '.').' %')],
            'secondary' => [$this->field('tier', __('Tier'), $card->tier?->name ?? __('Customer'))],
            'auxiliary' => [$this->field('customer', __('Customer'), $card->customer->maskedName())],
        ];
    }
}
