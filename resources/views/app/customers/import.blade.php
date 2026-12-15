<x-layouts.app :title="__('Import customers')">
    <x-ui.page-header :title="__('Import customers')" :back="route('app.customers.index')"
                      :description="__('Bring your list from a spreadsheet or another system. Nobody is duplicated: if the phone or email already exists, that customer stays as is.')" />

    @if ($result)
        <div class="card card-body mb-6 space-y-4" data-import-result>
            <h2 class="font-semibold text-slate-900">{{ __('Import result') }}</h2>
            @if ($result['stopped'])
                <p class="rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900 ring-1 ring-amber-200">{{ $result['stopped'] }}</p>
            @endif
            <div class="grid grid-cols-3 gap-4">
                <x-ui.stat :label="__('New customers')" :value="number_format($result['created'])" tone="green" />
                <x-ui.stat :label="__('Already existed')" :value="number_format($result['existing'])" tone="slate" />
                <x-ui.stat :label="__('Cards given')" :value="number_format($result['cards'])" />
            </div>
            @if ($result['notes'])
                <div>
                    <p class="text-sm font-medium text-slate-800">{{ __('Rows to check') }}</p>
                    <ul class="mt-2 max-h-64 space-y-1 overflow-y-auto rounded-lg bg-slate-50 p-3 text-xs text-slate-700">
                        @foreach (array_slice($result['notes'], 0, 100) as $note)<li>{{ $note }}</li>@endforeach
                        @if (count($result['notes']) > 100)<li class="text-slate-500">{{ __('…and :count more.', ['count' => count($result['notes']) - 100]) }}</li>@endif
                    </ul>
                </div>
            @endif
            <a href="{{ route('app.customers.index') }}" class="btn-secondary w-fit">{{ __('See customers') }}</a>
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <form method="POST" action="{{ route('app.customers.import.store') }}" enctype="multipart/form-data" class="card card-body space-y-5 lg:col-span-2">
            @csrf
            <div>
                <label for="file" class="field-label">{{ __('File') }}</label>
                <input id="file" type="file" name="file" required accept=".csv,.txt,.xlsx,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                       class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-brand-700">
                <p class="mt-1 text-xs text-slate-500">{{ __('CSV or Excel (.xlsx), up to 2 MB and :max customers.', ['max' => number_format(\App\Crm\CustomerImport::MAX_ROWS)]) }}</p>
                @error('file')<p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
            </div>
            <x-ui.select name="loyalty_program_id" :label="__('Also give them a card from')" :options="$programs" :placeholder="__('Don’t give a card')"
                         :help="__('Whoever doesn’t have it yet gets the card, with the balance column as their starting balance: stamps or points, or an amount on cashback and gift cards.')" />
            <x-ui.checkbox name="consent" :label="__('These customers agreed to receive promotions')"
                           :help="__('Check it only if they gave you their permission. Without it, they only get messages about their card, not campaigns.')" />
            <button class="btn-primary">{{ __('Import') }}</button>
        </form>

        <div class="card card-body h-fit space-y-4 text-sm">
            <h2 class="font-semibold text-slate-900">{{ __('How to prepare the file') }}</h2>
            <p class="text-slate-600">{{ __('The first row has the column names, in English or Spanish. Only the name and a phone or email are required.') }}</p>
            <table class="w-full text-xs">
                <thead class="text-left text-slate-500"><tr><th class="pb-1 font-medium">{{ __('Column') }}</th><th class="pb-1 font-medium">{{ __('Example') }}</th></tr></thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    <tr><td class="py-1.5 font-mono">name / nombre</td><td>Ana López</td></tr>
                    <tr><td class="py-1.5 font-mono">phone / telefono</td><td>9999-1234</td></tr>
                    <tr><td class="py-1.5 font-mono">email / correo</td><td>ana@example.com</td></tr>
                    <tr><td class="py-1.5 font-mono">birthday / cumpleanos</td><td>15/04/1990</td></tr>
                    <tr><td class="py-1.5 font-mono">tags / etiquetas</td><td>vip, centro</td></tr>
                    <tr><td class="py-1.5 font-mono">balance / saldo</td><td>3</td></tr>
                </tbody>
            </table>
            <p class="text-xs text-slate-500">{{ __('Phone numbers without a country code are taken as from :country.', ['country' => tenant()->country]) }}</p>
            <a download="{{ __('customers') }}.csv" data-no-ajax class="btn-secondary w-full"
               href="data:text/csv;charset=utf-8,{{ rawurlencode("\u{FEFF}name,phone,email,birthday,tags,balance\nAna López,9999-1234,ana@example.com,15/04/1990,vip,3\nLuis Mejía,+50488887777,,,,0\n") }}">
                <x-ui.icon name="download" class="size-4" /> {{ __('Download an example') }}
            </a>
        </div>
    </div>
</x-layouts.app>
