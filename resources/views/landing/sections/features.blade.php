{{-- Funciones incluidas. Las insignias de plan salen de subscription_plans (features). --}}
@php
    $plans = \App\Support\Marketing::plans();
    $badge = fn (string $feature) => $plans->isEmpty() ? null : \App\Support\Marketing::featurePlans($plans, $feature);
    $features = [
        'mensajes' => [
            'title' => __('Messages on the pass'), 'badge' => $badge('campaigns'),
            'what' => __('short texts that reach your customer’s phone through the pass they saved in their Wallet. No app of your own needed.'),
            'when' => __('to announce a deal of the week, a new product, that you’re open on a holiday, or to remind them about a pending reward.'),
            'how' => __('you write a campaign, choose which group of customers gets it, and send it right away or schedule a date and time.'),
            'note' => __('Google Wallet shows at most 3 updates per pass every 24 hours, and Apple decides how to display them. WhatsApp messages are billed by Meta.'),
        ],
        'ubicacion' => [
            'title' => __('Pass location'), 'badge' => null,
            'what' => __('your branch addresses travel inside the pass.'),
            'when' => __('so your card is right at hand when the customer walks by your store.'),
            'how' => __('you enter the address and coordinates of each branch; the pass updates itself.'),
            'note' => __('On iPhone, Apple Wallet may suggest the pass on the lock screen near your store. It isn’t a guaranteed notification, and Android doesn’t show it.'),        ],
        'automatizaciones' => [
            'title' => __('Automations'), 'badge' => $badge('automations'),
            'what' => __('messages and bonuses that go out on their own when something happens.'),
            'when' => __('when someone earns a stamp or a reward, on their birthday, or when they haven’t come back in days.'),
            'how' => __('you choose the trigger, the message and the channel just once.'),
            'note' => __('There’s a weekly cap on promotional messages per customer so you don’t overwhelm them.'),
        ],
        'regalos' => [
            'title' => __('Automatic gifts'), 'badge' => null,
            'what' => __('stamps, points or balance the platform credits on its own, with no one on your team lifting a finger.'),
            'when' => __('at sign-up, so the card starts with some progress, and again on the customer’s birthday.'),
            'how' => __('you set the amount of each gift when you set up the card, and that’s it.'),
            'note' => __('The welcome gift applies to stamp, points and cashback cards.'),        ],
        'escaner' => [
            'title' => __('Web scanner for your team'), 'badge' => null,
            'what' => __('the checkout screen your team opens in their phone’s browser. Nothing to install.'),
            'when' => __('with every purchase or visit, to add or redeem.'),
            'how' => __('they scan the pass QR code with the camera (or search by full phone number), choose the amount and confirm.'),
            'note' => __('Every transaction is logged with user, branch and time, and can be reversed with a reason.'),        ],
        'crm' => [
            'title' => __('Customers and RFM segments'), 'badge' => $badge('rfm'),
            'what' => __('a profile for every person who signs up, with their form answers and their purchase and redemption history.'),
            'when' => __('to tell your most loyal customers apart from the ones drifting away, and decide who to reach out to.'),
            'how' => __('the platform groups customers by recency, frequency and spend (champions, loyal, at risk…); you filter and download as CSV or Excel.'),
            'note' => __('The customer database comes with every plan; RFM segments depend on your plan.'),        ],
        'referidos' => [
            'title' => __('Referral program'), 'badge' => $badge('referrals'),
            'what' => __('each customer gets a personal link to invite others; when the invited friend makes their first purchase, both get their reward.'),
            'when' => __('when you want word of mouth to bring you new customers.'),
            'how' => __('you turn on the option in the card settings and set how much the referrer and the invited friend each get.'),
            'note' => null,
        ],
        'api' => [
            'title' => __('API and webhooks'), 'badge' => $badge('api'),
            'what' => __('a REST API and webhook notifications to connect your POS system or online store.'),
            'when' => __('if you want to add stamps or points from your point of sale, without scanning.'),
            'how' => __('you create an API key in the dashboard and your provider or developer builds the integration.'),
            'note' => __('There are no ready-made connectors for specific POS systems: integration is done through the API.'),        ],
    ];
@endphp

