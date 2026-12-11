<?php

namespace App\Http\Controllers\App;

use App\Billing\PayPal;
use App\Billing\PlanLimits;
use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;

/**
 * Plan, uso de límites, pago del plan con PayPal, cancelar o reanudar el plan, historial de pagos y recibos.
 * No se guardan datos de tarjetas.
 */
class BillingController extends Controller
{
    public function __invoke(PlanLimits $limits)
    {
        $tenant = tenant();
        $plans = PayPalController::payablePlans();
        $subscription = $tenant->subscription;

        return view('app.billing', [
            'subscription' => $subscription,
            'usage' => $limits->usage($tenant),
            'plans' => $plans,
            // Planes a los que no puede pasar (lo que usa supera sus límites): se muestran sin botón y con el motivo.
            'blocked' => $plans->mapWithKeys(fn ($p) => [$p->id => PayPalController::blockedReason($tenant, $p)])->all(),
            'paypal' => PayPal::public(),
            'cancelable' => self::cancelable($subscription),
            // Agencia con periodo pagado: precio de una subcuenta adicional hasta el fin del periodo (null = no puede comprar).
            'seatPrice' => $tenant->isAgency() && ! PayPalController::seatsProblem($tenant, $subscription)
                ? PayPalController::amount($subscription, $subscription->plan, PayPalController::SEATS, 1) : null,
            // Intentos de PayPal sin cobro no son pagos (quedan en la auditoría); sí se listan los que PayPal está revisando.
            'payments' => SubscriptionPayment::with('plan')
                ->where(fn ($q) => $q->where('method', '!=', 'paypal')->orWhereIn('status', ['paid', 'refunded'])
                    ->orWhere(fn ($q) => $q->where('status', 'pending')->whereNotNull('provider_capture_id')))
                ->latest('id')->limit(24)->get(),
        ]);
    }

    /** «Cancelar mi plan»: no se renueva; sigue activo hasta el fin del periodo pagado, sin reembolso (política de reembolsos). */
    public function cancel()
    {
        $subscription = tenant()->subscription;
        abort_unless(self::cancelable($subscription), 403, __('Only a paid, current plan can be canceled.'));
        $subscription->forceFill(['canceled_at' => now()])->save();
        audit('subscription.cancel_scheduled', $subscription, ['ends_at' => $subscription->current_period_end->toIso8601String()]);

        return back()->with('success', __('You canceled your plan. It stays active until :date; after that the account becomes read-only. You can resume it before that date.',
            ['date' => $subscription->current_period_end->timezone(tenant()->timezone)->format('d/m/Y')]));
    }

    /** «Reanudar»: deshace la cancelación antes de que termine el periodo pagado. */
    public function resume()
    {
        $subscription = tenant()->subscription;
        abort_unless($subscription->cancelsAtPeriodEnd() && $subscription->current_period_end?->isFuture(), 403, __('There is no cancellation to resume.'));
        $subscription->forceFill(['canceled_at' => null])->save();
        audit('subscription.resumed', $subscription);

        return back()->with('success', __('You resumed your plan. Remember to pay for the next period before :date.', ['date' => $subscription->current_period_end->timezone(tenant()->timezone)->format('d/m/Y')]));
    }

    /** Recibo imprimible de un pago cobrado (el binding ya filtra por la empresa activa). */
    public function receipt(SubscriptionPayment $payment)
    {
        abort_unless($payment->status === 'paid' && $payment->tenant_id === tenant()->id, 404);

        return view('app.billing-receipt', ['payment' => $payment->load('plan'), 'tenant' => tenant()]);
    }

    /** Plan pagado y vigente de una empresa propia (no subcuenta), sin cancelación ni suspensión de soporte. */
    private static function cancelable(Subscription $subscription): bool
    {
        return ! tenant()->parent_tenant_id && $subscription->status === 'active' && $subscription->canceled_at === null
            && (bool) $subscription->current_period_end?->isFuture();
    }
}
