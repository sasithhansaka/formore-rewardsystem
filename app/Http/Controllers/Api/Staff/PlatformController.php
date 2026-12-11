<?php

namespace App\Http\Controllers\Api\Staff;

use App\Billing\PlanLimits;
use App\Http\Controllers\Api\StaffAppController;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\LoyaltyCard;
use App\Models\LoyaltyTransaction;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\User;
use App\Models\WalletPass;
use App\Models\WalletSyncJob;
use App\Tenancy\TenantContext;
use App\Wallet\AppleWallet;
use App\Wallet\GoogleWallet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Superadmin en la app móvil: lo mismo que el panel de plataforma (resumen, negocios, usuarios, planes) y el
 * modo soporte, que deja ver un negocio en solo lectura con motivo y auditoría, igual que en el panel web.
 */
class PlatformController extends Controller
{
    /** Las consultas de plataforma nunca se filtran por el negocio que se esté viendo en soporte. */
    public function __construct(private TenantContext $context) {}

    public function overview(AppleWallet $apple, GoogleWallet $google, \App\Analytics\PlatformMetrics $platform): JsonResponse
    {
        $this->context->set(null);
        $series = fn (array $points) => collect($points)->map(fn ($n, $label) => ['day' => (string) $label, 'value' => $n])->values();
        $revenue = $platform->monthlyRevenue();

        return $this->ok([
            // Gráficas (las mismas del panel).
            'daily_transactions' => $series($platform->dailyTransactions()),
            'daily_customers' => $series($platform->dailyCustomers()),
            'monthly_tenants' => $series($platform->monthlyTenants()),
            'monthly_revenue' => ['currency' => $revenue['currency'], 'points' => $series($revenue['months']),
                'labels' => collect($revenue['months'])->map(fn ($v) => money($v, $revenue['currency']))->values()],
            'top_tenants' => $platform->topTenants(),
            'activity' => $platform->recentActivity()->map(fn ($log) => ['action' => $log->action, 'user' => $log->user?->name ?? __('System'),
                'at' => $log->created_at->toIso8601String()])->values(),
            'tenants' => Tenant::count(),
            'subscriptions' => collect(Subscription::STATUSES)->map(fn ($label, $key) => ['key' => $key, 'label' => __($label),
                'count' => Subscription::where('status', $key)->count()])->values(),
            'customers' => Customer::whereNull('anonymized_at')->count(),
            'cards' => LoyaltyCard::count(),
            'transactions_30d' => LoyaltyTransaction::where('created_at', '>=', now()->subDays(30))->count(),
            'passes' => WalletPass::where('status', 'issued')->selectRaw('platform, COUNT(*) as n')->groupBy('platform')->pluck('n', 'platform'),
            'revenue_30d' => SubscriptionPayment::where('status', 'paid')->where('paid_at', '>=', now()->subDays(30))
                ->selectRaw('currency, SUM(amount) as total')->groupBy('currency')->pluck('total', 'currency')
                ->map(fn ($total, $currency) => money((int) $total, $currency))->values(),
            'health' => [
                'wallet_failed' => WalletSyncJob::where('status', 'failed')->count(),
                'failed_jobs' => DB::table('failed_jobs')->count(),
                'pending_jobs' => DB::table('jobs')->count(),
                'apple_ready' => $apple->missingRequirements() === [],
                'google_ready' => $google->missingRequirements() === [],
            ],
            'new_tenants' => Tenant::with('subscription.plan')->latest()->limit(6)->get()->map(fn (Tenant $t) => $this->presentTenant($t))->values(),
        ]);
    }

