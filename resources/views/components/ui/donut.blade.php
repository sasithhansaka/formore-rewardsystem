@props(['segments' => [], 'center' => null, 'caption' => null])
{{-- Dona en SVG con leyenda. $segments = [['label' => …, 'value' => n, 'color' => '#hex']]. Sin librerías. --}}
@php
    $total = array_sum(array_column($segments, 'value'));
    $r = 15.915; // circunferencia 100: los porcentajes son longitudes directas
    $offset = 25;
@endphp
<div class="flex flex-wrap items-center gap-6">
    <div class="relative size-36 shrink-0">
        <svg viewBox="0 0 42 42" class="size-36 -rotate-0" role="img" aria-label="{{ __('Donut chart') }}">
            <circle cx="21" cy="21" r="{{ $r }}" fill="none" stroke="#f1f5f9" stroke-width="6" />
            @if ($total > 0)
                @foreach ($segments as $s)
                    @continue($s['value'] <= 0)
                    @php $pct = $s['value'] / $total * 100; @endphp
                    <circle cx="21" cy="21" r="{{ $r }}" fill="none" stroke="{{ $s['color'] }}" stroke-width="6"
                            stroke-dasharray="{{ round($pct, 2) }} {{ round(100 - $pct, 2) }}" stroke-dashoffset="{{ round($offset, 2) }}"><title>{{ $s['label'] }}: {{ number_format($s['value']) }}</title></circle>
                    @php $offset -= $pct; @endphp
                @endforeach
            @endif
        </svg>
        <div class="absolute inset-0 grid place-items-center text-center">
            <div><p class="text-2xl font-bold text-slate-900">{{ $center ?? number_format($total) }}</p>@if ($caption)<p class="text-[11px] text-slate-500">{{ $caption }}</p>@endif</div>
        </div>
    </div>
    {{-- Sin espacio para la leyenda, baja bajo la dona en vez de cortar los nombres. 14rem: punto, cifra y % ocupan ~100px;
         con menos, el nombre se cortaba antes de bajar. --}}
    <ul class="min-w-56 flex-1 space-y-2 text-sm">
        @foreach ($segments as $s)
            <li class="flex items-center gap-2">
                <span class="size-2.5 shrink-0 rounded-full" style="background: {{ $s['color'] }}"></span>
                <span class="flex-1 truncate text-slate-600">{{ $s['label'] }}</span>
                <span class="font-semibold text-slate-900">{{ number_format($s['value']) }}</span>
                <span class="w-10 text-right text-xs text-slate-400">{{ $total > 0 ? round($s['value'] / $total * 100) : 0 }}%</span>
            </li>
        @endforeach
    </ul>
</div>
