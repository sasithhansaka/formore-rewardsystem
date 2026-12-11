{{-- Documentación de la API (estilo ReDoc de 3 columnas) generada desde public/docs/openapi.json (openapi.es.json en español). --}}
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    {{-- Página del sitio público: indexable, salvo el aviso de especificación no disponible. --}}
    @include('partials.head', ['title' => __('API documentation'), 'indexable' => $docs !== null,
        'description' => __(':platform REST API v1 reference: customers, cards, purchases, redemptions, webhooks and MCP server for AI assistants, with examples and the OpenAPI specification.', ['platform' => platform_name()])])
</head>
<body class="bg-white text-slate-800">
<div data-api-docs class="docs-root">
    <a href="#contenido" class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:shadow-lg">{{ __('Skip to content') }}</a>

    <header class="docs-topbar">
        @if ($docs)
            <button type="button" class="docs-icon-btn" data-docs-drawer-toggle aria-controls="docs-sidebar" aria-expanded="false" aria-label="{{ __('Open the API index') }}">
                <x-ui.icon name="menu" />
            </button>
        @endif
        <a href="{{ route('landing') }}" class="flex shrink-0 items-center gap-2 font-semibold text-ink">
            <x-brand-mark :name="false" size="size-7" class="shrink-0 text-xs" aria-hidden="true" />
            <span class="sr-only sm:not-sr-only">{{ platform_name() }}</span>
        </a>
        <span class="hidden text-slate-300 lg:inline" aria-hidden="true">/</span>
        <span class="hidden shrink-0 text-sm font-medium text-slate-600 lg:inline">API{{ ! empty($docs['version']) ? ' v'.$docs['version'] : '' }}</span>
        {{-- Enlaces del sitio público (sin la barra flotante del marketing). En pantallas angostas se desplazan dentro de la barra. --}}
        <nav class="docs-links" aria-label="{{ __('Site') }}">
            <a href="{{ route('landing') }}">{{ __('Home') }}</a>
            <a href="{{ route('landing') }}#precios">{{ __('Pricing') }}</a>
            <a href="{{ route('agency') }}">{{ __('Agencies') }}</a>
            <a href="{{ route('docs.api') }}" aria-current="page">API</a>
            <span class="docs-links-sep" aria-hidden="true"></span>
            <a href="{{ $specUrl }}" download="openapi.json"><x-ui.icon name="download" class="size-4" /> {{ __('Download OpenAPI') }}</a>
            <a href="{{ route('app.developers.index') }}">{{ __('My API keys') }}</a>
        </nav>
        <x-locale-switcher compact class="shrink-0 text-sm text-slate-600" />
        <a href="{{ route('landing') }}#crear" class="btn shrink-0 whitespace-nowrap bg-ink text-white hover:bg-slate-700">{{ __('Create my card') }}</a>
    </header>

    <div class="docs-layout">
        @if ($docs)
            @include('docs.partials.sidebar')
            <div class="docs-backdrop" data-docs-backdrop hidden></div>
        @endif

        <main id="contenido" class="docs-main" tabindex="-1">
            @if ($error)
                <section class="mx-auto max-w-xl px-4 py-24 text-center" role="alert">
                    <span class="mx-auto grid size-12 place-items-center rounded-2xl bg-amber-100 text-amber-700"><x-ui.icon name="alert" class="size-6" /></span>
                    <h1 class="mt-5 text-2xl font-semibold tracking-tight text-ink">{{ __('The documentation is not available right now') }}</h1>
                    <p class="mt-3 text-slate-600">{{ $error }} {{ __('We are looking into it; meanwhile you can download the specification or go back to the home page.') }}</p>
                    <div class="mt-6 flex flex-wrap justify-center gap-3">
                        <a href="{{ $specUrl }}" class="btn-secondary">{{ __('Download OpenAPI') }}</a>
                        <a href="{{ url('/') }}" class="btn bg-ink text-white hover:bg-slate-700">{{ __('Back to home') }}</a>
                    </div>
                </section>
            @else
                @include('docs.partials.intro')

                {{-- HTML en caché de docs.partials.operations (todo escapado al renderizarlo; sin datos de usuario). --}}
                {!! $docs['html'] !!}

                <footer class="docs-row">
                    <div class="docs-center py-10 text-sm text-slate-500">
                        © {{ date('Y') }} {{ platform_name() }} ·
                        <a href="{{ $specUrl }}" class="font-medium text-brand-700 underline-offset-2 hover:underline">openapi.json</a>
                    </div>
                    <div class="docs-dark" aria-hidden="true"></div>
                </footer>
            @endif
        </main>
    </div>
</div>
@includeIf('partials.analytics')
</body>
</html>
