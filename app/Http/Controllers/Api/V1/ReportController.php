<?php

namespace App\Http\Controllers\Api\V1;

use App\Analytics\DashboardMetrics;
use App\Integrations\WebhookDispatcher;
use App\Models\LoyaltyCard;
use App\Models\LoyaltyProgram;
use App\Models\LoyaltyTransaction;
use App\Models\RewardRedemption;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Libro mayor (operaciones) y estadísticas calculadas con consultas directas: nada se estima. */
class ReportController extends ApiController
{
    private const PERIOD = ['from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']];

    public function operations(Request $request)
    {
        $f = $request->validate([
            'type' => ['nullable', Rule::in(array_keys(LoyaltyTransaction::TYPES))],
            'program_id' => ['nullable', 'integer'],
            'customer_id' => ['nullable', 'integer'],
            'card_serial' => ['nullable', 'string', 'max:32'],
        ] + self::PERIOD + self::PER_PAGE);
        $page = LoyaltyTransaction::with('card:id,serial,loyalty_program_id,customer_id')
            ->when($f['type'] ?? null, fn ($q, $t) => $q->where('type', $t))
            ->when($f['program_id'] ?? null, fn ($q, $id) => $q->whereHas('card', fn ($c) => $c->where('loyalty_program_id', $id)))
            ->when($f['customer_id'] ?? null, fn ($q, $id) => $q->whereHas('card', fn ($c) => $c->where('customer_id', $id)))
            ->when($f['card_serial'] ?? null, fn ($q, $s) => $q->whereHas('card', fn ($c) => $c->where('serial', strtoupper($s))))
            ->when($this->localDate($f['from'] ?? null), fn ($q, $from) => $q->where('created_at', '>=', $from))
            ->when($this->localDate($f['to'] ?? null, endOfDay: true), fn ($q, $to) => $q->where('created_at', '<=', $to))
            ->orderByDesc('id')->paginate($f['per_page'] ?? 25);

        return $this->paginated($page, fn (LoyaltyTransaction $t) => WebhookDispatcher::transactionPayload($t) + [
            'card_serial' => $t->card->serial, 'program_id' => $t->card->loyalty_program_id, 'customer_id' => $t->card->customer_id,
        ]);
    }

    /** Resumen del tablero (mismas definiciones que el panel). Sin fechas: últimos 30 días. */
    public function revenue(Request $request)
    {
        $f = $request->validate([
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('tenant_id', tenant()->id)],
            'program_id' => ['nullable', 'integer', Rule::exists('loyalty_programs', 'id')->where('tenant_id', tenant()->id)],
        ] + self::PERIOD);
        $m = new DashboardMetrics(tenant(), $f['from'] ?? null, $f['to'] ?? null, $f['branch_id'] ?? null, $f['program_id'] ?? null);

        return response()->json([
            'data' => $m->summary() + ['by_branch' => $m->byBranch(), 'units_by_program' => $m->unitsByProgram()],
            'meta' => ['from' => $m->from->toDateString(), 'to' => $m->to->toDateString(), 'currency' => tenant()->currency, 'definitions' => array_map('__', DashboardMetrics::DEFINITIONS)],
        ]);
    }

    /** Canjes por recompensa en el periodo y tarjetas activas que hoy alcanzan cada una. */
    public function rewards(Request $request, LoyaltyProgram $program)
    {
        $f = $request->validate(self::PERIOD);
        $counts = RewardRedemption::query()->whereIn('reward_id', $program->rewards()->select('id'))
            ->when($this->localDate($f['from'] ?? null), fn ($q, $from) => $q->where('created_at', '>=', $from))
            ->when($this->localDate($f['to'] ?? null, endOfDay: true), fn ($q, $to) => $q->where('created_at', '<=', $to))
            ->selectRaw('reward_id, status, COUNT(*) as n')->groupBy('reward_id', 'status')->get()
            ->groupBy('reward_id')->map(fn ($rows) => $rows->pluck('n', 'status'));

        return response()->json(['data' => $program->rewards->map(function ($r) use ($program, $counts) {
            $redeemed = (int) ($counts[$r->id]['redeemed'] ?? 0);

            return [
                'reward_id' => $r->id, 'name' => $r->name, 'cost' => (int) $r->cost, 'is_active' => (bool) $r->is_active,
                'redeemed' => $redeemed, 'reversed' => (int) ($counts[$r->id]['reversed'] ?? 0),
                'estimated_cost_total' => $redeemed * (int) $r->estimated_cost,
                'eligible_cards' => $program->cards()->where('status', 'active')->where('balance', '>=', $r->cost)->count(),
            ];
        })->values(), 'meta' => ['from' => $f['from'] ?? null, 'to' => $f['to'] ?? null]]);
    }

    /** Tarjetas emitidas por origen del cliente (`src` del enlace de inscripción) y sucursal de registro. */
    public function sources(Request $request, LoyaltyProgram $program)
    {
        $f = $request->validate(self::PERIOD);
        $rows = LoyaltyCard::query()->where('loyalty_program_id', $program->id)
            ->join('customers', 'customers.id', '=', 'loyalty_cards.customer_id')
            ->when($this->localDate($f['from'] ?? null), fn ($q, $from) => $q->where('loyalty_cards.created_at', '>=', $from))
            ->when($this->localDate($f['to'] ?? null, endOfDay: true), fn ($q, $to) => $q->where('loyalty_cards.created_at', '<=', $to))
            ->groupBy('customers.source', 'customers.source_detail', 'customers.branch_id')
            ->selectRaw('customers.source, customers.source_detail, customers.branch_id, COUNT(*) as cards')
            ->orderByDesc('cards')->get();

        return response()->json(['data' => $rows->map(fn ($r) => [
            'source' => $r->source, 'source_detail' => $r->source_detail, 'branch_id' => $r->branch_id, 'cards' => (int) $r->cards,
        ]), 'meta' => ['total' => (int) $rows->sum('cards'), 'from' => $f['from'] ?? null, 'to' => $f['to'] ?? null]]);
    }
}
