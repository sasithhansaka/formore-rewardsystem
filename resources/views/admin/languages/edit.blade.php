{{--
    Editor de traducciones de un idioma agregado (estilo tabla, como el de Tokio). resources/js/translator.js trae los
    textos por AJAX (búsqueda, estado y páginas), guarda cada uno mientras se escribe o con su botón, los traduce
    automáticamente uno por uno (globo) o todos en lotes, y recarga la vista previa al guardar, sin recargar la página.
--}}
@php([$done, $total, $percent] = $progress)
<x-layouts.admin :title="__('Translate :name', ['name' => $name])">
    <x-ui.page-header :title="__('Translate :name', ['name' => $name])" :back="route('admin.languages.index')"
        :description="__('Translate each text by hand or automatically. Keep placeholders such as :name and the | separators of plurals exactly as they are; automatic translation keeps them for you.')">
        <x-slot:actions>
            @if ($active)
                <a href="{{ route('locale', $code) }}" class="btn-secondary" data-no-ajax><x-ui.icon name="globe" class="size-4" /> {{ __('Use :name in the panel', ['name' => $name]) }}</a>
            @else
                <x-ui.badge color="amber">{{ __('Hidden: only you see it here') }}</x-ui.badge>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div data-translator data-strings="{{ route('admin.languages.strings', $code) }}" data-update="{{ route('admin.languages.strings.update', $code) }}"
         data-auto="{{ route('admin.languages.auto', $code) }}" data-auto-all="{{ route('admin.languages.auto-all', $code) }}" class="space-y-6">

        <div class="grid gap-6 lg:grid-cols-2">
            <div class="card card-body">
                <div class="flex items-center justify-between text-sm">
                    <span class="font-medium text-slate-900">{{ __('Translated') }}</span>
                    <span class="text-slate-600" data-tr-count>{{ __(':done of :total texts translated', ['done' => number_format($done), 'total' => number_format($total)]) }}</span>
                </div>
                <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $percent }}" aria-label="{{ __('Translated') }}" data-tr-progress>
                    <div class="h-full rounded-full bg-brand-600 transition-all" style="width: {{ $percent }}%" data-tr-bar></div>
                </div>
                <div class="mt-4 flex flex-wrap items-center gap-3">
                    <label for="tr_engine" class="text-sm font-medium text-slate-700">{{ __('Automatic translation') }}</label>
                    <select id="tr_engine" class="field-input w-auto py-1.5 text-sm" data-tr-engine>
                        @foreach ($engines as $key => $label)<option value="{{ $key }}" @selected($key === $engine)>{{ $label }}</option>@endforeach
                    </select>
                </div>
                <p class="mt-2 text-xs text-slate-500">
                    {{ isset($engines['ai']) ? __('The AI engine uses the provider, key and model of Superadmin › Settings › AI Assistant; each batch is billed to that account. Google Translate is free but unofficial, and some servers are blocked.') : __('Google Translate is free but unofficial, and some servers are blocked. Save a Claude or ChatGPT key in Superadmin › Settings › AI Assistant to use AI translation instead.') }}
                    {{ __('Review automatic translations before making the language visible.') }}
                </p>
            </div>

            {{-- Traducir fuera del panel: bajar todos los textos y subir el archivo ya traducido. --}}
            <div class="card card-body">
                <p class="font-medium text-slate-900">{{ __('Translate with a file') }}</p>
                <p class="mt-1 text-sm text-slate-600">{{ __('Download the .json with every text, translate the values in any editor or translation tool (keep the English keys and the placeholders), and upload it here. Empty values are ignored, so what is already translated stays.') }}</p>
                <form method="POST" action="{{ route('admin.languages.upload', $code) }}" enctype="multipart/form-data" class="mt-4 flex flex-wrap items-center gap-3">
                    @csrf
                    <a href="{{ route('admin.languages.download', $code) }}" class="btn-secondary" data-no-ajax><x-ui.icon name="download" class="size-4" /> {{ __('Download .json') }}</a>
                    <label class="sr-only" for="tr_file">{{ __('Translated .json file') }}</label>
                    <input id="tr_file" type="file" name="file" accept=".json,application/json" required class="field-input w-auto min-w-0 flex-1 py-1.5" @error('file') aria-invalid="true" @enderror>
                    <button class="btn-primary">{{ __('Upload .json') }}</button>
                </form>
                @error('file')<p class="field-error">{{ $message }}</p>@enderror
            </div>
        </div>

        <div class="grid gap-6" data-tr-layout>
            <section class="card min-w-0 overflow-hidden">
                <div class="flex flex-wrap items-center gap-3 border-b border-slate-100 px-5 py-4">
                    <h2 class="mr-auto font-semibold text-slate-900">{{ __('Language content') }}</h2>
                    <label class="relative min-w-56 flex-1 sm:max-w-xs">
                        <span class="sr-only">{{ __('Search texts') }}</span>
                        <x-ui.icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
                        <input type="search" class="field-input pl-9" placeholder="{{ __('Search in English, Spanish or your translation') }}" data-tr-search autocomplete="off">
                    </label>
                    <div class="inline-flex rounded-lg bg-slate-100 p-1 text-sm" role="group" aria-label="{{ __('Show') }}">
                        <button type="button" class="rounded-md px-3 py-1.5 font-medium" data-tr-status="missing" aria-pressed="true">{{ __('To translate') }}</button>
                        <button type="button" class="rounded-md px-3 py-1.5 font-medium" data-tr-status="done" aria-pressed="false">{{ __('Translated') }}</button>
                        <button type="button" class="rounded-md px-3 py-1.5 font-medium" data-tr-status="all" aria-pressed="false">{{ __('All') }}</button>
                    </div>
                    <button type="button" class="btn-secondary" data-tr-preview-toggle aria-pressed="false"><x-ui.icon name="eye" class="size-4" /> {{ __('Live preview') }}</button>
                    <button type="button" class="btn-primary" data-tr-all><x-ui.icon name="globe" class="size-4" /> {{ __('Translate all') }}</button>
                </div>

                <div class="overflow-x-auto">
                    <table class="table-base w-full min-w-[760px]">
                        <thead>
                            <tr>
                                <th class="w-12">#</th>
                                <th>{{ __('Original text') }}</th>
                                <th class="w-[38%]">{{ __('Translation') }}</th>
                                <th class="w-20 text-center">{{ __('Automatic') }}</th>
                                <th class="w-20 text-center">{{ __('Save') }}</th>
                            </tr>
                        </thead>
                        <tbody data-tr-list aria-live="polite" aria-busy="true">
                            <tr><td colspan="5" class="py-10 text-center text-sm text-slate-500">{{ __('Loading…') }}</td></tr>
                        </tbody>
                    </table>
                </div>

                <div class="flex items-center justify-between gap-3 border-t border-slate-100 px-5 py-3 text-sm">
                    <span class="text-slate-500" data-tr-page></span>
                    <div class="flex gap-2">
                        <button type="button" class="btn-secondary" data-tr-prev><x-ui.icon name="arrow-left" class="size-4" /> {{ __('Previous') }}</button>
                        <button type="button" class="btn-secondary" data-tr-next>{{ __('Next') }}</button>
                    </div>
                </div>
            </section>

            <aside class="min-w-0 xl:sticky xl:top-20 xl:self-start" data-tr-preview-panel hidden>
                <div class="card overflow-hidden">
                    <div class="flex flex-wrap items-center gap-3 border-b border-slate-100 px-4 py-3">
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold text-slate-900">{{ __('Live preview') }}</p>
                            <p class="text-xs text-slate-500">{{ __('It reloads after each saved text. Only you see this page in :name.', ['name' => $name]) }}</p>
                        </div>
                        <label class="sr-only" for="tr-preview-page">{{ __('Page') }}</label>
                        <select id="tr-preview-page" class="field-input w-auto py-1.5 text-sm" data-tr-preview-page>
                            @foreach ($pages as $url => $label)<option value="{{ $url }}">{{ $label }}</option>@endforeach
                        </select>
                    </div>
                    <iframe data-src="{{ array_key_first($pages) }}" title="{{ __('Live preview') }}" class="block h-[640px] w-full bg-slate-50" data-tr-preview></iframe>
                </div>
            </aside>
        </div>

        <template data-tr-template>
            <tr data-tr-row>
                <td class="align-top text-xs text-slate-400" data-tr-num></td>
                <td class="align-top">
                    <p class="whitespace-pre-wrap break-words text-sm font-medium text-slate-900" data-tr-source></p>
                    <p class="mt-1 whitespace-pre-wrap break-words text-xs text-slate-500"><span class="font-medium">{{ __('Spanish') }}:</span> <span data-tr-es></span></p>
                </td>
                <td class="align-top">
                    <textarea rows="1" class="field-input resize-y" data-tr-input></textarea>
                    <p class="field-error" data-tr-error hidden></p>
                    <p class="mt-1 text-xs font-medium" data-tr-state></p>
                </td>
                <td class="align-top text-center">
                    <button type="button" class="inline-flex size-10 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200 hover:bg-emerald-100 disabled:opacity-50" data-tr-auto title="{{ __('Translate automatically') }}">
                        <x-ui.icon name="globe" class="size-4" /><span class="sr-only">{{ __('Translate automatically') }}</span>
                    </button>
                </td>
                <td class="align-top text-center">
                    <button type="button" class="inline-flex size-10 items-center justify-center rounded-lg bg-brand-600 text-white hover:bg-brand-700 disabled:opacity-50" data-tr-save title="{{ __('Save') }}">
                        <x-ui.icon name="check" class="size-4" /><span class="sr-only">{{ __('Save') }}</span>
                    </button>
                </td>
            </tr>
        </template>

        {{-- «Traducir todo»: avance por lotes, con tiempo estimado y opción de detener. --}}
        <dialog class="m-auto w-full max-w-md rounded-2xl bg-white p-0 shadow-2xl backdrop:bg-slate-900/40" data-tr-all-dialog aria-labelledby="tr-all-title">
            <div class="p-6">
                <h2 id="tr-all-title" class="text-lg font-semibold text-slate-900">{{ __('Translating all texts') }}</h2>
                <p class="mt-1 text-sm text-slate-600" data-tr-all-text>{{ __('Preparing…') }}</p>
                <div class="mt-4 h-3 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" data-tr-all-progress>
                    <div class="h-full rounded-full bg-brand-600 transition-all" style="width: 0%" data-tr-all-bar></div>
                </div>
                <p class="mt-2 text-xs text-slate-500" data-tr-all-eta></p>
                <p class="field-error mt-3" data-tr-all-error hidden></p>
                <p class="mt-3 text-xs text-slate-500">{{ __('Keep this page open. You can stop and continue later: what is already translated is saved.') }}</p>
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50 px-6 py-4">
                <button type="button" class="btn-secondary" data-tr-all-stop>{{ __('Stop') }}</button>
                <button type="button" class="btn-primary" data-tr-all-close hidden>{{ __('Close') }}</button>
            </div>
        </dialog>
    </div>
</x-layouts.admin>
