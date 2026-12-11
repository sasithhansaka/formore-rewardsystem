{{-- Pie del sitio público: marca y eslogan, redes (si se configuraron en Marca y SEO), enlaces legales, aviso honesto de cookies y marcas registradas. --}}
@php($social = \App\Support\Brand::socialLinks())
<footer class="mt-10 border-t border-slate-200 bg-slate-200/50">
    <div class="mx-auto max-w-6xl px-4 py-10 text-sm text-slate-600 sm:px-6">
        <div class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <x-brand-mark size="size-8" text="text-base" />
                <p class="mt-2 max-w-md">{{ \App\Support\Brand::tagline() }}</p>
            </div>
            @if ($social)
                <ul aria-label="{{ __('Social media') }}" class="flex flex-wrap gap-x-5 gap-y-2 font-medium text-slate-900">
                    @foreach ($social as $network => $url)
                        <li><a href="{{ $url }}" rel="me noopener" class="hover:underline">{{ \App\Support\Brand::SOCIAL[$network] }}</a></li>
                    @endforeach
                </ul>
            @endif
        </div>
        <nav aria-label="{{ __('Legal links') }}" class="flex flex-wrap gap-x-6 gap-y-2 font-medium text-slate-900">
            <a href="{{ route('legal', 'terminos') }}" class="hover:underline">{{ __('Terms and conditions') }}</a>
            <a href="{{ route('legal', 'privacidad') }}" class="hover:underline">{{ __('Privacy policy') }}</a>
            <a href="{{ route('legal', 'cookies') }}" class="hover:underline">{{ __('Cookie policy') }}</a>
            <a href="{{ route('legal', 'reembolsos') }}" class="hover:underline">{{ __('Refunds') }}</a>
            <a href="{{ route('agency') }}" class="hover:underline">{{ __('Agencies') }}</a>
            <a href="{{ route('tutorials') }}" class="hover:underline">{{ __('Tutorials') }}</a>
            <a href="{{ route('guides') }}" class="hover:underline">{{ __('Documentation') }}</a>
            <a href="{{ route('docs.api') }}" class="hover:underline">{{ __('API documentation') }}</a>
            <a href="{{ route('changelog') }}" class="hover:underline">{{ __('Changelog') }}</a>
        </nav>
        <p class="mt-6 max-w-4xl text-xs leading-relaxed">
            {{ __('This site shows no ads and uses no social media pixels or third-party analytics tools. We measure visits with our own pseudonymous analytics: no tracking cookies, your IP is never stored in analytics, and we honor “Do Not Track”. We only use the cookies needed to keep you signed in and protect forms (CSRF). Fonts load from fonts.bunny.net, which uses no cookies. Your browser storage keeps track of whether you’ve seen the cookie notice and the card you’re building, so you don’t lose it.') }}
            <a href="{{ route('legal', 'cookies') }}" class="underline underline-offset-2 hover:text-slate-900">{{ __('Cookie policy') }}</a>.
        </p>
        <p class="mt-3 text-xs">
            {{ __('Apple Wallet is a trademark of Apple Inc. Google Wallet is a trademark of Google LLC.') }}
            © {{ date('Y') }} {{ platform_name() }}.
        </p>
        <x-locale-switcher up class="mt-3 w-fit text-xs" />
    </div>
</footer>
