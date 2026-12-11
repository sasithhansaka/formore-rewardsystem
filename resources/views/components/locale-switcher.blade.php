{{-- Selector de idioma (cookie + preferencia del usuario): lista desplegable con todos los idiomas activos, también los que
     se agreguen en Superadmin › Idiomas. compact: el botón muestra el código (EN) en lugar del nombre; up: abre hacia arriba. --}}
@props(['compact' => false, 'up' => false])
@php
    $current = app()->getLocale();
    $locales = available_locales();
@endphp
<details {{ $attributes->class('relative') }} data-dropdown>
    <summary class="flex cursor-pointer list-none items-center gap-1 rounded-lg px-1.5 py-1 hover:bg-current/10 [&::-webkit-details-marker]:hidden"
             title="{{ __('Language') }}" aria-label="{{ __('Language') }}: {{ $locales[$current] ?? $current }}">
        <x-ui.icon name="globe" class="size-4 shrink-0" />
        <span lang="{{ $current }}">{{ $compact ? strtoupper($current) : ($locales[$current] ?? $current) }}</span>
        <svg class="size-3.5 shrink-0 opacity-60" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.2 7.2a.75.75 0 0 1 1.06 0L10 10.94l3.74-3.74a.75.75 0 1 1 1.06 1.06l-4.27 4.27a.75.75 0 0 1-1.06 0L5.2 8.26a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" /></svg>
    </summary>
    <div @class(['absolute z-50 max-h-72 w-48 overflow-y-auto rounded-xl border border-slate-200 bg-white p-1.5 text-left text-sm shadow-xl',
                 'bottom-full mb-2' => $up, 'mt-2' => ! $up, 'right-0' => $compact, 'left-0' => ! $compact])>
        @foreach ($locales as $code => $name)
            <a href="{{ route('locale', $code) }}" rel="nofollow" hreflang="{{ $code }}" lang="{{ $code }}" @if ($code === $current) aria-current="true" @endif
               @class(['flex items-center justify-between gap-2 rounded-lg px-3 py-2 hover:bg-slate-50', 'font-semibold text-slate-900' => $code === $current, 'text-slate-600' => $code !== $current])>
                {{ $name }}@if ($code === $current)<x-ui.icon name="check" class="size-4 shrink-0 text-brand-600" />@endif
            </a>
        @endforeach
    </div>
</details>
