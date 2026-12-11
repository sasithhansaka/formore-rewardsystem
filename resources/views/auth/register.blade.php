@php
    $trialDays = \App\Support\Marketing::trialDays();
    $link = fn (string $page, string $text) => '<a href="'.e(route('legal', $page)).'" target="_blank" rel="noopener" class="font-medium text-brand-600 underline hover:text-brand-700">'.e($text).'</a>';
@endphp
<x-layouts.guest :title="__('Create your loyalty program')">
    <x-slot:intro>{{ $trialDays > 0 ? __('Free for :days days, no credit card required.', ['days' => $trialDays]) : __('Create your account and build your first card from the panel.') }}</x-slot:intro>
    <form method="POST" action="{{ route('register') }}" class="space-y-7">
        @csrf
        <fieldset class="space-y-4">
            <legend class="mb-4 flex items-center gap-2 text-xs font-semibold tracking-wider text-slate-500 uppercase">
                <span class="grid size-5 place-items-center rounded-full bg-brand-50 text-[11px] text-brand-700" aria-hidden="true">1</span>{{ __('Your business') }}
            </legend>
            <x-ui.input name="business_name" :label="__('Business name')" required autofocus autocomplete="organization" placeholder="Tostadero Luna"
                        :help="__('This is the name your customers will see. You can change it later.')" />
        </fieldset>
        <fieldset class="space-y-4">
            <legend class="mb-4 flex items-center gap-2 text-xs font-semibold tracking-wider text-slate-500 uppercase">
                <span class="grid size-5 place-items-center rounded-full bg-brand-50 text-[11px] text-brand-700" aria-hidden="true">2</span>{{ __('Your account') }}
            </legend>
            <x-ui.input name="name" :label="__('Your name')" required autocomplete="name" />
            <x-ui.input name="email" type="email" :label="__('Email address')" required autocomplete="username" :help="__('You will use this email to log in to your panel.')" />
            <x-ui.input name="password" type="password" :label="__('Password')" required autocomplete="new-password" minlength="10" :help="__('At least 10 characters, with letters and numbers.')" />
            <x-ui.input name="password_confirmation" type="password" :label="__('Confirm password')" required autocomplete="new-password" />
        </fieldset>
        <x-ui.checkbox name="terms" required :label="new \Illuminate\Support\HtmlString(__('I accept the :terms and the :privacy', ['terms' => $link('terminos', __('terms of service')), 'privacy' => $link('privacidad', __('privacy policy'))]))" />
        <button class="btn-primary btn-lg w-full">{{ __('Create account') }}</button>
    </form>
    <div class="mt-8 space-y-5 border-t border-slate-200 pt-6 text-sm text-slate-600">
        <p class="text-center">{{ __('Already have an account?') }} <a href="{{ route('login') }}" class="font-semibold text-brand-600 hover:text-brand-700">{{ __('Sign in') }}</a></p>
        <a href="{{ route('landing') }}#crear" class="flex items-start gap-3 rounded-2xl bg-slate-50 p-4 ring-1 ring-slate-200 transition hover:bg-white hover:ring-brand-200">
            <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-600"><x-ui.icon name="card" class="size-5" /></span>
            <span>
                <span class="block font-semibold text-slate-900">{{ __('Would you rather design your card first?') }}</span>
                <span class="mt-0.5 block">{{ __('Use the guided builder: see how it looks on the phone and create your account at the end.') }}</span>
            </span>
        </a>
    </div>
</x-layouts.guest>
