{{--
    Barra flotante tipo píldora del sitio público. Fuera de la portada, los anclas apuntan a la portada (/#seccion).
    $links (opcional): slot con enlaces propios de la página; si viene, reemplaza los enlaces por defecto.
    $cta / $ctaHref (opcionales): texto y destino del botón oscuro. Por defecto va al creador (#crear), que también está
    en /agencias: ahí se queda en la misma página.
--}}
@php
    $home = request()->routeIs('landing');
    $anchor = fn (string $id) => ($home ? '' : route('landing')).'#'.$id;
    $ctaHref = ($ctaHref ?? null) ?: (request()->routeIs('landing', 'agency') ? '#crear' : $anchor('crear'));
    $cta = ($cta ?? null) ?: __('Create my card');
    $defaultLinks = [
        [__('How it works'), $anchor('como'), false],
        [__('Cards'), $anchor('tipos'), false],
        [__('Pricing'), $anchor('precios'), false],
        [__('Tutorials'), route('tutorials'), request()->routeIs('tutorials')],
        [__('Documentation'), route('guides'), request()->routeIs('guides*')],
        [__('Agencies'), route('agency'), request()->routeIs('agency')],
        ['API', route('docs.api'), request()->routeIs('docs.api')],
    ];
    $custom = isset($links) && filled((string) $links);
@endphp
<header class="pointer-events-none fixed inset-x-0 top-3 z-50 px-3 sm:top-4 sm:px-4" data-mk-nav>
    <nav aria-label="{{ __('Main') }}" class="pointer-events-auto relative mx-auto flex max-w-5xl items-center xl:max-w-6xl gap-2 rounded-2xl bg-white/80 py-2 pl-3 pr-2 shadow-[0_8px_30px_-12px_rgba(15,23,42,.25)] ring-1 ring-slate-900/5 backdrop-blur-xl sm:pl-4">
        <a href="{{ route('landing') }}" class="flex min-w-0 items-center rounded-lg py-1 pr-2 text-sm tracking-tight">
            <x-brand-mark size="size-8" text="text-base" />
        </a>

        <div class="mx-auto hidden items-center gap-1 text-sm text-slate-600 xl:flex [&_a]:rounded-lg [&_a]:whitespace-nowrap [&_a]:px-3 [&_a]:py-2 [&_a]:transition [&_a:hover]:bg-slate-900/5 [&_a:hover]:text-slate-900 [&_a[aria-current]]:font-medium [&_a[aria-current]]:text-slate-900">
            @if ($custom)
                {{ $links }}
            @else
                @foreach ($defaultLinks as [$label, $href, $current])
                    <a href="{{ $href }}" @if ($current) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            @endif
        </div>

        <div class="ml-auto flex items-center gap-1.5 xl:ml-0">
            <x-locale-switcher compact class="px-2 text-xs text-slate-600" />
            @auth
                <a href="{{ route('home') }}" class="hidden rounded-xl px-3 py-2.5 text-sm font-medium whitespace-nowrap text-slate-700 transition hover:bg-slate-900/5 sm:inline-flex">{{ __('Go to my dashboard') }}</a>
            @else
                <a href="{{ route('login') }}" class="hidden rounded-xl px-3 py-2.5 text-sm font-medium whitespace-nowrap text-slate-700 transition hover:bg-slate-900/5 sm:inline-flex">{{ __('Log in') }}</a>
            @endauth
            <a href="{{ $ctaHref }}" class="inline-flex items-center rounded-xl bg-ink px-3.5 py-2.5 text-sm font-semibold whitespace-nowrap text-white shadow-sm transition hover:bg-slate-700 sm:px-4">{{ $cta }}</a>

            {{-- Menú móvil con <details>: abre/cierra y anuncia su estado sin JS; hero.js lo cierra al elegir un enlace o con Esc. --}}
            <details class="group xl:hidden" data-mk-menu>
                <summary class="grid size-10 cursor-pointer list-none place-items-center rounded-xl text-slate-700 transition hover:bg-slate-900/5 [&::-webkit-details-marker]:hidden" aria-label="{{ __('Menu') }}">
                    <x-ui.icon name="menu" class="size-6 group-open:hidden" />
                    <x-ui.icon name="x" class="hidden size-6 group-open:block" />
                </summary>
                <div class="absolute inset-x-0 top-full mt-2 flex flex-col gap-1 rounded-2xl bg-white p-2 text-base text-slate-700 shadow-xl ring-1 ring-slate-900/5 [&_a]:rounded-xl [&_a]:px-4 [&_a]:py-3 [&_a:hover]:bg-slate-100 [&_a[aria-current]]:font-semibold [&_a[aria-current]]:text-slate-900">
                    @if ($custom)
                        {{ $links }}
                    @else
                        @foreach ($defaultLinks as [$label, $href, $current])
                            <a href="{{ $href }}" @if ($current) aria-current="page" @endif>{{ $label }}</a>
                        @endforeach
                    @endif
                    <hr class="my-1 border-slate-100">
                    @auth
                        <a href="{{ route('home') }}">{{ __('Go to my dashboard') }}</a>
                    @else
                        <a href="{{ route('login') }}">{{ __('Log in') }}</a>
                    @endauth
                </div>
            </details>
        </div>
    </nav>
</header>
