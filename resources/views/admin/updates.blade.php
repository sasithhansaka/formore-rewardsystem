<x-layouts.admin :title="__('Updates')">
    <x-ui.page-header :title="__('Updates')" :description="__('Install new versions of Fidelia from the dashboard: upload the update package and the files, database migrations and caches are updated automatically.')" />

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="card p-5 lg:col-span-2">
            <dl>
                <dt class="text-xs font-medium text-slate-500">{{ __('Installed version') }}</dt>
                <dd class="mt-1 text-2xl font-semibold text-slate-900">{{ $version }}</dd>
            </dl>

            <form method="POST" action="{{ route('admin.updates.upload') }}" enctype="multipart/form-data" class="mt-5 border-t border-slate-100 pt-5" data-update-form
                  data-confirm="{{ __('The files will be replaced and the migrations applied. Have you backed up the database? (Fidelia saves a copy of the replaced files.)') }}">
                @csrf
                <label for="package" class="field-label">{{ __('Update package') }}</label>
                <input id="package" name="package" type="file" accept=".zip,application/zip" required
                       class="block w-full text-sm text-slate-700 file:mr-4 file:rounded-lg file:border-0 file:bg-slate-100 file:px-4 file:py-2 file:text-sm file:font-medium file:text-slate-800 hover:file:bg-slate-200"
                       @error('package') aria-invalid="true" @enderror>
                @error('package')<p class="field-error">{{ $message }}</p>@else
                    <p class="field-help">{{ __('The update_X.Y.Z.zip file from the updates folder of the version you downloaded from Codester. Maximum :mb MB (PHP limit).', ['mb' => $maxUpload]) }}</p>
                @enderror
                <button class="btn-primary mt-4"><x-ui.icon name="download" class="size-4" /> {{ __('Upload and install') }}</button>
            </form>
        </section>

        <section class="card p-5 text-sm text-slate-600">
            <h2 class="font-semibold text-slate-900">{{ __('How it works') }}</h2>
            <ol class="mt-3 list-decimal space-y-2 pl-5">
                <li>{{ __('Back up the database (cPanel › phpMyAdmin › Export).') }}</li>
                <li>{{ __('Download the new version from Codester and unzip it on your computer.') }}</li>
                <li>{{ __('Upload updates/update_X.Y.Z.zip here. It contains only the new and changed files.') }}</li>
                <li>{{ __('Fidelia checks the package, saves a copy of the files it replaces (storage/app/updates), copies the new ones, runs the migrations and clears the caches.') }}</li>
            </ol>
            <p class="mt-3 text-xs text-slate-500">{{ __('Updates are installed in order: each package says which version it requires. Your .env file and the storage folder are never touched.') }}</p>
        </section>
    </div>

    <section class="card mt-6 overflow-hidden">
        <div class="border-b border-slate-100 px-5 py-4"><h2 class="font-semibold text-slate-900">{{ __('Update history') }}</h2></div>
        @if ($history)
            <div class="overflow-x-auto"><table class="table-base">
                <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Version') }}</th><th>{{ __('Files') }}</th><th>{{ __('Backup') }}</th><th>{{ __('By') }}</th></tr></thead>
                <tbody>@foreach ($history as $h)
                    <tr>
                        <td class="text-xs text-slate-600">{{ \Illuminate\Support\Carbon::parse($h['at'])->format('Y-m-d H:i') }}</td>
                        <td class="font-medium">{{ $h['from'] }} → {{ $h['to'] }}</td>
                        <td class="text-xs text-slate-600">{{ trans_choice(':count replaced|:count replaced', $h['files']) }}@if ($h['deleted']), {{ trans_choice(':count removed|:count removed', $h['deleted']) }}@endif</td>
                        <td class="font-mono text-xs text-slate-500">storage/app/updates/{{ $h['backup'] }}</td>
                        <td class="text-xs text-slate-600">{{ $h['by'] }}</td>
                    </tr>
                @endforeach</tbody>
            </table></div>
        @else
            <p class="px-5 py-4 text-sm text-slate-500">{{ __('No updates have been installed from the dashboard yet.') }}</p>
        @endif
    </section>

    {{-- Ventana de progreso de la instalación (resources/js/update-progress.js): avance real de la subida y luego la instalación. --}}
    <dialog data-update-progress aria-labelledby="update-progress-title" class="m-auto w-[calc(100%-2rem)] max-w-md rounded-2xl bg-white p-0 shadow-2xl backdrop:bg-slate-950/40"
            data-text-upload="{{ __('Uploading the package… :percent%') }}"
            data-text-install="{{ __('Installing: saving a copy of the replaced files, copying the new ones, running the migrations and clearing the caches…') }}"
            data-text-done="{{ __('Update installed') }}"
            data-text-failed="{{ __('The update was not installed') }}"
            data-text-http="{{ __('The server answered with an error (HTTP :status). Reload this page to see the installed version; the details are in storage/logs.') }}"
            data-text-expired="{{ __('Your session expired. Reload the page, sign in and upload the package again.') }}"
            data-text-offline="{{ __('No connection to the server. Check your connection and reload this page to see the installed version.') }}"
            data-text-close="{{ __('Close') }}">
        <div class="p-6">
            <div class="flex items-center gap-3">
                <span class="grid size-10 shrink-0 place-items-center rounded-full bg-brand-50 text-brand-600" data-update-icon><x-ui.icon name="download" class="size-5" /></span>
                <h2 id="update-progress-title" class="text-base font-semibold text-slate-900" data-update-title>{{ __('Installing the update') }}</h2>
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

    {{-- Edición con licencia: estado de la licencia y descarga desde el servidor de licencias (app/Licensing). --}}
    @includeIf('licensing::panel')
</x-layouts.admin>
