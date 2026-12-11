<?php

namespace App\Http\Controllers\Api\V1;

use App\Billing\PlanLimits;
use App\Loyalty\LoyaltyException;
use App\Models\Branch;
use App\Models\LoyaltyProgram;
use App\Models\ProgramTier;
use App\Models\Reward;
use App\Models\RewardRedemption;
use App\Wallet\WalletSyncService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Programas (plantillas de tarjeta): datos, estado, niveles, recompensas y enlaces de inscripción. */
class ProgramController extends ApiController
{
    public function show(LoyaltyProgram $program)
    {
        return response()->json(['data' => self::present($program->load('tenant', 'tiers', 'rewards')->loadCount('cards'))]);
    }

    /** Datos generales y estado. Activar o pausar un archivado respeta el límite del plan (cuenta activos y pausados). */
    public function update(Request $request, LoyaltyProgram $program, PlanLimits $limits, WalletSyncService $wallet)
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:80'],
            'description' => ['sometimes', 'nullable', 'string', 'max:500'],
            'terms' => ['sometimes', 'nullable', 'string', 'max:3000'],
            'enrollment_open' => ['sometimes', 'boolean'],
            'status' => ['sometimes', Rule::in(['active', 'paused', 'archived'])],
        ]);
        if (in_array($data['status'] ?? null, ['active', 'paused'], true) && ! in_array($program->status, ['active', 'paused'], true)) {
            $limits->assertCanAdd(tenant(), 'programs');
        }
        $program->fill($data);
        if ($program->status === 'active' && ! $program->published_at) {
            $program->forceFill(['published_at' => now()]);
        }
        $program->save();
        audit('program.updated', $program, ['changes' => array_keys($program->getChanges())]);
        if ($program->isActive()) {
            $wallet->programChanged($program);
        }

        return $this->show($program);
    }

    public function enrollmentLinks(Request $request, LoyaltyProgram $program)
    {
        $src = $request->validate(['src' => ['nullable', 'string', 'max:40', 'regex:/^[A-Za-z0-9_.-]+$/']])['src'] ?? null;
        $program->loadMissing('tenant');

        return response()->json(['data' => [
            'enrollment_open' => $program->enrollment_open && $program->isActive(),
            'general' => $program->enrollmentUrl(array_filter(['src' => $src])),
            'branches' => Branch::where('is_active', true)->orderBy('name')->get()->map(fn (Branch $b) => [
                'branch_id' => $b->id, 'code' => $b->code, 'name' => $b->name,
                'url' => $program->enrollmentUrl(array_filter(['b' => $b->code, 'src' => $src])),
            ]),
        ]]);
    }

    // --- Niveles ---------------------------------------------------------------------------------------------

    public function tiers(LoyaltyProgram $program)
    {
        $this->assertUses($program, 'tiers');

        return response()->json(['data' => $program->tiers->map(fn ($t) => self::tier($t))]);
    }

    public function storeTier(Request $request, LoyaltyProgram $program)
    {
        $this->assertUses($program, 'tiers');
        $tier = $program->tiers()->create($this->tierData($request, $program) + ['discount_percent' => 0, 'points_multiplier' => 1]);
        audit('tier.created', $tier);

        return response()->json(['data' => self::tier($tier->refresh())], 201);
    }

    public function updateTier(Request $request, LoyaltyProgram $program, ProgramTier $tier)
    {
        $tier->update($this->tierData($request, $program, $tier));
        audit('tier.updated', $tier, ['changes' => array_keys($tier->getChanges())]);

        return response()->json(['data' => self::tier($tier)]);
    }

    public function destroyTier(LoyaltyProgram $program, ProgramTier $tier)
    {
        if ($program->cards()->where('program_tier_id', $tier->id)->exists()) {
            throw new LoyaltyException(__('A tier with assigned customers cannot be deleted.'), 'tier_in_use', 409);
        }
        audit('tier.deleted', $tier, ['name' => $tier->name]);
        $tier->delete();

        return response()->json(['data' => ['id' => $tier->id, 'deleted' => true]]);
    }

    // --- Recompensas -----------------------------------------------------------------------------------------

    public function rewards(LoyaltyProgram $program)
    {
        $this->assertUses($program, 'rewards');

        return response()->json(['data' => $program->rewards->map(fn ($r) => self::reward($r))]);
    }

    public function storeReward(Request $request, LoyaltyProgram $program)
    {
        $this->assertUses($program, 'rewards');
        $reward = $program->rewards()->create($this->rewardData($request, $program) + ['estimated_cost' => 0]);
        audit('reward.created', $reward);

        return response()->json(['data' => self::reward($reward->refresh())], 201);
    }

    public function updateReward(Request $request, LoyaltyProgram $program, Reward $reward)
    {
        $reward->update($this->rewardData($request, $program, $reward));
        audit('reward.updated', $reward, ['changes' => array_keys($reward->getChanges())]);

        return response()->json(['data' => self::reward($reward)]);
    }

    /** Solo se elimina si nunca se canjeó; si no, se desactiva con PATCH is_active=false (el historial se conserva). */
    public function destroyReward(LoyaltyProgram $program, Reward $reward)
    {
        if (RewardRedemption::where('reward_id', $reward->id)->exists()) {
            throw new LoyaltyException(__('The reward already has redemptions: deactivate it with is_active=false.'), 'reward_in_use', 409);
        }
        audit('reward.deleted', $reward, ['name' => $reward->name]);
        $reward->delete();

        return response()->json(['data' => ['id' => $reward->id, 'deleted' => true]]);
    }

    // ---------------------------------------------------------------------------------------------------------

    public static function present(LoyaltyProgram $p): array
    {
        return [
            'id' => $p->id, 'name' => $p->name, 'slug' => $p->slug, 'type' => $p->type, 'type_label' => $p->typeLabel(),
            'unit' => $p->engine()->unit(), 'status' => $p->status, 'description' => $p->description, 'terms' => $p->terms,
            'config' => $p->config, 'welcome_bonus' => $p->welcome_bonus, 'birthday_bonus' => $p->birthday_bonus,
            'enrollment_open' => $p->enrollment_open, 'enrollment_url' => $p->enrollmentUrl(),
            'design' => collect(['background_color', 'foreground_color', 'label_color', 'logo_text', 'header_message'])
                ->mapWithKeys(fn ($k) => [$k => $p->designValue($k)]),
            'cards_count' => $p->cards_count,
            'tiers' => $p->tiers->map(fn ($t) => self::tier($t)),
            'rewards' => $p->rewards->map(fn ($r) => self::reward($r)),
            'published_at' => $p->published_at?->toIso8601String(),
            'created_at' => $p->created_at?->toIso8601String(),
        ];
    }

    public static function tier(ProgramTier $t): array
    {
        return [
            'id' => $t->id, 'name' => $t->name, 'threshold' => (int) $t->threshold, 'discount_percent' => (float) $t->discount_percent,
            'points_multiplier' => (float) $t->points_multiplier, 'included_uses' => $t->included_uses, 'benefits' => $t->benefits, 'color' => $t->color,
        ];
    }

    public static function reward(Reward $r): array
    {
        return [
            'id' => $r->id, 'name' => $r->name, 'description' => $r->description, 'cost' => (int) $r->cost, 'min_tier_id' => $r->min_tier_id,
            'stock' => $r->stock, 'max_per_customer' => $r->max_per_customer, 'estimated_cost' => (int) $r->estimated_cost, 'is_active' => (bool) $r->is_active,
        ];
    }

    private function assertUses(LoyaltyProgram $program, string $what): void
    {
        $uses = $what === 'tiers' ? $program->engine()->usesTiers() : $program->engine()->usesRewards();
        if (! $uses) {
            throw new LoyaltyException($what === 'tiers' ? __('This program type does not use tiers.') : __('This program type does not use rewards.'), 'operation_not_supported');
        }
    }

    private function tierData(Request $request, LoyaltyProgram $program, ?ProgramTier $tier = null): array
    {
        $required = $tier ? 'sometimes' : 'required';

        return $request->validate([
            'name' => [$required, 'string', 'max:60'],
            'threshold' => [$required, 'integer', 'min:0', 'max:10000000000',
                Rule::unique('program_tiers')->where('loyalty_program_id', $program->id)->ignore($tier?->id)],
            'discount_percent' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'points_multiplier' => ['sometimes', 'numeric', 'min:1', 'max:10'],
            'included_uses' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:1000'],
            'benefits' => ['sometimes', 'nullable', 'string', 'max:500'],
            'color' => ['sometimes', 'nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ], ['threshold.unique' => __('A tier with that accumulated spend already exists.')]);
    }

    private function rewardData(Request $request, LoyaltyProgram $program, ?Reward $reward = null): array
    {
        $required = $reward ? 'sometimes' : 'required';

        return $request->validate([
            'name' => [$required, 'string', 'max:80'],
            'description' => ['sometimes', 'nullable', 'string', 'max:300'],
            'cost' => [$required, 'integer', 'min:1', 'max:10000000'],
            'min_tier_id' => ['sometimes', 'nullable', Rule::exists('program_tiers', 'id')->where('loyalty_program_id', $program->id)],
            'stock' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'max_per_customer' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'estimated_cost' => ['sometimes', 'integer', 'min:0', 'max:100000000'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
    }
}
