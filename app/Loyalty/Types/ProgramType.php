<?php

namespace App\Loyalty\Types;

use App\Loyalty\EarnResult;
use App\Loyalty\OperationContext;
use App\Models\LoyaltyCard;
use App\Models\LoyaltyProgram;

/**
 * Motor de un tipo de programa. `fields()` define a la vez el formulario, la validación y los valores por defecto
 * de `loyalty_programs.config`. Tipos de campo: int, money (se captura en moneda y se guarda en centavos),
 * percent, text, bool, select.
 */
abstract class ProgramType
{
    abstract public function key(): string;

    abstract public function label(): string;

    abstract public function description(): string;

    /** stamps|points|money|uses|visits|none */
    abstract public function unit(): string;

    abstract public function fields(): array;

    /** Operaciones disponibles en el escáner: purchase, add_units, redeem, debit, credit, use_coupon. */
    public function operations(): array
    {
        return ['purchase'];
    }

    public function usesRewards(): bool
    {
        return false;
    }

    public function usesTiers(): bool
    {
        return false;
    }

    /** Días de vigencia de la tarjeta desde su emisión (null = sin vencimiento). */
    public function validDays(LoyaltyProgram $program): ?int
    {
        $days = (int) $program->cfg('valid_days', 0);

        return $days > 0 ? $days : null;
    }

    /** Saldo inicial al emitir (p. ej. 1 uso para un cupón). */
    public function initialUnits(LoyaltyProgram $program): int
    {
        return 0;
    }

    public function earnForPurchase(LoyaltyCard $card, int $amount, OperationContext $ctx): EarnResult
    {
        return new EarnResult(0, $this->discountFor($card, $amount), ['type' => $this->key()]);
    }

    public function discountFor(LoyaltyCard $card, int $amount): int
    {
        return 0;
    }

    abstract public function walletFields(LoyaltyCard $card): array;

    public function formatUnits(int $units, ?string $currency = null): string
    {
        return match ($this->unit()) {
            'money' => money($units, $currency),
            'stamps' => trans_choice(':count stamp|:count stamps', $units),
            'points' => __(':count pts', ['count' => number_format($units, 0, '.', ',')]),
            'visits' => trans_choice(':count visit|:count visits', $units),
            'uses' => trans_choice(':count use|:count uses', $units),
            default => (string) $units,
        };
    }

    public function defaultConfig(): array
    {
        return array_map(fn (array $f) => $f['default'], $this->fields());
    }

    public function validationRules(): array
    {
        $rules = [];
        foreach ($this->fields() as $key => $f) {
            $rules["config.$key"] = match ($f['type']) {
                'int' => ['required', 'integer', 'min:'.($f['min'] ?? 0), 'max:'.($f['max'] ?? 1000000)],
                'money' => ['required', 'numeric', 'min:0', 'max:10000000'],
                'percent' => ['required', 'numeric', 'min:0', 'max:100'],
                'bool' => ['boolean'],
                'select' => ['required', 'in:'.implode(',', array_keys($f['options']))],
                default => [($f['required'] ?? false) ? 'required' : 'nullable', 'string', 'max:'.($f['max'] ?? 150)],
            };
        }

        return $rules;
    }

    /** Convierte la entrada del formulario al formato almacenado. */
    public function normalizeConfig(array $input): array
    {
        $config = [];
        foreach ($this->fields() as $key => $f) {
            $value = $input[$key] ?? $f['default'];
            $config[$key] = match ($f['type']) {
                'int' => (int) $value,
                'money' => (int) round(((float) $value) * 100),
                'percent' => round((float) $value, 2),
                'bool' => (bool) $value,
                default => $value,
            };
        }

        return $config;
    }

    /** Valor de un campo para mostrarlo en el formulario (centavos → moneda). */
    public function formValue(LoyaltyProgram $program, string $key): mixed
    {
        $value = $program->cfg($key);

        return ($this->fields()[$key]['type'] ?? null) === 'money' ? $value / 100 : $value;
    }

    /** Aplica reglas adicionales (multiplicadores y bonos) y devuelve [unidades, reglas aplicadas]. */
    protected function applyRules(LoyaltyCard $card, int $units, int $amount, OperationContext $ctx): array
    {
        $applied = [];
        foreach ($card->program->rules as $rule) {
            if (! $rule->matches($ctx->branchId, $amount, $ctx->at)) {
                continue;
            }
            $before = $units;
            $units = $rule->kind === 'multiplier' ? (int) floor($units * $rule->value) : $units + (int) $rule->value;
            $applied[] = ['rule_id' => $rule->id, 'name' => $rule->name, 'kind' => $rule->kind, 'value' => $rule->value, 'before' => $before, 'after' => $units];
        }

        return [$units, $applied];
    }

    protected function field(string $key, string $label, mixed $value): array
    {
        return ['key' => $key, 'label' => $label, 'value' => (string) $value];
    }
}
