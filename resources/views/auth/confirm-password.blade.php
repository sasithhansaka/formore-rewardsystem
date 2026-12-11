<x-layouts.guest :title="__('Confirm your password')">
    <x-slot:intro>{{ __('For security, confirm your password to continue.') }}</x-slot:intro>
    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-5">
        @csrf
        <x-ui.input name="password" type="password" :label="__('Password')" required autofocus autocomplete="current-password" />
        <button class="btn-primary btn-lg w-full">{{ __('Confirm') }}</button>
    </form>
</x-layouts.guest>
