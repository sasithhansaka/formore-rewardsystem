<?php

namespace App\Http\Controllers\App;

use App\Billing\CheckoutToken;
use App\Billing\PayPal;
use App\Billing\PlanLimits;
use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Support\Marketing;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Pago del plan con PayPal (cuenta PayPal o tarjeta, siempre dentro de PayPal), en tres pasos:
 *  1. checkout: el servidor arma el resumen (plan, ciclo, monto, periodo) y un token cifrado de un solo pago.
 *  2. create:   con ese token crea el pago local pendiente y su orden en PayPal (mismo token → misma orden).
 *  3. capture:  captura, verifica monto/moneda/clave y, en una transacción con bloqueo, activa o extiende el plan.
 * Funciona aunque la cuenta esté en solo lectura (es la forma de reactivarla), salvo suspensión de soporte.
 */
class PayPalController extends Controller
{
    public const CYCLE_MONTHS = ['month' => 1, 'quarter' => 3, 'year' => 12];

    public const MAX_OPEN_ORDERS_PER_HOUR = 5;

    /** billing_cycle de una compra de asientos de subcuenta adicionales: sube el límite del periodo en curso, no lo cambia. */
    public const SEATS = 'seats';

    public const MAX_SEATS_PER_PURCHASE = 50;

    /**
     * Planes que esta empresa puede pagar en línea: mensuales, en USD y con precio; su plan actual aunque ya no se venda.
     * Una agencia ve los de agencia; una empresa normal, los de comercio y los de agencia (al pagar uno pasa a ser agencia:
     * Tenant::isAgency() mira los asientos del plan).
     */
    public static function payablePlans(): Collection
    {
        $tenant = tenant();
        $plans = $tenant->isAgency() ? Marketing::agencyPlans() : Marketing::plans()->concat(Marketing::agencyPlans());
        $current = $tenant->subscription?->plan;
        if ($current && ! $plans->contains('id', $current->id)) {
            $plans->prepend($current);
        }

        return $plans->filter(fn (SubscriptionPlan $p) => $p->currency === PayPal::CURRENCY && $p->price > 0 && $p->interval === 'month')->values();
    }

    /** Motivo por el que no se puede pasar a este plan (lo que ya usa supera sus límites), o null. */
    public static function blockedReason(Tenant $tenant, SubscriptionPlan $plan): ?string
    {
        $usage = app(PlanLimits::class)->usage($tenant);
        foreach (SubscriptionPlan::LIMITS as $key => $label) {
            $limit = $plan->limit($key);
            if ($limit !== null && $usage[$key] > $limit) {
                return __('You use :used :label and this plan allows :limit.', ['used' => $usage[$key], 'label' => mb_strtolower(__($label)), 'limit' => $limit]);
            }
        }
        // Más subcuentas que las del plan: el pago incluye los asientos adicionales (seatsFor()), si el plan los vende.
        if ($tenant->isAgency() && $usage['subaccounts'] > (int) $plan->limit('subaccounts') && ! $plan->limit('extra_subaccount_price')) {
            return __('You have :count sub-accounts and this plan includes :included.', ['count' => $usage['subaccounts'], 'included' => (int) $plan->limit('subaccounts')]);
        }

        return null;
    }

    /** Asientos adicionales que incluye el pago de un plan: las subcuentas que ya usa por encima de las del plan. */
    public static function seatsFor(Tenant $tenant, SubscriptionPlan $plan): int
    {
        return $plan->limit('extra_subaccount_price') ? max(0, $tenant->seatsUsed() - (int) $plan->limit('subaccounts')) : 0;
    }

    /**
     * Monto en centavos. Plan: precio del ciclo + asientos adicionales × precio mensual × meses del ciclo (sin descuento).
     * Solo asientos (SEATS): asientos × precio mensual × meses que faltan del periodo pagado (mes empezado = mes completo).
     */
    public static function amount(Subscription $subscription, SubscriptionPlan $plan, string $cycle, int $seats): int
    {
        $months = $cycle === self::SEATS ? max(1, (int) ceil(now()->diffInMonths($subscription->current_period_end))) : self::CYCLE_MONTHS[$cycle];

        return ($cycle === self::SEATS ? 0 : Marketing::cyclePrice($plan, $cycle)) + $seats * (int) $plan->limit('extra_subaccount_price') * $months;
    }

