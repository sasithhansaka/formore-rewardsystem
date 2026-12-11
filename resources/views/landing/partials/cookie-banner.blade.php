{{-- Aviso informativo (no bloquea). Oculto hasta que sections.js comprueba si ya se aceptó (localStorage). --}}
@once
    <div data-cookie-banner hidden role="region" aria-label="{{ __('Cookie notice') }}"
         class="fixed inset-x-4 bottom-20 z-40 sm:bottom-4 rounded-2xl bg-white p-4 text-sm text-slate-600 shadow-xl ring-1 ring-slate-200 sm:right-auto sm:max-w-md">
        <p>
            {{ __('We only use cookies needed for your session and form security. No ads, no third-party services: we measure visits with a pseudonymous code that changes every day, with no tracking cookies and without storing your IP in analytics.') }}
            <a href="{{ route('legal', 'cookies') }}" class="font-medium text-slate-900 underline underline-offset-2">{{ __('Learn more') }}</a>
        </p>
        <button type="button" data-cookie-ok class="mt-3 rounded-full bg-slate-900 px-4 py-1.5 text-sm font-semibold text-white hover:bg-slate-800">{{ __('Got it') }}</button>
    </div>
@endonce
