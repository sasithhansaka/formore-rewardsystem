<?php

namespace App\Loyalty\Types;

use App\Models\LoyaltyCard;
use App\Models\LoyaltyProgram;

/** Oferta de un solo uso en el Wallet. Al usarla la tarjeta queda en estado "usada". */
class CouponType extends ProgramType
{
    public function key(): string
    {
        return 'coupon';
    }

    public function label(): string
    {
        return __('Coupon');
    }

    public function description(): string
    {
        return __('A single-use offer, ideal for attracting new customers.');
    }

    public function unit(): string
    {
        return 'uses';
    }

    public function fields(): array
    {
        return [
            'offer_title' => ['label' => __('Offer'), 'type' => 'text', 'default' => __('20% off your next purchase'), 'required' => true],
            'discount_type' => ['label' => __('Benefit type'), 'type' => 'select', 'default' => 'percent', 'options' => ['percent' => __('Percentage'), 'fixed' => __('Fixed amount'), 'product' => __('Free product')]],
            'discount_percent' => ['label' => __('Percentage (if applicable)'), 'type' => 'percent', 'default' => 20],
            'discount_amount' => ['label' => __('Fixed amount (if applicable)'), 'type' => 'money', 'default' => 0],
            'min_purchase' => ['label' => __('Minimum purchase'), 'type' => 'money', 'default' => 0],
            'valid_days' => ['label' => __('Valid for days after it is claimed'), 'type' => 'int', 'default' => 30, 'min' => 1, 'max' => 365],
        ];
    }

    public function operations(): array
    {
        return ['use_coupon'];
    }

    public function initialUnits(LoyaltyProgram $program): int
    {
        return 1;
    }

    public function discountFor(LoyaltyCard $card, int $amount): int
    {
        $p = $card->program;
        if ($amount < $p->cfg('min_purchase')) {
            return 0;
        }

        return match ($p->cfg('discount_type')) {
            'percent' => (int) floor($amount * $p->cfg('discount_percent') / 100),
            'fixed' => min($amount, (int) $p->cfg('discount_amount')),
            default => 0,
        };
    }

    public function walletFields(LoyaltyCard $card): array
    {
        return [
            'primary' => [$this->field('offer', __('Offer'), $card->program->cfg('offer_title'))],
            'secondary' => [
                $this->field('expires', __('Expires'), $card->expires_at?->format('d/m/Y') ?? '—'),
                $this->field('status', __('Status'), $card->balance > 0 && $card->isUsable() ? __('Available') : $card->statusLabel()),
            ],
            'auxiliary' => [$this->field('customer', __('Customer'), $card->customer->maskedName())],
        ];
    }
}
