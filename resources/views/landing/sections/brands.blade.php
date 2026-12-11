{{-- Rubros que pueden usar la plataforma (sin cifras ni logotipos de clientes). Marquee CSS; se pausa con el cursor o con la casilla. --}}
@php
    $rows = [
        [['☕', __('Coffee shops')], ['💈', __('Barbershops')], ['🏋️', __('Gyms')], ['🍽️', __('Restaurants')], ['💆', __('Spas')], ['👗', __('Clothing stores')],
            ['🩺', __('Clinics')], ['🚗', __('Car washes')], ['💊', __('Pharmacies')], ['💐', __('Flower shops')], ['🥐', __('Bakeries')], ['🔧', __('Hardware stores')]],
        [['🍕', __('Pizzerias')], ['🐾', __('Vet clinics')], ['💅', __('Beauty salons')], ['🍦', __('Ice cream shops')], ['📚', __('Bookstores')], ['🧺', __('Laundromats')],
            ['🍔', __('Burger joints')], ['🦷', __('Dental offices')], ['🌮', __('Taco shops')], ['🧁', __('Pastry shops')], ['🛒', __('Mini-marts')], ['🥗', __('Healthy food')]],
    ];
@endphp
<section id="brands" class="mk-brands py-20 sm:py-28" aria-labelledby="brands-title">
    <div class="mx-auto max-w-3xl px-4 text-center sm:px-6">
        <h2 id="brands-title" class="text-4xl font-semibold tracking-tight text-balance text-slate-900 sm:text-5xl">{{ __('Built for businesses that know their customers by name.') }}</h2>
        <p class="mx-auto mt-5 max-w-2xl text-base text-pretty text-slate-600 sm:text-lg">{{ __('If you have customers who come back, you have a reason for a card: coffee shops, barbershops, gyms, restaurants, clinics, stores and any business with frequent visits.') }}</p>
    </div>

    <div class="mt-12 border-y border-slate-200/70 bg-white py-6">
        <div class="space-y-4">
            @foreach ($rows as $r => $row)
                <div @class(['mk-marquee', 'mk-marquee--reverse' => $r === 1])>
                    @foreach ([false, true] as $copy)
                        <ul class="mk-marquee__track" @if ($copy) aria-hidden="true" @else aria-label="{{ __('Industries') }}" @endif>
                            @foreach ($row as [$icon, $label])
                                <li class="flex shrink-0 items-center gap-2.5 rounded-2xl bg-slate-50 px-5 py-3 text-lg font-medium whitespace-nowrap text-slate-700 ring-1 ring-slate-200/80">
                                    <span aria-hidden="true">{{ $icon }}</span>{{ $label }}
                                </li>
                            @endforeach
                        </ul>
                    @endforeach
                </div>
            @endforeach
        </div>
        <label class="mx-auto mt-5 flex w-fit cursor-pointer items-center gap-2 rounded-full px-3 py-1.5 text-xs font-medium text-slate-500 hover:text-slate-700 motion-reduce:hidden">
            <input type="checkbox" class="mk-brands__pause size-3.5 rounded accent-slate-700"> {{ __('Pause animation') }}
        </label>
    </div>
</section>
