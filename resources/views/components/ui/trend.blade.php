@props(['value' => null])
{{-- Variación contra el periodo anterior: ▲ verde si sube, ▼ roja si baja; nada si no hay con qué comparar. --}}
@if ($value !== null)
    <span {{ $attributes->class(['inline-flex items-center gap-0.5 rounded-full px-1.5 py-0.5 text-[11px] font-semibold',
        'bg-emerald-50 text-emerald-700' => $value > 0, 'bg-red-50 text-red-700' => $value < 0, 'bg-slate-100 text-slate-600' => $value == 0]) }}
          title="{{ __('vs. previous period') }}">
        {{ $value > 0 ? '▲' : ($value < 0 ? '▼' : '•') }} {{ ($value > 0 ? '+' : '').rtrim(rtrim(number_format($value, 1), '0'), '.') }}%
    </span>
@endif
