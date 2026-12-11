@php
    // Panel lateral (<dialog> a la derecha). resources/js/locations.js lo abre, envía por AJAX y reemplaza las tablas.
    $panel = 'fixed inset-y-0 right-0 left-auto m-0 h-dvh max-h-dvh w-full max-w-md overflow-y-auto bg-white p-0 text-left shadow-2xl backdrop:bg-slate-900/40';
    $errorP = 'field-error hidden';
@endphp
<x-layouts.admin :title="__('Countries & currencies')">
    <x-ui.page-header :title="__('Countries & currencies')" :description="__('The countries and currencies businesses can choose in their settings and in the card creator. The country sets the phone format and the default time zone; the currency is used for amounts, rewards and reports.')">
        <x-slot:actions>
            <button type="button" class="btn-secondary" data-location-new="currency"><x-ui.icon name="plus" class="size-4" /> {{ __('Add currency') }}</button>
            <button type="button" class="btn-primary" data-location-new="country"><x-ui.icon name="plus" class="size-4" /> {{ __('Add country') }}</button>
        </x-slot:actions>
    </x-ui.page-header>

    <div data-locations>
        <div id="location-status" class="mb-5 space-y-3 empty:hidden" role="status" aria-live="polite"></div>
        <div id="location-tables">@include('admin.partials.locations-tables')</div>
    </div>

    <dialog id="location-panel" class="{{ $panel }}" aria-labelledby="location-panel-title">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
            <h2 id="location-panel-title" class="font-semibold text-slate-900"></h2>
            <button type="button" data-dialog-close class="text-slate-400 hover:text-slate-700" aria-label="{{ __('Close') }}"><x-ui.icon name="x" class="size-5" /></button>
        </div>

        <form method="POST" action="{{ route('admin.locations.countries.store') }}" data-location-form="country" data-no-lock class="grid gap-4 p-5" hidden
              data-store="{{ route('admin.locations.countries.store') }}" data-title-new="{{ __('Add a country') }}" data-title-edit="{{ __('Edit country :code') }}">
            @csrf
            <input type="hidden" name="_method" value="POST">
            <div>
                <label for="lc_code" class="field-label">{{ __('ISO code') }} <span class="text-red-500" aria-hidden="true">*</span></label>
                <input id="lc_code" name="code" maxlength="2" placeholder="CA" required class="field-input uppercase">
                <p class="field-help">{{ __('2 letters (ISO 3166).') }}</p><p data-error="code" class="{{ $errorP }}"></p>
            </div>
            <div>
                <label for="lc_name" class="field-label">{{ __('Name') }} <span class="text-red-500" aria-hidden="true">*</span></label>
                <input id="lc_name" name="name" maxlength="60" placeholder="Canada" required class="field-input">
                <p data-error="name" class="{{ $errorP }}"></p>
            </div>
            <div>
                <label for="lc_currency" class="field-label">{{ __('Currency') }} <span class="text-red-500" aria-hidden="true">*</span></label>
                <select id="lc_currency" name="currency" required class="field-input" data-currency-options>
                    @foreach ($currencies as $code => $label)<option value="{{ $code }}">{{ __($label) }}</option>@endforeach
                </select>
                <p data-error="currency" class="{{ $errorP }}"></p>
            </div>
            <div>
                <label for="lc_timezone" class="field-label">{{ __('Time zone') }} <span class="text-red-500" aria-hidden="true">*</span></label>
                <select id="lc_timezone" name="timezone" required class="field-input">
                    <option value="">{{ __('Choose a time zone') }}</option>
                    @foreach ($zones as $zone => $label)<option value="{{ $zone }}">{{ $label }}</option>@endforeach
                </select>
                <p data-error="timezone" class="{{ $errorP }}"></p>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="lc_dial" class="field-label">{{ __('Calling code') }} <span class="text-red-500" aria-hidden="true">*</span></label>
                    <input id="lc_dial" name="dial" maxlength="5" placeholder="1" inputmode="numeric" required class="field-input">
                    <p class="field-help">{{ __('Without + (e.g. 1, 44, 506).') }}</p><p data-error="dial" class="{{ $errorP }}"></p>
                </div>
                <div>
                    <label for="lc_digits" class="field-label">{{ __('Digits of a local phone number') }} <span class="text-red-500" aria-hidden="true">*</span></label>
                    <input id="lc_digits" name="digits" type="number" min="4" max="15" placeholder="10" required class="field-input">
                    <p data-error="digits" class="{{ $errorP }}"></p>
                </div>
            </div>
            <p class="field-help -mt-2">{{ __('Used to complete local numbers with the calling code.') }}</p>
            <p data-error="_form" class="{{ $errorP }}"></p>
            <div class="flex gap-3"><button class="btn-primary">{{ __('Save') }}</button><button type="button" data-dialog-close class="btn-secondary">{{ __('Cancel') }}</button></div>
        </form>

        <form method="POST" action="{{ route('admin.locations.currencies.store') }}" data-location-form="currency" data-no-lock class="grid gap-4 p-5" hidden
              data-store="{{ route('admin.locations.currencies.store') }}" data-title-new="{{ __('Add a currency') }}" data-title-edit="{{ __('Edit currency :code') }}">
            @csrf
            <input type="hidden" name="_method" value="POST">
            <div>
                <label for="lcu_code" class="field-label">{{ __('ISO code') }} <span class="text-red-500" aria-hidden="true">*</span></label>
                <input id="lcu_code" name="currency_code" maxlength="3" placeholder="CAD" required class="field-input uppercase">
                <p class="field-help">{{ __('3 letters (ISO 4217).') }}</p><p data-error="currency_code" class="{{ $errorP }}"></p>
            </div>
            <div>
                <label for="lcu_name" class="field-label">{{ __('Name') }} <span class="text-red-500" aria-hidden="true">*</span></label>
                <input id="lcu_name" name="currency_name" maxlength="60" placeholder="Canadian dollar" required class="field-input">
                <p class="field-help" data-code-help="{{ __('It is shown as “Name (:code)”.') }}"></p><p data-error="currency_name" class="{{ $errorP }}"></p>
            </div>
            <p class="field-help">{{ __('Add the currency first, then the countries that use it. Plan prices (PayPal) are always charged in USD.') }}</p>
            <p data-error="_form" class="{{ $errorP }}"></p>
            <div class="flex gap-3"><button class="btn-primary">{{ __('Save') }}</button><button type="button" data-dialog-close class="btn-secondary">{{ __('Cancel') }}</button></div>
        </form>
    </dialog>
</x-layouts.admin>
