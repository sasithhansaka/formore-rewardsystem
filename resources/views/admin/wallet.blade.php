<x-layouts.admin :title="__('Apple / Google Wallet')">
    <x-ui.page-header :title="__('Apple Wallet & Google Wallet')" :description="__('Credentials for issuing the passes of every business, their status and the sync jobs. Everything is set here; the .env variables keep working as a fallback.')" />

    @php
        // Un archivo está «cargado» si se subió aquí o si el .env apunta a uno legible.
        $loaded = fn (?string $path) => filled($path) && is_readable($path);
        $statusCards = ['apple' => ['Apple Wallet', $appleMissing], 'google' => ['Google Wallet', $googleMissing]];
    @endphp

    <div class="grid gap-6 lg:grid-cols-2">
        @foreach ($statusCards as $platform => [$name, $missing])
            <div class="card card-body">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="grid size-10 place-items-center rounded-xl {{ $missing ? 'bg-amber-50 text-amber-600' : 'bg-emerald-50 text-emerald-600' }}"><x-ui.icon name="wallet" class="size-5" /></span>
                        <h2 class="font-semibold text-slate-900">{{ $name }}</h2>
                    </div>
                    <x-ui.badge :color="$missing ? 'amber' : 'green'">{{ $missing ? __('Pending requirements') : __('Valid credentials') }}</x-ui.badge>
                </div>
                @if ($missing)
                    <ul class="mt-3 list-disc space-y-1 pl-5 text-sm text-slate-600">@foreach ($missing as $m)<li>{{ __($m) }}</li>@endforeach</ul>
                @else
                    <p class="mt-3 text-sm text-slate-600">{{ __('Ready: new and updated cards are issued automatically.') }}</p>
                @endif
                @if ($platform === 'google')
                    <p class="mt-3 text-xs text-slate-500">{!! __('Declared issuer mode: <strong>:mode</strong>. In demo mode only the test accounts added in the Google Pay &amp; Wallet console can save passes.', ['mode' => e($googleMode)]) !!}</p>
                @endif
                <div class="mt-4 flex flex-wrap gap-2 text-xs">
                    @foreach ($passStats[$platform] ?? [] as $row)<x-ui.badge>{{ __(\App\Models\WalletPass::STATUSES[$row->status] ?? $row->status) }}: {{ $row->n }}</x-ui.badge>@endforeach
                </div>
            </div>
        @endforeach
    </div>

    {{-- Por qué un pase instalado no se actualiza: cron, errores, HTTPS y registro de los iPhone (App\Wallet\WalletHealth) --}}
    @php($pendingChecks = collect($health)->where('ok', false))
    <section class="card card-body mt-6" aria-labelledby="wallet-updates">
        <h2 id="wallet-updates" class="flex flex-wrap items-center gap-2 font-semibold text-slate-900">{{ __('Automatic updates') }}
            <x-ui.badge :color="$pendingChecks->isEmpty() ? 'green' : 'amber'">{{ $pendingChecks->isEmpty() ? __('All set') : __(':count pending', ['count' => $pendingChecks->count()]) }}</x-ui.badge></h2>
        <p class="mt-1 text-sm text-slate-500">{{ __('Every stamp, points change, redemption or message updates the cards already in Apple Wallet and Google Wallet within a minute. If they do not change on the phone, the cause is here.') }}</p>
        <ul class="mt-3 grid gap-x-6 gap-y-2 text-sm md:grid-cols-2">
            @foreach ($health as $check)
                <li class="flex gap-2">
                    <span @class(['mt-0.5 grid size-5 shrink-0 place-items-center rounded-full text-xs font-bold', 'bg-green-100 text-green-700' => $check['ok'], 'bg-amber-100 text-amber-800' => ! $check['ok']]) aria-hidden="true">{{ $check['ok'] ? '✓' : '!' }}</span>
                    <span><span class="font-medium text-slate-900">{{ $check['label'] }}</span><span class="sr-only">: {{ $check['ok'] ? __('ready') : __('pending') }}</span>
                        @unless ($check['ok'])<span class="block text-xs text-slate-600">{{ $check['fix'] }}</span>@endunless</span>
                </li>
            @endforeach
        </ul>
        @if ($deviceLog)
            <h3 class="mt-5 text-sm font-semibold text-slate-900">{{ __('Latest messages from iPhones') }}</h3>
            <ul class="mt-2 space-y-1.5 text-xs text-slate-600">
                @foreach ($deviceLog as $entry)
                    <li class="break-words rounded-lg bg-slate-50 px-3 py-2"><span class="font-medium text-slate-500">{{ date('d/m/Y H:i', $entry['at']) }}</span> · {{ $entry['message'] }}</li>
                @endforeach
            </ul>
        @endif
    </section>

    {{-- Credenciales: se guardan en el servidor (archivos privados, contraseña cifrada) --}}
    <form method="POST" action="{{ route('admin.wallet.credentials') }}" enctype="multipart/form-data" class="mt-6 grid gap-6 lg:grid-cols-2">
        @csrf @method('PUT')
        <section class="card card-body" aria-labelledby="apple-credentials">
            <h2 id="apple-credentials" class="font-semibold text-slate-900">{{ __('Apple Wallet credentials') }}</h2>
            <ol class="mt-2 list-decimal space-y-1 pl-5 text-xs text-slate-500">
                <li>{{ __('developer.apple.com › Identifiers › Pass Type IDs: create one (e.g. pass.com.yourcompany.loyalty).') }}</li>
                <li>{{ __('Create its certificate, install it on a Mac and export it as .p12 with a password.') }}</li>
                <li>{{ __('Download the Apple WWDR G4 certificate and convert it to .pem.') }}</li>
            </ol>
            <div class="mt-4 grid gap-4">
                <x-ui.input name="apple_pass_type_id" :label="__('Pass Type ID')" :value="old('apple_pass_type_id', $stored['apple_pass_type_id'] ?? $apple['pass_type_identifier'])" placeholder="pass.com.yourcompany.loyalty" maxlength="150" />
                <x-ui.input name="apple_team_id" :label="__('Team ID')" :value="old('apple_team_id', $stored['apple_team_id'] ?? $apple['team_identifier'])" placeholder="ABCDE12345" maxlength="10" :help="__('10 characters, shown in Membership on developer.apple.com.')" />
                @foreach ([
                    ['apple_certificate', 'Pass certificate (.p12)', '.p12,.pem', $apple['certificate_path']],
                    ['apple_wwdr', 'Apple WWDR certificate', '.pem,.cer,.crt', $apple['wwdr_certificate_path']],
                    ['apple_key', 'Private key (.pem, optional)', '.pem,.key', $apple['key_path']],
                ] as [$field, $label, $accept, $path])
                    <div>
                        <label for="f_{{ $field }}" class="field-label flex items-center justify-between">{{ __($label) }}
                            @if ($loaded($path))<x-ui.badge color="green">{{ __('Loaded') }}</x-ui.badge>@else<x-ui.badge>{{ __('Not loaded') }}</x-ui.badge>@endif
                        </label>
                        <input id="f_{{ $field }}" type="file" name="{{ $field }}" accept="{{ $accept }}" class="mt-1 block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-medium hover:file:bg-slate-200">
                        @error($field)<p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
                    </div>
                @endforeach
                <x-ui.input name="apple_certificate_password" type="password" :label="__('Certificate password')" autocomplete="new-password" maxlength="200"
                            :placeholder="filled($stored['apple_certificate_password'] ?? null) || filled($apple['certificate_password']) ? __('•••••••• saved (leave empty to keep it)') : null" />
                <p class="text-xs text-slate-500">{{ __('Device registration URL (for Apple): :url', ['url' => $apple['web_service_url']]) }}</p>
            </div>
        </section>

        <section class="card card-body" aria-labelledby="google-credentials">
            <h2 id="google-credentials" class="font-semibold text-slate-900">{{ __('Google Wallet credentials') }}</h2>
            <ol class="mt-2 list-decimal space-y-1 pl-5 text-xs text-slate-500">
                <li>{{ __('pay.google.com/business/console › Google Wallet API: copy your Issuer ID.') }}</li>
                <li>{{ __('Google Cloud › Service accounts: create one and download its key as JSON.') }}</li>
                <li>{{ __('In the Wallet console › Users, invite the service account email as Developer.') }}</li>
            </ol>
            <div class="mt-4 grid gap-4">
                <x-ui.input name="google_issuer_id" :label="__('Issuer ID')" :value="old('google_issuer_id', $stored['google_issuer_id'] ?? $google['issuer_id'])" inputmode="numeric" maxlength="25" placeholder="3388000000012345678" />
                <x-ui.select name="google_issuer_mode" :label="__('Issuer mode')" :options="['demo' => __('Demo (test accounts only)'), 'live' => __('Live (approved by Google)')]" :value="old('google_issuer_mode', $stored['google_issuer_mode'] ?? $google['issuer_mode'])" />
                <div>
                    <label for="f_google_service_account" class="field-label flex items-center justify-between">{{ __('Service account (JSON)') }}
                        @if ($loaded($google['service_account_path']))<x-ui.badge color="green">{{ __('Loaded') }}</x-ui.badge>@else<x-ui.badge>{{ __('Not loaded') }}</x-ui.badge>@endif
                    </label>
                    <input id="f_google_service_account" type="file" name="google_service_account" accept=".json,application/json" class="mt-1 block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-medium hover:file:bg-slate-200">
                    @error('google_service_account')<p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
                </div>
                <p class="text-xs text-slate-500">{{ __('The files are stored privately on the server (outside public/), passwords are encrypted, and nothing is ever shown again.') }}</p>
            </div>
        </section>
        <div class="lg:col-span-2"><button class="btn-primary">{{ __('Save Wallet credentials') }}</button></div>
    </form>

    <div class="card mt-6 overflow-hidden">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
            <h2 class="font-semibold text-slate-900">{{ __('Sync jobs') }}</h2>
            <div class="flex gap-2 text-sm">@foreach (['failed' => __('Failed syncs'), 'pending' => __('Pending syncs'), 'done' => __('Completed syncs')] as $k => $l)<a href="?status={{ $k }}" @class(['tab', 'tab-active' => request('status', 'failed') === $k])>{{ $l }}</a>@endforeach</div>
        </div>
        @if ($jobs->isEmpty())
            <x-ui.empty icon="wallet" :title="__('No jobs with this status')" />
        @else
            <div class="overflow-x-auto"><table class="table-base">
                <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Company') }}</th><th>{{ __('Card') }}</th><th>{{ __('Action') }}</th><th class="text-right">{{ __('Attempts') }}</th><th>{{ __('Last error') }}</th><th></th></tr></thead>
                <tbody>@foreach ($jobs as $job)
                    <tr>
                        <td class="text-xs text-slate-500">{{ $job->updated_at->format('d/m/Y H:i') }}</td>
                        <td class="text-xs">{{ $job->tenant?->name }}</td>
                        <td class="font-mono text-xs">{{ $job->pass?->platform }} · {{ $job->pass?->card?->serial }}</td>
                        <td>{{ $job->action }}</td>
                        <td class="text-right">{{ $job->attempts }}</td>
                        <td class="max-w-md truncate text-xs text-red-700" title="{{ $job->last_error }}">{{ $job->last_error }}</td>
                        <td>@if ($job->status === 'failed')<form method="POST" action="{{ route('admin.wallet.retry', $job) }}">@csrf<button class="text-xs font-medium text-brand-700 hover:underline">{{ __('Retry') }}</button></form>@endif</td>
                    </tr>
                @endforeach</tbody>
            </table></div>
            <div class="border-t border-slate-100 px-4 py-3">{{ $jobs->links() }}</div>
        @endif
    </div>
</x-layouts.admin>
