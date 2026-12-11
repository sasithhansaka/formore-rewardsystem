<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\LoyaltyProgram;
use App\Models\LoyaltyRule;
use App\Models\ProgramTier;
use App\Models\Reward;
use App\Models\RewardRedemption;
use App\Referrals\ReferralService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Recompensas, niveles, reglas adicionales y referidos de un programa. */
class ProgramItemsController extends Controller
{
    public function storeReward(Request $request, LoyaltyProgram $program)
    {
        abort_unless($program->engine()->usesRewards(), 404);
        $reward = $program->rewards()->create($this->rewardData($request, $program));
        audit('reward.created', $reward);

        return back()->with('success', __('Reward added.'));
    }

    public function updateReward(Request $request, LoyaltyProgram $program, Reward $reward)
    {
        abort_unless($reward->loyalty_program_id === $program->id, 404);
        $reward->update($this->rewardData($request, $program));
        audit('reward.updated', $reward, ['changes' => array_keys($reward->getChanges())]);

        return back()->with('success', __('Reward updated.'));
    }

    /** Solo se borra si nunca se canjeó: con canjes se desactiva y el historial se conserva (igual que la API). */
    public function destroyReward(LoyaltyProgram $program, Reward $reward)
    {
        abort_unless($reward->loyalty_program_id === $program->id, 404);
        if (RewardRedemption::where('reward_id', $reward->id)->exists()) {
            $reward->update(['is_active' => false]);
            audit('reward.updated', $reward, ['changes' => array_keys($reward->getChanges())]);

            return back()->with('warning', __('“:name” already has redemptions, so it cannot be deleted: we deactivated it to keep the history.', ['name' => $reward->name]));
        }
        audit('reward.deleted', $reward, ['name' => $reward->name]);
        $reward->delete();

        return back()->with('success', __('Reward deleted.'));
    }

    public function storeTier(Request $request, LoyaltyProgram $program)
    {
        abort_unless($program->engine()->usesTiers(), 404);
        $tier = $program->tiers()->create($this->tierData($request, $program));
        audit('tier.created', $tier);

        return back()->with('success', __('Tier added. Customers move up a tier with their next purchase.'));
    }

    public function updateTier(Request $request, LoyaltyProgram $program, ProgramTier $tier)
    {
        abort_unless($tier->loyalty_program_id === $program->id, 404);
        $tier->update($this->tierData($request, $program, $tier));
        audit('tier.updated', $tier, ['changes' => array_keys($tier->getChanges())]);

        return back()->with('success', __('Tier updated. Each customer is reassigned with their next purchase.'));
    }

    public function destroyTier(LoyaltyProgram $program, ProgramTier $tier)
    {
        abort_unless($tier->loyalty_program_id === $program->id, 404);
        if ($program->cards()->where('program_tier_id', $tier->id)->exists()) {
            return back()->with('error', __('A tier with assigned customers cannot be deleted.'));
        }
        audit('tier.deleted', $tier, ['name' => $tier->name]);
        $tier->delete();

        return back()->with('success', __('Tier deleted.'));
    }

    public function storeRule(Request $request, LoyaltyProgram $program)
    {
        abort_unless(in_array($program->type, ['stamps', 'points', 'cashback'], true), 404);
        $rule = $program->rules()->create($this->ruleData($request));
        audit('rule.created', $rule);

        return back()->with('success', __('Rule added.'));
    }

    /** Reemplaza nombre, valor y condiciones; las operaciones anteriores conservan la regla con que se calcularon. */
    public function updateRule(Request $request, LoyaltyProgram $program, LoyaltyRule $rule)
    {
        abort_unless($rule->loyalty_program_id === $program->id, 404);
        $rule->update($this->ruleData($request, $rule));
        audit('rule.updated', $rule, ['changes' => array_keys($rule->getChanges())]);

        return back()->with('success', __('Rule updated.'));
    }

    public function destroyRule(LoyaltyProgram $program, LoyaltyRule $rule)
    {
        abort_unless($rule->loyalty_program_id === $program->id, 404);
        audit('rule.deleted', $rule, ['name' => $rule->name]);
        $rule->delete();

        return back()->with('success', __('Rule deleted.'));
    }

    public function toggleRule(LoyaltyProgram $program, LoyaltyRule $rule)
    {
        abort_unless($rule->loyalty_program_id === $program->id, 404);
        $rule->update(['is_active' => ! $rule->is_active]);
        audit('rule.toggled', $rule, ['is_active' => $rule->is_active]);

        return back()->with('success', $rule->is_active ? __('Rule enabled.') : __('Rule disabled.'));
    }

