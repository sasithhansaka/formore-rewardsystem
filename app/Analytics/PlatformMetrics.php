<?php

namespace App\Analytics;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\LoyaltyTransaction;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\Tenant;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Gráficas del resumen de plataforma (superadmin, panel y app). Solo datos agregados de todos los negocios:
 * ningún dato personal de clientes. Fechas en la zona horaria de la plataforma.
 */
class PlatformMetrics
{
    /** Movimientos por día en los últimos [$days] días. @return array<string,int> 'd/m' => n */
    public function dailyTransactions(int $days = 30): array
    {
        return $this->daily(LoyaltyTransaction::query()->where('type', '!=', 'reversal'), 'created_at', $days);
    }

    /** Clientes nuevos por día (todos los negocios). */
    public function dailyCustomers(int $days = 30): array
    {
        return $this->daily(Customer::query(), 'created_at', $days);
    }

    /** Negocios nuevos por mes en los últimos [$months] meses. @return array<string,int> 'm/Y' => n */
    public function monthlyTenants(int $months = 12): array
    {
        return $this->monthly(Tenant::query(), 'created_at', $months, 'COUNT(*)');
    }

    /**
     * Cobrado por mes (pagos de suscripción pagados) en la moneda con más cobros.
     *
     * @return array{currency: ?string, months: array<string,int>} importes en centavos
     */
    public function monthlyRevenue(int $months = 12): array
    {
        $currency = SubscriptionPayment::where('status', 'paid')->selectRaw('currency, COUNT(*) as n')->groupBy('currency')->orderByDesc('n')->value('currency');

        return ['currency' => $currency, 'months' => $currency === null ? [] : $this->monthly(
            SubscriptionPayment::where('status', 'paid')->where('currency', $currency), 'paid_at', $months, 'COALESCE(SUM(amount),0)')];
    }

    /** Suscripciones por estado: [['key','label','count']]. */
    public function subscriptionsByStatus(): array
    {
        $counts = Subscription::selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status');

        return collect(Subscription::STATUSES)->map(fn ($label, $key) => ['key' => $key, 'label' => __($label), 'count' => (int) ($counts[$key] ?? 0)])->values()->all();
    }

    /** Negocios con más movimientos en los últimos 30 días (los 5 primeros). */
    public function topTenants(int $limit = 5): array
    {
        $since = now()->subDays(30);
        $rows = LoyaltyTransaction::withoutGlobalScopes()->where('created_at', '>=', $since)->where('type', '!=', 'reversal')
            ->selectRaw('tenant_id, COUNT(*) as n')->groupBy('tenant_id')->orderByDesc('n')->limit($limit)->pluck('n', 'tenant_id');
        $tenants = Tenant::with('subscription.plan')->whereIn('id', $rows->keys())->get()->keyBy('id');
        $newCustomers = Customer::withoutGlobalScopes()->where('created_at', '>=', $since)->whereIn('tenant_id', $rows->keys())
            ->selectRaw('tenant_id, COUNT(*) as n')->groupBy('tenant_id')->pluck('n', 'tenant_id');

        return $rows->map(fn ($n, $id) => [
            'id' => $id, 'name' => $tenants[$id]?->name ?? '#'.$id, 'plan' => $tenants[$id]?->subscription?->plan?->name,
            'transactions' => (int) $n, 'new_customers' => (int) ($newCustomers[$id] ?? 0),
        ])->values()->all();
    }

    /** Última actividad de la plataforma (auditoría de todos los negocios). */
    public function recentActivity(int $limit = 8)
    {
        return AuditLog::withoutGlobalScopes()->with(['user:id,name'])->latest('id')->limit($limit)->get();
    }

    private function daily($query, string $column, int $days): array
    {
        $tz = config('app.timezone');
        $from = CarbonImmutable::now($tz)->subDays($days - 1)->startOfDay();
        $rows = $query->withoutGlobalScopes()->where($column, '>=', $from->utc())
            ->selectRaw($this->localDate($column, '%Y-%m-%d').' as d, COUNT(*) as n')->groupBy('d')->pluck('n', 'd');
        $out = [];
        for ($d = $from; $d->lte(CarbonImmutable::now($tz)); $d = $d->addDay()) {
            $out[$d->format('d/m')] = (int) ($rows[$d->toDateString()] ?? 0);
        }

        return $out;
    }

    private function monthly($query, string $column, int $months, string $aggregate): array
    {
        $tz = config('app.timezone');
        $from = CarbonImmutable::now($tz)->startOfMonth()->subMonths($months - 1);
        $rows = $query->withoutGlobalScopes()->where($column, '>=', $from->utc())
            ->selectRaw($this->localDate($column, '%Y-%m').' as m, '.$aggregate.' as n')->groupBy('m')->pluck('n', 'm');
        $out = [];
        for ($m = $from; $m->lte(CarbonImmutable::now($tz)); $m = $m->addMonth()) {
            $out[$m->format('m/Y')] = (int) ($rows[$m->format('Y-m')] ?? 0);
        }

        return $out;
    }

    /** Fecha local (zona de la plataforma) de una columna UTC, en MySQL/MariaDB o SQLite (pruebas). */
    private function localDate(string $column, string $format): string
    {
        $minutes = (int) round(now(config('app.timezone'))->utcOffset());

        return DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('{$format}', {$column}, '{$minutes} minutes')"
            : "DATE_FORMAT(DATE_ADD({$column}, INTERVAL {$minutes} MINUTE), '{$format}')";
    }
}
