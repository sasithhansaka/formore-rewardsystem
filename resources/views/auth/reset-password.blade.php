<x-layouts.guest :title="__('New password')">
    <x-slot:intro>{{ __('Choose a new password for your account.') }}</x-slot:intro>
    <form method="POST" action="{{ route('password.update') }}" class="space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <x-ui.input name="email" type="email" :label="__('Email address')" :value="$request->email" required autocomplete="username" />
        <x-ui.input name="password" type="password" :label="__('New password')" required autocomplete="new-password" minlength="10" :help="__('At least 10 characters, with letters and numbers.')" />
        <x-ui.input name="password_confirmation" type="password" :label="__('Confirm password')" required autocomplete="new-password" />
        <button class="btn-primary btn-lg w-full">{{ __('Save password') }}</button>
    </form>
</x-layouts.guest>
