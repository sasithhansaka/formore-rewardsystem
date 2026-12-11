<x-layouts.admin :title="__('Edit language')">
    <x-ui.page-header :title="__('Edit language')" :back="route('admin.languages.index')" />
    <form method="POST" action="{{ route('admin.languages.update', $code) }}" class="card card-body grid max-w-xl gap-5">
        @csrf @method('PUT')
        <x-ui.input name="name" :label="__('Name')" :value="$name" required maxlength="40"
                    :help="__('Written in the language itself: it is how people see it in the language selector.')" />
        <div>
            <p class="field-label">{{ __('Language code') }}</p>
            <p class="font-mono text-sm text-slate-700">{{ $code }}</p>
        </div>
        <div><button class="btn-primary">{{ __('Save') }}</button></div>
    </form>
</x-layouts.admin>
