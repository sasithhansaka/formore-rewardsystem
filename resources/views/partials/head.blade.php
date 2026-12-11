{{--
    <head> común: @include('partials.head', ['title' => …, 'indexable' => bool]). Solo las páginas del sitio público pasan
    'indexable' => true; panel, acceso, inscripción y tarjetas quedan fuera de buscadores, sin canonical, Open Graph ni JSON-LD.
    Opcionales en páginas indexables (partials.seo): description, image (URL absoluta), canonical y type (og:type).
    theme (opcional): color de la barra del navegador; por defecto el de la marca.
--}}
@php($favicon = \App\Support\Brand::faviconUrl())
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
@unless ($indexable ?? false)<meta name="robots" content="noindex">@endunless
<title>{{ ($title ?? null) ? $title.' · ' : '' }}{{ platform_name() }}</title>
<meta name="theme-color" content="{{ $theme ?? \App\Support\Brand::THEME_COLOR }}">
@if ($favicon)
<link rel="icon" href="{{ $favicon }}">
@else
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
@endif
<link rel="apple-touch-icon" href="{{ $favicon && ! str_ends_with($favicon, '.ico') ? $favicon : asset('images/brand/icon-512.png') }}">
@if ($indexable ?? false)
@include('partials.seo')
@endif
<link rel="preconnect" href="https://fonts.bunny.net">
<link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet">
@if ($i18n = js_translations())<script type="application/json" id="i18n">@json($i18n)</script>@endif
@vite(['resources/css/app.css', 'resources/js/app.js'])
