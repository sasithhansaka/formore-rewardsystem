@props(['links' => [], 'pinned' => 3])
{{--
    Barra superior del panel: accesos rápidos (los primeros $pinned como íconos en escritorio, todos en el menú)
    y el idioma. $links = [[etiqueta traducida, ruta, ícono]], ya filtrados por permiso. Menús con <details>: sin JS
    funcionan igual; app.js solo cierra el abierto al hacer clic fuera.
--}}
@php($current = app()->getLocale())
<div class="flex items-center gap-1">
    @foreach (array_slice($links, 0, $pinned) as [$label, $route, $icon])
        <a href="{{ route($route) }}" @class(['hidden size-9 place-items-center rounded-lg transition hover:bg-slate-100 hover:text-slate-900 md:grid',
            'bg-slate-100 text-slate-900' => request()->routeIs($route), 'text-slate-500' => ! request()->routeIs($route)])
           title="{{ $label }}" aria-label="{{ $label }}"><x-ui.icon :name="$icon" class="size-5" /></a>
    @endforeach

    @if ($links)
        <details class="relative" data-dropdown>
            <summary class="flex h-9 cursor-pointer list-none items-center gap-1.5 rounded-lg px-2.5 text-sm font-medium text-slate-600 hover:bg-slate-100 [&::-webkit-details-marker]:hidden">
                <x-ui.icon name="bolt" class="size-4" /><span class="hidden sm:inline">{{ __('Quick access') }}</span>
                <svg class="size-3.5 text-slate-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.2 7.2a.75.75 0 0 1 1.06 0L10 10.94l3.74-3.74a.75.75 0 1 1 1.06 1.06l-4.27 4.27a.75.75 0 0 1-1.06 0L5.2 8.26a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" /></svg>
            </summary>
            <div class="absolute right-0 z-50 mt-2 w-72 rounded-xl border border-slate-200 bg-white p-1.5 shadow-xl">
                <p class="px-3 pb-1 pt-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">{{ __('Configure and manage') }}</p>
                @foreach ($links as [$label, $route, $icon])
                    <a href="{{ route($route) }}" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm text-slate-700 hover:bg-slate-50 hover:text-slate-900">
                        <span class="grid size-8 place-items-center rounded-lg bg-slate-100 text-slate-600"><x-ui.icon :name="$icon" class="size-4" /></span>{{ $label }}
                    </a>
                @endforeach
            </div>
        </details>
    @endif

    <details class="relative" data-dropdown>
        <summary class="flex h-9 cursor-pointer list-none items-center gap-1.5 rounded-lg px-2.5 text-sm font-medium text-slate-600 hover:bg-slate-100 [&::-webkit-details-marker]:hidden"
                 title="{{ __('Language') }}" aria-label="{{ __('Language') }}: {{ available_locales()[$current] ?? $current }}">
            <x-ui.icon name="globe" class="size-4" /><span>{{ strtoupper($current) }}</span>
            <svg class="size-3.5 text-slate-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.2 7.2a.75.75 0 0 1 1.06 0L10 10.94l3.74-3.74a.75.75 0 1 1 1.06 1.06l-4.27 4.27a.75.75 0 0 1-1.06 0L5.2 8.26a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" /></svg>
        </summary>
        <div class="absolute right-0 z-50 mt-2 w-44 rounded-xl border border-slate-200 bg-white p-1.5 shadow-xl">
            @foreach (available_locales() as $code => $name)
                <a href="{{ route('locale', $code) }}" rel="nofollow" hreflang="{{ $code }}" lang="{{ $code }}" @if ($code === $current) aria-current="true" @endif
                   @class(['flex items-center justify-between rounded-lg px-3 py-2 text-sm hover:bg-slate-50', 'font-semibold text-slate-900' => $code === $current, 'text-slate-600' => $code !== $current])>
                    {{ $name }}@if ($code === $current)<x-ui.icon name="check" class="size-4 text-brand-600" />@endif
                </a>
            @endforeach
        </div>
    </details>
</div>
