<x-layouts.app :title="__('Plan & billing')">
    @php $plan = $subscription->plan; $tz = tenant()->timezone; @endphp
    <x-ui.page-header :title="__('Plan & billing')" :description="$paypal ? __('Pay or change your plan with PayPal: with your PayPal account or with a debit or credit card. The platform doesn’t store bank card details.') : __('To change plans or record a payment, contact support: the platform doesn’t store bank card details.')" />

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="card card-body">
            <p class="text-sm text-slate-500">{{ __('Current plan') }}</p>
            <p class="mt-1 text-2xl font-bold text-slate-900">{{ $plan->name }}</p>
            <p class="text-slate-600">{{ money($plan->price, $plan->currency) }} / {{ $plan->interval === 'year' ? __('year') : __('month') }}</p>
            <div class="mt-4 space-y-1 text-sm">
                <p>{{ __('Status:') }} <x-ui.badge :color="$subscription->isOperational() ? 'green' : 'red'">{{ __($subscription->statusLabel()) }}</x-ui.badge></p>
                @if ($subscription->trial_ends_at)<p class="text-slate-600">{{ __('Trial until: :date', ['date' => $subscription->trial_ends_at->timezone($tz)->format('d/m/Y')]) }}</p>@endif
                @if ($subscription->current_period_end)<p class="text-slate-600">{{ __('Paid period until: :date', ['date' => $subscription->current_period_end->timezone($tz)->format('d/m/Y')]) }}</p>@endif
                @if ($subscription->extra_seats)<p class="text-slate-600">{{ __('Additional paid sub-accounts: :count', ['count' => $subscription->extra_seats]) }}</p>@endif
                @if ($subscription->blockedByAgency())
                    <p class="font-medium text-red-700">{{ __('Agency sub-account: your agency’s subscription isn’t active, so this sub-account is read-only.') }}</p>
                @elseif (tenant()->parent_tenant_id)
                    <p class="text-slate-600">{{ __('Agency sub-account: it works while your agency’s subscription is active.') }}</p>
                @endif
            </div>
            {{-- Cancelar: no se renueva y sigue activo hasta el fin del periodo pagado, sin reembolso (legal/reembolsos). --}}
            @if ($subscription->cancelsAtPeriodEnd() && $subscription->current_period_end?->isFuture())
                <div class="mt-4 rounded-xl bg-amber-50 p-3 text-sm text-amber-900 ring-1 ring-amber-200">
                    <p>{{ __('You canceled your plan: it won’t renew. It stays active until :date and then the account becomes read-only.', ['date' => $subscription->current_period_end->timezone($tz)->format('d/m/Y')]) }}</p>
                    <form method="POST" action="{{ route('app.billing.resume') }}" class="mt-2">@csrf<button class="btn-secondary">{{ __('Resume') }}</button></form>
                </div>
            @elseif ($cancelable)
                <form method="POST" action="{{ route('app.billing.cancel') }}" class="mt-4"
                      data-confirm="{{ __('Your plan will stay active until :date and then the account will become read-only. The current period isn’t refunded. Cancel your plan?', ['date' => $subscription->current_period_end->timezone($tz)->format('d/m/Y')]) }}">
                    @csrf<button class="btn-ghost text-sm text-red-600">{{ __('Cancel my plan') }}</button>
                </form>
            @endif
            <p class="mt-4 text-sm text-slate-500">{{ __('Support: :email', ['email' => platform_setting('support_email', config('mail.from.address'))]) }}</p>
        </div>

        <div class="card card-body lg:col-span-2">
            <h2 class="font-semibold text-slate-900">{{ __('Plan usage') }}</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                @foreach (\App\Models\SubscriptionPlan::LIMITS + (tenant()->isAgency() ? ['subaccounts' => 'Sub-account seats'] : []) as $key => $label)
                    @php $limit = $key === 'subaccounts' ? tenant()->subaccountSeats() : $plan->limit($key); $used = $usage[$key]; $pct = $limit ? min(100, round($used / $limit * 100)) : 0; @endphp
                    <div>
                        <div class="flex justify-between text-sm"><span class="text-slate-600">{{ __($label) }}</span><span class="font-medium text-slate-900">{{ number_format($used) }} / {{ $limit === null ? '∞' : number_format($limit) }}</span></div>
                        <div class="mt-1.5 h-2 rounded-full bg-slate-100"><div class="h-2 rounded-full {{ $pct >= 90 ? 'bg-red-500' : 'bg-brand-500' }}" style="width: {{ $limit ? $pct : 3 }}%"></div></div>
                    </div>
                @endforeach
            </div>
            <h3 class="mt-6 text-sm font-semibold text-slate-900">{{ __('Included features') }}</h3>
            <div class="mt-2 flex flex-wrap gap-2">
                @foreach (\App\Models\SubscriptionPlan::features() as $key => $label)
                    <x-ui.badge :color="in_array($key, $plan->features) ? 'green' : 'slate'">{{ in_array($key, $plan->features) ? '✓' : '✕' }} {{ __($label) }}</x-ui.badge>
                @endforeach
            </div>
        </div>
    </div>

    {{--
        Pagar el plan: eliges plan y ciclo → «Pagar $X» en la tarjeta elegida → el servidor arma el resumen y un token
        cifrado de un solo pago → modal con PayPal (cuenta o tarjeta, dentro de PayPal). El modal solo se cierra con «Cerrar».
    --}}
    @if (tenant()->parent_tenant_id)
        <p class="card card-body mt-6 text-sm text-slate-600">{{ __('This sub-account isn’t paid separately: your agency’s subscription covers it.') }}</p>
    @elseif ($subscription->suspended_reason === 'admin')
        <p class="card card-body mt-6 text-sm text-red-700">{{ __('Support suspended this account. Write to us at :email to reactivate it.', ['email' => platform_setting('support_email', config('mail.from.address'))]) }}</p>
    @elseif ($plans->isNotEmpty())
        @php
            $cycles = \App\Support\Marketing::CYCLES;
            $cycleNow = array_key_exists($subscription->billing_cycle ?? '', $cycles) ? $subscription->billing_cycle : 'month';
            $planNow = $plans->first(fn ($p) => $p->id === $plan->id && ! $blocked[$p->id]) ?? $plans->first(fn ($p) => ! $blocked[$p->id]);
        @endphp
        <div class="card card-body mt-6" data-paypal-checkout
             data-checkout-url="{{ route('app.billing.paypal.checkout') }}" data-create-url="{{ route('app.billing.paypal.create') }}"
             data-capture-url="{{ route('app.billing.paypal.capture', 'PAYPAL_ID') }}" data-seats-url="{{ route('app.billing.paypal.seats') }}"
             @if ($paypal) data-client-id="{{ $paypal['client_id'] }}" data-currency="{{ $paypal['currency'] }}" @endif>
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h2 class="font-semibold text-slate-900">{{ __('Pay my plan') }}</h2>
                    <p class="mt-1 text-sm text-slate-500">{{ __('Prices in US dollars (USD). Choose how often you want to pay and the plan.') }}</p>
                </div>
                <fieldset class="flex rounded-xl bg-slate-100 p-1 text-sm">
                    <legend class="sr-only">{{ __('Payment cycle') }}</legend>
                    @foreach ($cycles as $key => $label)
                        <label class="cursor-pointer rounded-lg px-3 py-1.5 font-medium text-slate-600 has-[:checked]:bg-white has-[:checked]:text-slate-900 has-[:checked]:shadow-sm has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand-600">
                            <input type="radio" name="cycle" value="{{ $key }}" class="sr-only" @checked($key === $cycleNow)>
                            {{ __($label) }}@if ($key === 'quarter') <span class="text-emerald-700">−{{ (int) (\App\Support\Marketing::QUARTER_DISCOUNT * 100) }} %</span>@elseif ($key === 'year') <span class="text-emerald-700">{{ __(':count months free', ['count' => 12 - \App\Support\Marketing::YEAR_PAID_MONTHS]) }}</span>@endif
                        </label>
                    @endforeach
                </fieldset>
            </div>

            {{-- Una empresa normal ve los planes de comercio y, aparte, los de agencia (al pagar uno pasa a ser agencia). --}}
            @foreach ($plans->groupBy(fn ($p) => $p->limit('subaccounts') ? 'agency' : 'merchant') as $group => $groupPlans)
                @if ($group === 'agency' && ! tenant()->isAgency())
                    <h3 class="mt-6 font-semibold text-slate-900">{{ __('Agency plans') }}</h3>
                    <p class="mt-1 text-sm text-slate-500">{{ __('To manage several businesses from your account, each with its own dashboard. When you pay for one, your account becomes your agency’s main account and the “Franchise” section appears in the menu.') }}</p>
                @endif
            <div class="mt-5 grid gap-4 lg:grid-cols-3">
                @foreach ($groupPlans as $p)
                    <div @class(['group relative flex flex-col rounded-2xl p-5 ring-1 ring-slate-200 transition has-[:checked]:ring-2 has-[:checked]:ring-brand-600', 'opacity-70' => $blocked[$p->id]])>
                        <label class="flex-1 cursor-pointer has-[:disabled]:cursor-not-allowed">
                            <input type="radio" name="plan_id" value="{{ $p->id }}" class="peer sr-only" @checked($planNow && $p->id === $planNow->id) @disabled($blocked[$p->id])
                                   data-name="{{ $p->name }}" @foreach ($cycles as $key => $label) data-{{ $key }}="{{ money(\App\Support\Marketing::cyclePrice($p, $key), $p->currency) }}" @endforeach>
                            <p class="font-semibold text-slate-900 peer-focus-visible:underline">{{ $p->name }} @if ($p->id === $plan->id)<x-ui.badge color="brand">{{ __('Current') }}</x-ui.badge>@elseif ($p->price < $plan->price)<x-ui.badge color="green">{{ __('Cheaper') }}</x-ui.badge>@endif</p>
                            <p class="mt-1 text-2xl font-bold text-slate-900"><span data-plan-price>{{ money(\App\Support\Marketing::cyclePrice($p, $cycleNow), $p->currency) }}</span><span class="text-sm font-normal text-slate-500" data-cycle-label> {{ \App\Support\Marketing::cycleLabel($cycleNow) }}</span></p>
                            <ul class="mt-3 space-y-1 text-sm text-slate-600">
                                @foreach (\App\Models\SubscriptionPlan::LIMITS as $key => $label)<li>{{ __($label) }}: {{ $p->limit($key) ?? __('Unlimited') }}</li>@endforeach
                                @if ($p->limit('subaccounts'))
                                    <li>{{ __('Sub-accounts included: :count', ['count' => $p->limit('subaccounts')]) }}</li>
                                    @if ($p->limit('extra_subaccount_price'))<li>{{ __('Additional sub-account: :price per month', ['price' => money($p->limit('extra_subaccount_price'), $p->currency)]) }}</li>@endif
                                @endif
                                @foreach ($p->features as $f)<li>✓ {{ __(\App\Models\SubscriptionPlan::features()[$f] ?? $f) }}</li>@endforeach
                            </ul>
                        </label>
                        @if ($blocked[$p->id])
                            <p class="mt-4 rounded-lg bg-slate-50 p-2.5 text-xs text-slate-600">{{ $blocked[$p->id] }}</p>
                        @elseif ($paypal)
                            {{-- Solo se ve en la tarjeta elegida --}}
                            <button type="button" data-pay class="btn-primary mt-4 hidden w-full justify-center group-has-[:checked]:inline-flex">{{ $p->id === $plan->id ? __('Pay') : __('Change and pay') }} <span data-pay-amount>{{ money(\App\Support\Marketing::cyclePrice($p, $cycleNow), $p->currency) }}</span></button>
                        @endif
                    </div>
                @endforeach
            </div>
            @endforeach

            <p data-checkout-error role="alert" hidden class="mt-4 rounded-xl bg-red-50 p-3 text-sm text-red-800 ring-1 ring-red-200"></p>

            <ul class="mt-5 list-disc space-y-1 pl-5 text-sm text-slate-600">
                <li>{{ __('Same plan: the new period is added to the one you’ve already paid. If you’re on the free trial, it starts when the trial ends.') }}</li>
                <li>{{ __('Plan change: the new plan and its period start today (what was left of the previous one isn’t prorated; the summary warns you).') }}</li>
                <li>{{ __('Cheaper plan: you can switch when your usage fits in it (if it doesn’t, its card tells you why). As with any change, what was left of your current plan isn’t refunded: to make the most of it, switch when your period is about to end.') }}</li>
                @if (tenant()->isAgency())
                    <li>{{ __('Agency: if you have more sub-accounts than the plan includes, the payment adds each additional sub-account at its monthly price for every month of the cycle.') }}</li>
                @endif
                <li>{{ __('You pay with your PayPal account or with a debit or credit card without creating an account. PayPal processes the payment: your card details aren’t stored here.') }}</li>
            </ul>

            {{-- Agencia con periodo pagado: compra subcuentas adicionales hasta el fin del periodo (mismo resumen y PayPal). --}}
            @if ($seatPrice !== null)
                <div class="mt-6 rounded-2xl p-5 ring-1 ring-slate-200">
                    <h3 class="font-semibold text-slate-900">{{ __('Additional sub-accounts') }}</h3>
                    <p class="mt-1 text-sm text-slate-600">
                        {{ $subscription->extra_seats ? __('Your plan includes :count sub-accounts and you have :extra additional paid ones.', ['count' => (int) $plan->limit('subaccounts'), 'extra' => $subscription->extra_seats]) : __('Your plan includes :count sub-accounts.', ['count' => (int) $plan->limit('subaccounts')]) }}
                        {{ __('Each additional sub-account costs :price per month; for the rest of your period (until :date) you pay :amount for each one.', ['price' => money($plan->limit('extra_subaccount_price'), $plan->currency), 'date' => $subscription->current_period_end->timezone($tz)->format('d/m/Y'), 'amount' => money($seatPrice, $plan->currency)]) }}
                    </p>
                    @if ($paypal)
                        <div class="mt-4 flex flex-wrap items-end gap-3">
                            <x-ui.input name="seats" type="number" :label="__('How many sub-accounts')" value="1" min="1" :max="\App\Http\Controllers\App\PayPalController::MAX_SEATS_PER_PURCHASE" class="w-24" />
                            <button type="button" data-pay data-pay-seats class="btn-primary">{{ __('Buy sub-accounts') }}</button>
                        </div>
                    @endif
                    <p class="mt-3 text-xs text-slate-500">{{ __('Each plan payment charges for the sub-accounts you use above the included ones; additional ones you don’t use don’t carry over to the next period.') }}</p>
                </div>
            @endif
            @unless ($paypal)
                <p class="mt-4 rounded-xl bg-amber-50 p-4 text-sm text-amber-900 ring-1 ring-amber-200">
                    {{ __('Online payments aren’t active yet. Write to us at :email and we’ll record your payment.', ['email' => platform_setting('support_email', config('mail.from.address'))]) }}
                </p>
            @endunless

            @if ($paypal)
                {{-- Resumen + PayPal. closedby="none" y el JS impiden cerrarlo con Esc o clic afuera: solo con «Cerrar». --}}
                <dialog data-pay-dialog closedby="none" aria-labelledby="pay-dialog-title"
                        class="m-auto w-[min(32rem,calc(100vw-2rem))] rounded-3xl p-0 shadow-2xl backdrop:bg-slate-900/60">
                    <div class="max-h-[calc(100dvh-2rem)] overflow-y-auto p-6">
                        <h2 id="pay-dialog-title" class="text-xl font-semibold text-slate-900">{{ __('Payment summary') }}</h2>
                        <dl class="mt-4 divide-y divide-slate-100 rounded-2xl bg-slate-50 px-4 text-sm">
                            <div class="flex justify-between gap-4 py-2.5"><dt class="text-slate-500">{{ __('Plan') }}</dt><dd class="font-medium text-slate-900" data-sum="plan"></dd></div>
                            <div class="flex justify-between gap-4 py-2.5"><dt class="text-slate-500">{{ __('Cycle') }}</dt><dd class="font-medium text-slate-900" data-sum="cycle"></dd></div>
                            <div class="flex justify-between gap-4 py-2.5"><dt class="text-slate-500">{{ __('Period') }}</dt><dd class="font-medium text-slate-900" data-sum="period"></dd></div>
                            <div class="flex justify-between gap-4 py-3"><dt class="text-slate-900">{{ __('Total') }}</dt><dd class="text-lg font-bold text-slate-900"><span data-sum="amount"></span> <span class="text-xs font-medium text-slate-500" data-sum="currency"></span></dd></div>
                        </dl>
                        <div data-change hidden class="mt-4 rounded-xl bg-amber-50 p-3 text-sm text-amber-900 ring-1 ring-amber-200">
                            <p data-sum="change_warning"></p>
                            <label class="mt-2 flex items-start gap-2 font-medium"><input type="checkbox" data-accept-change class="mt-0.5 size-4 rounded border-amber-400 text-brand-600"> {{ __('I understand and want to change plans') }}</label>
                        </div>
                        <div data-pay-buttons class="mt-5 min-h-[120px]"></div>
                        <div data-pay-done hidden class="mt-5 rounded-xl bg-emerald-50 p-4 text-sm text-emerald-900 ring-1 ring-emerald-200"></div>
                        <p data-pay-status role="status" aria-live="polite" class="mt-3 text-sm text-slate-600"></p>
                        <p class="mt-3 text-xs text-slate-500">{{ __('Secure payment processed by PayPal. The server sets the amount and this summary expires in 15 minutes.') }}</p>
                        <div class="mt-5 flex justify-end"><button type="button" data-pay-close class="btn-secondary">{{ __('Close') }}</button></div>
                    </div>
                </dialog>
            @endif
        </div>
    @endif

    <div class="card mt-6 overflow-hidden">
        <h2 class="border-b border-slate-100 px-5 py-4 font-semibold text-slate-900">{{ __('Payment history') }}</h2>
        @if ($payments->isEmpty())
            <p class="px-5 py-6 text-sm text-slate-500">{{ __('No payments recorded.') }}</p>
        @else
            <div class="overflow-x-auto"><table class="table-base">
                <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Period') }}</th><th class="text-right">{{ __('Amount') }}</th><th>{{ __('Method') }}</th><th>{{ __('Reference') }}</th><th>{{ __('Status') }}</th><th><span class="sr-only">{{ __('Receipt') }}</span></th></tr></thead>
                <tbody>@foreach ($payments as $pay)
                    <tr>
                        <td>{{ $pay->paid_at?->timezone($tz)->format('d/m/Y') ?? '—' }}</td>
                        <td class="text-xs text-slate-500">{{ $pay->period_start?->format('d/m/Y') }} — {{ $pay->period_end?->format('d/m/Y') }}</td>
                        <td class="text-right">{{ money($pay->amount, $pay->currency) }}</td>
                        <td>{{ $pay->method === 'paypal' ? 'PayPal' : $pay->method }}@if ($pay->plan)<span class="block text-xs text-slate-500">{{ $pay->concept() }}</span>@endif</td>
                        <td class="font-mono text-xs">{{ $pay->reference }}</td>
                        <td><x-ui.badge :color="$pay->status === 'paid' ? 'green' : 'amber'">{{ $pay->status === 'pending' && $pay->provider_capture_id ? __('Awaiting confirmation') : __(\App\Models\SubscriptionPayment::STATUSES[$pay->status] ?? $pay->status) }}</x-ui.badge></td>
                        <td class="text-right">@if ($pay->status === 'paid')<a href="{{ route('app.billing.receipt', $pay) }}" target="_blank" class="text-sm font-medium text-brand-700 underline underline-offset-2">{{ __('Receipt') }}</a>@endif</td>
                    </tr>
                @endforeach</tbody>
            </table></div>
        @endif
    </div>
</x-layouts.app>
