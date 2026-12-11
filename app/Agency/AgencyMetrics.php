<?php

namespace App\Agency;

use App\Models\Customer;
use App\Models\Purchase;
use App\Models\ReferralEvent;
use App\Models\Tenant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Indicadores de todas las subcuentas de una agencia juntas (mismas definiciones que DashboardMetrics).
 * Consultas directas agrupadas por empresa: nada se estima. El periodo se interpreta en la zona de la agencia.
 */
class AgencyMetrics
{
    /** En inglés: se muestran con definitions(). */
    public const DEFINITIONS = [
        'purchases' => 'Recorded purchases in the period that were not reversed.',
        'revenue' => 'Total amount of those purchases (before discounts), by currency if your sub-accounts use different currencies.',
        'customers' => 'Registered customers (not anonymized), all time.',
        'new_customers' => 'Customers created within the period.',
        'returning' => 'Customers with 2 or more purchases within the period.',
        'referrals' => 'Referral invitations recorded in the period (pending or rewarded).',
    ];

    /** DEFINITIONS en el idioma actual. */
    public static function definitions(): array
    {
        return array_map(fn (string $d) => __($d), self::DEFINITIONS);
    }

    public CarbonImmutable $from;

    public CarbonImmutable $to;

    private ?Collection $children = null;

    public function __construct(private Tenant $agency, ?string $from, ?string $to)
    {
        $tz = $agency->timezone;
        $this->to = CarbonImmutable::parse($to ?: 'today', $tz)->endOfDay();
        $this->from = CarbonImmutable::parse($from ?: $this->to->subDays(29)->toDateString(), $tz)->startOfDay();
        if ($this->from->gt($this->to)) {
            [$this->from, $this->to] = [$this->to->startOfDay(), $this->from->endOfDay()];
        }
    }

    /** Una fila por subcuenta con sus indicadores del periodo. */
    public function byChild(): Collection
    {
        $children = $this->children();
        $range = $this->range();

        $sales = $this->purchases()->groupBy('tenant_id')->selectRaw('tenant_id, COUNT(*) as n, COALESCE(SUM(amount), 0) as total')->get()->keyBy('tenant_id');
        $returning = DB::query()->fromSub($this->purchases()->whereNotNull('customer_id')->groupBy('tenant_id', 'customer_id')->havingRaw('COUNT(*) >= 2')->select('tenant_id'), 'r')
            ->groupBy('tenant_id')->selectRaw('tenant_id, COUNT(*) as n')->pluck('n', 'tenant_id');
        $customers = $this->countByTenant(Customer::query()->whereNull('anonymized_at'));
        $new = $this->countByTenant(Customer::query()->whereBetween('created_at', $range));
        $referrals = $this->countByTenant(ReferralEvent::query()->where('status', '!=', 'rejected')->whereBetween('created_at', $range));

        return $children->map(fn (Tenant $child) => [
            'tenant' => $child,
            'purchases' => (int) ($sales[$child->id]->n ?? 0),
            'revenue' => (int) ($sales[$child->id]->total ?? 0),
            'customers' => (int) ($customers[$child->id] ?? 0),
            'new_customers' => (int) ($new[$child->id] ?? 0),
            'returning' => (int) ($returning[$child->id] ?? 0),
            'referrals' => (int) ($referrals[$child->id] ?? 0),
        ]);
    }

    /** Sumas del periodo; el importe va por moneda (cada subcuenta puede tener la suya): ['HNL' => 85000, …]. */
    public function totals(Collection $rows): array
    {
        return ['revenue' => $rows->groupBy(fn (array $row) => $row['tenant']->currency)->map->sum('revenue')->all()]
            + collect(array_keys(self::DEFINITIONS))->mapWithKeys(fn ($k) => [$k => $rows->sum($k)])->all();
    }

    /** Compras por día de todas las subcuentas. */
    public function dailyPurchases(): array
    {
        $rows = $this->purchases()->selectRaw($this->localDate('purchased_at').' as d, COUNT(*) as n')->groupBy('d')->pluck('n', 'd');
        $out = [];
        $label = $this->from->year === $this->to->year ? 'd/m' : 'd/m/y'; // etiqueta única por día (es la clave)
        for ($d = $this->from; $d->lte($this->to); $d = $d->addDay()) {
            $out[$d->format($label)] = (int) ($rows[$d->toDateString()] ?? 0);
        }

        return $out;
    }

    public function range(): array
    {
        return [$this->from->utc(), $this->to->utc()];
    }

    private function children(): Collection
    {
        return $this->children ??= $this->agency->children()->with('subscription.plan')->orderBy('name')->get();
    }

    /** Las subcuentas no son la empresa activa: se quita el scope y se filtra por sus ids. */
    private function forChildren(Builder $query): Builder
    {
        return $query->withoutGlobalScope('tenant')->whereIn('tenant_id', $this->children()->modelKeys());
    }

    private function purchases(): Builder
    {
        return $this->forChildren(Purchase::query())->where('status', 'completed')->whereBetween('purchased_at', $this->range());
    }

    private function countByTenant(Builder $query): Collection
    {
        return $this->forChildren($query)->groupBy('tenant_id')->selectRaw('tenant_id, COUNT(*) as n')->pluck('n', 'tenant_id');
    }

    // ponytail: desfase fijo de la zona horaria, igual que DashboardMetrics (correcto sin horario de verano).
    private function localDate(string $column): string
    {
        $minutes = (int) round(now($this->agency->timezone)->utcOffset());

        return DB::connection()->getDriverName() === 'sqlite'
            ? "date({$column}, '{$minutes} minutes')"
            : "DATE(DATE_ADD({$column}, INTERVAL {$minutes} MINUTE))";
    }
}
