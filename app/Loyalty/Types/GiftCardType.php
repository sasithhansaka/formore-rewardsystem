<?php

namespace App\Loyalty\Types;

use App\Models\LoyaltyCard;

/** Saldo de regalo prepagado. Distinto del cashback: lo carga el comercio cuando se paga la tarjeta. */
class GiftCardType extends ProgramType
{
    public function key(): string
    {
        return 'gift_card';
    }

    public function label(): string
    {
        return __('Gift card');
    }

    public function description(): string
    {
        return __('A gift balance to spend at the business, with optional top-ups.');
    }

    public function unit(): string
    {
        return 'money';
    }

    public function fields(): array
    {
        return [
            'allow_reload' => ['label' => __('Allow top-ups'), 'type' => 'bool', 'default' => true],
            'max_balance' => ['label' => __('Maximum balance'), 'type' => 'money', 'default' => 1000000],
            'valid_days' => ['label' => __('Valid for days after issue (0 = no expiration)'), 'type' => 'int', 'default' => 365, 'max' => 3650],
        ];
    }

    public function operations(): array
    {
        return ['credit', 'debit'];
    }

    public function walletFields(LoyaltyCard $card): array
    {
        return [
            'primary' => [$this->field('balance', __('Balance'), money($card->balance, $card->program->tenant->currency))],
            'secondary' => [$this->field('name', __('Name'), $card->customer->maskedName())],
            'auxiliary' => [$this->field('expires', __('Expires'), $card->expires_at?->format('d/m/Y') ?? __('No expiration'))],
        ];
    }
}
