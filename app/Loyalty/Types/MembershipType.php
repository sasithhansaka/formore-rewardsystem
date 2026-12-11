<?php

namespace App\Loyalty\Types;

use App\Models\LoyaltyCard;

/**
 * Membresía VIP con niveles (Bronce, Plata, Oro, Platino...). Cada nivel define descuento y usos incluidos
 * por periodo (clases, servicios). El saldo son los usos disponibles; "renovar" acredita los del nivel.
 */
class MembershipType extends ProgramType
{
    public function key(): string
    {
        return 'membership';
    }

    public function label(): string
    {
        return __('VIP membership');
    }

    public function description(): string
    {
        return __('Tiers with benefits, a discount and uses included per period.');
    }

    public function unit(): string
    {
        return 'uses';
    }

    public function fields(): array
    {
        return [
            'period_days' => ['label' => __('Period length (days)'), 'type' => 'int', 'default' => 30, 'min' => 1, 'max' => 366],
            'default_uses' => ['label' => __('Uses included without a tier'), 'type' => 'int', 'default' => 4],
            'uses_label' => ['label' => __('Name of the uses'), 'type' => 'text', 'default' => __('Classes'), 'required' => true],
            'uses_on_enroll' => ['label' => __('Credit the uses on sign-up (uncheck if you charge for the membership: it will start when you tap “Renew”)'), 'type' => 'bool', 'default' => true],
            'auto_tier_by_spend' => ['label' => __('Move up a tier automatically based on total spend'), 'type' => 'bool', 'default' => true],
        ];
    }

    public function operations(): array
    {
        return ['purchase', 'debit', 'renew'];
    }

    public function usesTiers(): bool
    {
        return true;
    }

    public function includedUses(LoyaltyCard $card): int
    {
        return $card->tier?->included_uses ?? (int) $card->program->cfg('default_uses');
    }

    public function discountFor(LoyaltyCard $card, int $amount): int
    {
        return (int) floor($amount * ($card->tier?->discount_percent ?? 0) / 100);
    }

    public function walletFields(LoyaltyCard $card): array
    {
        return [
            'primary' => [$this->field('member', __('Member'), $card->customer->maskedName())],
            'secondary' => [
                $this->field('tier', __('Tier'), $card->tier?->name ?? __('Member')),
                $this->field('uses', $card->program->cfg('uses_label'), $card->balance),
            ],
            'auxiliary' => [$this->field('expires', __('Active until'), $card->expires_at?->format('d/m/Y') ?? '—')],
        ];
    }
}
