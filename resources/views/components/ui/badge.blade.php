@props(['color' => 'slate'])
@php
    $colors = [
        'slate' => 'bg-slate-100 text-slate-700 ring-slate-500/10',
        'green' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        'red' => 'bg-red-50 text-red-700 ring-red-600/10',
        'amber' => 'bg-amber-50 text-amber-800 ring-amber-600/20',
        'blue' => 'bg-sky-50 text-sky-700 ring-sky-700/10',
        'brand' => 'bg-brand-50 text-brand-700 ring-brand-700/10',
        'purple' => 'bg-fuchsia-50 text-fuchsia-700 ring-fuchsia-700/10',
    ];
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium ring-1 ring-inset whitespace-nowrap '.($colors[$color] ?? $colors['slate'])]) }}>{{ $slot }}</span>
