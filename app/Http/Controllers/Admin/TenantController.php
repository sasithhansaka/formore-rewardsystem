<?php

namespace App\Http\Controllers\Admin;

use App\Billing\PlanLimits;
use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantEraser;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TenantController extends Controller
{
    public function index(Request $request)
    {
        // users: el propietario activo, para el botón «Entrar» (autologin).
        $tenants = Tenant::with(['subscription.plan', 'subscription.agencySubscription', 'users' => fn ($q) => $q->where('role', 'owner')->where('is_active', true)->orderBy('id')])
            ->withCount(['customers', 'programs', 'users'])
            ->when($request->query('q'), fn ($q, $term) => $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")->orWhere('slug', 'like', "%{$term}%")))
            ->when($request->query('status'), fn ($q, $s) => $q->whereHas('subscription', fn ($w) => $w->where('status', $s)))
            ->latest()->paginate(25)->withQueryString();

        return view('admin.tenants.index', compact('tenants'));
    }

    public function show(Tenant $tenant, PlanLimits $limits)
    {
        $tenant->load('subscription.plan');

        return view('admin.tenants.show', [
            'tenant' => $tenant,
            'usage' => $limits->usage($tenant),
            'plans' => SubscriptionPlan::orderBy('sort')->pluck('name', 'id'),
            'payments' => SubscriptionPayment::where('tenant_id', $tenant->id)->latest('id')->get(),
            'users' => User::where('tenant_id', $tenant->id)->get(['id', 'tenant_id', 'name', 'email', 'role', 'is_superadmin', 'is_active', 'last_login_at']),
        ]);
    }

    public function updateSubscription(Request $request, Tenant $tenant)
    {
        $data = $request->validate([
            'subscription_plan_id' => ['required', 'exists:subscription_plans,id'],
            'status' => ['required', Rule::in(array_keys(Subscription::STATUSES))],
            'trial_ends_at' => ['nullable', 'date'],
            'current_period_end' => ['nullable', 'date'],
        ]);
        $sub = $tenant->subscription;
        $sub->fill($data + [
            'suspended_at' => $data['status'] === 'suspended' ? ($sub->suspended_at ?? now()) : null,
            // Suspensión de soporte: el comercio no puede levantarla pagando en línea.
            // Si ya estaba suspendida (prueba vencida, impago) y el admin solo edita otro dato, se conserva el motivo.
            'suspended_reason' => $data['status'] !== 'suspended' ? null : ($sub->status === 'suspended' ? ($sub->suspended_reason ?? 'admin') : 'admin'),
            'canceled_at' => $data['status'] === 'canceled' ? ($sub->canceled_at ?? now()) : null,
        ])->save();
        audit('subscription.updated', $sub, $data, $tenant->id);

        return back()->with('success', __('Subscription updated.'));
    }

    public function storePayment(Request $request, Tenant $tenant)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', 'size:3'],
            'status' => ['required', Rule::in(array_keys(SubscriptionPayment::STATUSES))],
            'method' => ['required', 'string', 'max:30'],
            'reference' => ['nullable', 'string', 'max:100'],
            'period_start' => ['nullable', 'date'],
            'period_end' => ['nullable', 'date', 'after_or_equal:period_start'],
            'notes' => ['nullable', 'string', 'max:500'],
            'activate' => ['boolean'],
        ]);
        $payment = SubscriptionPayment::create(['tenant_id' => $tenant->id, 'subscription_id' => $tenant->subscription->id, 'amount' => (int) round($data['amount'] * 100),
            'currency' => strtoupper($data['currency']), 'paid_at' => $data['status'] === 'paid' ? now() : null, 'recorded_by' => $request->user()->id]
            + collect($data)->only(['status', 'method', 'reference', 'period_start', 'period_end', 'notes'])->all());

        if ($request->boolean('activate') && $data['status'] === 'paid') {
            $tenant->subscription->fill(['status' => 'active', 'current_period_start' => $data['period_start'] ?? now(), 'current_period_end' => $data['period_end'] ?? now()->addMonth(), 'suspended_at' => null, 'suspended_reason' => null])->save();
        }
        audit('subscription.payment_recorded', $payment, ['amount' => $payment->amount, 'status' => $payment->status], $tenant->id);

        return back()->with('success', __('Payment recorded.'));
    }

    /** Acceso de soporte de solo lectura. Requiere motivo y queda auditado. */
    public function startSupport(Request $request, Tenant $tenant)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:10', 'max:300']], [], ['reason' => __('reason')]);
        $request->session()->put('support_tenant_id', $tenant->id);
        audit('support.access_started', $tenant, ['reason' => $data['reason']], $tenant->id);

        return redirect()->route('app.dashboard');
    }

    /** Borra la empresa con todos sus datos (las de prueba o demostración, o a pedido del comercio). Irreversible. */
    public function destroy(Request $request, Tenant $tenant, TenantEraser $eraser)
    {
        $request->validate(['confirm_slug' => ['required', Rule::in([$tenant->slug])]], ['confirm_slug.in' => __('Type the business identifier exactly.')]);
        try {
            $deleted = $eraser->erase($tenant);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        audit('admin.tenant_deleted', null, ['tenant_id' => $tenant->id, 'name' => $tenant->name, 'slug' => $tenant->slug, 'email' => $tenant->email, 'rows' => array_sum($deleted)]);

        return redirect()->route('admin.tenants.index')->with('success', __('You deleted :name with all its data.', ['name' => $tenant->name]));
    }

    public function endSupport(Request $request)
    {
        if ($id = $request->session()->pull('support_tenant_id')) {
            audit('support.access_ended', Tenant::find($id), [], $id);
        }

        return redirect()->route('admin.dashboard')->with('success', __('You left support mode.'));
    }
}
