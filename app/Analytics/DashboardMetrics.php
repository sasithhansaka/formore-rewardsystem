<?php

namespace App\Analytics;

use App\Models\Customer;
use App\Models\LoyaltyCard;
use App\Models\LoyaltyTransaction;
use App\Models\Purchase;
use App\Models\RewardRedemption;
use App\Models\Tenant;
use App\Models\WalletPass;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Indicadores del dashboard. Cada métrica tiene su definición en DEFINITIONS (se muestra en pantalla y en
 * docs/ARCHITECTURE.md) y se calcula con una consulta directa sobre los datos: nada se estima ni se inventa.
 */
class DashboardMetrics
{
    /** En inglés: se muestran con definitions() (la API también las entrega traducidas). */
    public const DEFINITIONS = [
        'customers_total' => 'Registered customers (not anonymized), all time.',
        'new_customers' => 'Customers created within the period.',
        'cards_issued' => 'Cards issued within the period.',
        'active_cards' => 'Active cards with at least one transaction in the period.',
        'wallet_passes' => 'Passes issued in Apple Wallet (downloaded) and Google Wallet (created via API).',
        'purchases' => 'Recorded purchases in the period that were not reversed.',
        'revenue' => 'Total amount of those purchases (before discounts).',
        'avg_ticket' => 'Total amount / number of purchases.',
        'returning' => 'Customers with 2 or more purchases within the period.',
        'frequency' => 'Purchases / distinct customers who bought in the period.',
        'units_issued' => 'Stamps/points/balance credited (earning and bonuses) in the period, by program.',
        'units_redeemed' => 'Units redeemed or used in the period, by program.',
        'redemption_rate' => 'Units redeemed / units credited in the same period and program.',
        'rewards_redeemed' => 'Rewards redeemed (not reversed) in the period.',
        'reward_cost' => 'Total estimated cost configured on each redeemed reward.',
        'at_risk' => 'Customers in the RFM segment "At risk" or "Lost" according to the latest calculation.',
    ];

    /** DEFINITIONS en el idioma actual. */
    public static function definitions(): array
    {
        return array_map(fn (string $d) => __($d), self::DEFINITIONS);
    }

    public CarbonImmutable $from;

    public CarbonImmutable $to;

    /** Sucursales del filtro (una elegida o las de un gerente); null = todas. */
    private ?array $branchIds;

    public function __construct(private Tenant $tenant, ?string $from, ?string $to, int|array|null $branchId = null, private ?int $programId = null)
    {
        $this->branchIds = $branchId === null ? null : array_map('intval', (array) $branchId);
        $tz = $tenant->timezone;
        $this->to = CarbonImmutable::parse($to ?: 'today', $tz)->endOfDay();
        $this->from = CarbonImmutable::parse($from ?: $this->to->subDays(29)->toDateString(), $tz)->startOfDay();
        if ($this->from->gt($this->to)) {
            [$this->from, $this->to] = [$this->to->startOfDay(), $this->from->endOfDay()];
        }
    }

    public function summary(): array
    {
        $purchases = $this->purchases();
        $agg = (clone $purchases)->selectRaw('COUNT(*) as n, COALESCE(SUM(amount),0) as total, COUNT(DISTINCT customer_id) as buyers')->first();
        $returning = (clone $purchases)->whereNotNull('customer_id')->groupBy('customer_id')->havingRaw('COUNT(*) >= 2')->select('customer_id')->get()->count();

        $redemptions = RewardRedemption::query()->where('status', 'redeemed')->whereBetween('reward_redemptions.created_at', $this->range())
            ->when($this->branchIds !== null, fn ($q) => $q->whereIn('branch_id', $this->branchIds))
            ->when($this->programId, fn ($q) => $q->whereHas('card', fn ($c) => $c->where('loyalty_program_id', $this->programId)));

        return [
            'customers_total' => Customer::whereNull('anonymized_at')->count(),
            'new_customers' => Customer::whereBetween('created_at', $this->range())->when($this->branchIds !== null, fn ($q) => $q->whereIn('branch_id', $this->branchIds))->count(),
            'cards_issued' => $this->cards()->whereBetween('created_at', $this->range())->count(),
            'active_cards' => $this->cards()->where('status', 'active')->whereHas('transactions', fn ($q) => $q->whereBetween('created_at', $this->range()))->count(),
            'wallet_passes' => WalletPass::where('status', 'issued')->when($this->programId, fn ($q) => $q->whereHas('card', fn ($c) => $c->where('loyalty_program_id', $this->programId)))
                ->selectRaw('platform, COUNT(*) as n')->groupBy('platform')->pluck('n', 'platform')->all(),
            'purchases' => (int) $agg->n,
            'revenue' => (int) $agg->total,
            'avg_ticket' => $agg->n > 0 ? (int) round($agg->total / $agg->n) : 0,
            'buyers' => (int) $agg->buyers,
            'returning' => $returning,
            'frequency' => $agg->buyers > 0 ? round($agg->n / $agg->buyers, 2) : 0,
            'rewards_redeemed' => (clone $redemptions)->count(),
            'reward_cost' => (int) (clone $redemptions)->join('rewards', 'rewards.id', '=', 'reward_redemptions.reward_id')->sum('rewards.estimated_cost'),
            'at_risk' => Customer::whereIn('rfm_segment', ['at_risk', 'lost'])->count(),
        ];
    }

