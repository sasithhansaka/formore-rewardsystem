{{--
    Historia "pinned": ilustración fija (mesa, tarjeta de cartón, taza) y frases que cambian con el scroll en 5 pasos.
    resources/js/landing/story.js activa el modo animado (data-ready) y actualiza data-step; sin JS o con movimiento
    reducido se ven las cinco frases en lista.
--}}
@php
    $steps = [
        [__('Paper punch cards get wet, bent or left in another wallet.'), __('And with them goes the reason to come back.')],
        [__('You don’t know who’s buying from you.'), __('Not their name, not how often they visit.')],
        [__('You launch a promotion and have no way to tell them.'), __('They find out after it’s over.')],
        [__('Their birthday comes and goes without you knowing.'), __('Weeks go by with no one inviting them back.')],
        [__('With :name, all of that happens on its own.', ['name' => platform_name()]), __('Stamps, updates and greetings go straight to their phone.')],
    ];
@endphp
<section id="story" class="mk-story" data-story data-step="0" aria-labelledby="story-title">
    <h2 id="story-title" class="sr-only">{{ __('Why paper punch cards no longer cut it') }}</h2>
    <div class="mk-story__pin">
        <div class="mk-story__visual" aria-hidden="true">
            <div class="mk-story__scene">
                <div class="mk-story__table"></div>
                <div class="mk-story__paper">
                    <span class="mk-story__paper-title">{{ __('Stamp card') }}</span>
                    <span class="mk-story__paper-dots">@for ($s = 0; $s < 10; $s++)<i @class(['is-on' => $s < 6])></i>@endfor</span>
                </div>
                <div class="mk-story__cup"></div>
                <div class="mk-story__note mk-story__note--who">{{ __('What was their name?') }}</div>
                <div class="mk-story__note mk-story__note--promo">📣 {{ __('2-for-1 today only') }}</div>
                <div class="mk-story__phone">
                    <span class="mk-story__push"><b>Tostadero Luna</b>{{ __('Just 2 more stamps to your free coffee!') }}</span>
                    <span class="mk-story__push"><b>Tostadero Luna</b>🎂 {{ __('Happy birthday, :name! You have a gift.', ['name' => 'Sofía']) }}</span>
                </div>
            </div>
        </div>

        <ol class="mk-story__steps">
            @foreach ($steps as [$strong, $soft])
                <li class="mk-story__step" data-story-step>
                    <p class="text-3xl leading-[1.12] font-semibold tracking-tight text-balance text-slate-900 sm:text-4xl lg:text-5xl">
                        {{ $strong }} <span class="text-slate-500">{{ $soft }}</span>
                    </p>
                </li>
            @endforeach
        </ol>
    </div>
</section>
