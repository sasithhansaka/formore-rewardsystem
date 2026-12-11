<?php

namespace App\Loyalty\Types;

use App\Loyalty\EarnResult;
use App\Loyalty\OperationContext;
use App\Models\LoyaltyCard;

class PointsType extends ProgramType
{
    public function key(): string
    {
        return 'points';
    }

    public function label(): string
    {
        return __('Points card');
    }

    public function description(): string
    {
        return __('Points based on spending, redeemable for rewards from a catalog.');
    }

    public function unit(): string
    {
        return 'points';
    }

    public function fields(): array
    {
        return [
            'points_per_unit' => ['label' => __('Points awarded'), 'type' => 'int', 'default' => 10, 'min' => 1],
            'unit_amount' => ['label' => __('For every (purchase amount)'), 'type' => 'money', 'default' => 10000, 'help' => __('E.g. 10 points for every L 100.')],
            'rounding' => ['label' => __('Rounding'), 'type' => 'select', 'default' => 'floor', 'options' => ['floor' => __('Round down'), 'round' => __('Round to nearest'), 'ceil' => __('Round up')]],
            'min_purchase' => ['label' => __('Minimum purchase'), 'type' => 'money', 'default' => 0],
            'max_points_per_purchase' => ['label' => __('Maximum points per purchase (0 = no limit)'), 'type' => 'int', 'default' => 0],
            'expiration_days' => ['label' => __('Points expire after days without activity (0 = never)'), 'type' => 'int', 'default' => 365, 'max' => 3650],
        ];
    }

    public function operations(): array
    {
        return ['purchase', 'redeem'];
    }

    public function usesRewards(): bool
    {
        return true;
    }

    public function usesTiers(): bool
    {
        return true;
    }

    public function earnForPurchase(LoyaltyCard $card, int $amount, OperationContext $ctx): EarnResult
    {
        $p = $card->program;
        if ($amount < $p->cfg('min_purchase') || $p->cfg('unit_amount') <= 0) {
            return new EarnResult(0, 0, ['type' => 'points', 'reason' => 'below_min_purchase']);
        }

        $raw = $amount / $p->cfg('unit_amount') * $p->cfg('points_per_unit');
        $multiplier = $card->tier?->points_multiplier ?? 1.0;
        $base = (int) match ($p->cfg('rounding')) {
            'round' => round($raw * $multiplier),
            'ceil' => ceil($raw * $multiplier),
            default => floor($raw * $multiplier),
        };
        [$units, $rules] = $this->applyRules($card, $base, $amount, $ctx);
        $cap = (int) $p->cfg('max_points_per_purchase');
        if ($cap > 0) {
            $units = min($units, $cap);
        }

        return new EarnResult($units, 0, [
            'type' => 'points', 'formula' => "{$p->cfg('points_per_unit')} pts / {$p->cfg('unit_amount')}",
            'tier_multiplier' => $multiplier, 'base' => $base, 'rules' => $rules, 'cap' => $cap ?: null,
        ]);
    }

    public function walletFields(LoyaltyCard $card): array
    {
        $next = $card->program->rewards->where('is_active', true)->firstWhere('cost', '>', $card->balance);

        return [
            'primary' => [$this->field('points', __('Points'), number_format($card->balance))],
            'secondary' => array_values(array_filter([
                $next ? $this->field('next', __('Next reward'), $next->name) : null,
                $next ? $this->field('missing', __('You need'), __(':count pts', ['count' => number_format($next->cost - $card->balance)])) : null,
            ])),
            'auxiliary' => array_values(array_filter([$card->tier ? $this->field('tier', __('Tier'), $card->tier->name) : null])),
        ];
    }
}
