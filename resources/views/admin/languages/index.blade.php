{{--
    Superadmin › Idiomas: tabla de idiomas (como el módulo de idiomas de Tokio) con su avance, si se muestran en los
    selectores y en la app (Visible) y cuál es el de la plataforma (Por defecto). Los interruptores son formularios que
    envían por AJAX (ajax-nav) y la tabla vuelve actualizada.
--}}
@php
    $switch = fn (bool $on) => 'relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 '.($on ? 'bg-brand-600' : 'bg-slate-300');
    $knob = fn (bool $on) => 'inline-block size-5 rounded-full bg-white shadow transition '.($on ? 'translate-x-5' : 'translate-x-0.5');
    $rows = collect(\App\Localization\Languages::BUILT_IN)->map(fn ($name, $code) => [
        'code' => $code, 'name' => $name, 'builtIn' => true, 'active' => true, 'default' => default_locale() === $code, 'progress' => null,
    ])->values()->concat($languages);
@endphp
<x-layouts.admin :title="__('Languages')">
    <x-ui.page-header :title="__('Languages')" :description="__('Add languages to the platform and translate them from the panel, automatically or by hand. English is the source and the fallback: any text not yet translated is shown in English.')">
        <x-slot:actions><a data-offcanvas href="{{ route('admin.languages.create') }}" class="btn-primary"><x-ui.icon name="plus" class="size-4" /> {{ __('Add language') }}</a></x-slot:actions>
    </x-ui.page-header>

    <div class="card overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
            <h2 class="font-semibold text-slate-900">{{ __('Language list') }}</h2>
            <p class="text-xs text-slate-500">{{ __(':count texts per language: panels, website, customer pages, Wallet passes and the mobile app.', ['count' => number_format($total)]) }}</p>
        </div>
        <div class="overflow-x-auto">
            <table class="table-base w-full min-w-[760px]">
                <thead>
                    <tr>
                        <th class="w-12">#</th>
                        <th>{{ __('Language') }}</th>
                        <th>{{ __('Code') }}</th>
                        <th class="w-56">{{ __('Translated') }}</th>
                        <th class="text-center">{{ __('Visible') }}</th>
                        <th class="text-center">{{ __('Default') }}</th>
                        <th class="text-right">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $i => $row)
                        <tr data-language="{{ $row['code'] }}">
                            <td class="text-xs text-slate-400">{{ $i + 1 }}</td>
                            <td>
                                <p class="font-medium text-slate-900">{{ $row['name'] }}</p>
                                @if ($row['builtIn'])<p class="text-xs text-slate-500">{{ $row['code'] === 'en' ? __('Source language') : __('Included with Fidelia') }}</p>@endif
                            </td>
                            <td class="font-mono text-xs text-slate-600">{{ $row['code'] }}</td>
                            <td>
                                @if ($row['progress'])
                                    @php([$done, $all, $percent] = $row['progress'])
                                    <div class="flex items-center gap-3">
                                        <div class="h-2 flex-1 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100" aria-label="{{ __('Translated') }}">
                                            <div class="h-full rounded-full {{ $percent === 100 ? 'bg-emerald-500' : 'bg-brand-600' }}" style="width: {{ $percent }}%"></div>
                                        </div>
                                        <span class="w-10 text-right text-xs font-medium text-slate-700">{{ $percent }}%</span>
                                    </div>
                                    <p class="mt-1 text-xs text-slate-500">{{ __(':done of :total', ['done' => number_format($done), 'total' => number_format($all)]) }}</p>
                                @else
                                    <span class="text-xs text-slate-500">{{ $row['code'] === 'en' ? '—' : '100%' }}</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if ($row['builtIn'])
                                    <button type="button" class="{{ $switch(true) }}" role="switch" aria-checked="true" aria-label="{{ __('Visible') }}: {{ $row['name'] }}" disabled title="{{ __('Built-in languages are always visible.') }}"><span class="{{ $knob(true) }}"></span></button>
                                @else
                                    <form method="POST" action="{{ route('admin.languages.status', $row['code']) }}" class="inline">
                                        @csrf
                                        <button class="{{ $switch($row['active']) }}" role="switch" aria-checked="{{ $row['active'] ? 'true' : 'false' }}" aria-label="{{ __('Visible') }}: {{ $row['name'] }}"
                                                title="{{ $row['active'] ? __('Visible in the language selectors and the app. Click to hide it.') : __('Hidden while you translate it. Click to show it.') }}"><span class="{{ $knob($row['active']) }}"></span></button>
                                    </form>
                                @endif
                            </td>
                            <td class="text-center">
                                <form method="POST" action="{{ route('admin.languages.default', $row['code']) }}" class="inline">
                                    @csrf
                                    <button class="{{ $switch($row['default']) }}" role="switch" aria-checked="{{ $row['default'] ? 'true' : 'false' }}" aria-label="{{ __('Default') }}: {{ $row['name'] }}"
                                            @disabled($row['default'] || ! $row['active']) title="{{ $row['default'] ? __('Default language of the platform') : __('Use as the platform’s default language') }}"><span class="{{ $knob($row['default']) }}"></span></button>
                                </form>
                            </td>
                            <td>
                                <div class="flex items-center justify-end gap-2">
                                    @unless ($row['builtIn'])
                                        <a href="{{ route('admin.languages.edit', $row['code']) }}" class="inline-flex size-9 items-center justify-center rounded-lg text-amber-600 ring-1 ring-amber-300 hover:bg-amber-50" title="{{ __('Translate') }}" aria-label="{{ __('Translate') }}: {{ $row['name'] }}"><x-ui.icon name="globe" class="size-4" /></a>
                                        <a data-offcanvas href="{{ route('admin.languages.rename', $row['code']) }}" class="inline-flex size-9 items-center justify-center rounded-lg text-brand-700 ring-1 ring-brand-300 hover:bg-brand-50" title="{{ __('Edit') }}" aria-label="{{ __('Edit') }}: {{ $row['name'] }}"><svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125"/></svg></a>
                                        @unless ($row['default'])
                                            <form method="POST" action="{{ route('admin.languages.destroy', $row['code']) }}" class="inline"
                                                  data-confirm="{{ __('Delete :name and its translations? People and businesses using it go back to the default language. This cannot be undone.', ['name' => $row['name']]) }}">
                                                @csrf @method('DELETE')
                                                <button class="inline-flex size-9 items-center justify-center rounded-lg text-red-600 ring-1 ring-red-300 hover:bg-red-50" title="{{ __('Delete') }}" aria-label="{{ __('Delete') }}: {{ $row['name'] }}"><x-ui.icon name="trash" class="size-4" /></button>
                                            </form>
                                        @endunless
                                    @else
                                        <span class="text-xs text-slate-400">{{ __('Built-in') }}</span>
                                    @endunless
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($languages->isEmpty())
            <p class="border-t border-slate-100 px-5 py-4 text-sm text-slate-600">{{ __('Add one to translate the :count texts of the panels, the website, the customer pages and the Wallet passes.', ['count' => number_format($total)]) }}</p>
        @endif
    </div>
</x-layouts.admin>
