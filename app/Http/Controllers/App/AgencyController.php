<?php

namespace App\Http\Controllers\App;

use App\Agency\AgencyMetrics;
use App\Billing\PayPal;
use App\Billing\PlanLimits;
use App\Billing\TenantProvisioner;
use App\Http\Controllers\Controller;
use App\Loyalty\LoyaltyException;
use App\Loyalty\ProgramCopier;
use App\Models\LoyaltyProgram;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Panel de franquicia: indicadores de todas las subcuentas, alta de subcuentas, entrar a administrar una
 * subcuenta y copiar programas (plantillas) de la agencia a sus subcuentas. En estas rutas tenant() es
 * siempre la agencia (SetTenantContext); los datos de cada subcuenta solo se leen filtrando por sus ids.
 */
class AgencyController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [function (Request $request, Closure $next) {
            abort_unless(tenant()?->isAgency(), 403, __('Your plan does not include agency sub-accounts.'));

            return $next($request);
        }];
    }

    public function dashboard(Request $request)
    {
        $metrics = $this->metrics($request);
        $rows = $metrics->byChild();
        $agency = tenant();

        return view('app.agency.dashboard', [
            'metrics' => $metrics,
            'totals' => $metrics->totals($rows),
            'daily' => $metrics->dailyPurchases(),
            'childrenCount' => $rows->count(),
            'seats' => $agency->subaccountSeats(),
        ]);
    }

    public function leaderboard(Request $request)
    {
        $sort = $request->validate(['orden' => ['nullable', Rule::in(['purchases', 'revenue', 'new_customers'])]])['orden'] ?? 'purchases';
        $metrics = $this->metrics($request);
        $rows = $metrics->byChild();

        return view('app.agency.leaderboard', [
            'metrics' => $metrics,
            // Importes de monedas distintas no se comparan: se ordena dentro de cada moneda.
            'rows' => ($sort === 'revenue' ? $rows->sortBy([['tenant.currency', 'asc'], ['revenue', 'desc']]) : $rows->sortByDesc($sort))->values(),
            'sort' => $sort,
        ]);
    }

    public function subaccounts()
    {
        $agency = tenant();

        return view('app.agency.subaccounts', [
            'agency' => $agency,
            'children' => $agency->children()->with(['subscription.plan', 'subscription.agencySubscription'])->orderBy('name')->get(),
            'seats' => $agency->subaccountSeats(),
            'extraPrice' => $agency->subscription?->plan?->limit('extra_subaccount_price'),
        ]);
    }

    public function storeSubaccount(Request $request, TenantProvisioner $provisioner)
    {
        $agency = tenant();
        $request->merge(['owner_email' => Str::lower(trim((string) $request->input('owner_email'))) ?: null]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'owner_name' => ['nullable', 'required_with:owner_email', 'string', 'max:120'],
            'owner_email' => ['nullable', 'required_with:owner_name', 'email', 'max:190', 'unique:users,email'],
        ], [], ['name' => __('business name'), 'owner_name' => __('owner name'), 'owner_email' => __('owner email')]);
        $plan = $this->subaccountPlan();

        [$child, $owner] = DB::transaction(function () use ($agency, $data, $plan, $provisioner) {
            Tenant::whereKey($agency->id)->lockForUpdate()->first(); // altas simultáneas de la misma agencia, en fila
            if ($agency->seatsUsed() >= ($seats = $agency->subaccountSeats())) {
                throw ValidationException::withMessages(['name' => $this->seatsMessage($agency, $seats)]);
            }

            return $provisioner->provision(
                ['name' => $data['name'], 'email' => $data['owner_email'] ?? null, 'country' => $agency->country, 'currency' => $agency->currency,
                    'timezone' => $agency->timezone, 'parent_tenant_id' => $agency->id],
                empty($data['owner_email']) ? null : ['name' => $data['owner_name'], 'email' => $data['owner_email'], 'password' => Str::password(32)],
                $plan,
                'active',
            );
        });

        // El propietario define su contraseña con el enlace (no se busca por el broker: el usuario es de otra empresa).
        $owner?->sendPasswordResetNotification(Password::createToken($owner));
        $this->auditBoth('agency.subaccount_created', $agency, $child, ['plan' => $plan->code, 'owner' => $owner?->email]);

        return redirect()->route('app.agency.subaccounts')->with('success', __('Sub-account “:name” created.', ['name' => $child->name]).($owner ? ' '.__('We sent the owner a link to set their password.') : ''));
    }

    public function enter(Request $request, Tenant $child)
    {
        $agency = tenant();
        abort_unless((int) $child->parent_tenant_id === $agency->id, 404);

        $request->session()->put('acting_tenant_id', $child->id);
        $this->auditBoth('agency.subaccount_entered', $agency, $child);

        return redirect()->route('app.dashboard')->with('success', __('You are now managing “:name”. Everything you do is logged.', ['name' => $child->name]));
    }

    public function leave(Request $request)
    {
        $agency = tenant();
        if ($child = $agency->children()->find($request->session()->pull('acting_tenant_id'))) {
            $this->auditBoth('agency.subaccount_left', $agency, $child);
        }

        return redirect()->route('app.agency.subaccounts')->with('success', __('You are back in your agency.'));
    }

    public function cards()
    {
        return view('app.agency.cards', [
            'programs' => LoyaltyProgram::where('status', '!=', 'archived')->withCount(['rewards', 'tiers', 'rules'])->orderBy('name')->get(),
            'children' => tenant()->children()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /** Copia el programa (configuración, diseño, recompensas, niveles y reglas) como borrador en cada subcuenta marcada. */
    public function assign(Request $request, LoyaltyProgram $program, PlanLimits $limits, ProgramCopier $copier)
    {
        $agency = tenant();
        $data = $request->validate([
            'children' => ['required', 'array', 'min:1'],
            'children.*' => ['integer', 'distinct', Rule::exists('tenants', 'id')->where('parent_tenant_id', $agency->id)],
        ], ['children.required' => __('Select at least one sub-account.')], ['children.*' => __('sub-account')]);

        $done = $skipped = [];
        foreach ($agency->children()->with('subscription.plan')->whereKey($data['children'])->orderBy('name')->get() as $child) {
            try {
                $limits->assertCanAdd($child, 'programs');
            } catch (LoyaltyException) {
                $skipped[] = $child->name;

                continue;
            }
            $copy = $copier->copy($program, $child);
            audit('agency.program_received', $copy, ['template_id' => $program->id, 'agency_id' => $agency->id, 'agency' => $agency->name], $child->id);
            $done[$child->id] = $child->name;
        }
        audit('agency.program_assigned', $program, ['children' => array_keys($done), 'skipped' => $skipped]);

        $response = back();
        if ($done) {
            $copied = ['program' => $program->name, 'count' => count($done), 'names' => implode(', ', $done)];
            $response->with('success', count($done) === 1
                ? __('We copied “:program” as a draft to :count sub-account: :names. Each business reviews it and activates it from its panel.', $copied)
                : __('We copied “:program” as a draft to :count sub-accounts: :names. Each business reviews it and activates it from its panel.', $copied));
        }
        if ($skipped) {
            $response->with('warning', __('Not copied to :names: they reached the program limit of their plan.', ['names' => implode(', ', $skipped)]));
        }

        return $response;
    }

    private function metrics(Request $request): AgencyMetrics
    {
        $f = $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date']]);
        $metrics = new AgencyMetrics(tenant(), $f['from'] ?? null, $f['to'] ?? null);
        if ($metrics->from->diffInDays($metrics->to) > 366) {
            throw ValidationException::withMessages(['from' => __('Choose a period of one year at most.')]);
        }

        return $metrics;
    }

    /** Plan de cada subcuenta: Empresarial o, si no existe, el plan de comercio de mayor orden. */
    private function subaccountPlan(): SubscriptionPlan
    {
        return SubscriptionPlan::where('is_active', true)->where('code', 'empresarial')->first()
            ?? SubscriptionPlan::where('is_active', true)->where('code', 'not like', 'agencia%')->orderByDesc('sort')->get()
                ->first(fn (SubscriptionPlan $p) => ! $p->limit('subaccounts'))
            ?? throw ValidationException::withMessages(['name' => __('The platform does not have a plan for sub-accounts yet. Contact support.')]);
    }

    private function seatsMessage(Tenant $agency, int $seats): string
    {
        $online = PayPal::enabled();
        if ($seats === 0) {
            return __('Your plan does not include sub-account seats.').' '.($online ? __('Switch to an agency plan in Plan & billing.') : __('Contact support to switch to an agency plan.'));
        }
        $extra = $agency->subscription?->plan?->limit('extra_subaccount_price');
        $price = ['price' => $extra ? money($extra, $agency->subscription->plan->currency) : null];

        return __('You are already using your :seats sub-account seats.', ['seats' => $seats]).' '
            .match (true) {
                ! $extra => __('Contact support to increase it.'),
                $online => __('Each additional sub-account costs :price per month: buy it in Plan & billing.', $price),
                default => __('Each additional sub-account costs :price per month: request it from support.', $price),
            };
    }

    /** Queda en la auditoría de la agencia y en la de la subcuenta. */
    private function auditBoth(string $action, Tenant $agency, Tenant $child, array $data = []): void
    {
        foreach ([$agency->id, $child->id] as $tenantId) {
            audit($action, $child, $data + ['agency_id' => $agency->id, 'child_id' => $child->id], $tenantId);
        }
    }
}