    /** Por qué no puede comprar asientos adicionales ahora (se compran para un periodo pagado vigente), o null. */
    public static function seatsProblem(Tenant $tenant, Subscription $subscription): ?string
    {
        if (! $tenant->isAgency() || ! $subscription->plan?->limit('extra_subaccount_price') || $subscription->plan->currency !== PayPal::CURRENCY) {
            return __('Your plan does not include additional sub-accounts.');
        }
        if ($subscription->status !== 'active' || ! $subscription->current_period_end?->isFuture()) {
            return __('Additional sub-accounts are bought for a current paid period. Pay for your plan: the payment includes the sub-accounts you already use.');
        }

        return null;
    }

    public static function seatsLabel(int $seats): string
    {
        return $seats === 1 ? __('1 additional sub-account') : __(':count additional sub-accounts', ['count' => $seats]);
    }

    /** 1. Resumen del pago + token cifrado. */
    public function checkout(Request $request)
    {
        $this->guard();
        $data = $request->validate([
            'plan_id' => ['required', 'integer', Rule::in(self::payablePlans()->pluck('id'))],
            'cycle' => ['required', Rule::in(array_keys(self::CYCLE_MONTHS))],
        ], ['plan_id.in' => __('That plan cannot be paid online.')]);
        $tenant = tenant();
        $plan = SubscriptionPlan::findOrFail($data['plan_id']);
        if ($reason = self::blockedReason($tenant, $plan)) {
            throw ValidationException::withMessages(['plan_id' => $reason]);
        }
        $subscription = $tenant->subscription;
        $seats = self::seatsFor($tenant, $plan);
        $amount = self::amount($subscription, $plan, $data['cycle'], $seats);
        $paidUntil = $subscription->current_period_end?->isFuture() ? $subscription->current_period_end : null;
        $planChange = $paidUntil !== null && $subscription->subscription_plan_id !== $plan->id;
        [$start, $end] = self::period($subscription, $plan->id, $data['cycle']);
        $tz = $tenant->timezone;

        return response()->json([
            'token' => CheckoutToken::issue($tenant, $request->user(), $plan, $data['cycle'], $amount, $planChange, $seats),
            'summary' => [
                'plan' => $plan->name.($seats ? ' + '.self::seatsLabel($seats) : ''),
                'cycle' => __(Marketing::CYCLES[$data['cycle']]),
                'amount' => money($amount, PayPal::CURRENCY),
                'currency' => PayPal::CURRENCY,
                'period' => $start->timezone($tz)->format('d/m/Y').' — '.$end->timezone($tz)->format('d/m/Y'),
                'change_warning' => $planChange
                    ? __('You have :current paid until :date. If you switch to :plan, the new plan starts today and that time is neither carried over nor refunded.',
                        ['current' => $subscription->plan->name, 'date' => $paidUntil->timezone($tz)->format('d/m/Y'), 'plan' => $plan->name])
                    : null,
            ],
            'expires_in' => CheckoutToken::TTL_SECONDS,
        ]);
    }

    /** 1b. Resumen de una compra de subcuentas adicionales (agencia) hasta el fin del periodo pagado + token. Sigue en create(). */
    public function seats(Request $request)
    {
        $this->guard();
        $data = $request->validate(['seats' => ['required', 'integer', 'min:1', 'max:'.self::MAX_SEATS_PER_PURCHASE]], [], ['seats' => __('additional sub-accounts')]);
        $tenant = tenant();
        $subscription = $tenant->subscription;
        if ($problem = self::seatsProblem($tenant, $subscription)) {
            throw ValidationException::withMessages(['seats' => $problem]);
        }
        $plan = $subscription->plan;
        $amount = self::amount($subscription, $plan, self::SEATS, $data['seats']);
        $tz = $tenant->timezone;

        return response()->json([
            'token' => CheckoutToken::issue($tenant, $request->user(), $plan, self::SEATS, $amount, false, $data['seats']),
            'summary' => [
                'plan' => self::seatsLabel($data['seats']).' · '.$plan->name,
                'cycle' => __('Until the end of your paid period'),
                'amount' => money($amount, PayPal::CURRENCY),
                'currency' => PayPal::CURRENCY,
                'period' => now()->timezone($tz)->format('d/m/Y').' — '.$subscription->current_period_end->timezone($tz)->format('d/m/Y'),
                'change_warning' => null,
            ],
            'expires_in' => CheckoutToken::TTL_SECONDS,
        ]);
    }

