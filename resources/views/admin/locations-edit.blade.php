@php($title = $type === 'country' ? __('Edit country :code', ['code' => $code]) : __('Edit currency :code', ['code' => $code]))
<x-layouts.admin :title="$title">
    <x-ui.page-header :title="$title" :back="route('admin.locations.index')"
        :description="$builtIn ? __('Built-in entry: your changes replace the original values, and you can restore them from the list.') : __('Changes apply to every business that uses it.')" />

    <form method="POST" action="{{ route('admin.locations.update', [$type, $code]) }}" class="card card-body grid max-w-2xl gap-5 sm:grid-cols-2">
        @csrf @method('PUT')
        @if ($type === 'country')
            <x-ui.input name="name" :label="__('Name')" :value="__($item['name'])" maxlength="60" required />
            <x-ui.select name="currency" :label="__('Currency')" :options="collect($currencies)->map(fn ($l) => __($l))" :value="$item['currency']" required />
            <x-ui.select name="timezone" :label="__('Time zone')" :options="$zones" :value="$item['timezone']" required />
            <x-ui.input name="dial" :label="__('Calling code')" :value="$item['dial']" maxlength="5" inputmode="numeric" required :help="__('Without + (e.g. 1, 44, 506).')" />
            <x-ui.input name="digits" type="number" min="4" max="15" :label="__('Digits of a local phone number')" :value="$item['digits']" required :help="__('Used to complete local numbers with the calling code.')" />
        @else
            <x-ui.input name="currency_name" :label="__('Name')" :value="$item['name']" maxlength="60" required class="sm:col-span-2" :help="__('It is shown as “Name (:code)”.', ['code' => $code])" />
        @endif
        <div class="flex gap-3 sm:col-span-2">
            <button class="btn-primary">{{ __('Save') }}</button>
            <a href="{{ route('admin.locations.index') }}" class="btn-secondary">{{ __('Cancel') }}</a>
        </div>
    </form>
</x-layouts.admin>
