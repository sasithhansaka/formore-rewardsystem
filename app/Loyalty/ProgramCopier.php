<?php

namespace App\Loyalty;

use App\Models\AutomationRule;
use App\Models\LoyaltyProgram;
use App\Models\Tenant;
use App\Tenancy\TenantContext;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Copia un programa como borrador: configuración, diseño (con sus propias imágenes), recompensas, niveles, reglas
 * adicionales y las automatizaciones ligadas a él. Lo usan «Duplicar» (misma empresa) y las plantillas de agencia
 * (subcuentas). El límite de programas del plan lo revisa quien llama.
 */
class ProgramCopier
{
    public function __construct(private TenantContext $context) {}

    public function copy(LoyaltyProgram $template, Tenant $target, ?string $name = null): LoyaltyProgram
    {
        $template->loadMissing(['rewards', 'tiers', 'rules']);
        // Avisos de Wallet del programa (paso «mensajes» del creador): automatizaciones ligadas a este programa.
        $automations = AutomationRule::withoutGlobalScopes()->where('tenant_id', $template->tenant_id)->get()
            ->filter(fn (AutomationRule $r) => (int) ($r->conditions['loyalty_program_id'] ?? 0) === $template->id);
        $sameTenant = $target->id === $template->tenant_id;

        return $this->context->run($target, fn () => DB::transaction(function () use ($template, $target, $name, $automations, $sameTenant) {
            $copy = new LoyaltyProgram([
                'status' => 'draft',
                'name' => $name ?? $template->name,
                'slug' => $this->uniqueSlug(($name ? Str::limit(Str::slug($name), 60, '') : '') ?: $template->slug),
            ] + $template->only(['type', 'description', 'terms', 'config', 'welcome_bonus', 'birthday_bonus', 'enrollment_open']));
            $copy->save();

            // Imágenes propias de la copia: si una cambia su logo no debe borrar el del original.
            $design = $template->design ?? [];
            foreach (['logo_path', 'icon_path', 'strip_path'] as $key) {
                if (! empty($design[$key])) {
                    $path = "programs/{$target->id}/{$copy->id}/".basename($design[$key]);
                    $design[$key] = Storage::disk('public')->exists($design[$key]) && Storage::disk('public')->copy($design[$key], $path) ? $path : null;
                }
            }
            $copy->forceFill(['design' => $design ?: null])->save();

            $tierIds = [];
            foreach ($template->tiers as $tier) {
                $tierIds[$tier->id] = $copy->tiers()->create($tier->only(['name', 'threshold', 'discount_percent', 'points_multiplier', 'included_uses', 'benefits', 'color']))->id;
            }
            foreach ($template->rewards as $reward) {
                $copy->rewards()->create(['min_tier_id' => $tierIds[$reward->min_tier_id] ?? null]
                    + $reward->only(['name', 'description', 'cost', 'stock', 'max_per_customer', 'estimated_cost', 'is_active']));
            }
            foreach ($template->rules as $rule) {
                // Las sucursales solo existen en su empresa: en otra, la regla aplica en todas sus sucursales.
                $conditions = $sameTenant ? $rule->conditions : (Arr::except($rule->conditions ?? [], ['branch_ids']) ?: null);
                $copy->rules()->create(['conditions' => $conditions] + $rule->only(['name', 'kind', 'value', 'priority', 'is_active']));
            }
            foreach ($automations as $automation) {
                AutomationRule::create(['conditions' => ['loyalty_program_id' => $copy->id] + ($automation->conditions ?? [])]
                    + $automation->only(['name', 'trigger', 'trigger_config', 'action', 'action_config', 'delay_minutes', 'cooldown_days', 'max_per_customer', 'is_active']));
            }

            return $copy;
        }));
    }

    /** Slug libre dentro de la empresa destino (el scope de empresa activa ya filtra por ella). */
    private function uniqueSlug(string $base): string
    {
        $slug = $base;
        for ($i = 2; LoyaltyProgram::where('slug', $slug)->exists(); $i++) {
            $slug = Str::limit($base, 70, '').'-'.$i;
        }

        return $slug;
    }
}
