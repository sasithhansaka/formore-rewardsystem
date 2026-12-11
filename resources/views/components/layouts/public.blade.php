{{-- bare: la página pinta su propio encabezado de marca a todo el ancho en móvil (inscripción) y sus avisos. --}}
@props(['title' => null, 'tenant', 'color' => null, 'bare' => false])
@php $color ??= $tenant->brand_color; @endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>@include('partials.head', ['title' => $title, 'theme' => $color])</head>
<body class="min-h-full bg-slate-100" style="--tenant: {{ $color }}">
<div class="mx-auto flex min-h-screen max-w-md flex-col">
    @unless ($bare)
        <header class="flex items-center gap-3 px-5 pb-4 pt-6">
            <x-ui.tenant-logo :tenant="$tenant" class="size-10" />
            <span class="font-semibold text-slate-900">{{ $tenant->name }}</span>
        </header>
    @endunless
    <main class="{{ $bare ? 'flex-1 pb-8 sm:px-4 sm:pt-8' : 'flex-1 px-4 pb-10' }}">
        @unless ($bare)<x-ui.flash />@endunless
        {{ $slot }}
    </main>
    <footer class="flex flex-wrap items-center justify-center gap-x-1.5 gap-y-1 px-5 pb-6 text-center text-xs text-slate-400">
        {{ __('Digital card powered by') }} <x-brand-mark size="size-4" text="text-xs" /> · {{ __('The data belongs to :business', ['business' => $tenant->name]) }}
        <div class="flex w-full justify-center pt-1"><x-locale-switcher up /></div>
    </footer>
</div>
</body>
</html>
