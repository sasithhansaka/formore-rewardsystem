{{--
    Promoción del Wallet en las pantallas de acceso: eslogan configurable (Brand::tagline()), beneficios honestos y una
    ilustración decorativa (aria-hidden, sin elementos enfocables): teléfono con pases apilados al estilo Apple Wallet,
    tarjeta al estilo Google Wallet y avisos flotantes. Íconos genéricos de billetera, no logotipos oficiales.
    Negocios ficticios, como en la portada. En móvil es una banda compacta bajo el formulario. Estilos: resources/css/auth.css.
--}}
@php
    $stampIcon = \App\Support\StampIcons::has('coffee') ? 'coffee' : 'star';
    $qr = \App\Support\Qr::svg('DEMO', 64);
    $trialDays = \App\Support\Marketing::trialDays();
    $benefits = array_filter([
        [__('No apps to download'), __('Your customer saves the card with one scan.')],
        [__('Updates itself'), __('Every stamp or reward shows up in their Wallet.')],
        [__(':count card types', ['count' => count(config('loyalty.types'))]), __('Stamps, points, cashback, memberships and more.')],
        $trialDays > 0 ? [__(':days-day free trial', ['days' => $trialDays]), __('No credit card required.')] : null,
    ]);
    // Pases apilados detrás del de sellos: [negocio, emoji, fondo, texto, etiqueta, valor]
    $stack = [
        ['Gimnasio Cumbre', '🏋️', '#0f172a', '#d9f99d', __('Membership'), __('Gold')],
        ['Spa Lavanda', '🪷', '#ede9fe', '#4c1d95', __('Sessions'), '6/10'],
        ['Floristería Pétalo', '💐', '#fdf2f8', '#9d174d', __('Balance'), 'L 500'],
    ];
    $wallet = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a2.25 2.25 0 0 0-2.25-2.25H15a3 3 0 1 1-6 0H5.25A2.25 2.25 0 0 0 3 12m18 0v6a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 18v-6m18 0V9M3 12V9m18 0a2.25 2.25 0 0 0-2.25-2.25H5.25A2.25 2.25 0 0 0 3 9m18 0V6a2.25 2.25 0 0 0-2.25-2.25H5.25A2.25 2.25 0 0 0 3 6v3"/></svg>';
@endphp
<aside class="relative isolate overflow-hidden bg-slate-950 text-white lg:sticky lg:top-0 lg:h-screen" aria-label="{{ __('Why :name', ['name' => platform_name()]) }}">
    <div class="absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_top_left,_rgba(99,102,241,.45),_transparent_55%),radial-gradient(ellipse_at_bottom_right,_rgba(217,70,239,.35),_transparent_50%)]" aria-hidden="true"></div>

    <div class="mx-auto flex h-full max-w-xl flex-col gap-6 px-4 py-10 sm:px-8 lg:justify-center lg:gap-5 lg:px-12 lg:py-8 xl:px-16">
        <div>
            <ul class="flex flex-wrap gap-2 text-xs font-medium text-slate-200" aria-label="{{ __('Works with') }}">
                <li class="inline-flex items-center gap-1.5 rounded-full bg-white/10 py-1 pr-3 pl-1 ring-1 ring-white/15">
                    <span class="grid size-5 place-items-center rounded-md bg-slate-900 text-white ring-1 ring-white/20"><x-ui.icon name="wallet" class="size-3.5" /></span>Apple Wallet
                </li>
                <li class="inline-flex items-center gap-1.5 rounded-full bg-white/10 py-1 pr-3 pl-1 ring-1 ring-white/15">
                    <span class="grid size-5 place-items-center rounded-md bg-white text-brand-600"><x-ui.icon name="wallet" class="size-3.5" /></span>Google Wallet
                </li>
            </ul>
            <p class="mt-4 max-w-md text-2xl leading-tight font-semibold tracking-tight text-balance sm:text-3xl xl:text-4xl">{{ \App\Support\Brand::tagline() }}</p>
        </div>

        <div class="au-stage" aria-hidden="true">
            <div class="au-phone">
                <div class="au-phone__screen">
                    <div class="au-phone__status"><span>9:41</span><span class="au-phone__island"></span><span>●●●</span></div>
                    <div class="au-phone__title"><span>Wallet</span><span class="au-phone__add">+</span></div>
                    <div>
                        @foreach ($stack as [$name, $emoji, $bg, $fg, $label, $value])
                            <div class="au-peek" style="--bg: {{ $bg }}; --fg: {{ $fg }}">
                                <span class="au-logo">{{ $emoji }}</span>
                                <span class="au-peek__name">{{ $name }}</span>
                                <span class="au-kv"><small>{{ $label }}</small>{{ $value }}</span>
                            </div>
                        @endforeach
                        <div class="au-pass">
                            <div class="au-pass__head"><span class="au-logo">☕</span><span class="au-pass__name">Tostadero Luna</span></div>
                            <div class="au-stamps">
                                @for ($s = 0; $s < 10; $s++)
                                    <span @class(['au-stamp', 'is-on' => $s < 6, 'is-new' => $s === 5])>{!! \App\Support\StampIcons::svg($stampIcon, '#2b1a12', 18) !!}</span>
                                @endfor
                            </div>
                            <div class="au-pass__fields">
                                <span><small>{{ __('To your reward') }}</small><span class="au-count"><span class="au-count__old">5</span><span class="au-count__new">4</span></span></span>
                                <span><small>{{ __('Rewards earned') }}</small>0</span>
                            </div>
                            <div class="au-qr">{!! $qr !!}</div>
                        </div>
                    </div>
                </div>
            </div>
            <span class="au-label au-label--apple"><span class="au-label__icon">{!! $wallet !!}</span>Apple Wallet</span>

            <div class="au-gcard">
                <span class="au-label au-label--google"><span class="au-label__icon">{!! $wallet !!}</span>Google Wallet</span>
                <div class="au-gcard__issuer"><span class="au-logo">🔥</span>Parrilla El Comal</div>
                <p class="au-gcard__title">{{ __('Points club') }}</p>
                <div class="au-gcard__fields"><span><small>{{ __('Points') }}</small>340</span><span><small>{{ __('Next reward') }}</small>500</span></div>
                <div class="au-gcard__bar"><span></span></div>
                <div class="au-qr">{!! $qr !!}</div>
            </div>

            <div class="au-notice">
                <span class="au-notice__icon">{!! $wallet !!}</span>
                <span class="au-notice__text"><b>Tostadero Luna</b>{{ __('You earned a stamp! To your reward: :count', ['count' => 4]) }}</span>
                <span class="au-notice__time">{{ __('now') }}</span>
            </div>
            <span class="au-plus"><span class="au-plus__dot">{!! \App\Support\StampIcons::svg($stampIcon, '#15803d', 18) !!}</span>{{ __('+1 stamp') }}</span>
        </div>

        <ul class="grid grid-cols-2 gap-x-5 gap-y-3 text-sm">
            @foreach ($benefits as [$title, $text])
                <li class="flex gap-2.5">
                    <span class="mt-0.5 grid size-5 shrink-0 place-items-center rounded-full bg-emerald-400/15 text-emerald-300"><x-ui.icon name="check" class="size-3.5" /></span>
                    <span><span class="block font-semibold text-white">{{ $title }}</span><span class="hidden text-slate-400 sm:block">{{ $text }}</span></span>
                </li>
            @endforeach
        </ul>
    </div>
</aside>
