{{--
    Layout del sitio público (portada, agencias, API, legales): barra flotante, pie, aviso de cookies y "volver arriba".
    Slot opcional <x-slot:nav> con enlaces <a> propios de la página: reemplaza los enlaces por defecto de la barra.
    Props opcionales cta / cta-href: texto y destino del botón oscuro (por defecto "Crear mi tarjeta" → #crear).
    Props opcionales description / image: descripción y URL absoluta de la imagen para buscadores y redes (partials.seo).
    Sin description, /agencias y /legal/* usan la suya y el resto la de Marca y SEO (admin).
    Íconos genéricos de Wallet reutilizables: <svg><use href="#mk-i-apple-wallet"/></svg> y #mk-i-google-wallet.
--}}
@props(['title' => null, 'nav' => null, 'cta' => null, 'ctaHref' => null, 'description' => null, 'image' => null])
@php
    $siteName = platform_name();
    $description ??= match (true) {
        request()->routeIs('agency') => __(':name plans for agencies and franchises: create and manage the loyalty cards of several businesses from a single panel, each with its own customers, branches and team.', ['name' => $siteName]),
        request()->routeIs('legal') => [
            'terminos' => __(':name terms and conditions of use: account, free trial, plans and payments, acceptable use, customer data, API and cancellation.', ['name' => $siteName]),
            'privacidad' => __(':name privacy policy: what personal data we process, why, who we share it with, how long we keep it and how to exercise your rights.', ['name' => $siteName]),
            'cookies' => __(':name cookie policy: the necessary cookies we use, the browser local storage and how to manage them.', ['name' => $siteName]),
            'reembolsos' => __(':name refund policy: free trial, how payment works, cancellation and when we refund a payment.', ['name' => $siteName]),
        ][request()->route('page')] ?? null,
        default => null,
    };
@endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-pt-24 scroll-smooth motion-reduce:scroll-auto">
<head>@include('partials.head', ['title' => $title, 'indexable' => true, 'description' => $description, 'image' => $image])</head>
<body class="bg-[#F1F3F6] text-slate-900">
<a href="#contenido" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:font-medium focus:shadow-lg">{{ __('Skip to content') }}</a>

@include('landing.partials.nav', ['links' => $nav, 'cta' => $cta, 'ctaHref' => $ctaHref])

<main id="contenido" tabindex="-1" class="outline-none">
    {{ $slot }}
</main>

@include('landing.partials.footer')
@includeIf('landing.partials.cookie-banner')

<a href="#top" class="mk-to-top" data-back-to-top aria-label="{{ __('Back to top') }}">
    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19V5m-6 6 6-6 6 6"/></svg>
</a>

{{-- Íconos genéricos de billetera (no son logotipos oficiales). --}}
<svg width="0" height="0" class="absolute" aria-hidden="true" focusable="false">
    <symbol id="mk-i-wallet" viewBox="0 0 24 24">
        <path fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" transform="translate(4.5 4.5) scale(.625)" d="M21 12a2.25 2.25 0 0 0-2.25-2.25H15a3 3 0 1 1-6 0H5.25A2.25 2.25 0 0 0 3 12m18 0v6a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 18v-6m18 0V9M3 12V9m18 0a2.25 2.25 0 0 0-2.25-2.25H5.25A2.25 2.25 0 0 0 3 9m18 0V6a2.25 2.25 0 0 0-2.25-2.25H5.25A2.25 2.25 0 0 0 3 6v3"/>
    </symbol>
    <symbol id="mk-i-apple-wallet" viewBox="0 0 24 24">
        <rect width="24" height="24" rx="6" fill="#0f172a"/>
        <use href="#mk-i-wallet" color="#fff"/>
    </symbol>
    <symbol id="mk-i-google-wallet" viewBox="0 0 24 24">
        <rect x=".5" y=".5" width="23" height="23" rx="5.5" fill="#fff" stroke="#cbd5e1"/>
        <use href="#mk-i-wallet" color="#4f46e5"/>
    </symbol>
</svg>
@includeIf('partials.analytics')
</body>
</html>
