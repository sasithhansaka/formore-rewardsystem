@props(['label', 'value', 'hint' => null, 'icon' => null, 'tone' => 'brand', 'trend' => null])
@php
    $tones = ['brand' => 'bg-brand-50 text-brand-600', 'green' => 'bg-emerald-50 text-emerald-600', 'amber' => 'bg-amber-50 text-amber-600', 'red' => 'bg-red-50 text-red-600', 'slate' => 'bg-slate-100 text-slate-600'];
@endphp
<div {{ $attributes->merge(['class' => 'card p-5']) }}>
    <div class="flex items-start justify-between gap-3">
        <p class="text-sm font-medium text-slate-500">{{ $label }}</p>
        @if ($icon)<span class="grid size-8 place-items-center rounded-lg {{ $tones[$tone] }}"><x-ui.icon :name="$icon" class="size-4" /></span>@endif
    </div>
    <p class="mt-2 flex flex-wrap items-baseline gap-2 text-2xl font-bold tracking-tight text-slate-900">{{ $value }}<x-ui.trend :value="$trend" /></p>
    @if ($hint)<p class="mt-1 text-xs text-slate-500">{{ $hint }}</p>@endif
</div>
