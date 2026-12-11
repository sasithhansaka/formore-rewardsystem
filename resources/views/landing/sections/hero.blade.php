{{--
    Portada con escena 3D: ocho pases de ejemplo (uno por tipo de tarjeta) alrededor de un pedestal con un teléfono.
    Sin "reducir movimiento" (escritorio y móvil), resources/js/landing/hero.js recorre la escena con el scroll: la cámara
    se acerca, el teléfono sube al centro y muestra el pase en el Wallet. Con movimiento reducido se muestra una
    composición estática (resources/css/landing.css).
    Negocios ficticios; los sellos usan App\Support\StampIcons.
--}}
@php
    $qr = \App\Support\Qr::svg('DEMO', 64);
    $stampIcon = \App\Support\StampIcons::has('coffee') ? 'coffee' : 'star';
    $trialDays = \App\Support\Marketing::trialDays();
    // [nombre, emoji, fondo, texto, etiqueta, valor, campo 1, campo 2, x (vw hasta 1536px), z (px), giro (deg), y (px)]
    $passes = [
        ['Tostadero Luna', '☕', '#2b1a12', '#fdf3e4', __('Stamps'), '7/10', [__('Until your reward'), '3'], [__('Rewards earned'), '0'], -17, 60, 50, -10],
        ['Parrilla El Comal', '🔥', '#1c1917', '#fafaf9', __('Points'), '340', [__('Next reward'), '500'], [__('Tier'), __('Gold')], -13, -170, 46, -25],
        ['Gimnasio Cumbre', '🏋️', '#0f172a', '#d9f99d', __('Membership'), __('Gold'), [__('Club member'), 'Daniela F.'], [__('Expires'), __('Dec 15')], -9.5, -400, 42, -40],
        ['Spa Lavanda', '🪷', '#ede9fe', '#4c1d95', __('Sessions'), '6/10', [__('Remaining'), '4'], [__('Expires'), __('Jan 20')], -6.5, -650, 38, -55],
        ['Floristería Pétalo', '💐', '#fdf2f8', '#9d174d', __('Balance'), 'L 500', [__('Gift for'), 'Lucía'], [__('Gift from'), 'Mario'], 6.5, -650, -38, -55],
        ['Botica del Valle', '💊', '#ecfdf5', '#065f46', __('Discount'), '10 %', [__('Customer'), 'Carlos R.'], [__('Tier'), __('Frequent')], 9.5, -400, -42, -40],
        ['Horno Ceibeño', '🍕', '#14532d', '#fefce8', __('Coupon'), '2×1', [__('Valid until'), __('Nov 30')], [__('Uses'), '1'], 13, -170, -46, -25],
        ['Tienda Brisa', '👗', '#f5efe6', '#1f2937', 'Cashback', '5 %', [__('Balance'), 'L 125'], [__('Tier'), __('Silver')], 17, 60, -50, -10],
    ];
