<x-layouts.guest :title="__('Recover your password')">
    <x-slot:intro>{{ __('Enter the email you log in with and we will send you a link to create a new password.') }}</x-slot:intro>
    @if (session('status'))<p class="mb-5 rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-700" role="status">{{ session('status') }}</p>@endif
    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf
        <x-ui.input name="email" type="email" :label="__('Email address')" required autofocus autocomplete="username" />
        <button class="btn-primary btn-lg w-full">{{ __('Send link') }}</button>
    </form>
    <p class="mt-8 border-t border-slate-200 pt-6 text-center text-sm text-slate-600">
        {{ __('Remembered it?') }} <a href="{{ route('login') }}" class="font-semibold text-brand-600 hover:text-brand-700">{{ __('Back to sign in') }}</a>
    </p>
</x-layouts.guest>
