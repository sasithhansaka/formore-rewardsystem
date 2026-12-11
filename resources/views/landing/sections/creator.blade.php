{{--
    Creador de tarjetas (#crear): vista previa en vivo a la izquierda y asistente por pasos a la derecha.
    También se incluye en la página de agencias. Lógica: resources/js/creator.js · Estilos: resources/css/creator.css
--}}
@php($cr = \App\Onboarding\CreatorCatalog::viewData())
<section id="crear" class="cr scroll-mt-24 bg-[#F1F3F6] py-20 sm:py-28" aria-labelledby="crear-titulo"
         data-creator data-check-url="{{ route('creator.check') }}" data-store-url="{{ route('creator.store') }}">
    <div class="cr-grid mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="cr-head">
            <h2 id="crear-titulo" class="max-w-xl text-4xl font-semibold tracking-tight text-[#0F172A] sm:text-5xl lg:text-6xl">{{ __('Build your card right here, in just a few minutes.') }}</h2>
            <a href="#crear-paso" class="mt-7 inline-flex max-w-full items-center rounded-full bg-[#15803D] px-7 py-4 text-lg font-semibold text-white shadow-lg shadow-green-900/20 transition hover:bg-[#166534] motion-reduce:transition-none sm:text-xl">
                {{ $cr['trialDays'] > 0 ? __('Try it free for :days days', ['days' => $cr['trialDays']]) : __('Try it free') }}
            </a>
            <p class="mt-5 max-w-xl text-base text-slate-600 sm:text-lg">{{ __('Go one step at a time and watch each change come to life on the phone. We’ve filled in a sample business to get you started: swap in your own details, and create your account at the end.') }}</p>
        </div>

        <div class="cr-preview">
            @include('landing.partials.creator-preview')
        </div>

        <div class="cr-wizard">
            <div data-resume hidden role="status" class="mb-4 flex flex-wrap items-center gap-x-2 gap-y-1 rounded-2xl bg-white px-4 py-3 text-sm text-slate-700 shadow-sm ring-1 ring-slate-200">
                <span>{{ __('Picking up the card you left unfinished') }}</span>
                <span aria-hidden="true">·</span>
                <button type="button" data-reset class="font-semibold text-[#0F172A] underline underline-offset-2 hover:text-slate-600">{{ __('Start over') }}</button>
            </div>

            <div class="mb-4">
                <div class="mb-2 flex items-center justify-between text-sm font-medium text-slate-700">
                    <span data-progress-group>{{ __('Type') }}</span>
                    <span data-progress-pct>0 %</span>
                </div>
                <div class="h-1.5 overflow-hidden rounded-full bg-slate-200" role="progressbar" aria-label="{{ __('Card builder progress') }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" data-progress>
                    <div class="h-full w-0 rounded-full bg-[#0F172A] transition-[width] duration-300 motion-reduce:transition-none" data-progress-bar></div>
                </div>
            </div>

            <form id="crear-paso" class="scroll-mt-28 rounded-3xl bg-white p-5 shadow-[0_24px_60px_-28px_rgba(15,23,42,0.35)] ring-1 ring-slate-200/70 sm:p-7"
                  data-creator-form data-no-lock novalidate>
                @csrf
                <noscript><p class="mb-4 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900">{!! __('The card builder needs JavaScript. You can also <a href=":url" class="font-semibold underline">create your account here</a> and design your card from the dashboard.', ['url' => e(route('register'))]) !!}</p></noscript>
                <div data-errors hidden aria-live="polite" class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm font-medium text-red-700"></div>

                @include('landing.partials.creator-steps-design')
                @include('landing.partials.creator-steps-settings')
                @include('landing.partials.creator-steps-info')
                @include('landing.partials.creator-steps-account')

                <div class="mt-7 flex gap-3" data-nav>
                    <button type="button" data-back class="rounded-xl bg-white px-5 py-3 text-sm font-semibold text-slate-800 ring-1 ring-slate-300 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40">{{ __('Back') }}</button>
                    <button type="submit" data-next class="flex-1 rounded-xl bg-[#0F172A] px-5 py-3 text-sm font-semibold text-white transition hover:bg-slate-800 disabled:cursor-wait disabled:opacity-70">{{ __('Next') }}</button>
                </div>
                <p class="mt-3 text-center text-xs text-slate-500" data-saved-note>{{ __('Your progress is saved only in this browser.') }}</p>
            </form>
        </div>
    </div>
    <script type="application/json" data-creator-catalog>@json($cr['catalog'])</script>
</section>
