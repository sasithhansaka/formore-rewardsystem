{{-- Logo del comercio o, si no tiene, su inicial sobre el color de marca (--tenant). El tamaño va en class. --}}
@props(['tenant'])
@if ($tenant->logoUrl())
    <img src="{{ $tenant->logoUrl() }}" alt="" {{ $attributes->merge(['class' => 'shrink-0 rounded-xl bg-white object-contain p-1 shadow-sm']) }}>
@else
    <span {{ $attributes->merge(['class' => 'grid shrink-0 place-items-center rounded-xl text-lg font-bold text-white shadow-sm']) }} style="background: var(--tenant)" aria-hidden="true">{{ mb_strtoupper(mb_substr(preg_replace('/\[[^\]]*\]|[^\pL\pN]/u', '', $tenant->name) ?: '•', 0, 1)) }}</span>
@endif
