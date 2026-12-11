{{--
    Layout de acceso (login, registro, contraseñas y 2FA): formulario a la izquierda y promoción del Wallet a la derecha
    (auth/partials/wallet-promo). En móvil la promoción queda como banda compacta debajo del formulario.
    Slot opcional <x-slot:intro> bajo el título.
--}}
@props(['title' => null])
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-white">
<head>@include('partials.head', ['title' => $title])</head>
<body class="min-h-full bg-white">
<div class="lg:grid lg:min-h-screen lg:grid-cols-[minmax(0,1fr)_minmax(0,1.1fr)]">
    <main class="flex flex-col px-4 py-6 sm:px-6 lg:min-h-screen lg:px-12 lg:py-8 xl:px-20">
        <div class="flex items-center justify-between gap-4">
            <a href="{{ url('/') }}" class="w-fit rounded-xl"><x-brand-mark /></a>
            <x-locale-switcher compact class="text-sm text-slate-500" />
        </div>
        <div class="mx-auto flex w-full max-w-[26rem] flex-1 flex-col justify-center py-10 lg:py-12">
            <h1 class="text-3xl font-semibold tracking-tight text-slate-900">{{ $title }}</h1>
            @isset($intro)<p class="mt-2 text-sm text-slate-600">{{ $intro }}</p>@endisset
            <div class="mt-8">
                <x-ui.flash />
                {{ $slot }}
            </div>
        </div>
    </main>
    @include('auth.partials.wallet-promo')
</div>
</body>
</html>