    public function tenants(Request $request): JsonResponse
    {
        $this->context->set(null);
        $page = Tenant::with('subscription.plan')->withCount(['customers', 'programs', 'users'])
            ->when($request->query('q'), fn ($q, $term) => $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")->orWhere('slug', 'like', "%{$term}%")))
            ->when($request->query('status'), fn ($q, $s) => $q->whereHas('subscription', fn ($w) => $w->where('status', $s)))
            ->latest()->paginate(25);

        return $this->ok(['items' => collect($page->items())->map(fn (Tenant $t) => $this->presentTenant($t) + [
            'customers' => (int) $t->customers_count, 'programs' => (int) $t->programs_count, 'users' => (int) $t->users_count,
        ])->values(), 'page' => $page->currentPage(), 'has_more' => $page->hasMorePages(), 'total' => $page->total(),
            'statuses' => collect(Subscription::STATUSES)->map(fn ($label, $key) => ['key' => $key, 'label' => __($label)])->values()]);
    }

    public function tenant(int $id, PlanLimits $limits): JsonResponse
    {
        $this->context->set(null);
        $tenant = Tenant::with('subscription.plan')->findOrFail($id);
        $sub = $tenant->subscription;

        return $this->ok($this->presentTenant($tenant) + [
            'country' => $tenant->country, 'timezone' => $tenant->timezone,
            'subscription' => $sub ? ['status_label' => $sub->statusLabel(), 'trial_ends_at' => $sub->trial_ends_at?->toIso8601String(),
                'current_period_end' => $sub->current_period_end?->toIso8601String(), 'operational' => $sub->isOperational()] : null,
            'usage' => collect($limits->usage($tenant))->map(fn ($used, $key) => ['key' => $key, 'label' => __(SubscriptionPlan::LIMITS[$key] ?? ($key === 'subaccounts' ? 'Sub-accounts' : ucfirst($key))),
                'used' => $used, 'limit' => $sub?->plan?->limit($key)])->values(),
            'users' => User::withoutGlobalScopes()->where('tenant_id', $tenant->id)->orderBy('name')->get()->map(fn (User $u) => [
                'name' => $u->name, 'email' => $u->email, 'role' => $u->roleLabel(), 'is_active' => (bool) $u->is_active,
                'last_login_at' => $u->last_login_at?->toIso8601String(),
            ])->values(),
            'payments' => SubscriptionPayment::where('tenant_id', $tenant->id)->latest('id')->limit(10)->get()->map(fn ($p) => [
                'amount' => money((int) $p->amount, $p->currency), 'status' => $p->status, 'method' => $p->method, 'paid_at' => $p->paid_at?->toIso8601String(),
            ])->values(),
            'web_path' => 'admin/tenants/'.$tenant->id,
        ]);
    }

    public function users(Request $request): JsonResponse
    {
        $this->context->set(null);
        $page = User::withoutGlobalScopes()->with('tenant:id,name')
            ->when($request->query('q'), fn ($q, $t) => $q->where(fn ($w) => $w->where('name', 'like', "%{$t}%")->orWhere('email', 'like', "%{$t}%")))
            ->orderByDesc('is_superadmin')->latest()->paginate(30);

        return $this->ok(['items' => collect($page->items())->map(fn (User $u) => [
            'id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->roleLabel(), 'tenant' => $u->tenant?->name,
            'is_superadmin' => (bool) $u->is_superadmin, 'is_active' => (bool) $u->is_active, 'last_login_at' => $u->last_login_at?->toIso8601String(),
        ])->values(), 'page' => $page->currentPage(), 'has_more' => $page->hasMorePages(), 'total' => $page->total()]);
    }

    public function plans(): JsonResponse
    {
        $this->context->set(null);

        return $this->ok(SubscriptionPlan::withCount('subscriptions')->orderBy('sort')->get()->map(fn (SubscriptionPlan $p) => [
            'id' => $p->id, 'name' => $p->name, 'price' => money((int) $p->price, $p->currency), 'interval' => $p->interval,
            'trial_days' => (int) $p->trial_days, 'subscriptions' => (int) $p->subscriptions_count, 'is_active' => (bool) ($p->is_active ?? true),
        ])->values());
    }

    /** Ver un negocio desde la app (solo lectura). Mismo requisito que en el panel: motivo de 10 caracteres o más, auditado. */
    public function startSupport(Request $request): JsonResponse
    {
        $data = $request->validate([
            'tenant_id' => ['required', 'integer'],
            'reason' => ['required', 'string', 'min:10', 'max:300'],
        ], [], ['reason' => __('reason')]);
        $tenant = Tenant::with('subscription.plan')->findOrFail($data['tenant_id']);
        $request->attributes->get('staff_token')->forceFill(['support_tenant_id' => $tenant->id])->save();
        audit('support.access_started', $tenant, ['reason' => $data['reason'], 'via' => 'app'], $tenant->id);
        $this->context->set($tenant);

        return $this->ok(app(StaffAppController::class)->session($request->user()));
    }

    public function endSupport(Request $request): JsonResponse
    {
        $token = $request->attributes->get('staff_token');
        if ($token->support_tenant_id) {
            audit('support.access_ended', Tenant::find($token->support_tenant_id), ['via' => 'app'], $token->support_tenant_id);
            $token->forceFill(['support_tenant_id' => null])->save();
        }
        $this->context->set(null);

        return $this->ok(app(StaffAppController::class)->session($request->user()));
    }

    private function presentTenant(Tenant $t): array
    {
        return ['id' => $t->id, 'name' => $t->name, 'slug' => $t->slug, 'email' => $t->email, 'currency' => $t->currency,
            'plan' => $t->subscription?->plan?->name, 'status' => $t->subscription?->status, 'status_label' => $t->subscription?->statusLabel(),
            'is_agency' => $t->isAgency(), 'created_at' => $t->created_at?->toIso8601String()];
    }

    private function ok(mixed $data): JsonResponse
    {
        return response()->json(['data' => $data]);
    }
}
