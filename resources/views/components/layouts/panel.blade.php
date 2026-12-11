@props(['title' => null, 'nav' => [], 'area' => 'Business area', 'subtitle' => null])
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full [scrollbar-gutter:stable]">
<head>@include('partials.head', ['title' => $title])</head>
<body class="h-full">
<a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:m-2 focus:rounded focus:bg-white focus:px-3 focus:py-2">{{ __('Skip to content') }}</a>
{{-- data-ajax-root: lo que se cambia al navegar sin recargar (resources/js/ajax-nav.js) --}}
<div class="min-h-full" data-ajax-root>
    <aside id="sidebar" class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col bg-slate-950 transition-transform duration-200 lg:translate-x-0" aria-label="{{ __('Main menu') }}">
        <div class="flex h-16 shrink-0 items-center gap-3 border-b border-white/10 px-5">
            <x-brand-mark :name="false" size="size-8" dark class="shrink-0 text-sm" aria-hidden="true" />
            <div class="min-w-0">
                <p class="truncate text-sm font-semibold text-white">{{ platform_name() }}</p>
                <p class="truncate text-xs text-slate-400">{{ $subtitle ?? __($area) }}</p>
            </div>
            <button type="button" class="ml-auto text-slate-400 lg:hidden" data-sidebar-toggle aria-label="{{ __('Close menu') }}"><x-ui.icon name="x" /></button>
        </div>
        <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-5">
            @foreach ($nav as $section => $items)
                <div>
                    <p class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-500">{{ __($section) }}</p>
                    <ul class="space-y-0.5">
                        @foreach ($items as [$label, $route, $icon, $ability, $pattern])
                            <li>
                                <a href="{{ route($route) }}" @class(['nav-link', 'nav-link-active' => request()->routeIs($pattern)]) @if (request()->routeIs($pattern)) aria-current="page" @endif>
                                    <x-ui.icon :name="$icon" class="size-5 shrink-0 opacity-80" /> {{ __($label) }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </nav>
        <div class="border-t border-white/10 p-4">
            <a href="{{ route('profile.security') }}" class="flex items-center gap-3 rounded-lg p-2 hover:bg-white/5">
                <x-user-avatar :user="auth()->user()" class="bg-white/10 text-sm text-white" />
                <span class="min-w-0">
                    <span class="block truncate text-sm font-medium text-white">{{ auth()->user()->name }}</span>
                    <span class="block truncate text-xs text-slate-400">{{ __(auth()->user()->roleLabel()) }}</span>
                </span>
            </a>
            <form method="POST" action="{{ route('logout') }}" class="mt-2">
                @csrf
                <button class="nav-link w-full"><x-ui.icon name="logout" /> {{ __('Log out') }}</button>
            </form>
            <x-locale-switcher up class="mt-2 w-fit px-1.5 text-xs text-slate-400" />
            <p class="mt-1 px-3 text-[11px] text-slate-500">{{ __('Version :version', ['version' => platform_version()]) }}</p>
        </div>
    </aside>

    <div class="lg:pl-64">
        <header class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-slate-200 bg-white/85 px-4 backdrop-blur sm:px-6 lg:px-8">
            <button type="button" class="-ml-1 rounded-md p-1.5 text-slate-600 hover:bg-slate-100 lg:hidden" data-sidebar-toggle aria-label="{{ __('Open menu') }}"><x-ui.icon name="menu" /></button>
            <div class="min-w-0 flex-1 truncate text-sm text-slate-500">{{ $header ?? '' }}</div>
            {{ $headerRight ?? '' }}
            <x-user-menu />
        </header>

        @if (session('support_tenant_id') && auth()->user()->is_superadmin)
            <div class="flex flex-wrap items-center gap-3 bg-amber-500 px-4 py-2 text-sm font-medium text-amber-950 sm:px-8">
                <x-ui.icon name="eye" /> {{ __('Support mode (read-only, audited) in :business.', ['business' => $currentTenant?->name]) }}
                <form method="POST" action="{{ route('admin.support.end') }}" class="ml-auto">@csrf<button class="underline">{{ __('Exit support mode') }}</button></form>
            </div>
        @endif
        @include('partials.impersonation-banner')
        {{ $banner ?? '' }}

        <main id="main" class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
            <x-ui.flash />
            {{ $slot }}
        </main>
    </div>
</div>

{{-- Panel lateral para crear y editar sin salir de la lista (<a data-offcanvas>); lo llena resources/js/ajax-nav.js --}}
<dialog id="offcanvas" aria-labelledby="offcanvas-title"
        class="fixed inset-y-0 right-0 left-auto m-0 h-dvh max-h-dvh w-full max-w-2xl flex-col bg-slate-50 p-0 shadow-2xl backdrop:bg-slate-950/40 backdrop:backdrop-blur-[2px] open:flex">
    <div class="flex h-16 shrink-0 items-center gap-3 border-b border-slate-200 bg-white px-5">
        <h2 id="offcanvas-title" data-offcanvas-title tabindex="-1" class="min-w-0 flex-1 truncate text-base font-semibold text-slate-900 focus:outline-none"></h2>
        <button type="button" data-dialog-close class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 hover:text-slate-700" aria-label="{{ __('Close') }}"><x-ui.icon name="x" /></button>
    </div>
    <div data-offcanvas-body class="flex-1 overflow-y-auto p-4 sm:p-6"></div>
    <template data-offcanvas-loading>
        <div class="space-y-4" aria-hidden="true">
            @foreach ([40, 100, 100, 70, 100, 55] as $w)<div class="h-10 animate-pulse rounded-lg bg-slate-200/70" style="width: {{ $w }}%"></div>@endforeach
        </div>
        <p class="sr-only" role="status">{{ __('Loading…') }}</p>
    </template>
</dialog>
{{-- Confirmación de acciones sensibles (<form data-confirm="…">) con el estilo del panel, en lugar del cuadro del navegador --}}
<dialog id="confirm-dialog" aria-labelledby="confirm-dialog-title" class="m-auto w-[calc(100%-2rem)] max-w-md rounded-2xl bg-white p-0 shadow-2xl backdrop:bg-slate-950/40">
    <div class="flex items-start gap-4 p-6">
        <span class="grid size-10 shrink-0 place-items-center rounded-full bg-amber-100 text-amber-700"><x-ui.icon name="alert" class="size-5" /></span>
        <div class="min-w-0">
            <h2 id="confirm-dialog-title" class="text-base font-semibold text-slate-900">{{ __('Are you sure?') }}</h2>
            <p data-confirm-message class="mt-1 text-sm leading-relaxed text-slate-600"></p>
        </div>
    </div>
    <form method="dialog" class="flex justify-end gap-2 rounded-b-2xl border-t border-slate-100 bg-slate-50 px-6 py-4">
        <button value="cancel" class="btn-secondary">{{ __('Cancel') }}</button>
        <button value="ok" class="btn-primary">{{ __('Confirm') }}</button>
    </form>
</dialog>
<div id="ajax-progress" aria-hidden="true" class="pointer-events-none fixed inset-x-0 top-0 z-[70] h-0.5 origin-left scale-x-0 bg-brand-500 opacity-0"></div>
</body>
</html>
