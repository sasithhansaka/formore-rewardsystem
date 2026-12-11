{{-- Tablas de Países y monedas (también la respuesta AJAX del panel lateral, para actualizar sin recargar). --}}
<div class="grid gap-6 lg:grid-cols-2">
    <div class="card overflow-hidden">
        <div class="border-b border-slate-100 px-5 py-4"><h2 class="font-semibold text-slate-900">{{ __('Countries') }}</h2></div>
        <div class="overflow-x-auto"><table class="table-base">
            <thead><tr><th>{{ __('Country') }}</th><th>{{ __('Currency') }}</th><th>{{ __('Phone') }}</th><th>{{ __('Time zone') }}</th><th></th></tr></thead>
            <tbody>@foreach ($countries as $code => $c)
                @php $calling = \App\Onboarding\CreatorCatalog::callingCode($code); @endphp
                <tr data-location-row="country-{{ $code }}">
                    <td><span class="font-mono text-xs text-slate-500">{{ $code }}</span> {{ __($c['name']) }}</td>
                    <td class="font-mono text-xs">{{ $c['currency'] }}</td>
                    <td class="text-xs text-slate-600">@if ($calling)+{{ $calling[0] }} · {{ trans_choice(':count digit|:count digits', $calling[1]) }}@endif</td>
                    <td class="text-xs text-slate-600">{{ str_replace('_', ' ', $c['timezone']) }}</td>
                    <td class="text-right">@include('admin.partials.location-actions', [
                        'type' => 'country', 'code' => $code, 'custom' => isset($customCountries[$code]),
                        'builtIn' => isset(\App\Onboarding\CreatorCatalog::COUNTRIES[$code]),
                        'item' => ['name' => __($c['name']), 'currency' => $c['currency'], 'timezone' => $c['timezone'], 'dial' => $calling[0] ?? '', 'digits' => $calling[1] ?? ''],
                    ])</td>
                </tr>
            @endforeach</tbody>
        </table></div>
        @if ($hiddenCountries)
            <div class="border-t border-slate-100 px-5 py-3 text-xs text-slate-500">
                <p class="font-medium text-slate-600">{{ __('Removed from the list') }}</p>
                <ul class="mt-2 flex flex-wrap gap-2">@foreach ($hiddenCountries as $code => $name)
                    <li class="flex items-center gap-2 rounded-full bg-slate-100 py-1 pl-3 pr-1" data-location-row="hidden-country-{{ $code }}">
                        <span><span class="font-mono">{{ $code }}</span> {{ $name }}</span>
                        <form method="POST" action="{{ route('admin.locations.restore', ['country', $code]) }}" data-location-delete data-no-lock
                              data-confirm-text="{{ __('Restore :code to the list?', ['code' => $code]) }}">@csrf
                            <button class="rounded-full bg-white px-2 py-0.5 font-medium text-brand-700 ring-1 ring-slate-200 hover:bg-brand-50">{{ __('Restore') }}</button>
                        </form>
                    </li>
                @endforeach</ul>
            </div>
        @endif
    </div>

    <div class="card self-start overflow-hidden">
        <div class="border-b border-slate-100 px-5 py-4"><h2 class="font-semibold text-slate-900">{{ __('Currencies') }}</h2></div>
        <div class="overflow-x-auto"><table class="table-base">
            <thead><tr><th>{{ __('Currency') }}</th><th>{{ __('Example') }}</th><th></th></tr></thead>
            <tbody>@foreach ($currencies as $code => $label)
                <tr data-location-row="currency-{{ $code }}">
                    <td>{{ __($label) }}</td>
                    <td class="text-xs text-slate-600">{{ money(123450, $code) }}</td>
                    <td class="text-right">@include('admin.partials.location-actions', [
                        'type' => 'currency', 'code' => $code, 'custom' => isset($customCurrencies[$code]),
                        'builtIn' => isset(\App\Onboarding\CreatorCatalog::CURRENCIES[$code]),
                        'item' => ['name' => trim(preg_replace('/\s*\('.preg_quote($code, '/').'\)$/', '', __($label)))],
                    ])</td>
                </tr>
            @endforeach</tbody>
        </table></div>
        @if ($hiddenCurrencies)
            <div class="border-t border-slate-100 px-5 py-3 text-xs text-slate-500">
                <p class="font-medium text-slate-600">{{ __('Removed from the list') }}</p>
                <ul class="mt-2 flex flex-wrap gap-2">@foreach ($hiddenCurrencies as $code => $name)
                    <li class="flex items-center gap-2 rounded-full bg-slate-100 py-1 pl-3 pr-1" data-location-row="hidden-currency-{{ $code }}">
                        <span><span class="font-mono">{{ $code }}</span> {{ $name }}</span>
                        <form method="POST" action="{{ route('admin.locations.restore', ['currency', $code]) }}" data-location-delete data-no-lock
                              data-confirm-text="{{ __('Restore :code to the list?', ['code' => $code]) }}">@csrf
                            <button class="rounded-full bg-white px-2 py-0.5 font-medium text-brand-700 ring-1 ring-slate-200 hover:bg-brand-50">{{ __('Restore') }}</button>
                        </form>
                    </li>
                @endforeach</ul>
            </div>
        @endif
    </div>
</div>