    /** 2. Orden de PayPal a partir del token (mismo token → misma orden; nunca dos pagos). */
    public function create(Request $request)
    {
        $this->guard();
        $tenant = tenant();
        $t = CheckoutToken::read($request->input('token'), $tenant, $request->user());
        if (! $t) {
            return response()->json(['code' => 'checkout_expired', 'message' => __('The summary expired or is not valid. Close it and tap Pay again.')], 419);
        }
        if ($t['x'] && ! $request->boolean('accept_change')) {
            throw ValidationException::withMessages(['accept_change' => __('Confirm that you understand the plan change.')]);
        }
        $plan = self::payablePlans()->firstWhere('id', $t['p']);
        $subscription = $tenant->subscription()->first(); // estado actual en la BD, no una relación ya cargada
        // Cambio de plan con tiempo pagado calculado con la suscripción de AHORA: un resumen viejo (otra pestaña, antes de
        // otro pago) no puede saltarse la advertencia.
        $liveChange = $subscription->current_period_end?->isFuture() && $subscription->subscription_plan_id !== $t['p'];
        // Si el plan dejó de venderse, cambió de precio, ya no alcanza, ahora sería un cambio no advertido o cambiaron las
        // subcuentas que cubre: resumen nuevo. Solo asientos: deben ser del plan vigente y con periodo pagado.
        $stale = ! $plan || ($t['c'] === self::SEATS
            ? $subscription->subscription_plan_id !== $plan->id || self::seatsProblem($tenant, $subscription)
            : self::blockedReason($tenant, $plan) || ($liveChange && ! $t['x']) || $t['n'] !== self::seatsFor($tenant, $plan));
        if ($stale || self::amount($subscription, $plan, $t['c'], $t['n']) !== $t['a']) {
            return response()->json(['code' => 'checkout_changed', 'message' => __('Your plan or the price changed since you opened the summary. Close it and tap Pay again.')], 409);
        }

        $existing = SubscriptionPayment::where('provider_key', $t['k'])->first();
        if ($existing) {
            return $existing->status === 'pending' && $existing->reference
                ? response()->json(['id' => $existing->reference])
                : response()->json(['code' => 'checkout_used', 'message' => __('This summary was already used. Close it and tap Pay again.')], 409);
        }
        // Un pago en revisión de PayPal todavía puede acreditarse: no se abre otro hasta que se resuelva.
        if (SubscriptionPayment::where('method', 'paypal')->where('status', 'pending')->whereNotNull('provider_capture_id')->exists()) {
            return response()->json(['code' => 'payment_under_review', 'message' => __('You already have a payment under review with PayPal. Wait for it to be confirmed before paying again.')], 409);
        }
        // Tope de órdenes abiertas por empresa: evita llenar PayPal (y la conciliación) de órdenes abandonadas.
        if (SubscriptionPayment::where('method', 'paypal')->where('status', 'pending')->whereNull('provider_capture_id')
            ->where('created_at', '>=', now()->subHour())->count() >= self::MAX_OPEN_ORDERS_PER_HOUR) {
            return response()->json(['code' => 'too_many_orders', 'message' => __('You opened several unfinished payments. Wait a few minutes and try again.')], 429);
        }
        try {
            $payment = SubscriptionPayment::create([
                'tenant_id' => $tenant->id, 'subscription_id' => $subscription->id, 'subscription_plan_id' => $plan->id,
                'billing_cycle' => $t['c'], 'extra_seats' => $t['n'], 'amount' => $t['a'], 'currency' => PayPal::CURRENCY, 'provider_key' => $t['k'],
                'status' => 'pending', 'method' => 'paypal', 'recorded_by' => $request->user()->id,
            ]);
        } catch (UniqueConstraintViolationException) {
            return response()->json(['code' => 'checkout_used', 'message' => __('This summary is already being used. Wait a few seconds.')], 409);
        }
        try {
            $payment->update(['reference' => PayPal::createOrder($payment, platform_name().' — '.($t['c'] === self::SEATS
                ? __(':seats (:plan plan)', ['seats' => self::seatsLabel($t['n']), 'plan' => $plan->name])
                : __(':plan plan (:cycle)', ['plan' => $plan->name, 'cycle' => __(Marketing::CYCLES[$t['c']])]).($t['n'] ? ' + '.self::seatsLabel($t['n']) : '')))]);
        } catch (\Throwable $e) {
            report($e);
            $payment->delete(); // sin orden no hubo intento de cobro; el mismo token puede reintentar
            return response()->json(['message' => __('PayPal could not start the payment. Try again.')], 502);
        }
        audit('subscription.paypal_started', $payment, ['plan' => $plan->code, 'cycle' => $t['c'], 'amount' => $payment->amount, 'seats' => $t['n']]);

        return response()->json(['id' => $payment->reference]);
    }

