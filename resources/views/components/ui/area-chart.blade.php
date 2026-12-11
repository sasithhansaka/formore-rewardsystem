@props(['data' => [], 'format' => null, 'color' => '#6366f1', 'height' => 180])
{{-- Gráfica de área en SVG: $data = [etiqueta => valor]. Líneas guía, eje con el máximo y un punto con su valor por día. Sin librerías. --}}
@php
    $values = array_values($data);
    $labels = array_keys($data);
    $fmt = $format ?? fn ($v) => number_format($v);
    $max = max(1, ...($values ?: [0]));
    $w = 600;
    $h = $height;
    $pad = 6;
    $n = count($values);
    $x = fn ($i) => $n > 1 ? round($pad + $i * ($w - 2 * $pad) / ($n - 1), 1) : $w / 2;
    $y = fn ($v) => round($h - $pad - ($v / $max) * ($h - 2 * $pad), 1);
    $points = collect($values)->map(fn ($v, $i) => $x($i).','.$y($v))->join(' ');
    $id = 'g'.substr(md5($points.$color), 0, 8);
@endphp
@if ($n === 0 || array_sum($values) == 0)
    <div class="grid place-items-center rounded-xl bg-slate-50 text-sm text-slate-400" style="height: {{ $h }}px">{{ __('No data for the period') }}</div>
@else
    <div class="relative">
        <div class="pointer-events-none absolute inset-y-0 left-0 flex flex-col justify-between py-1 text-[10px] text-slate-400" aria-hidden="true">
            <span>{{ $fmt($max) }}</span><span>{{ $fmt(intdiv($max, 2)) }}</span><span>0</span>
        </div>
        <svg viewBox="0 0 {{ $w }} {{ $h }}" class="ml-10 block w-[calc(100%-2.5rem)]" style="height: {{ $h }}px" preserveAspectRatio="none" role="img" aria-label="{{ __('Area chart') }}">
            <defs>
                <linearGradient id="{{ $id }}" x1="0" x2="0" y1="0" y2="1">
                    <stop offset="0%" stop-color="{{ $color }}" stop-opacity=".28" />
                    <stop offset="100%" stop-color="{{ $color }}" stop-opacity="0" />
                </linearGradient>
            </defs>
            @foreach ([0.25, 0.5, 0.75] as $g)
                <line x1="0" x2="{{ $w }}" y1="{{ round($h * $g, 1) }}" y2="{{ round($h * $g, 1) }}" stroke="#e2e8f0" stroke-dasharray="4 4" vector-effect="non-scaling-stroke" />
            @endforeach
            <polygon points="{{ $x(0) }},{{ $h }} {{ $points }} {{ $x($n - 1) }},{{ $h }}" fill="url(#{{ $id }})" />
            <polyline points="{{ $points }}" fill="none" stroke="{{ $color }}" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke" />
            @foreach ($values as $i => $v)
                <circle cx="{{ $x($i) }}" cy="{{ $y($v) }}" r="7" fill="transparent" class="peer"><title>{{ $labels[$i] }}: {{ $fmt($v) }}</title></circle>
            @endforeach
        </svg>
        <div class="ml-10 mt-2 flex justify-between text-[11px] text-slate-400">
            <span>{{ $labels[0] }}</span>@if ($n > 2)<span>{{ $labels[intdiv($n, 2)] }}</span>@endif<span>{{ $labels[$n - 1] }}</span>
        </div>
    </div>
@endif
