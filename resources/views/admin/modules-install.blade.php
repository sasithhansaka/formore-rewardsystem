<x-layouts.admin :title="__('Install or update a module')">
    <x-ui.page-header :title="__('Install or update a module')" :back="route('admin.modules')"
                      :description="__('Upload the module’s .zip. To update a module, upload its new version: it keeps its data and whether it is on.')" />

    @unless ($writable)
        <p class="mb-6 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900 ring-1 ring-inset ring-amber-600/20">
            {{ __('The Modules folder can’t be written. Give the web server write permission on the Modules and storage folders to install modules.') }}
        </p>
    @endunless

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="card p-5 lg:col-span-2">
            <form method="POST" action="{{ route('admin.modules.upload') }}" enctype="multipart/form-data" data-update-form
                  data-confirm="{{ __('A module runs its own code in Fidelia. Install only modules from developers you trust. Continue?') }}">
                @csrf
                <label for="package" class="field-label">{{ __('Module package') }}</label>
                <input id="package" name="package" type="file" accept=".zip,application/zip" required
                       class="block w-full text-sm text-slate-700 file:mr-4 file:rounded-lg file:border-0 file:bg-slate-100 file:px-4 file:py-2 file:text-sm file:font-medium file:text-slate-800 hover:file:bg-slate-200"
                       @error('package') aria-invalid="true" @enderror>
                @error('package')<p class="field-error">{{ $message }}</p>@else
                    <p class="field-help">{{ __('The module’s .zip file, with its module.json. Maximum :mb MB (PHP limit).', ['mb' => $maxUpload]) }}</p>
                @enderror
                <button class="btn-primary mt-4"><x-ui.icon name="upload" class="size-4" /> {{ __('Upload and install') }}</button>
            </form>
        </section>

        <section class="card p-5 text-sm text-slate-600">
            <h2 class="font-semibold text-slate-900">{{ __('How it works') }}</h2>
            <ol class="mt-3 list-decimal space-y-2 pl-5">
                <li>{{ __('Fidelia checks the .zip (its module.json, file paths and PHP syntax) and copies it to Modules/<name>.') }}</li>
                <li>{{ __('Turn it on in Installed modules: its database migrations run and its pages appear in the menu.') }}</li>
                <li>{{ __('Turn it off to hide it without losing its data. Delete it to remove its files; its tables stay in the database.') }}</li>
            </ol>
            <p class="mt-3 text-xs text-slate-500">{{ __('To build a module, read Modules/README.md or run php artisan module:make Name. Updates of Fidelia don’t touch your modules.') }}</p>
        </section>
    </div>

    @include('admin.partials.upload-progress', ['texts' => [
        'title' => __('Installing the module'),
        'install' => __('Installing: checking the module (its module.json, file paths and PHP syntax) and copying it to the Modules folder…'),
        'done' => __('Module installed'),
        'failed' => __('The module was not installed'),
        'http' => __('The server answered with an error (HTTP :status). Reload this page to see the installed modules; the details are in storage/logs.'),
        'offline' => __('No connection to the server. Check your connection and reload this page to see the installed modules.'),
    ]])
</x-layouts.admin>
