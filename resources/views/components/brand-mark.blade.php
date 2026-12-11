{{--
    Marca de la plataforma: el logo subido en /admin (Marca y SEO) o, si no hay, la inicial sobre el degradado.
    Uso: <x-brand-mark /> · <x-brand-mark size="size-8" text="text-sm" /> · <x-brand-mark :name="false" /> · <x-brand-mark dark />
    Las clases de tamaño se pasan completas (Tailwind las detecta en la vista que llama).
--}}
@props(['size' => 'size-9', 'text' => 'text-lg', 'name' => true, 'dark' => false])
@php $logo = \App\Support\Brand::logoUrl(); @endphp
<span {{ $attributes->merge(['class' => 'flex min-w-0 items-center gap-2']) }}>
    @if ($logo)
        {{-- Sobre fondo oscuro, el logo va en una placa blanca para que se vea aunque sea oscuro y transparente. --}}
        <img src="{{ $logo }}" alt="{{ $name ? '' : platform_name() }}" @class([$size, 'shrink-0 rounded-xl object-contain', 'bg-white p-0.5' => $dark])>
    @else
        <span class="grid {{ $size }} shrink-0 place-items-center rounded-xl bg-gradient-to-br from-brand-500 to-fuchsia-500 font-bold text-white" @if ($name) aria-hidden="true" @else role="img" aria-label="{{ platform_name() }}" @endif>{{ mb_strtoupper(mb_substr(platform_name(), 0, 1)) }}</span>
    @endif
    @if ($name)<span @class(['truncate font-semibold', $text, 'text-white' => $dark, 'text-slate-900' => ! $dark])>{{ platform_name() }}</span>@endif
</span>
