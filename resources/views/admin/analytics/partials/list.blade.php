{{-- Lista "etiqueta + visitantes" con barrita. $rows: [[label, sub?, visitors]]; muestra 10 (el Excel trae hasta 100). --}}
@php
    $total = array_sum(array_column($rows, 'visitors')) ?: 1;
    $max = max(array_column($rows, 'visitors') ?: [1]) ?: 1;
@endphp
<section class="card overflow-hidden">
    <h2 class="border-b border-slate-100 px-5 py-4 font-semibold text-slate-900">{{ $title }}</h2>
    @if (empty($rows))
        <p class="px-5 py-8 text-center text-sm text-slate-400">{{ __('No data in this period.') }}</p>
    @else
        <ul class="divide-y divide-slate-100">
            @foreach (array_slice($rows, 0, 10) as $row)
                <li class="relative px-5 py-2.5 text-sm">
                    <span class="absolute inset-y-1 left-0 rounded-r bg-brand-50" style="width: {{ round($row['visitors'] / $max * 100, 1) }}%" aria-hidden="true"></span>
                    <span class="relative flex items-center justify-between gap-3">
                        <span class="min-w-0 truncate text-slate-700">{{ __($row['label'] ?? 'Unknown') }}@if (! empty($row['sub']))<span class="ml-1 text-xs text-slate-400">{{ $row['sub'] }}</span>@endif</span>
                        <span class="shrink-0 tabular-nums"><strong class="text-slate-900">{{ number_format($row['visitors']) }}</strong> <span class="text-xs text-slate-400">{{ round($row['visitors'] / $total * 100) }} %</span></span>
                    </span>
                </li>
            @endforeach
        </ul>
        @if (count($rows) > 10)<p class="border-t border-slate-100 px-5 py-2 text-xs text-slate-400">{{ __('Showing 10 of :total; the rest is in the Excel file.', ['total' => count($rows)]) }}</p>@endif
    @endif
    @isset($note)<p class="border-t border-slate-100 px-5 py-2 text-xs text-slate-500">{{ $note }}</p>@endisset
</section>
