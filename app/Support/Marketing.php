<?php

namespace App\Support;

use App\Models\SubscriptionPlan;
use Illuminate\Support\Collection;
use Illuminate\Support\Number;

/**
 * Datos del sitio público: planes y precios por ciclo de facturación.
 * Trimestral: 10 % de descuento sobre 3 meses. Anual: se pagan 10 meses (2 meses gratis).
 */
class Marketing
{
    /** Etiquetas en inglés: se muestran con __() o con cycleName(). */
    public const CYCLES = ['month' => 'Monthly', 'quarter' => 'Quarterly', 'year' => 'Yearly'];

    public const QUARTER_DISCOUNT = 0.10;

    public const YEAR_PAID_MONTHS = 10;

    /** Planes para comercios (excluye los planes de agencia, cuyo código empieza por "agencia"). */
    public static function plans(): Collection
    {
        return SubscriptionPlan::where('is_active', true)->where('code', 'not like', 'agencia%')->orderBy('sort')->get();
    }

    public static function agencyPlans(): Collection
    {
        return SubscriptionPlan::where('is_active', true)->where('code', 'like', 'agencia%')->orderBy('sort')->get();
    }

    /** Precio total (centavos) de un ciclo a partir del precio mensual del plan. */
    public static function cyclePrice(SubscriptionPlan $plan, string $cycle): int
    {
        return match ($cycle) {
            'quarter' => (int) round($plan->price * 3 * (1 - self::QUARTER_DISCOUNT)),
            'year' => $plan->price * self::YEAR_PAID_MONTHS,
            default => $plan->price,
        };
    }

    /** Nombre del ciclo traducido («Mensual»); null si no existe. */
    public static function cycleName(?string $cycle): ?string
    {
        return isset(self::CYCLES[$cycle]) ? __(self::CYCLES[$cycle]) : null;
    }

    public static function cycleLabel(string $cycle): string
    {
        return __(['month' => 'per month', 'quarter' => 'every 3 months', 'year' => 'per year'][$cycle] ?? 'per month');
    }

    /** Días de prueba que de verdad se conceden: misma fuente que TenantProvisioner (ajuste de plataforma o plan de prueba). */
    public static function trialDays(): int
    {
        $plan = SubscriptionPlan::where('is_active', true)->where('code', platform_setting('trial_plan_code', 'pro'))->first()
            ?? SubscriptionPlan::where('is_active', true)->orderBy('sort')->first();

        return (int) platform_setting('trial_days', $plan?->trial_days ?? 14);
    }

    /** Texto de un límite del plan; null = ilimitado. */
    public static function limitText(string $key, ?int $value): string
    {
        $n = $value === null ? null : Number::format($value, locale: 'es_HN');

        return match ($key) {
            'programs' => $value === null ? __('Unlimited active cards') : ($value === 1 ? __('1 active card') : __(':count active cards', ['count' => $n])),
            'branches' => $value === null ? __('Unlimited branches') : ($value === 1 ? __('1 branch') : __(':count branches', ['count' => $n])),
            'staff' => $value === null ? __('Unlimited team users') : ($value === 1 ? __('1 team user') : __(':count team users', ['count' => $n])),
            'customers' => $value === null ? __('Unlimited customers') : __('Up to :count customers', ['count' => $n]),
            default => __(SubscriptionPlan::LIMITS[$key] ?? $key).': '.($n ?? __('unlimited')),
        };
    }

    /** Límites y funciones del plan. Con $previous, solo lo que cambia o se añade respecto de ese plan. */
    public static function planHighlights(SubscriptionPlan $plan, ?SubscriptionPlan $previous = null): array
    {
        $items = [];
        foreach (array_keys(SubscriptionPlan::LIMITS) as $key) {
            if (! $previous || $plan->limit($key) !== $previous->limit($key)) {
                $items[] = self::limitText($key, $plan->limit($key));
            }
        }
        $features = array_diff($plan->features ?? [], $previous?->features ?? []);
        foreach (SubscriptionPlan::features() as $key => $label) {
            if (in_array($key, $features, true)) {
                $items[] = __($label);
            }
        }

        return $items;
    }

    /** Frase corta del plan según sus funciones (la tabla de planes no tiene descripción). */
    public static function planTagline(SubscriptionPlan $plan): string
    {
        $features = $plan->features ?? [];

        return match (true) {
            in_array('api', $features, true) => __('If you have several locations or want to connect your point of sale via API.'),
            in_array('automations', $features, true) || in_array('campaigns', $features, true) => __('To grow with more cards, more locations and automated marketing.'),
            default => __('To start rewarding your customers at your location.'),
        };
    }

    /** "Planes Pro y Empresarial" si solo algunos planes incluyen la función; null si la incluyen todos. */
    public static function featurePlans(Collection $plans, string $feature): ?string
    {
        $names = $plans->filter(fn (SubscriptionPlan $p) => in_array($feature, $p->features ?? [], true))->pluck('name');

        return match (true) {
            $names->isEmpty() => __('Not included in current plans'),
            $names->count() === $plans->count() => null,
            $names->count() === 1 => __(':name plan', ['name' => $names->first()]),
            default => __(':names and :last plans', ['names' => $names->slice(0, -1)->join(', '), 'last' => $names->last()]),
        };
    }
}
