{{-- Pasos del grupo «Tu cuenta»: plan (de la tabla subscription_plans), datos de acceso y confirmación. --}}
<fieldset data-step="plan" hidden class="cr-step">
    <legend class="cr-legend" tabindex="-1">{{ __('Your card is ready.') }}</legend>
    <p class="cr-sub">{{ __('All that’s left is to pick the plan for your trial and how often you’d pay afterward.') }}</p>
    <div class="grid grid-cols-3 gap-1 rounded-xl bg-slate-100 p-1" role="radiogroup" aria-label="{{ __('Payment cycle') }}" data-error-for="cycle">
        @foreach ($cr['cycles'] as $cycle => $label)
            <label class="cr-seg">
                <input type="radio" name="cr_cycle" value="{{ $cycle }}" data-k="cycle" class="sr-only">
                <span>{{ __($label) }}</span>
            </label>
        @endforeach
    </div>
    <p class="text-xs text-slate-500">{{ __('Quarterly: :percent % off. Yearly: pay for :months months, use 12.', ['percent' => round(\App\Support\Marketing::QUARTER_DISCOUNT * 100), 'months' => \App\Support\Marketing::YEAR_PAID_MONTHS]) }}</p>
    <div class="grid gap-3" data-error-for="plan_id">
        @forelse ($cr['plans'] as $plan)
            <label class="cr-choice cr-choice--outline">
                <input type="radio" name="cr_plan" value="{{ $plan['id'] }}" data-k="plan_id" data-num class="sr-only">
                <span class="flex flex-wrap items-baseline justify-between gap-x-3">
                    <span class="flex flex-wrap items-center gap-2">
                        <span class="font-semibold">{{ $plan['name'] }}</span>
                        @if ($plan['trial_days'] > 0)
                            <span class="rounded-full bg-[#15803D] px-2.5 py-0.5 text-xs font-semibold text-white">{{ __(':days days free', ['days' => $plan['trial_days']]) }}</span>
                        @endif
                    </span>
                    <span>
                        @foreach ($plan['prices'] as $cycle => $price)
                            <span data-cycle-price="{{ $cycle }}" @unless ($loop->first) hidden @endunless>
                                <span class="text-xl font-semibold">{{ $price['amount'] }}</span>
                                <span class="cr-muted text-xs">{{ __($price['period']) }}</span>
                            </span>
                        @endforeach
                    </span>
                </span>
                <span class="cr-muted mt-2 block text-xs">{{ implode(' · ', array_map('__', $plan['highlights'])) }}</span>
            </label>
        @empty
            <p class="rounded-xl bg-amber-50 p-3 text-sm text-amber-900">{{ __('There are no plans for sale yet. Write to us to activate your account.') }}</p>
        @endforelse
    </div>
    <p class="rounded-xl bg-emerald-50 p-3 text-sm text-emerald-900">{{ __('No credit card required. You pay nothing during the trial; if you decide to stay, you arrange payment with our team from “Billing” in your dashboard.') }}</p>
</fieldset>

<fieldset data-step="datos" hidden class="cr-step">
    <legend class="cr-legend" tabindex="-1">{{ __('Create your account') }}</legend>
    <p class="cr-sub">{{ __('You’ll use these details to log in to your dashboard.') }}</p>
    <div class="grid gap-4 sm:grid-cols-2">
        <div class="cr-field">
            <label for="cr-owner" class="field-label">{{ __('Your name') }}</label>
            <input id="cr-owner" type="text" class="field-input" data-k="account.name" maxlength="120" autocomplete="name">
        </div>
        <div class="cr-field">
            <label for="cr-business-2" class="field-label">{{ __('Business name') }}</label>
            <input id="cr-business-2" type="text" class="field-input" data-k="business_name" maxlength="80" autocomplete="organization">
        </div>
        <div class="cr-field sm:col-span-2">
            <label for="cr-email" class="field-label">{{ __('Your email') }}</label>
            <input id="cr-email" type="email" class="field-input" data-k="account.email" maxlength="255" autocomplete="email" inputmode="email">
        </div>
        <div class="cr-field sm:col-span-2" data-error-for="account.phone">
            <label for="cr-phone" class="field-label">{{ __('Phone (WhatsApp)') }}</label>
            <div class="flex gap-2">
                <select class="field-input w-28 shrink-0" data-k="account.phone_country" aria-label="{{ __('Country code') }}">
                    @foreach ($cr['countries'] as $code => $country)
                        <option value="{{ $code }}">{{ $code }} +{{ $country['dial'] }}</option>
                    @endforeach
                </select>
                <input id="cr-phone" type="tel" class="field-input min-w-0 flex-1" data-k="account.phone" maxlength="20" autocomplete="tel-national" inputmode="tel">
            </div>
        </div>
        <div class="cr-field" data-error-for="password">
            <label for="cr-password" class="field-label">{{ __('Password') }}</label>
            <div class="relative">
                <input id="cr-password" type="password" class="field-input" data-password data-reveal-input style="padding-right: 2.75rem" autocomplete="new-password" minlength="10" maxlength="255">
                <x-ui.password-toggle for="cr-password" />
            </div>
            <p class="field-help">{{ __('At least 10 characters, with letters and numbers.') }}</p>
        </div>
        <div class="cr-field" data-error-for="password_confirmation">
            <label for="cr-password-2" class="field-label">{{ __('Repeat the password') }}</label>
            <div class="relative">
                <input id="cr-password-2" type="password" class="field-input" data-password-confirm data-reveal-input style="padding-right: 2.75rem" autocomplete="new-password" maxlength="255">
                <x-ui.password-toggle for="cr-password-2" />
            </div>
        </div>
    </div>
    <div class="cr-field" data-error-for="account.accept_terms">
        <label class="flex items-start gap-3 text-sm text-slate-700">
            <input type="checkbox" class="mt-0.5 size-4 shrink-0 rounded border-slate-300" data-k="account.accept_terms">
            <span>{!! __('I accept the <a href=":terms" target="_blank" rel="noopener" class="font-medium underline underline-offset-2">terms of service</a> and the <a href=":privacy" target="_blank" rel="noopener" class="font-medium underline underline-offset-2">privacy policy</a>.', ['terms' => e(route('legal', 'terminos')), 'privacy' => e(route('legal', 'privacidad'))]) !!}</span>
        </label>
    </div>
    <p class="text-xs text-slate-500">{!! __('Already have an account? <a href=":url" class="font-medium underline underline-offset-2">Log in</a>.', ['url' => e(route('login'))]) !!}</p>
</fieldset>

<fieldset data-step="listo" hidden class="cr-step">
    <legend class="cr-legend" tabindex="-1">{{ __('All set! Your account and your card are ready.') }}</legend>
    <p class="text-slate-600">{{ __('You’re already logged in. From your dashboard you can fine-tune the design, share your sign-up link and start recording purchases.') }}</p>
    <div class="flex flex-col gap-3 sm:flex-row">
        <a href="{{ route('home') }}" data-done="redirect" class="flex-1 rounded-xl bg-[#0F172A] px-5 py-3 text-center text-sm font-semibold text-white hover:bg-slate-800">{{ __('Go to my dashboard') }}</a>
        <a href="{{ route('home') }}" data-done="card_url" class="flex-1 rounded-xl bg-white px-5 py-3 text-center text-sm font-semibold text-slate-800 ring-1 ring-slate-300 hover:bg-slate-50">{{ __('Share my card') }}</a>
    </div>
</fieldset>
