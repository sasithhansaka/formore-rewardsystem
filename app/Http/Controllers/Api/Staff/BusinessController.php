<?php

namespace App\Http\Controllers\Api\Staff;

use App\Analytics\DashboardMetrics;
use App\Billing\PlanLimits;
use App\Http\Controllers\App\BranchController;
use App\Http\Controllers\App\CouponController;
use App\Http\Controllers\App\CustomerController;
use App\Http\Controllers\App\TransactionController;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Campaign;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\LoyaltyCard;
use App\Models\LoyaltyProgram;
use App\Models\LoyaltyTransaction;
use App\Models\Purchase;
use App\Models\RewardRedemption;
use App\Models\User;
use App\Team\TeamManager;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Módulos del negocio en la app móvil (api/staff/v1). Cada ruta exige su permiso (staff.can) y reutiliza las
 * mismas consultas y validaciones del panel web, con el mismo alcance por sucursal.
 */
class BusinessController extends Controller
{
    /** Tablero: los indicadores del panel para hoy, 7 o 30 días o el mes. */
    public function dashboard(Request $request): JsonResponse
    {
        $f = $request->validate(['period' => ['nullable', Rule::in(['today', '7d', '30d', 'month'])], 'branch_id' => ['nullable', 'integer']]);
        $today = CarbonImmutable::now(tenant()->timezone);
        $from = match ($f['period'] ?? '30d') {
            'today' => $today, '7d' => $today->subDays(6), 'month' => $today->startOfMonth(), default => $today->subDays(29),
        };
        $scope = $request->user()->reportBranchIds();
        $branch = $f['branch_id'] ?? null;
        if ($scope !== null) {
            $branch = $branch !== null && in_array((int) $branch, $scope, true) ? (int) $branch : $scope;
        }
        $m = new DashboardMetrics(tenant(), $from->toDateString(), $today->toDateString(), $branch);
        $s = $m->summary();
        $before = ($f['period'] ?? '30d') === 'month' ? null : $m->previous()->summary(); // el mes en curso no tiene par comparable
        $money = fn (int $minor) => money($minor, tenant()->currency);
        $kpi = fn (string $key, string $label, string $value) => ['key' => $key, 'label' => $label, 'value' => $value,
            'trend' => $before !== null && isset($before[$key]) ? DashboardMetrics::change($s[$key], $before[$key]) : null];
        $series = fn (array $days) => collect($days)->map(fn ($n, $day) => ['day' => (string) $day, 'value' => $n])->values();

        return $this->ok([
            'from' => $m->from->toDateString(), 'to' => $m->to->toDateString(),
            'kpis' => [
                $kpi('revenue', __('Revenue'), $money($s['revenue'])),
                $kpi('purchases', __('Purchases'), (string) $s['purchases']),
                $kpi('avg_ticket', __('Average ticket'), $money($s['avg_ticket'])),
                $kpi('new_customers', __('New customers'), (string) $s['new_customers']),
                $kpi('active_cards', __('Active cards'), (string) $s['active_cards']),
                $kpi('rewards_redeemed', __('Rewards redeemed'), (string) $s['rewards_redeemed']),
                $kpi('returning', __('Returning customers'), (string) $s['returning']),
                ['key' => 'customers_total', 'label' => __('Customers'), 'value' => (string) $s['customers_total'], 'trend' => null],
                ['key' => 'at_risk', 'label' => __('At risk'), 'value' => (string) $s['at_risk'], 'trend' => null],
            ],
            'revenue_label' => $money($s['revenue']),
            'rewards_ready' => $m->rewardsReady(),
            'daily_revenue' => $series($m->dailyRevenue()),
            'daily_customers' => $series($m->dailyNewCustomers()),
            'staff' => $m->byStaff(),
            'recent' => $m->recentActivity()->map(fn (LoyaltyTransaction $tx) => [
                'serial' => $tx->card->serial, 'customer' => $tx->card->customer?->name, 'program' => $tx->card->program->name,
                'description' => $tx->description ?? $tx->typeLabel(), 'by' => $tx->user?->name ?? __('System'),
                'amount_label' => $tx->card->engine()->unit() === 'none' ? null : ($tx->amount > 0 ? '+' : '').$tx->card->engine()->formatUnits((int) $tx->amount, tenant()->currency),
                'positive' => $tx->amount >= 0, 'at' => $tx->created_at->toIso8601String(),
            ])->values(),
            'daily_purchases' => $series($m->dailyPurchases()),
            'programs' => $m->unitsByProgram(),
            'branches' => collect($m->byBranch())->map(fn ($b) => $b + ['revenue_label' => $money($b['revenue'])])->values(),
            'branch_options' => Branch::when($scope !== null, fn ($q) => $q->whereKey($scope))->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /** «Mi día» en caja: lo de hoy en la sucursal elegida y las últimas tarjetas atendidas ahí. */
    public function today(Request $request): JsonResponse
    {
        $branchId = (int) $request->validate(['branch_id' => ['required', 'integer']])['branch_id'];
        abort_unless($request->user()->canAccessBranch($branchId), 403, __("You don't have access to that branch."));
        $range = [CarbonImmutable::now(tenant()->timezone)->startOfDay()->utc(), now()];
        $tx = LoyaltyTransaction::where('branch_id', $branchId)->whereBetween('created_at', $range);

        return $this->ok([
            'operations' => (clone $tx)->where('type', '!=', 'reversal')->count(),
            'my_operations' => (clone $tx)->where('type', '!=', 'reversal')->where('user_id', $request->user()->id)->count(),
            'rewards' => RewardRedemption::where('branch_id', $branchId)->where('status', 'redeemed')->whereBetween('created_at', $range)->count(),
            'new_customers' => Customer::where('branch_id', $branchId)->whereBetween('created_at', $range)->count(),
            'recent' => (clone $tx)->with(['card.customer:id,name', 'card.program:id,name'])->latest('id')->limit(30)->get()
                ->unique('loyalty_card_id')->take(6)->map(fn ($t) => [
                    'serial' => $t->card->serial, 'customer' => $t->card->customer?->name, 'program' => $t->card->program->name,
                    'description' => $t->description ?? $t->typeLabel(), 'at' => $t->created_at->toIso8601String(),
                ])->values(),
        ]);
    }

    public function customers(Request $request): JsonResponse
    {
        $mask = $request->user()->is_superadmin;
        $page = CustomerController::filtered($request)->withCount('cards')->paginate(25);

        return $this->page($page, fn (Customer $c) => [
            'id' => $c->id, 'name' => $c->name, 'phone' => $mask ? $c->maskedPhone() : $c->phone, 'email' => $mask ? null : $c->email,
            'segment' => $c->rfm_segment ? __(config('loyalty.rfm_segments.'.$c->rfm_segment)) : null,
            'purchases' => (int) $c->purchases_count, 'spent' => money((int) $c->purchases_sum_amount, tenant()->currency),
            'last_purchase_at' => $c->purchases_max_purchased_at ? CarbonImmutable::parse($c->purchases_max_purchased_at)->toIso8601String() : null,
            'cards' => (int) $c->cards_count, 'tags' => $c->tags ?? [],
        ], ['segments' => collect(config('loyalty.rfm_segments'))->map(fn ($label, $key) => ['key' => $key, 'label' => __($label)])->values()]);
    }

    public function customer(Request $request, int $id): JsonResponse
    {
        return $this->ok($this->presentCustomer($request->user(), Customer::whereNull('anonymized_at')->findOrFail($id)));
    }

    public function updateCustomer(Request $request, int $id): JsonResponse
    {
        $customer = Customer::whereNull('anonymized_at')->findOrFail($id);
        if ($error = CustomerController::saveProfile($request, $customer)) {
            return response()->json(['message' => $error, 'errors' => ['phone' => [$error]]], 422);
        }

        return $this->ok(['message' => __('Customer updated.')] + $this->presentCustomer($request->user(), $customer->fresh()));
    }

    public function storeNote(Request $request, int $id): JsonResponse
    {
        $customer = Customer::whereNull('anonymized_at')->findOrFail($id);
        $note = $customer->notes()->make($request->validate(['body' => ['required', 'string', 'max:2000']]));
        $note->user_id = $request->user()->id;
        $note->save();

        return $this->ok(['message' => __('Note added.')] + $this->presentCustomer($request->user(), $customer));
    }

    public function transactions(Request $request): JsonResponse
    {
        $user = $request->user();
        $canReverse = $user->hasAbility('cards.reverse');
        $page = TransactionController::filtered($request)
            ->with(['card.program', 'card.customer:id,name', 'user:id,name', 'branch:id,name', 'reversal:id,reverses_transaction_id'])
            ->latest('id')->paginate(30);

        return $this->page($page, fn (LoyaltyTransaction $tx) => $this->presentTransaction($tx, $user, $canReverse), [
            'types' => collect(LoyaltyTransaction::TYPES)->map(fn ($label, $key) => ['key' => $key, 'label' => __($label)])->values(),
            'branches' => Branch::when($user->reportBranchIds() !== null, fn ($q) => $q->whereKey($user->reportBranchIds()))->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function programs(): JsonResponse
    {
        $programs = LoyaltyProgram::withCount(['cards', 'cards as active_cards_count' => fn ($q) => $q->where('status', 'active')])
            ->with(['rewards' => fn ($q) => $q->where('is_active', true)])->latest()->get();

        return $this->ok($programs->map(fn (LoyaltyProgram $p) => [
            'id' => $p->id, 'name' => $p->name, 'type' => $p->type, 'type_label' => $p->typeLabel(), 'status' => $p->status,
            'status_label' => __(LoyaltyProgram::STATUSES[$p->status] ?? (string) $p->status), 'cards' => (int) $p->cards_count, 'active_cards' => (int) $p->active_cards_count,
            'rewards' => $p->rewards->map(fn ($r) => ['name' => $r->name, 'cost' => (int) $r->cost])->values(),
            'background' => $p->designValue('background_color'), 'foreground' => $p->designValue('foreground_color'),
            'web_path' => 'app/programs/'.$p->id.'/edit',
        ])->values());
    }

    public function coupons(): JsonResponse
    {
        $page = Coupon::with('customer:id,name')->withCount('redemptions')->latest()->paginate(25);

        return $this->page($page, fn (Coupon $c) => $this->presentCoupon($c), [
            'discount_types' => collect(Coupon::DISCOUNT_TYPES)->map(fn ($label, $key) => ['key' => $key, 'label' => __($label)])->values(),
        ]);
    }

    public function storeCoupon(Request $request): JsonResponse
    {
        $coupon = Coupon::create(CouponController::data($request));
        audit('coupon.created', $coupon);

        return $this->ok(['message' => __('Coupon created.'), 'coupon' => $this->presentCoupon($coupon->loadCount('redemptions'))], 201);
    }

    public function toggleCoupon(int $id): JsonResponse
    {
        $coupon = Coupon::findOrFail($id);
        $coupon->update(['is_active' => ! $coupon->is_active]);
        audit('coupon.updated', $coupon, ['changes' => ['is_active']]);

        return $this->ok(['message' => $coupon->is_active ? __('Coupon activated.') : __('Coupon paused.'), 'coupon' => $this->presentCoupon($coupon->loadCount('redemptions'))]);
    }

    public function campaigns(): JsonResponse
    {
        $page = Campaign::withCount(['recipients as sent_count' => fn ($q) => $q->where('status', 'sent')])->latest()->paginate(20);

        return $this->page($page, fn (Campaign $c) => [
            'id' => $c->id, 'name' => $c->name, 'channel' => __(Campaign::CHANNELS[$c->channel] ?? $c->channel), 'status' => $c->status,
            'status_label' => __(Campaign::STATUSES[$c->status] ?? $c->status), 'sent' => (int) $c->sent_count,
            'scheduled_at' => $c->scheduled_at?->toIso8601String(), 'sent_at' => $c->sent_at?->toIso8601String(),
            'gift' => $c->gift_amount ? '+'.number_format($c->gift_amount) : null, // regalo en la tarjeta de cada destinatario
            'web_path' => 'app/campaigns/'.$c->id,
        ]);
    }

    public function branches(): JsonResponse
    {
        return $this->ok(Branch::withCount('users')->orderBy('name')->get()->map(fn (Branch $b) => $this->presentBranch($b))->values());
    }

    public function storeBranch(Request $request, PlanLimits $limits): JsonResponse
    {
        $limits->assertCanAdd(tenant(), 'branches');
        $branch = Branch::create(BranchController::data($request));
        audit('branch.created', $branch);

        return $this->ok(['message' => __('Branch created.'), 'branch' => $this->presentBranch($branch->loadCount('users'))], 201);
    }

    public function updateBranch(Request $request, int $id): JsonResponse
    {
        $branch = Branch::findOrFail($id);
        $branch->update(BranchController::data($request, $branch));
        audit('branch.updated', $branch, ['changes' => array_keys($branch->getChanges())]);

        return $this->ok(['message' => __('Branch updated.'), 'branch' => $this->presentBranch($branch->loadCount('users'))]);
    }

    /** Equipo: usuarios, y lo que el formulario necesita (roles con sus permisos, permisos que este usuario puede dar, sucursales). */
    public function team(Request $request): JsonResponse
    {
        $actor = $request->user();
        $mine = $actor->abilityList();
        $roles = collect(config('roles.roles'))->when($actor->role !== 'owner', fn ($c) => $c->except('owner'));

        return $this->ok([
            'users' => User::with('branches:id,name')->orderBy('name')->get()->map(fn (User $u) => $this->presentMember($u))->values(),
            'roles' => $roles->map(fn ($r, $key) => ['key' => $key, 'label' => __($r['label']),
                'abilities' => (new User)->forceFill(['role' => $key])->abilityList(), 'all_branches' => in_array($key, config('roles.all_branches'), true)])->values(),
            'abilities' => collect(config('roles.abilities'))->when(! tenant()->isAgency(), fn ($c) => $c->except('agency.manage'))
                ->map(fn ($label, $key) => ['key' => $key, 'label' => __($label), 'grantable' => in_array($key, $mine, true)])->values(),
            'branches' => Branch::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function storeMember(Request $request, TeamManager $team, PlanLimits $limits): JsonResponse
    {
        $limits->assertCanAdd(tenant(), 'staff');
        $data = $team->validate($request);
        $user = $team->create($data, $request->user());

        return $this->ok([
            'message' => empty($data['password']) ? __('User created. We sent them an email to set their password.') : __('User created.'),
            'user' => $this->presentMember($user->load('branches:id,name')),
        ], 201);
    }

    public function updateMember(Request $request, TeamManager $team, int $id): JsonResponse
    {
        $user = User::findOrFail($id);
        $data = $team->validate($request, $user);
        if ($error = $team->update($user, $data, $request->boolean('is_active', true), $request->user())) {
            return response()->json(['error' => ['code' => 'not_allowed', 'message' => $error]], 422);
        }

        return $this->ok(['message' => __('User updated.'), 'user' => $this->presentMember($user->fresh()->load('branches:id,name'))]);
    }

    public function audit(Request $request): JsonResponse
    {
        $page = AuditLog::with('user:id,name')->when($request->query('action'), fn ($q, $a) => $q->where('action', 'like', $a.'%'))->latest('id')->paginate(40);

        return $this->page($page, fn (AuditLog $log) => [
            'id' => $log->id, 'action' => $log->action, 'user' => $log->user?->name ?? __('System'), 'ip' => $log->ip,
            'subject' => $log->subject_type ? class_basename($log->subject_type).' #'.$log->subject_id : null,
            'data' => $log->data ? json_encode($log->data, JSON_UNESCAPED_UNICODE) : null, 'at' => $log->created_at->toIso8601String(),
        ]);
    }

    private function presentCustomer(User $user, Customer $customer): array
    {
        $customer->load(['cards.program', 'cards.tier', 'branch:id,name']);
        $mask = $user->is_superadmin;
        $stats = Purchase::where('customer_id', $customer->id)->where('status', 'completed')
            ->selectRaw('COUNT(*) as n, COALESCE(SUM(amount),0) as total, MAX(purchased_at) as last_at')->first();
        $currency = tenant()->currency;
        $canNotes = ! $user->is_superadmin && $user->hasAbility('customers.notes');

        return [
            'id' => $customer->id, 'name' => $customer->name, 'phone' => $mask ? $customer->maskedPhone() : $customer->phone,
            'email' => $mask ? null : $customer->email, 'birthday' => $customer->birthday?->toDateString(), 'tags' => $customer->tags ?? [],
            'segment' => $customer->rfm_segment ? __(config('loyalty.rfm_segments.'.$customer->rfm_segment)) : null,
            'source' => $customer->source, 'branch' => $customer->branch?->name, 'created_at' => $customer->created_at->toIso8601String(),
            'marketing_email' => (bool) $customer->marketing_email, 'marketing_whatsapp' => (bool) $customer->marketing_whatsapp,
            'stats' => [
                'purchases' => (int) $stats->n, 'spent' => money((int) $stats->total, $currency),
                'avg_ticket' => money($stats->n ? (int) round($stats->total / $stats->n) : 0, $currency),
                'last_purchase_at' => $stats->last_at ? CarbonImmutable::parse($stats->last_at)->toIso8601String() : null,
            ],
            'cards' => $customer->cards->map(fn (LoyaltyCard $card) => [
                'serial' => $card->serial, 'program' => $card->program->name, 'type_label' => $card->engine()->label(),
                'balance_label' => $card->engine()->unit() === 'none' ? null : $card->engine()->formatUnits((int) $card->balance, $currency),
                'status' => $card->isUsable() ? __('Active') : $card->statusLabel(), 'usable' => $card->isUsable(), 'tier' => $card->tier?->name,
            ])->values(),
            'timeline' => LoyaltyTransaction::with(['card.program', 'user:id,name', 'branch:id,name'])->whereIn('loyalty_card_id', $customer->cards->pluck('id'))
                ->latest('id')->limit(30)->get()->map(fn ($tx) => [
                    'title' => $tx->description ?? $tx->typeLabel(), 'program' => $tx->card->program->name,
                    'amount_label' => $tx->card->engine()->unit() === 'none' ? null : ($tx->amount > 0 ? '+' : '').$tx->card->engine()->formatUnits((int) $tx->amount, $currency),
                    'by' => $tx->user?->name ?? __('System'), 'branch' => $tx->branch?->name, 'at' => $tx->created_at->toIso8601String(),
                ])->values(),
            'notes' => $canNotes ? $customer->notes()->with('user:id,name')->latest('id')->limit(30)->get()
                ->map(fn ($n) => ['body' => $n->body, 'by' => $n->user?->name, 'at' => $n->created_at->toIso8601String()])->values() : null,
            'can' => [
                'edit' => ! $user->is_superadmin && $user->hasAbility('customers.manage'),
                'notes' => $canNotes,
                'operate' => ! $user->is_superadmin && $user->hasAbility('cards.operate'),
            ],
        ];
    }

    private function presentTransaction(LoyaltyTransaction $tx, User $user, bool $canReverse): array
    {
        $engine = $tx->card->engine();
        $currency = tenant()->currency;

        return [
            'id' => $tx->id, 'type' => $tx->type, 'type_label' => $tx->typeLabel(), 'description' => $tx->description ?? $tx->typeLabel(),
            'program' => $tx->card->program->name, 'serial' => $tx->card->serial,
            'customer' => $tx->card->customer ? ['id' => $tx->card->customer->id, 'name' => $tx->card->customer->name] : null,
            'amount_label' => $engine->unit() === 'none' ? null : ($tx->amount > 0 ? '+' : '').$engine->formatUnits((int) $tx->amount, $currency),
            'balance_label' => $engine->unit() === 'none' ? null : $engine->formatUnits((int) $tx->balance_after, $currency),
            'by' => $tx->user?->name ?? __('System/API'), 'branch' => $tx->branch?->name, 'at' => $tx->created_at->toIso8601String(),
            'reversed' => $tx->reversal !== null,
            'can_reverse' => $canReverse && $tx->isReversible() && ! $tx->reversal && $user->canAccessBranch($tx->branch_id),
        ];
    }

    private function presentCoupon(Coupon $c): array
    {
        $currency = tenant()->currency;

        return [
            'id' => $c->id, 'code' => $c->code, 'name' => $c->name, 'discount_type' => $c->discount_type,
            'discount_label' => match ($c->discount_type) {
                'percent' => rtrim(rtrim(number_format($c->value / 100, 2), '0'), '.').'%',
                'fixed' => money((int) $c->value, $currency),
                default => __('Free product'),
            },
            'min_purchase' => $c->min_purchase ? money((int) $c->min_purchase, $currency) : null,
            'uses' => (int) $c->uses_count, 'max_uses' => $c->max_uses, 'max_uses_per_customer' => (int) $c->max_uses_per_customer,
            'redemptions' => (int) ($c->redemptions_count ?? 0), 'customer' => $c->customer?->name,
            'starts_at' => $c->starts_at?->toIso8601String(), 'ends_at' => $c->ends_at?->toIso8601String(), 'is_active' => (bool) $c->is_active,
        ];
    }

    private function presentBranch(Branch $b): array
    {
        return ['id' => $b->id, 'name' => $b->name, 'code' => $b->code, 'address' => $b->address, 'city' => $b->city, 'phone' => $b->phone,
            'latitude' => $b->latitude, 'longitude' => $b->longitude, 'is_active' => (bool) $b->is_active, 'users' => (int) ($b->users_count ?? 0)];
    }

    private function presentMember(User $u): array
    {
        return [
            'id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->role, 'role_label' => $u->roleLabel(), 'is_active' => (bool) $u->is_active,
            'abilities' => $u->abilityList(), 'custom' => $u->hasCustomAbilities(), 'all_branches' => $u->worksInAllBranches(),
            'branches' => $u->branches->map(fn ($b) => ['id' => $b->id, 'name' => $b->name])->values(),
            'two_factor' => $u->two_factor_confirmed_at !== null, 'last_login_at' => $u->last_login_at?->toIso8601String(),
        ];
    }

    private function ok(mixed $data, int $status = 200): JsonResponse
    {
        return response()->json(['data' => $data], $status);
    }

    /** Lista paginada: {items, page, has_more, total} (+ datos de los filtros). */
    private function page(LengthAwarePaginator $page, callable $map, array $extra = []): JsonResponse
    {
        return $this->ok(['items' => collect($page->items())->map($map)->values(), 'page' => $page->currentPage(),
            'has_more' => $page->hasMorePages(), 'total' => $page->total()] + $extra);
    }
}
