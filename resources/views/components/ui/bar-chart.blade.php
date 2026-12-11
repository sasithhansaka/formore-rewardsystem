@props(['data' => [], 'format' => null, 'color' => 'bg-brand-500', 'height' => 'h-40'])
{{-- Gráfico de barras en CSS. $data: [etiqueta => valor]. Sin librerías. --}}
@php
    $max = max(1, ...array_values($data ?: [0]));
    $fmt = $format ?? fn ($v) => number_format($v);
@endphp
@if (empty($data) || array_sum($data) == 0)
    <div class="grid {{ $height }} place-items-center rounded-xl bg-slate-50 text-sm text-slate-400">{{ __('No data for the period') }}</div>
@else
    <div class="flex {{ $height }} items-end gap-1" role="img" aria-label="{{ __('Bar chart') }}">
        @foreach ($data as $label => $value)
            <div class="group relative flex h-full flex-1 flex-col justify-end">
                <div class="{{ $color }} min-h-[2px] rounded-t-sm opacity-85 transition group-hover:opacity-100" style="height: {{ round($value / $max * 100, 1) }}%"></div>
                <div class="pointer-events-none absolute -top-8 left-1/2 z-10 hidden -translate-x-1/2 whitespace-nowrap rounded-md bg-slate-900 px-2 py-1 text-xs text-white group-hover:block">{{ $label }}: {{ $fmt($value) }}</div>
            </div>
        @endforeach
    </div>
    <div class="mt-2 flex justify-between text-[11px] text-slate-400">
        <span>{{ array_key_first($data) }}</span><span>{{ array_key_last($data) }}</span>
    </div>
@endif