    /** Unidades acreditadas vs. canjeadas por programa (no se suman sellos con puntos). */
    public function unitsByProgram(): array
    {
        return LoyaltyTransaction::query()
            ->join('loyalty_cards', 'loyalty_cards.id', '=', 'loyalty_transactions.loyalty_card_id')
            ->join('loyalty_programs', 'loyalty_programs.id', '=', 'loyalty_cards.loyalty_program_id')
            ->whereBetween('loyalty_transactions.created_at', $this->range())
            ->when($this->branchIds !== null, fn ($q) => $q->whereIn('loyalty_transactions.branch_id', $this->branchIds))
            ->when($this->programId, fn ($q) => $q->where('loyalty_programs.id', $this->programId))
            ->groupBy('loyalty_programs.id', 'loyalty_programs.name', 'loyalty_programs.type')
            ->selectRaw("loyalty_programs.id, loyalty_programs.name, loyalty_programs.type,
                SUM(CASE WHEN loyalty_transactions.type IN ('earn','bonus') AND loyalty_transactions.amount > 0 THEN loyalty_transactions.amount ELSE 0 END) as issued,
                SUM(CASE WHEN loyalty_transactions.type IN ('redeem','debit') THEN -loyalty_transactions.amount ELSE 0 END) as redeemed")
            ->get()
            ->map(fn ($r) => [
                'id' => $r->id, 'name' => $r->name, 'type' => $r->type, 'issued' => (int) $r->issued, 'redeemed' => (int) $r->redeemed,
                'rate' => $r->issued > 0 ? round($r->redeemed / $r->issued * 100, 1) : null,
            ])->all();
    }

    public function byBranch(): array
    {
        return $this->purchases()->leftJoin('branches', 'branches.id', '=', 'purchases.branch_id')
            ->groupBy('branches.name')->selectRaw('branches.name as name, COUNT(*) as n, SUM(purchases.amount) as total')
            ->orderByDesc('total')->get()->map(fn ($r) => ['name' => $r->name ?? __('No branch / API'), 'purchases' => (int) $r->n, 'revenue' => (int) $r->total])->all();
    }

    /** Serie diaria en la zona horaria de la empresa. */
    public function dailyPurchases(): array
    {
        $rows = $this->purchases()->selectRaw($this->localDate('purchases.purchased_at').' as d, COUNT(*) as n')->groupBy('d')->pluck('n', 'd');

        return $this->fillDays($rows->all());
    }

    /** Importe de las compras por día (centavos), para la gráfica de ventas. */
    public function dailyRevenue(): array
    {
        $rows = $this->purchases()->selectRaw($this->localDate('purchases.purchased_at').' as d, COALESCE(SUM(purchases.amount),0) as n')->groupBy('d')->pluck('n', 'd');

        return $this->fillDays(array_map('intval', $rows->all()));
    }

    /** El mismo filtro sobre el periodo anterior de igual duración (para comparar: «+12 % vs. periodo anterior»). */
    public function previous(): self
    {
        $days = $this->from->diffInDays($this->to->startOfDay()) + 1;

        return new self($this->tenant, $this->from->subDays($days)->toDateString(), $this->from->subDay()->toDateString(), $this->branchIds, $this->programId);
    }

    /** Variación porcentual; null si antes no había nada con qué comparar. */
    public static function change(int|float $current, int|float $previous): ?float
    {
        return $previous > 0 ? round(($current - $previous) / $previous * 100, 1) : null;
    }

    /** Movimientos por persona del equipo en el periodo (quién da los sellos y canjes), los 5 primeros. */
    public function byStaff(): array
    {
        return LoyaltyTransaction::query()->join('users', 'users.id', '=', 'loyalty_transactions.user_id')
            ->whereBetween('loyalty_transactions.created_at', $this->range())->where('loyalty_transactions.type', '!=', 'reversal')
            ->when($this->branchIds !== null, fn ($q) => $q->whereIn('loyalty_transactions.branch_id', $this->branchIds))
            ->groupBy('users.id', 'users.name')->selectRaw('users.name as name, COUNT(*) as n')->orderByDesc('n')->limit(5)
            ->get()->map(fn ($r) => ['name' => $r->name, 'operations' => (int) $r->n])->all();
    }

    /** Tarjetas activas con saldo suficiente para su premio más barato: clientes con un premio listo para canjear. */
    public function rewardsReady(): int
    {
        return $this->cards()->where('loyalty_cards.status', 'active')
            ->whereRaw('loyalty_cards.balance >= (SELECT MIN(rewards.cost) FROM rewards WHERE rewards.loyalty_program_id = loyalty_cards.loyalty_program_id AND rewards.is_active = 1 AND rewards.cost > 0)')
            ->count();
    }

    /** Últimos movimientos (con el mismo alcance de sucursal), para «Actividad reciente». */
    public function recentActivity(int $limit = 8)
    {
        return LoyaltyTransaction::with(['card.customer:id,name', 'card.program:id,name,type', 'user:id,name', 'branch:id,name'])
            ->when($this->branchIds !== null, fn ($q) => $q->whereIn('branch_id', $this->branchIds))
            ->when($this->programId, fn ($q) => $q->whereHas('card', fn ($c) => $c->where('loyalty_program_id', $this->programId)))
            ->latest('id')->limit($limit)->get();
    }

    public function dailyNewCustomers(): array
    {
        $rows = Customer::whereBetween('created_at', $this->range())->when($this->branchIds !== null, fn ($q) => $q->whereIn('branch_id', $this->branchIds))->selectRaw($this->localDate('created_at').' as d, COUNT(*) as n')->groupBy('d')->pluck('n', 'd');

        return $this->fillDays($rows->all());
    }

    public function range(): array
    {
        return [$this->from->utc(), $this->to->utc()];
    }

    private function purchases(): Builder
    {
        return Purchase::query()->where('purchases.status', 'completed')->whereBetween('purchases.purchased_at', $this->range())
            ->when($this->branchIds !== null, fn ($q) => $q->whereIn('purchases.branch_id', $this->branchIds))
            ->when($this->programId, fn ($q) => $q->whereHas('card', fn ($c) => $c->where('loyalty_program_id', $this->programId)));
    }

    private function cards(): Builder
    {
        return LoyaltyCard::query()->when($this->programId, fn ($q) => $q->where('loyalty_program_id', $this->programId))
            ->when($this->branchIds !== null, fn ($q) => $q->whereIn('branch_id', $this->branchIds));
    }

    // ponytail: desfase fijo de la zona horaria (correcto para zonas sin horario de verano como America/Tegucigalpa).
    private function localDate(string $column): string
    {
        $minutes = (int) round(now($this->tenant->timezone)->utcOffset());

        return DB::connection()->getDriverName() === 'sqlite'
            ? "date({$column}, '{$minutes} minutes')"
            : "DATE(DATE_ADD({$column}, INTERVAL {$minutes} MINUTE))";
    }

    private function fillDays(array $rows): array
    {
        $out = [];
        for ($d = $this->from; $d->lte($this->to); $d = $d->addDay()) {
            $out[$d->format('d/m')] = (int) ($rows[$d->toDateString()] ?? 0);
        }

        return $out;
    }
}