    public function updateReferral(Request $request, LoyaltyProgram $program)
    {
        $data = $request->validate([
            'enabled' => ['boolean'],
            'referrer_reward' => ['required', 'integer', 'min:0', 'max:100000'],
            'referred_reward' => ['required', 'integer', 'min:0', 'max:100000'],
            'max_per_referrer' => ['required', 'integer', 'min:1', 'max:1000'],
            'min_purchase' => ['required', 'numeric', 'min:0'],
        ]);
        if (($data['enabled'] ?? false) && ! tenant()->hasFeature('referrals')) {
            return back()->with('error', __('Your plan does not include the referral program.'));
        }
        $data['min_purchase'] = (int) round($data['min_purchase'] * 100);
        $data['enabled'] = (bool) ($data['enabled'] ?? false);
        $program->forceFill(['config' => array_merge($program->config ?? [], ['referral' => $data + ReferralService::DEFAULTS])])->save();
        audit('program.referral_updated', $program, $data);

        return back()->with('success', __('Referral program updated.'));
    }

    private function rewardData(Request $request, LoyaltyProgram $program): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:300'],
            'cost' => ['required', 'integer', 'min:1', 'max:10000000'],
            'min_tier_id' => ['nullable', Rule::exists('program_tiers', 'id')->where('loyalty_program_id', $program->id)],
            'stock' => ['nullable', 'integer', 'min:0'],
            'max_per_customer' => ['nullable', 'integer', 'min:1'],
            'estimated_cost' => ['nullable', 'numeric', 'min:0'],
            'is_active' => ['boolean'],
        ], [], ['cost' => __('cost'), 'estimated_cost' => __('estimated cost')]);
        $data['estimated_cost'] = (int) round(($data['estimated_cost'] ?? 0) * 100);

        return $data;
    }

    /** Gasto «desde» en moneda (se guarda en centavos); dos niveles no pueden empezar en el mismo monto. */
    private function tierData(Request $request, LoyaltyProgram $program, ?ProgramTier $tier = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'threshold' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'points_multiplier' => ['nullable', 'numeric', 'min:1', 'max:10'],
            'included_uses' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'benefits' => ['nullable', 'string', 'max:500'],
            'color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ], [], ['threshold' => __('accumulated spend')]);
        $threshold = (int) round($data['threshold'] * 100);
        if ($program->tiers()->where('threshold', $threshold)->when($tier, fn ($q) => $q->whereKeyNot($tier->id))->exists()) {
            throw ValidationException::withMessages(['threshold' => __('A tier with that accumulated spend already exists.')]);
        }

        return ['threshold' => $threshold, 'discount_percent' => $data['discount_percent'] ?? 0, 'points_multiplier' => $data['points_multiplier'] ?? 1]
            + collect($data)->only(['name', 'included_uses', 'benefits', 'color'])->all();
    }

    private function ruleData(Request $request, ?LoyaltyRule $rule = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'kind' => ['required', Rule::in(array_keys(LoyaltyRule::KINDS))],
            'value' => ['required', 'numeric', 'min:0.1', 'max:1000'],
            'branch_ids' => ['nullable', 'array'], 'branch_ids.*' => ['integer'],
            'weekdays' => ['nullable', 'array'], 'weekdays.*' => ['integer', 'between:1,7'],
            'starts_at' => ['nullable', 'date'], 'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'min_amount' => ['nullable', 'numeric', 'min:0'],
            // Horas felices en hora local de la empresa; si "hasta" es menor que "desde", cruza medianoche.
            'time_from' => ['nullable', 'required_with:time_to', 'date_format:H:i'],
            'time_to' => ['nullable', 'required_with:time_from', 'date_format:H:i', 'different:time_from'],
            'priority' => ['nullable', 'integer', 'min:0', 'max:100'],
        ], [], ['time_from' => __('start time'), 'time_to' => __('end time')]);

        return [
            'name' => $data['name'], 'kind' => $data['kind'], 'value' => $data['value'], 'priority' => $data['priority'] ?? $rule?->priority ?? 0,
            'conditions' => array_filter([
                'branch_ids' => $data['branch_ids'] ?? null, 'weekdays' => $data['weekdays'] ?? null,
                'starts_at' => $data['starts_at'] ?? null, 'ends_at' => $data['ends_at'] ?? null,
                'min_amount' => isset($data['min_amount']) ? (int) round($data['min_amount'] * 100) : null,
                'time_from' => $data['time_from'] ?? null, 'time_to' => $data['time_to'] ?? null,
            ]),
        ];
    }
}
