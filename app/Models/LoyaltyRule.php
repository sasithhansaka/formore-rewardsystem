<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * Regla adicional de acumulación: multiplicador o bono fijo cuando se cumplen todas las condiciones.
 * Condiciones soportadas: branch_ids[], weekdays[] (1=lunes..7=domingo), starts_at, ends_at, min_amount (centavos),
 * time_from/time_to ("HH:MM", hora local de la empresa; si time_to < time_from la franja cruza medianoche).
 */
class LoyaltyRule extends Model
{
    use BelongsToTenant;

    public const KINDS = ['multiplier' => 'Multiplier', 'bonus' => 'Fixed bonus'];

    protected $attributes = ['is_active' => true];

    protected $fillable = ['name', 'kind', 'value', 'conditions', 'priority', 'is_active'];

    protected function casts(): array
    {
        return ['conditions' => 'array', 'value' => 'float', 'is_active' => 'boolean'];
    }

    public function matches(?int $branchId, int $amount, CarbonInterface $at): bool
    {
        $c = $this->conditions ?? [];
        // Días, fechas y horas se evalúan en la hora local de la empresa (las fechas se guardan en UTC).
        // Al acumular, la empresa activa ya está en memoria: así no se consulta una vez por regla.
        $tenant = (int) tenant()?->id === (int) $this->tenant_id ? tenant() : $this->loadMissing('tenant')->tenant;
        $at = CarbonImmutable::instance($at)->setTimezone($tenant?->timezone ?? config('app.timezone'));
        $from = $c['time_from'] ?? null;
        $to = $c['time_to'] ?? null;
        $time = $at->format('H:i');
        $inWindow = ! $from || ! $to || ($from <= $to ? $time >= $from && $time < $to : $time >= $from || $time < $to);
        // Franja que cruza medianoche (22:00–02:00): la madrugada cuenta como parte del día en que empezó
        // (para el día de la semana y para las fechas de vigencia).
        $day = ($from && $to && $from > $to && $time < $to ? $at->subDay() : $at)->startOfDay();

        return $this->is_active && $inWindow
            && (empty($c['branch_ids']) || in_array($branchId, array_map('intval', $c['branch_ids']), true))
            && (empty($c['weekdays']) || in_array($day->dayOfWeekIso, array_map('intval', $c['weekdays']), true))
            && (empty($c['starts_at']) || $day->gte($c['starts_at']))
            && (empty($c['ends_at']) || $day->lte($c['ends_at']))
            && (empty($c['min_amount']) || $amount >= (int) $c['min_amount']);
    }
}
