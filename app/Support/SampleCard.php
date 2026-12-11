<?php

namespace App\Support;

use App\Models\Customer;
use App\Models\LoyaltyCard;
use App\Models\LoyaltyProgram;

/** Tarjeta en memoria (no se guarda) con datos de ejemplo para la vista previa del diseñador. */
class SampleCard
{
    public static function for(LoyaltyProgram $program): LoyaltyCard
    {
        $customer = new Customer(['name' => __('Sample Customer')]);
        $card = new LoyaltyCard(['serial' => __('PREVIEW'), 'status' => 'active']);
        $card->balance = match ($program->type) {
            'stamps' => min(7, (int) $program->cfg('stamps_target') - 1),
            'points' => 40,
            'cashback', 'gift_card' => 125000,
            'membership' => 8,
            'visits' => 6,
            'coupon' => 1,
            default => 0,
        };
        $card->expires_at = in_array($program->type, ['coupon', 'gift_card', 'visits', 'membership'], true) ? now()->addDays(30) : null;
        $card->setRelation('program', $program)->setRelation('customer', $customer)->setRelation('tier', $program->relationLoaded('tiers') ? $program->tiers->first() : null);

        return $card;
    }
}
