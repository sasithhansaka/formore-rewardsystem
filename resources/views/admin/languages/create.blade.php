<x-layouts.admin :title="__('Add a language')">
    <x-ui.page-header :title="__('Add a language')" :back="route('admin.languages.index')" />
    <form method="POST" action="{{ route('admin.languages.store') }}" enctype="multipart/form-data" class="card card-body grid max-w-xl gap-5">
        @csrf
        <x-ui.input name="name" :label="__('Name')" :value="old('name')" required maxlength="40" :placeholder="__('e.g. Français')"
                    :help="__('Written in the language itself: it is how people see it in the language selector.')" />
        <x-ui.input name="code" :label="__('Language code')" :value="old('code')" required maxlength="6" placeholder="fr"
                    :help="__('ISO 639-1 code, e.g. fr, de, it, pt or pt_BR for a regional variant.')" />
        <div>
            <label for="lang_file" class="field-label">{{ __('Translations file (optional)') }}</label>
            <input id="lang_file" type="file" name="file" accept=".json,application/json" class="field-input py-1.5" @error('file') aria-invalid="true" @enderror>
            @error('file')<p class="field-error">{{ $message }}</p>@else<p class="field-help">{{ __('Already have the texts translated? Upload the .json (English text: translation), for example one downloaded from another language with Download .json.') }}</p>@enderror
        </div>
        <p class="text-sm text-slate-600">{{ __('The new language starts hidden while you translate it (automatically or by hand); anything not yet translated is shown in English. When you make it visible, it appears in the language selectors and in the mobile app, and businesses can choose it for their customer pages, Wallet passes and messages.') }}</p>
        <div><button class="btn-primary">{{ __('Add and translate') }}</button></div>
    </form>
</x-layouts.admin>
