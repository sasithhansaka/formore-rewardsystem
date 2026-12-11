{{-- Página pública para agencias y franquicias (/agencias). Precios y límites salen de subscription_plans. --}}
@use('App\Support\Marketing')
@use('App\Support\StampIcons')
@use('App\Models\SubscriptionPlan')
@php
    $brand = platform_name();
    $trialDays = Marketing::trialDays();
    $supportEmail = platform_setting('support_email'); // Sin correo de soporte configurado no mostramos el no-reply.
    $agencyPlans = Marketing::agencyPlans();
    // Mismo criterio que AgencyController::subaccountPlan() para el plan que reciben las subcuentas.
    $plans = Marketing::plans();
    $merchantPlan = $plans->firstWhere('code', 'empresarial')
        ?? $plans->sortByDesc('sort')->first(fn (SubscriptionPlan $p) => ! $p->limit('subaccounts'));
    $merchantPlanName = $merchantPlan?->name;
    $has = fn (?string $feature) => $feature === null || in_array($feature, $merchantPlan?->features ?? [], true);

    // Código QR decorativo del teléfono de la portada (21×21: tres marcas de esquina + módulos de relleno).
    $qrCells = [];
    for ($y = 0; $y < 21; $y++) {
        for ($x = 0; $x < 21; $x++) {
            [$fx, $fy] = [$x % 14, $y % 14];
            $finder = ($x < 7 || $x > 13) && ($y < 7 || $y > 13) && ! ($x > 13 && $y > 13);
            $on = $finder ? (min($fx, $fy) === 0 || max($fx, $fy) === 6 || ($fx >= 2 && $fx <= 4 && $fy >= 2 && $fy <= 4)) : ($x * 7 + $y * 13 + $x * $y) % 5 < 2;
            if ($on) {
                $qrCells[] = [$x, $y];
            }
        }
    }

    $section = 'scroll-mt-28 py-16 sm:py-24';
    $wrap = 'mx-auto max-w-6xl px-4 sm:px-6';
    $h2 = 'text-4xl font-semibold tracking-tight text-ink sm:text-5xl';
    $card = 'rounded-3xl bg-white p-6 shadow-[0_18px_50px_-24px_rgba(15,23,42,0.25)] ring-1 ring-slate-200/70';
    $chip = ['brand' => 'bg-brand-50 text-brand-600', 'amber' => 'bg-amber-50 text-amber-600', 'green' => 'bg-emerald-50 text-emerald-700'];
    $ctaGreen = 'inline-flex items-center justify-center gap-2 rounded-full bg-green-700 px-6 py-3.5 text-base font-semibold text-white shadow-sm transition hover:bg-green-800';
    $ctaLight = 'inline-flex items-center justify-center gap-2 rounded-full bg-white px-6 py-3.5 text-base font-semibold text-ink shadow-sm ring-1 ring-slate-300 transition hover:bg-slate-50';
    $ctaDark = 'inline-flex items-center justify-center gap-2 rounded-xl bg-ink px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-800';

    // Lista agrupada de lo que trae cada subcuenta: [texto, función del plan requerida o null].
    $subaccountGroups = [
        __('Cards in the Wallet') => [
            [__('Apple Wallet & Google Wallet'), null],
            [__('8 types: stamps, points, membership, discount, cashback, coupon, visits and gift card'), null],
            [__('Design with logo, colors and stamp icons'), null],
            [__('QR code or PDF417'), null],
            [__('Store location on the pass (Apple can show it on the lock screen near the business)'), null],
        ],
        __('Customers') => [
            [__('Sign-up by link or QR code'), null],
            [__('A profile for each customer with their history'), null],
            [__('RFM segments'), 'rfm'],
            [__('Referral program'), 'referrals'],
            [__('CSV/Excel export'), 'export'],
        ],
        __('Communication') => [
            [__('Notifications on the Wallet card (Google allows up to 3 per card every 24 hours)'), null],
            [__('Campaigns by segment'), 'campaigns'],
            [__('Automations: welcome, birthday, inactive customers and more'), 'automations'],
            [__('WhatsApp (each message has the provider cost)'), 'whatsapp'],
        ],
        __('Operations') => [
            [__('Cashier scanner from the phone browser'), null],
            [__('Branches and team with roles'), null],
            [__('Coupons and rewards'), null],
            [__('Audit trail'), null],
            [__('REST API and webhooks to connect the POS'), 'api'],
        ],
    ];

    $paypal = \App\Billing\PayPal::enabled(); // los textos de pago solo prometen PayPal si está activo (como App\Support\Faq)
    $faqs = [
        [__('What is a sub-account?'), __('It is the account of a business inside your agency. It has its own dashboard, cards, customers, branches and team, and its data never mixes with that of other businesses.')],
        [__('How do I activate the agency plan?'), $paypal
            ? __('Create your trial account with the builder on this page. When you want to add businesses, go to Plan & billing in your dashboard and pay for an agency plan: that same account becomes the main account of your agency.')
            : ($supportEmail
                ? __('Create your trial account with the builder on this page. When you want to add businesses, write to us at :email: we record your payment and turn that same account into the main account of your agency.', ['email' => $supportEmail])
                : __('Create your trial account with the builder on this page. When you want to add businesses, write to us: we record your payment and turn that same account into the main account of your agency.'))],
        [__('Do I need a credit card?'), $paypal
            ? __('Not for the trial: you pay nothing during the trial. When you subscribe, you pay from your dashboard with PayPal: with your PayPal account or with a debit or credit card, without creating an account. PayPal processes the payment and the platform does not store card details.')
            : __('No. You pay nothing during the trial, and we agree on the plan payment with you and record it ourselves.')],
        [__('What if I need more sub-accounts than included?'), $paypal
            ? __('You buy extra sub-accounts in Plan & billing, at the price per sub-account of your plan, or switch to the plan that includes more. The dashboard lets you know when you are using all your seats.')
            : __('You ask us for extra sub-accounts at the price per sub-account of your plan, or switch to the plan that includes more. The dashboard lets you know when you are using all your seats.')],
        [__('Do I lose what I did during the trial?'), __('No. The account you create for the trial is the same one that becomes your agency account; your cards and settings stay.')],
        [__('Can my clients access their own dashboard?'), __('Yes. In each sub-account you can invite the business owner and their team with the right role. You can still enter any of them from your agency.')],
        [__('How much do I charge my businesses?'), __('You decide. We charge you for the agency plan; whatever you agree with each business stays between you.')],
        [__('Does each business keep its own brand?'), __('On the cards, yes: the pass shows the name, logo and colors of each business. The admin dashboard carries the :brand brand; it is not a white-label solution.', ['brand' => $brand])],
        [__('Can I connect the POS of my businesses?'), __('Yes, with our REST API and webhooks. We have no ready-made connectors for specific POS systems: the connection is made through the API.')],
    ];
