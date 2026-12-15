{{-- Ventana de progreso al subir un .zip (resources/js/update-progress.js): avance real de la subida y luego la instalación.
     La usan Actualizaciones y Módulos; el formulario lleva data-update-form. $texts: title, install, done, failed, http, offline. --}}
<dialog data-update-progress aria-labelledby="update-progress-title" class="m-auto w-[calc(100%-2rem)] max-w-md rounded-2xl bg-white p-0 shadow-2xl backdrop:bg-slate-950/40"
        data-text-upload="{{ __('Uploading the package… :percent%') }}"
        data-text-install="{{ $texts['install'] }}"
        data-text-done="{{ $texts['done'] }}"
        data-text-failed="{{ $texts['failed'] }}"
        data-text-http="{{ $texts['http'] }}"
        data-text-expired="{{ __('Your session expired. Reload the page, sign in and upload the package again.') }}"
        data-text-offline="{{ $texts['offline'] }}"
        data-text-close="{{ __('Close') }}">
    <div class="p-6">
        <div class="flex items-center gap-3">
            <span class="grid size-10 shrink-0 place-items-center rounded-full bg-brand-50 text-brand-600" data-update-icon><x-ui.icon name="download" class="size-5" /></span>
            <h2 id="update-progress-title" class="text-base font-semibold text-slate-900" data-update-title>{{ $texts['title'] }}</h2>
        </div>
        <p class="mt-3 min-h-10 text-sm text-slate-600" data-update-step aria-live="polite"></p>
        <div class="mt-3 h-2.5 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-labelledby="update-progress-title" aria-valuemin="0" aria-valuemax="100" data-update-bar>
            <div class="h-full w-0 rounded-full bg-brand-600 transition-[width] duration-300" data-update-fill></div>
        </div>
        <p class="mt-3 text-xs text-slate-500" data-update-note>{{ __('Do not close or reload this page until it finishes.') }}</p>
    </div>
    <div class="hidden justify-end rounded-b-2xl border-t border-slate-100 bg-slate-50 px-6 py-4" data-update-actions>
        <button type="button" class="btn-primary" data-update-close>{{ __('Continue') }}</button>
    </div>
</dialog>