@endphp
<section id="hero" class="mk-hero" data-hero aria-labelledby="hero-title">
    <div class="mk-hero__pin">
        <div class="mk-hero__copy">
            <h1 id="hero-title" class="text-5xl leading-[1.02] font-semibold tracking-tight text-balance text-slate-900 lg:text-6xl xl:text-7xl">
                {!! __('<span class="lg:block">Turn every</span> <span class="lg:block">visit into a</span> <span class="lg:block">reason to</span> <span class="lg:block">come back.</span>') !!}
            </h1>
            <a href="#crear" class="mt-7 inline-flex items-center justify-center rounded-full bg-[#15803D] px-7 py-4 text-lg font-semibold text-white shadow-lg shadow-green-900/20 transition hover:bg-green-800">{{ $trialDays > 0 ? __('Start your :days-day free trial', ['days' => $trialDays]) : __('Try it free') }}</a>
            <p class="mt-5 max-w-sm text-base text-slate-600">{{ __('Build your rewards program in minutes. Customers add it with a single scan and find it in their Wallet, right next to their tickets and boarding passes. No credit card needed to get started.') }}</p>
            <ul class="mt-5 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm font-medium text-slate-700" aria-label="{{ __('Works with') }}">
                <li class="flex items-center gap-2"><svg class="size-6" aria-hidden="true"><use href="#mk-i-apple-wallet"/></svg>Apple Wallet</li>
                <li class="flex items-center gap-2"><svg class="size-6" aria-hidden="true"><use href="#mk-i-google-wallet"/></svg>Google Wallet</li>
            </ul>
        </div>

        {{-- «Mundo» de la escena: la cámara se acerca a él (crece alrededor del pedestal) antes de que despegue el teléfono. --}}
        <div class="mk-hero__world" aria-hidden="true">
        <div class="mk-hero__gallery">
            @foreach ($passes as $i => [$name, $emoji, $bg, $fg, $label, $value, $f1, $f2, $x, $z, $ry, $y])
                <div class="mk-pass" style="--bg: {{ $bg }}; --fg: {{ $fg }}; --x: {{ $x }}; --z: {{ $z }}px; --ry: {{ $ry }}deg; --y: {{ $y }}px">
                    <div class="mk-pass__head">
                        <span class="mk-pass__logo">{{ $emoji }}</span>
                        <span class="mk-pass__name">{{ $name }}</span>
                        <span class="mk-pass__kv"><small>{{ $label }}</small>{{ $value }}</span>
                    </div>
                    <div class="mk-pass__strip">
                        @if ($i === 0)
                            <span class="mk-pass__stamps">
                                @for ($s = 0; $s < 10; $s++)
                                    <span @class(['is-on' => $s < 7])>{!! \App\Support\StampIcons::svg($stampIcon, '#2b1a12', 10) !!}</span>
                                @endfor
                            </span>
                        @else
                            <span class="mk-pass__art">{{ $emoji }}</span>
                        @endif
                    </div>
                    <div class="mk-pass__fields">
                        <span><small>{{ $f1[0] }}</small>{{ $f1[1] }}</span>
                        <span><small>{{ $f2[0] }}</small>{{ $f2[1] }}</span>
                    </div>
                    <div class="mk-qr mk-pass__qr">{!! $qr !!}</div>
                </div>
            @endforeach
        </div>

        <div class="mk-hero__pedestal"></div>
        </div>

        <div class="mk-hero__phone" aria-hidden="true">
            <div class="mk-phone">
                <div class="mk-phone__screen">
                    <div class="mk-phone__status"><span>9:41</span><span class="mk-phone__island"></span><span>●●●</span></div>
                    <div class="mk-phone__bar"><span>{{ __('Done') }}</span><span>•••</span></div>
                    <div class="mk-wpass">
                        <div class="mk-wpass__head"><span class="mk-wpass__logo">☕</span><span class="mk-wpass__name">Tostadero Luna</span></div>
                        <div class="mk-wpass__stamps">
                            @for ($s = 0; $s < 10; $s++)
                                <span @class(['is-on' => $s < 7])>{!! \App\Support\StampIcons::svg($stampIcon, '#2b1a12', 18) !!}</span>
                            @endfor
                        </div>
                        <div class="mk-wpass__fields"><span><small>{{ __('Until your reward') }}</small>3</span><span><small>{{ __('Rewards earned') }}</small>0</span></div>
                        <div class="mk-qr mk-wpass__qr">{!! $qr !!}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="mk-hero__caption">
            <p class="text-2xl leading-tight font-semibold tracking-tight text-balance text-slate-900 lg:text-3xl">{{ __('Ready in the Wallet: your customers see their stamps without opening any app.') }}</p>
            <ul class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs font-medium text-slate-600" aria-label="{{ __('Works with') }}">
                <li class="flex items-center gap-1.5"><svg class="size-5" aria-hidden="true"><use href="#mk-i-apple-wallet"/></svg>Apple Wallet</li>
                <li class="flex items-center gap-1.5"><svg class="size-5" aria-hidden="true"><use href="#mk-i-google-wallet"/></svg>Google Wallet</li>
            </ul>
        </div>
    </div>
</section>
