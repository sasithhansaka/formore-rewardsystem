<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPlan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PlanController extends Controller
{
    public function index()
    {
        return view('admin.plans.index', [
            'plans' => SubscriptionPlan::withCount(['subscriptions', 'payments'])->orderBy('sort')->get(),
            'trialPlanCode' => platform_setting('trial_plan_code', 'pro'),
        ]);
    }

    public function create()
    {
        return view('admin.plans.form', ['plan' => new SubscriptionPlan(['currency' => 'USD', 'interval' => 'month', 'trial_days' => 14, 'limits' => [], 'features' => []])]);
    }

    public function store(Request $request)
    {
        $plan = SubscriptionPlan::create($this->data($request));
        audit('plan.created', $plan, [], null);

        \App\Seo\LlmsGenerator::refreshQuietly(); // llms.txt lleva el nombre, la descripción, los planes y el contacto

        return redirect()->route('admin.plans.index')->with('success', __('Plan created.'));
    }

    public function edit(SubscriptionPlan $plan)
    {
        return view('admin.plans.form', compact('plan'));
    }

    public function update(Request $request, SubscriptionPlan $plan)
    {
        $plan->update($this->data($request, $plan));
        audit('plan.updated', $plan, ['changes' => array_keys($plan->getChanges())], null);

        \App\Seo\LlmsGenerator::refreshQuietly();

        return redirect()->route('admin.plans.index')->with('success', __('Plan updated.'));
    }

    /** Solo se borran planes sin uso: con negocios o pagos se desactivan (el historial depende de ellos). */
    public function destroy(SubscriptionPlan $plan)
    {
        if ($reason = self::deleteBlockedReason($plan)) {
            return redirect()->route('admin.plans.index')->with('error', $reason);
        }
        audit('plan.deleted', null, ['code' => $plan->code, 'name' => $plan->name], null);
        $plan->delete();

        \App\Seo\LlmsGenerator::refreshQuietly();

        return redirect()->route('admin.plans.index')->with('success', __('Plan deleted.'));
    }

    /** Por qué no se puede borrar el plan, o null si se puede. */
    public static function deleteBlockedReason(SubscriptionPlan $plan): ?string
    {
        return match (true) {
            $plan->subscriptions()->withoutGlobalScopes()->exists() => __('This plan has businesses. Move them to another plan or untick “Available for new subscriptions” to retire it.'),
            $plan->payments()->withoutGlobalScopes()->exists() => __('This plan appears in the payment history. Untick “Available for new subscriptions” to retire it.'),
            $plan->code === platform_setting('trial_plan_code', 'pro') => __('This is the trial plan for new sign-ups. Choose another one in Superadmin › Settings first.'),
            $plan->is_active && ! SubscriptionPlan::where('is_active', true)->whereKeyNot($plan->id)->exists() => __('Keep at least one active plan for new sign-ups.'),
            default => null,
        };
    }

    private function data(Request $request, ?SubscriptionPlan $plan = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'alpha_dash', 'max:40', Rule::unique('subscription_plans')->ignore($plan?->id)],
            'name' => ['required', 'string', 'max:80'],
            'price' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', 'size:3'],
            'interval' => ['required', Rule::in(['month', 'year'])],
            'trial_days' => ['required', 'integer', 'min:0', 'max:90'],
            'limits' => ['array'], 'limits.*' => ['nullable', 'integer', 'min:0'],
            'extra_subaccount_price' => ['nullable', 'numeric', 'min:0'],
            'features' => ['nullable', 'array'], 'features.*' => [Rule::in(array_keys(SubscriptionPlan::features()))],
            'is_active' => ['boolean'],
            'sort' => ['nullable', 'integer'],
        ]);
        $data['price'] = (int) round($data['price'] * 100);
        $data['currency'] = strtoupper($data['currency']);
        // Claves del formulario sobre las que ya tenga el plan (las demás se conservan).
        $data['limits'] = array_merge($plan?->limits ?? [], collect(SubscriptionPlan::LIMITS)->keys()->push('subaccounts')
            ->mapWithKeys(fn ($k) => [$k => isset($data['limits'][$k]) && $data['limits'][$k] !== '' ? (int) $data['limits'][$k] : null])->all(), [
                'extra_subaccount_price' => isset($data['extra_subaccount_price']) ? (int) round($data['extra_subaccount_price'] * 100) : null,
            ]);
        unset($data['extra_subaccount_price']);
        // Las funciones de un módulo apagado no salen en el formulario: el plan las conserva para cuando se vuelva a encender.
        $data['features'] = array_values(array_unique([...$data['features'] ?? [], ...array_diff($plan?->features ?? [], array_keys(SubscriptionPlan::features()))]));

        return $data;
    }
}
