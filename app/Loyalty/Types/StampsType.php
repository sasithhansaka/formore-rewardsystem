<?php

namespace App\Loyalty\Types;

use App\Loyalty\EarnResult;
use App\Loyalty\OperationContext;
use App\Models\LoyaltyCard;

class StampsType extends ProgramType
{
    public function key(): string
    {
        return 'stamps';
    }

    public function label(): string
    {
        return __('Stamp card');
    }

    public function description(): string
    {
        return __('One stamp per purchase or visit. When the card is full, the customer redeems their reward.');
    }

    public function unit(): string
    {
        return 'stamps';
    }

    public function fields(): array
    {
        return [
            'stamps_target' => ['label' => __('Stamps to complete the card'), 'type' => 'int', 'default' => 10, 'min' => 2, 'max' => 30],
            'reward_name' => ['label' => __('Reward when complete'), 'type' => 'text', 'default' => __('Free product'), 'required' => true],
            'stamps_per_purchase' => ['label' => __('Stamps per purchase'), 'type' => 'int', 'default' => 1, 'min' => 1, 'max' => 10],
            'amount_per_stamp' => ['label' => __('Or: one stamp for every (0 = not used)'), 'type' => 'money', 'default' => 0, 'help' => __('E.g. 1 stamp for every L 100. If 0, "stamps per purchase" is used.')],
            'min_purchase' => ['label' => __('Minimum purchase to stamp'), 'type' => 'money', 'default' => 0],
            'max_stamps_per_purchase' => ['label' => __('Maximum stamps per purchase'), 'type' => 'int', 'default' => 5, 'min' => 1, 'max' => 30],
            'expiration_days' => ['label' => __('Stamps expire after days without activity (0 = never)'), 'type' => 'int', 'default' => 0, 'max' => 3650],
        ];
    }

    public function operations(): array
    {
        return ['purchase', 'add_units', 'redeem'];
    }

    public function usesRewards(): bool
    {
        return true;
    }

    public function earnForPurchase(LoyaltyCard $card, int $amount, OperationContext $ctx): EarnResult
    {
        $p = $card->program;
        if ($amount < $p->cfg('min_purchase')) {
            return new EarnResult(0, 0, ['type' => 'stamps', 'reason' => 'below_min_purchase', 'min_purchase' => $p->cfg('min_purchase')]);
        }

        $perAmount = (int) $p->cfg('amount_per_stamp');
        $base = $perAmount > 0 ? intdiv($amount, $perAmount) : (int) $p->cfg('stamps_per_purchase');
        [$units, $rules] = $this->applyRules($card, $base, $amount, $ctx);
        $units = min($units, (int) $p->cfg('max_stamps_per_purchase'));

        return new EarnResult($units, 0, ['type' => 'stamps', 'base' => $base, 'amount_per_stamp' => $perAmount, 'rules' => $rules, 'cap' => $p->cfg('max_stamps_per_purchase')]);
    }

    public function walletFields(LoyaltyCard $card): array
    {
        $target = (int) $card->program->cfg('stamps_target');
        $rewards = intdiv(max(0, $card->balance), $target);
        $current = $card->balance - $rewards * $target;

        return [
            'primary' => [$this->field('stamps', __('Stamps'), "{$current} / {$target}")],
            'secondary' => [
                $this->field('rewards', __('Rewards'), $rewards),
                $this->field('missing', __('Until your reward'), $target - $current),
            ],
            'auxiliary' => [$this->field('reward', __('Reward'), $card->program->cfg('reward_name'))],
            'progress' => ['current' => $current, 'target' => $target],
        ];
    }
}
