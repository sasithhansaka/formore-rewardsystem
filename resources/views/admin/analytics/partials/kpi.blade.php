{{-- Tarjeta de cifra con la variación frente al periodo anterior. $card: [value, previous, change]; $lowerIsBetter para el rebote. --}}
@php
    $change = $card['change'];
    $good = $change === null ? null : (($lowerIsBetter ?? false) ? $change <= 0 : $change >= 0);
@endphp
<div class="card p-5">
    <p class="text-sm font-medium text-slate-500">{{ $label }}</p>
    <p class="mt-2 text-2xl font-bold tracking-tight text-slate-900">{{ $value }}</p>
    <p class="mt-1 text-xs">
        @if ($change === null)
            <span class="text-slate-400" title="{{ __('The previous period of the same length has no data to compare') }}">{{ __('No previous period to compare') }}</span>
        @else
            <span @class(['font-semibold', 'text-emerald-600' => $good, 'text-red-600' => ! $good]) title="{{ __('Compared with the previous period of the same length') }}">
                {{ $change >= 0 ? '▲' : '▼' }} {{ number_format(abs($change), 1) }} %
            </span>
            <span class="text-slate-400">{{ __('vs. previous period') }}</span>
        @endif
    </p>
    @isset($hint)<p class="mt-1 text-xs text-slate-500">{{ $hint }}</p>@endisset
</div>