<section id="funciones" class="scroll-mt-24 py-20 sm:py-28" aria-labelledby="funciones-title">
    <div class="mx-auto max-w-6xl px-4 sm:px-6">
        <h2 id="funciones-title" class="text-4xl font-semibold tracking-tight text-slate-900 sm:text-6xl">{{ __('All of this comes built in.') }}</h2>
        <p class="mt-4 max-w-2xl text-lg text-slate-600">{{ __('No add-on modules. Anything that depends on your plan is flagged on each feature.') }}</p>

        <div class="mt-12 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($features as $key => $f)
                <article class="flex flex-col overflow-hidden rounded-3xl bg-white shadow-[0_18px_50px_-30px_rgba(15,23,42,.45)] ring-1 ring-slate-200/70">
                    <div class="relative flex h-40 items-center justify-center overflow-hidden bg-slate-100 px-4" aria-hidden="true">
                        @switch($key)
                            @case('mensajes')
                                <div class="w-full max-w-[230px] space-y-2">
                                    <div class="flex gap-2 rounded-2xl bg-white/90 p-2.5 text-[11px] shadow-sm">
                                        <span class="grid size-7 shrink-0 place-items-center rounded-lg bg-slate-900 font-serif text-[10px] italic text-white">GN</span>
                                        <span class="min-w-0"><strong class="block text-slate-900">Grano Norte <span class="font-normal text-slate-400">· {{ __('now') }}</span></strong><span class="text-slate-600">{{ __('This week: a large cappuccino for the price of a medium ☕') }}</span></span>
                                    </div>
                                    <div class="flex gap-2 rounded-2xl bg-white/70 p-2.5 text-[11px] shadow-sm">
                                        <span class="grid size-7 shrink-0 place-items-center rounded-lg bg-slate-700 font-serif text-[10px] italic text-white">GN</span>
                                        <span class="min-w-0"><strong class="block text-slate-900">Grano Norte <span class="font-normal text-slate-400">· {{ __('yesterday') }}</span></strong><span class="text-slate-600">{{ __('New hours: we’re now open on Sundays.') }}</span></span>
                                    </div>
                                </div>
                                @break
                            @case('ubicacion')
                                <div class="absolute inset-0 bg-[#E8ECEF]">
                                    <span class="absolute inset-y-0 left-[38%] w-3 bg-white"></span>
                                    <span class="absolute inset-x-0 top-[58%] h-3 bg-white"></span>
                                    <span class="absolute inset-y-0 left-[78%] w-2 bg-white/80"></span>
                                </div>
                                <span class="relative size-28 rounded-full border border-slate-400/60 bg-slate-500/15"></span>
                                <span class="absolute size-4 rounded-full bg-orange-600 ring-4 ring-white"></span>
                                @break
                            @case('automatizaciones')
                                <div class="flex flex-col items-center gap-2 text-[11px]">
                                    <span class="rounded-full bg-white px-3 py-1.5 shadow-sm">⭐ {!! __('Stamp added · <strong class="text-orange-700">3 more and it’s yours</strong>') !!}</span>
                                    <span class="rounded-full bg-white px-3 py-1.5 shadow-sm">🎂 {!! __('Happy birthday: <strong class="text-orange-700">here are 2 stamps on us</strong>') !!}</span>
                                    <span class="rounded-full bg-white px-3 py-1.5 shadow-sm">👋 {!! __('We haven’t seen you in a while: <strong class="text-orange-700">stop by this week</strong>') !!}</span>
                                </div>
                                @break
                            @case('regalos')
                                <div class="flex flex-col items-center gap-2 text-[11px]">
                                    <span class="rounded-full bg-white px-3 py-1.5 shadow-sm">🎁 {!! __('Welcome: <strong class="text-orange-700">1 free stamp</strong>') !!}</span>
                                    <span class="rounded-full bg-white px-3 py-1.5 shadow-sm">🎂 {!! __('Birthday: <strong class="text-orange-700">2 free stamps</strong>') !!}</span>
                                </div>
                                @break
                            @case('escaner')
                                <div class="w-[190px] rounded-2xl bg-white p-2.5 text-[11px] shadow-sm">
                                    <div class="grid grid-cols-2 rounded-lg bg-slate-100 p-0.5 text-center font-medium">
                                        <span class="rounded-md bg-slate-900 py-1 text-white">{{ __('Earn') }}</span><span class="py-1 text-slate-600">{{ __('Redeem') }}</span>
                                    </div>
                                    <div class="my-2 flex items-center justify-between px-3 text-lg text-slate-900"><span>−</span><strong>1</strong><span>+</span></div>
                                    <div class="rounded-lg bg-slate-900 py-1.5 text-center font-semibold text-white">{{ __('Add stamps') }}</div>
                                </div>
                                @break
                            @case('crm')
                                <table class="w-[230px] rounded-xl bg-white text-left text-[11px] shadow-sm">
                                    <thead class="text-slate-400"><tr><th class="px-2.5 py-1.5 font-medium">{{ __('Customer') }}</th><th class="px-2.5 py-1.5 font-medium">{{ __('Visits') }}</th><th class="px-2.5 py-1.5 font-medium">{{ __('Segment') }}</th></tr></thead>
                                    <tbody class="divide-y divide-slate-100 text-slate-700">
                                        <tr><td class="px-2.5 py-1.5">Sofía T.</td><td class="px-2.5 py-1.5">9</td><td class="px-2.5 py-1.5 text-orange-700">{{ __('Champion') }}</td></tr>
                                        <tr><td class="px-2.5 py-1.5">Óscar B.</td><td class="px-2.5 py-1.5">4</td><td class="px-2.5 py-1.5">{{ __('Loyal') }}</td></tr>
                                        <tr><td class="px-2.5 py-1.5">Elena C.</td><td class="px-2.5 py-1.5">1</td><td class="px-2.5 py-1.5">{{ __('At risk') }}</td></tr>
                                    </tbody>
                                </table>
                                @break
                            @case('referidos')
                                <div class="flex items-center gap-2 text-[11px] text-slate-700">
                                    <span class="grid size-10 place-items-center rounded-full bg-slate-900 font-semibold text-white">JS</span>
                                    <span>{{ __('refers') }}</span>
                                    <span class="grid size-10 place-items-center rounded-full bg-brand-600 font-semibold text-white">CP</span>
                                    <span class="leading-tight">{!! __('<strong class="block text-orange-700">Reward</strong>for both') !!}</span>
                                </div>
                                @break
                            @case('api')
                                <div class="flex max-w-[240px] flex-wrap justify-center gap-2 text-[11px]">
                                    <span class="rounded-full bg-white px-3 py-1.5 shadow-sm">{{ __('Your POS system') }}</span>
                                    <span class="rounded-full bg-white px-3 py-1.5 shadow-sm">{{ __('Your online store') }}</span>
                                    <span class="rounded-full bg-white px-3 py-1.5 font-semibold text-orange-700 shadow-sm">API REST</span>
                                    <span class="rounded-full bg-white px-3 py-1.5 font-semibold text-orange-700 shadow-sm">Webhooks</span>
                                </div>
                                @break
                        @endswitch
                    </div>
                    <div class="flex flex-1 flex-col p-5 text-sm text-slate-600">
                        <h3 class="text-lg font-semibold leading-snug tracking-tight text-slate-900">
                            {{ $f['title'] }}
                            @if ($f['badge'])
                                <span class="ml-1 inline-block rounded-full bg-slate-100 px-2 py-0.5 align-middle text-[11px] font-medium text-slate-600 ring-1 ring-slate-200">{{ $f['badge'] }}</span>
                            @endif
                        </h3>
                        <p class="mt-2"><strong class="font-semibold text-slate-900">{{ __('What it is:') }}</strong> {{ $f['what'] }}</p>
                        <p class="mt-1.5"><strong class="font-semibold text-slate-900">{{ __('When:') }}</strong> {{ $f['when'] }}</p>
                        <p class="mt-1.5"><strong class="font-semibold text-slate-900">{{ __('How:') }}</strong> {{ $f['how'] }}</p>
                        @if ($f['note'])
                            <p class="mt-3 text-xs text-slate-500">{{ $f['note'] }}</p>
                        @endif
                        {{-- Cada tarjeta lleva a su guía (App\Support\Guides usa la misma clave). --}}
                        <a href="{{ route('guides.show', $key) }}" class="mt-auto self-start pt-4 font-semibold text-slate-900 underline decoration-slate-300 underline-offset-4 hover:decoration-slate-900">{{ __('Read the guide') }}<span class="sr-only">: {{ $f['title'] }}</span></a>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-10 flex flex-wrap items-center gap-3">
            <a href="#crear" class="rounded-full bg-[#15803D] px-6 py-3 font-semibold text-white shadow-sm hover:bg-green-800">{{ __('Create my card for free') }}</a>
            <a href="{{ route('docs.api') }}" class="rounded-full px-4 py-3 font-semibold text-slate-900 hover:bg-white">{{ __('See the API documentation') }} →</a>
        </div>
    </div>
</section>
