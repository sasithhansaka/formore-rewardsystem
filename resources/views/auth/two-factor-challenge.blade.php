<x-layouts.guest :title="__('Two-step verification')">
    <x-slot:intro>{{ __('Enter the code from your authenticator app or, if you do not have it at hand, one of your recovery codes.') }}</x-slot:intro>
    <form method="POST" action="{{ url('/two-factor-challenge') }}" class="space-y-5">
        @csrf
        <x-ui.input name="code" :label="__('6-digit code')" inputmode="numeric" autocomplete="one-time-code" autofocus />
        <x-ui.input name="recovery_code" :label="__('Or recovery code')" autocomplete="off" :help="__('Use it only if you cannot open your app. Each code works once.')" />
        <button class="btn-primary btn-lg w-full">{{ __('Verify') }}</button>
    </form>
    <p class="mt-8 border-t border-slate-200 pt-6 text-center text-sm text-slate-600">
        <a href="{{ route('login') }}" class="font-semibold text-brand-600 hover:text-brand-700">{{ __('Back to sign in') }}</a>
    </p>
</x-layouts.guest>