    /** 3. Captura y activación. */
    public function capture(string $paypalId)
    {
        $this->guard(allowAdminSuspension: true); // si ya pagó, se confirma lo cobrado (activate() respeta la suspensión)
        $payment = SubscriptionPayment::where('method', 'paypal')->where('reference', $paypalId)->firstOrFail(); // otra empresa → 404
        if ($payment->status === 'paid') {
            return response()->json(['status' => 'paid', 'message' => __('Payment confirmed.')]);
        }
        try {
            $result = PayPal::capture($payment);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['message' => __(self::DONT_PAY_AGAIN).' '.__('Reference: :reference.', ['reference' => $paypalId])], 502);
        }

        return match ($result['state']) {
            'completed' => $result['id']
                ? response()->json(['status' => 'paid', 'message' => __(self::ACTIVATION_MESSAGES[self::activate($payment, $result['id'])])])
                : response()->json(['code' => 'in_progress', 'message' => __('The payment is still being processed…')], 409),
            'pending' => tap(response()->json(['status' => 'pending', 'message' => __('PayPal is reviewing the payment. We will activate your plan as soon as it is confirmed; you do not need to pay again.')], 202),
                fn () => SubscriptionPayment::whereKey($payment->id)->where('status', 'pending')->update(['provider_capture_id' => $result['id']])),
            'declined' => response()->json(['code' => 'instrument_declined', 'message' => __('The card was declined. Try another card or your PayPal account.')], 422),
            'failed' => tap(response()->json(['code' => 'payment_failed', 'message' => __('PayPal declined the payment. Close this summary and tap Pay again to try another payment method.')], 402),
                fn () => self::markFailed($payment)),
            'retry' => response()->json(['code' => 'in_progress', 'message' => __('The payment is still being processed…')], 409),
            default => tap(response()->json(['code' => 'under_review', 'message' => __('PayPal responded with a charge that does not match this payment. We will review it and contact you: do not pay again.')], 402),
                function () use ($payment, $result) {
                    self::markFailed($payment);
                    Log::critical('PayPal: captura que no coincide con el pago', ['payment' => $payment->id, 'order' => $payment->reference, 'capture' => $result['id']]);
                    audit('subscription.paypal_mismatch', $payment, ['reference' => $payment->reference, 'capture' => $result['id']]);
                }),
        };
    }

    // Textos en inglés: se traducen con __() al responder.
    public const DONT_PAY_AGAIN = 'We could not confirm the payment yet. Do not pay again: if PayPal charged it, your plan will activate on its own in a few minutes.';

    public const ACTIVATION_MESSAGES = [
        'activated' => 'Payment confirmed. Your plan is now active.',
        'already' => 'Payment confirmed.',
        'held' => 'Payment received and period recorded. Your account is still suspended by support: contact us to reactivate it.',
        'conflict' => 'Payment received. Since you later paid for another plan, support will apply this payment as a credit or refund and will contact you.',
        'seats' => 'Payment confirmed. You can now create your additional sub-accounts.',
    ];

    /**
     * Acredita una captura verificada, una sola vez por pago y por captura (filas bloqueadas, provider_capture_id único).
     * La usan la captura en línea y la conciliación (paypal:reconcile). Devuelve:
     *  - activated: plan activado o extendido.
     *  - held: pagado y periodo registrado, pero la suspensión de soporte se mantiene (pagar no la levanta).
     *  - conflict: después de crear este pago se pagó OTRO plan que sigue vigente; el pago queda cobrado y registrado para
     *    que soporte lo acredite o reembolse, sin pisar el plan vigente (p. ej. una captura en revisión que llega tarde).
     *  - seats: subcuentas adicionales sumadas al periodo en curso (no cambia plan ni periodo).
     *  - already: ya estaba acreditado.
     */
    public static function activate(SubscriptionPayment $payment, string $captureId): string
    {
        return DB::transaction(function () use ($payment, $captureId) {
            $payment = SubscriptionPayment::withoutGlobalScopes()->lockForUpdate()->findOrFail($payment->id);
            if ($payment->status === 'paid' || SubscriptionPayment::withoutGlobalScopes()->where('provider_capture_id', $captureId)->whereKeyNot($payment->id)->exists()) {
                return 'already';
            }
            $subscription = Subscription::withoutGlobalScopes()->with('tenant')->lockForUpdate()->findOrFail($payment->subscription_id);
            $tz = $subscription->tenant->timezone;
            $paidFields = ['status' => 'paid', 'paid_at' => now(), 'provider_capture_id' => $captureId, 'notes' => __('PayPal capture :id', ['id' => $captureId])];

            $laterOtherPlan = $subscription->subscription_plan_id !== $payment->subscription_plan_id && $subscription->current_period_end?->isFuture()
                && SubscriptionPayment::withoutGlobalScopes()->where('subscription_id', $subscription->id)->where('status', 'paid')
                    ->whereKeyNot($payment->id)->where('paid_at', '>=', $payment->created_at)->exists();
            if ($laterOtherPlan) {
                $payment->forceFill($paidFields + ['notes' => __('PayPal capture :id — pending credit or refund: another plan was paid afterwards.', ['id' => $captureId])])->save();
                Log::warning('PayPal: pago cobrado con otro plan vigente pagado después', ['payment' => $payment->id, 'subscription' => $subscription->id]);
                audit('subscription.paypal_conflict', $payment, ['capture' => $captureId, 'amount' => $payment->amount], $payment->tenant_id);

                return 'conflict';
            }

            if ($payment->billing_cycle === self::SEATS) {
                $payment->forceFill($paidFields + ['period_start' => now()->timezone($tz)->toDateString(), 'period_end' => $subscription->current_period_end?->timezone($tz)->toDateString()])->save();
                $subscription->forceFill(['extra_seats' => $subscription->extra_seats + $payment->extra_seats])->save();
                audit('subscription.seats_paid', $payment, ['capture' => $captureId, 'amount' => $payment->amount, 'seats' => $payment->extra_seats], $payment->tenant_id);

                return 'seats';
            }

            [$start, $end] = self::period($subscription, $payment->subscription_plan_id, $payment->billing_cycle);
            $payment->forceFill($paidFields + ['period_start' => $start->timezone($tz)->toDateString(), 'period_end' => $end->timezone($tz)->toDateString()])->save();
            $held = $subscription->suspended_reason === 'admin';
            // Los asientos adicionales se vuelven a contar con cada pago del plan (los que ya usa por encima de los incluidos).
            // ponytail: si renueva antes de tiempo, los asientos pagados y sin usar del periodo anterior se pierden al pagar.
            $subscription->forceFill([
                'subscription_plan_id' => $payment->subscription_plan_id, 'billing_cycle' => $payment->billing_cycle,
                'current_period_start' => $start, 'current_period_end' => $end, 'extra_seats' => $payment->extra_seats,
            ] + ($held ? [] : ['status' => 'active', 'suspended_at' => null, 'suspended_reason' => null, 'canceled_at' => null]))->save();
            audit($held ? 'subscription.paypal_paid_while_suspended' : 'subscription.paypal_paid', $payment,
                ['capture' => $captureId, 'amount' => $payment->amount, 'period_end' => $end->toIso8601String()], $payment->tenant_id);

            return $held ? 'held' : 'activated';
        });
    }

    /** Marca fallido solo si sigue pendiente: una respuesta tardía nunca convierte un pago cobrado en fallido. */
    public static function markFailed(SubscriptionPayment $payment): void
    {
        SubscriptionPayment::withoutGlobalScopes()->whereKey($payment->id)->where('status', 'pending')->update(['status' => 'failed']);
    }

    /**
     * Periodo que compra un pago. Mismo plan con tiempo pagado → se suma al final; en prueba → empieza al terminar la
     * prueba; cambio de plan o sin tiempo pagado → empieza hoy (sin prorrateo; el resumen lo advierte y pide confirmación).
     * ponytail: un fin de mes (31) se acorta al mes corto siguiente (28/30); anclar el día de cobro si llega a importar.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public static function period(Subscription $subscription, ?int $planId, ?string $cycle): array
    {
        $start = CarbonImmutable::now();
        if ($subscription->subscription_plan_id === $planId && $subscription->current_period_end?->isFuture()) {
            $start = CarbonImmutable::parse($subscription->current_period_end);
        } elseif ($subscription->status === 'trial' && $subscription->trial_ends_at?->isFuture()) {
            $start = CarbonImmutable::parse($subscription->trial_ends_at);
        }

        return [$start, $start->addMonthsNoOverflow(self::CYCLE_MONTHS[$cycle] ?? 1)];
    }

    /** Quién puede pagar: PayPal activo, empresa propia (no subcuenta) y sin suspensión de soporte. */
    private function guard(bool $allowAdminSuspension = false): void
    {
        abort_unless(PayPal::enabled(), 503, __('PayPal payments are not available right now.'));
        abort_if(tenant()->parent_tenant_id, 403, __('This sub-account is paid for by your agency.'));
        abort_if(! $allowAdminSuspension && tenant()->subscription?->suspended_reason === 'admin', 403,
            __('Support suspended this account. Contact us to reactivate it.'));
    }
}