@endphp
<x-layouts.marketing :title="__('Plans for agencies')">
    <x-slot:nav>
        <a href="#como">{{ __('How it works') }}</a>
        <a href="#incluye">{{ __('What is included') }}</a>
        <a href="#planes-agencia">{{ __('Plans') }}</a>
        <a href="#preguntas">{{ __('Questions') }}</a>
        <a href="{{ route('docs.api') }}">API</a>
    </x-slot:nav>
    <div class="overflow-x-clip">
        {{-- 1. Portada --}}
        <section class="relative pb-16 pt-32 sm:pb-24 sm:pt-40">
            <div aria-hidden="true" class="pointer-events-none absolute -left-24 top-20 size-80 rounded-full bg-emerald-200/30 blur-3xl"></div>
            <div class="{{ $wrap }} relative grid items-center gap-12 lg:grid-cols-[1.15fr_0.85fr]">
                <div>
                    <p class="inline-flex items-center gap-2 rounded-full bg-white px-3 py-1 text-sm font-medium text-slate-600 shadow-sm ring-1 ring-slate-200">
                        <span class="size-2 rounded-full bg-amber-500" aria-hidden="true"></span> {{ __('Plans for agencies') }}
                    </p>
                    <h1 class="mt-5 text-5xl font-semibold leading-[1.05] tracking-tight text-ink sm:text-6xl lg:text-7xl">{{ __('Bring digital loyalty to every business you serve.') }}</h1>
                    <p class="mt-6 max-w-xl text-lg text-slate-600">{{ __('Manage the cards of several businesses from one dashboard. Your agency pays a fixed plan and you decide how much to charge each client.') }}</p>
                    <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                        <a href="#crear" class="{{ $ctaGreen }}">{{ __('Try free for :days days', ['days' => $trialDays]) }}</a>
                        <a href="#planes-agencia" class="{{ $ctaLight }}">{{ __('See agency plans') }}</a>
                    </div>
                    <p class="mt-4 text-sm text-slate-500">{{ __('No credit card required.') }}</p>
                </div>

                {{-- Teléfono con una tarjeta de sellos de ejemplo (decorativo) --}}
                <div class="mx-auto w-full max-w-[300px]" aria-hidden="true">
                    <div class="relative rounded-[3rem] bg-slate-950 p-3 shadow-2xl shadow-slate-900/30">
                        <div class="absolute left-1/2 top-5 h-6 w-24 -translate-x-1/2 rounded-full bg-black"></div>
                        <div class="aspect-[9/18] overflow-hidden rounded-[2.4rem] bg-slate-100 px-4 pb-8 pt-4">
                            <div class="flex items-center justify-between px-2 text-xs font-semibold text-slate-900"><span>9:41</span><span>•••</span></div>
                            <div class="mt-6 flex items-center justify-between px-1 text-xs font-medium text-brand-600"><span>{{ __('Done') }}</span><span>⋯</span></div>
                            <div class="mt-3 rounded-2xl bg-white p-4 shadow-md">
                                <div class="flex items-center gap-2">
                                    <x-brand-mark size="size-7" text="text-sm" class="text-xs" />
                                </div>
                                <div class="mt-4 grid grid-cols-5 gap-2">
                                    @for ($i = 0; $i < 10; $i++)
                                        <span @class(['grid aspect-square place-items-center rounded-full ring-1', 'bg-brand-600 ring-brand-600' => $i < 7, 'bg-slate-50 ring-slate-200' => $i >= 7])>
                                            {!! StampIcons::svg('star', $i < 7 ? '#ffffff' : '#cbd5e1', 16) !!}
                                        </span>
                                    @endfor
                                </div>
                                <div class="mt-4 flex justify-between text-[10px] font-semibold uppercase tracking-wide text-slate-500">
                                    <span>{{ __('To your prize') }}<span class="block text-base font-normal normal-case tracking-normal text-ink">3</span></span>
                                    <span class="text-right">{{ __('Prizes') }}<span class="block text-base font-normal normal-case tracking-normal text-ink">0</span></span>
                                </div>
                                <div class="mt-5 flex justify-center">
                                    <svg viewBox="0 0 21 21" class="size-24" shape-rendering="crispEdges">
                                        @foreach ($qrCells as [$x, $y])<rect x="{{ $x }}" y="{{ $y }}" width="1" height="1" fill="#0f172a"/>@endforeach
                                    </svg>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- 2. Para quién es --}}
        <section id="para-quien" class="{{ $section }}">
            <div class="{{ $wrap }}">
                <h2 class="{{ $h2 }}">{{ __('Who it is for.') }}</h2>
                <div class="mt-10 grid gap-5 md:grid-cols-3">
                    @foreach ([
                        ['megaphone', 'brand', __('Marketing agencies'), __('You already handle social media, ads or design for several businesses. Add a loyalty program in the Wallet and bill it as a monthly service.')],
                        ['chart', 'amber', __('Business consultants'), __('You give your clients something concrete to bring their shoppers back: easy to explain and ready to use in an afternoon.')],
                        ['building', 'green', __('Chains and franchises'), __('Each location with its own account, team and card, and the headquarters with access to all of them from one place.')],
                    ] as [$icon, $color, $title, $text])
                        <article class="{{ $card }}">
                            <span class="grid size-10 place-items-center rounded-xl {{ $chip[$color] }}"><x-ui.icon :name="$icon" /></span>
                            <h3 class="mt-5 text-lg font-semibold text-ink">{{ $title }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $text }}</p>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- 3. Cómo funciona + demostración animada --}}
        <section id="como" class="{{ $section }}">
            <div class="{{ $wrap }}">
                <h2 class="{{ $h2 }}">{{ __('How it works.') }}</h2>
                <ol class="mt-10 grid gap-5 md:grid-cols-3">
                    @foreach ([
                        ['bolt', 'brand', __('Create your trial account'), __('Design your first card with the builder on this page and use it for :days days without paying.', ['days' => $trialDays])],
                        ['credit', 'amber', __('Activate the agency plan'), __('Whenever you want, that same account becomes the main account of your agency. You do not start from scratch.')],
                        ['user-group', 'green', __('One sub-account per business'), __('You add each client as a sub-account: their own dashboard, cards, customers and team.')],
                    ] as $i => [$icon, $color, $title, $text])
                        <li class="{{ $card }} relative">
                            <span class="absolute right-5 top-5 grid size-7 place-items-center rounded-lg bg-slate-100 text-sm font-semibold text-slate-700" aria-hidden="true">{{ $i + 1 }}</span>
                            <span class="grid size-10 place-items-center rounded-xl {{ $chip[$color] }}"><x-ui.icon :name="$icon" /></span>
                            <h3 class="mt-5 text-lg font-semibold text-ink"><span class="sr-only">{{ __('Step :number:', ['number' => $i + 1]) }} </span>{{ $title }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $text }}</p>
                        </li>
                    @endforeach
                </ol>

                <div class="mt-12">
                    @include('agency.partials.demo')
                </div>
            </div>
        </section>

        {{-- 4. Prueba antes de comprar --}}
        <section id="prueba" class="{{ $section }}">
            <div class="{{ $wrap }}">
                <div class="{{ $card }} grid gap-10 p-6 sm:p-10 lg:grid-cols-2 lg:items-center">
                    <div>
                        <p class="inline-flex items-center gap-2 text-sm font-medium text-slate-600"><span class="size-2 rounded-full bg-amber-500" aria-hidden="true"></span> {{ __('Before you pay') }}</p>
                        <h2 class="mt-3 text-3xl font-semibold tracking-tight text-ink sm:text-4xl">{{ __('Try before you buy.') }}</h2>
                        <p class="mt-4 text-slate-600">{{ __('Create your account at the end of this page and use it for real for :days days: design cards, add them to your phone, scan them at the register and send notifications. That way you know exactly what you will offer your clients.', ['days' => $trialDays]) }}</p>
                        <p class="mt-4 text-slate-600">{!! __('When you decide, <strong class="font-semibold text-ink">we move that same account to the agency plan</strong> you choose. What you set up during the trial is kept.') !!}</p>
                        <a href="#crear" class="{{ $ctaDark }} mt-8">{{ __('Start my free trial') }}</a>
                    </div>
                    <ol class="space-y-3">
                        @foreach ([
                            ['card', 'brand', __('Today'), __('You create your account and your first card.')],
                            ['clock', 'amber', __(':days days', ['days' => $trialDays]), __('You test everything with your team and from your phone.')],
                            ['building', 'green', __('Agency plan'), __('Your account becomes your agency account and you start adding sub-accounts.')],
                        ] as [$icon, $color, $title, $text])
                            <li class="flex gap-4 rounded-2xl bg-slate-50 p-4 ring-1 ring-slate-200/70">
                                <span class="grid size-10 shrink-0 place-items-center rounded-xl {{ $chip[$color] }}"><x-ui.icon :name="$icon" /></span>
                                <span><span class="block font-semibold text-ink">{{ $title }}</span><span class="mt-1 block text-sm text-slate-600">{{ $text }}</span></span>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </div>
        </section>

        {{-- 5. Lo que incluye --}}
        <section id="incluye" class="{{ $section }}">
            <div class="{{ $wrap }}">
                <h2 class="{{ $h2 }}">{{ __('What is included.') }}</h2>
                <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ([
                        ['home', 'green', __('One dashboard'), __('All your sub-accounts in one list: you see their plan, their status and how many you have left.')],
                        ['eye', 'amber', __('Enter any sub-account'), __('You open the dashboard of a business to set it up or support it, and go back to your agency when you are done.')],
                        ['card', 'brand', __('One card, many accounts'), __('Design a card once and assign it to the sub-accounts you choose; each business gets it in its own dashboard.')],
                        ['chart', 'green', __('Consolidated dashboard and leaderboard'), __('The numbers of all your businesses added up and a leaderboard to see which ones are growing most.')],
                        ['shield', 'amber', __('Support for your agency'), $supportEmail
                            ? __('Write to us at :email and we will help you set up sub-accounts and answer the questions of your businesses.', ['email' => $supportEmail])
                            : __('Write to us and we will help you set up sub-accounts and answer the questions of your businesses.')],
                    ] as [$icon, $color, $title, $text])
                        <article class="{{ $card }}">
                            <span class="grid size-10 place-items-center rounded-xl {{ $chip[$color] }}"><x-ui.icon :name="$icon" /></span>
                            <h3 class="mt-5 text-lg font-semibold text-ink">{{ $title }}</h3>
                            <p class="mt-2 break-words text-sm leading-relaxed text-slate-600">{{ $text }}</p>
                        </article>
                    @endforeach
                </div>
                <div class="mt-6 rounded-2xl border-l-4 border-amber-500 bg-white p-5 text-sm leading-relaxed text-slate-700 shadow-sm ring-1 ring-slate-200/70">
                    <strong class="font-semibold text-ink">{{ __('Each business with its own brand.') }}</strong>
                    {{ __('The cards in Apple Wallet and Google Wallet show the name, logo and colors of each business. The admin dashboard does carry the :brand brand: it is not a white-label solution.', ['brand' => $brand]) }}
                </div>
            </div>
        </section>

        {{-- 6. Planes de agencia (desde subscription_plans, códigos agencia%) --}}
        <section id="planes-agencia" class="{{ $section }}">
            <div class="{{ $wrap }}">
                <h2 class="{{ $h2 }}">{{ __('Agency plans.') }}</h2>
                <p class="mt-4 max-w-2xl text-slate-600">{{ __('Prices per month, in US dollars (USD).') }} {{ $paypal ? __('You pay from your dashboard with PayPal or with a debit or credit card.') : __('No credit card: we activate the plan when we record your payment.') }} {{ __('If you pay for the full year, you only pay :months months.', ['months' => Marketing::YEAR_PAID_MONTHS]) }}</p>

                @if ($agencyPlans->isEmpty())
                    <div class="{{ $card }} mt-10">
                        <x-ui.empty icon="building" :title="__('No agency plans published yet')" :description="__('Create your trial account and write to us: we will tell you the options for your agency.')" />
                    </div>
                @else
                    <div class="mt-10 grid gap-5 md:grid-cols-2">
                        @foreach ($agencyPlans as $plan)
                            @php
                                $seats = (int) ($plan->limits['subaccounts'] ?? 0);
                                $extra = $plan->limits['extra_subaccount_price'] ?? null;
                            @endphp
                            <article @class([$card, 'flex flex-col p-6 sm:p-8', 'ring-2 ring-ink' => $loop->last && $loop->count > 1])>
                                <div class="flex items-center justify-between gap-3">
                                    <span class="grid size-10 place-items-center rounded-xl {{ $loop->last ? $chip['green'] : $chip['brand'] }}"><x-ui.icon :name="$loop->last ? 'building' : 'home'" /></span>
                                    @if ($loop->last && $loop->count > 1)<span class="rounded-full bg-ink px-3 py-1 text-xs font-semibold text-white">{{ __('More sub-accounts') }}</span>@endif
                                </div>
                                <h3 class="mt-5 text-xl font-semibold text-ink">{{ $plan->name }}</h3>
                                <p class="mt-2 flex flex-wrap items-baseline gap-x-2">
                                    <span class="text-4xl font-semibold tracking-tight text-ink">{{ money($plan->price, $plan->currency) }}</span>
                                    <span class="text-sm text-slate-500">{{ __(Marketing::cycleLabel('month')) }}</span>
                                </p>
                                <p class="mt-1 text-sm text-slate-500">{{ __('or :price :cycle', ['price' => money(Marketing::cyclePrice($plan, 'year'), $plan->currency), 'cycle' => __(Marketing::cycleLabel('year'))]) }}</p>
                                <ul class="mt-6 flex-1 divide-y divide-slate-100 text-sm text-slate-700">
                                    @if ($seats > 0)
                                        <li class="flex gap-3 py-3"><x-ui.icon name="check" class="size-5 shrink-0 text-emerald-600" /><span><strong class="font-semibold text-ink">{{ __(':count sub-accounts', ['count' => $seats]) }}</strong>@if ($merchantPlanName) {{ __('on the :plan plan', ['plan' => $merchantPlanName]) }}@endif</span></li>
                                    @endif
                                    @if ($extra)
                                        <li class="flex gap-3 py-3"><x-ui.icon name="check" class="size-5 shrink-0 text-emerald-600" />{{ __('Extra sub-account: :price :cycle', ['price' => money($extra, $plan->currency), 'cycle' => __(Marketing::cycleLabel('month'))]) }}</li>
                                    @endif
                                    @foreach ($plan->features ?? [] as $feature)
                                        @isset(SubscriptionPlan::FEATURES[$feature])
                                            <li class="flex gap-3 py-3"><x-ui.icon name="check" class="size-5 shrink-0 text-emerald-600" />{{ __(SubscriptionPlan::FEATURES[$feature]) }}</li>
                                        @endisset
                                    @endforeach
                                </ul>
                                <a href="#crear" class="{{ $ctaDark }} mt-6 w-full">{{ __('Start with the free trial') }}</a>
                            </article>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        {{-- 7. Qué incluye cada subcuenta (límites del plan de comercio "empresarial") --}}
        <section id="cada-subcuenta" class="{{ $section }}">
            <div class="{{ $wrap }}">
                <h2 class="{{ $h2 }}">{{ __('What each sub-account includes.') }}</h2>
                <p class="mt-4 max-w-2xl text-slate-600">
                    @if ($merchantPlanName)
                        {{ __('Each business you add works on the :plan plan, with all its features.', ['plan' => $merchantPlanName]) }}
                    @else
                        {{ __('Each business you add has its own dashboard, cards, customers and team.') }}
                    @endif
                </p>
                @if ($merchantPlan)
                    <dl class="mt-10 grid grid-cols-2 gap-4 lg:grid-cols-4">
                        @foreach (SubscriptionPlan::LIMITS as $key => $label)
                            <div class="{{ $card }} p-5">
                                <dt class="text-sm text-slate-500">{{ __($label) }}</dt>
                                <dd class="mt-1 text-3xl font-semibold tracking-tight text-ink">{{ $merchantPlan->limit($key) ?? __('No limit') }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif
                <div class="mt-6 grid gap-5 sm:grid-cols-2">
                    @foreach ($subaccountGroups as $group => $items)
                        <div class="{{ $card }}">
                            <h3 class="font-semibold text-ink">{{ $group }}</h3>
                            <ul class="mt-4 space-y-2.5 text-sm text-slate-700">
                                @foreach ($items as [$text, $feature])
                                    @if ($has($feature))
                                        <li class="flex gap-3"><x-ui.icon name="check" class="size-5 shrink-0 text-emerald-600" />{{ $text }}</li>
                                    @endif
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- 8. Empieza aquí: el mismo creador de tarjetas de la portada (id="crear") --}}
        <section id="empieza" class="scroll-mt-28 pt-16 sm:pt-24">
            <div class="{{ $wrap }}">
                <h2 class="{{ $h2 }}">{{ __('Start here.') }}</h2>
                <p class="mt-4 max-w-2xl text-slate-600">{{ $paypal ? __('Create your trial account with your first card. When you are ready to add businesses, you move it to an agency plan from your dashboard.') : __('Create your trial account with your first card. When you are ready to add businesses, we move it to the agency plan.') }}</p>
            </div>
            @include('landing.sections.creator')
        </section>

        {{-- 9. Preguntas frecuentes de agencias --}}
        <section id="preguntas" class="{{ $section }}">
            <div class="mx-auto max-w-3xl px-4 sm:px-6">
                <h2 class="{{ $h2 }}">{{ __('Agency questions.') }}</h2>
                <div class="mt-10 divide-y divide-slate-200 border-y border-slate-200">
                    @foreach ($faqs as [$question, $answer])
                        <details class="group py-1">
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-4 rounded-lg py-4 text-left font-medium text-ink [&::-webkit-details-marker]:hidden">
                                {{ $question }}
                                <x-ui.icon name="plus" class="size-5 shrink-0 text-slate-500 transition group-open:rotate-45 motion-reduce:transition-none" />
                            </summary>
                            <p class="pb-5 pr-8 leading-relaxed text-slate-600">{{ $answer }}</p>
                        </details>
                    @endforeach
                </div>
                <p class="mt-6 text-sm text-slate-600">{!! __('Connecting a system? Check the <a href=":url" class=":class">API documentation</a>.', ['url' => e(route('docs.api')), 'class' => 'font-medium text-brand-700 underline underline-offset-2']) !!}</p>
            </div>
        </section>

        {{-- 10. Llamado final --}}
        <section class="pb-24">
            <div class="{{ $wrap }}">
                <div class="rounded-3xl bg-ink px-6 py-14 text-center text-white sm:px-12">
                    <h2 class="text-3xl font-semibold tracking-tight sm:text-5xl">{{ __('Start today with your first business.') }}</h2>
                    <p class="mx-auto mt-4 max-w-xl text-slate-300">{{ $paypal ? __('Try it free for :days days, no credit card required. When you want to add more businesses, you activate your agency plan from your dashboard.', ['days' => $trialDays]) : __('Try it free for :days days, no credit card required. When you want to add more businesses, we activate your agency plan.', ['days' => $trialDays]) }}</p>
                    <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                        <a href="#crear" class="{{ $ctaGreen }}">{{ __('Create my trial account') }}</a>
                        <a href="#planes-agencia" class="inline-flex items-center justify-center rounded-full px-6 py-3.5 font-semibold text-white ring-1 ring-white/30 transition hover:bg-white/10">{{ __('See agency plans') }}</a>
                    </div>
                </div>
            </div>
        </section>
    </div>
</x-layouts.marketing>
