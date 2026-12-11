{{--
    Inscripción pública (el cliente llega escaneando el QR del local). Pensada primero para el celular:
    encabezado de marca a todo el ancho, campos de 16 px (iOS no hace zoom al enfocarlos) y botón con los colores del programa.
--}}
@php
    $bg = $program->designValue('background_color');
    $fg = $program->designValue('foreground_color');

    // Campos: los que definió el comercio (config.form_fields) o los de siempre. Misma forma para pintarlos en un solo bucle.
    $types = ['first_name' => ['text', 'given-name'], 'last_name' => ['text', 'family-name'], 'phone' => ['tel', 'tel'], 'email' => ['email', 'email'],
        'birthday' => ['date', 'bday'], 'text' => ['text', 'off'], 'number' => ['number', 'off'], 'date' => ['date', 'off'], 'url' => ['url', 'url']];
    $fields = ! empty($formFields)
        ? array_map(fn ($f) => ['name' => 'f['.$f['key'].']', 'key' => 'f.'.$f['key'], 'id' => 'ff_'.$f['key'], 'label' => $f['label'],
            'type' => $types[$f['type']][0], 'auto' => $types[$f['type']][1], 'required' => ! empty($f['required']), 'kind' => $f['type']], $formFields)
        : [
            ['name' => 'name', 'key' => 'name', 'id' => 'f_name', 'label' => __('Full name'), 'type' => 'text', 'auto' => 'name', 'required' => true, 'kind' => 'text'],
            ['name' => 'phone', 'key' => 'phone', 'id' => 'f_phone', 'label' => __('Phone'), 'type' => 'tel', 'auto' => 'tel', 'required' => true, 'kind' => 'phone'],
            ['name' => 'email', 'key' => 'email', 'id' => 'f_email', 'label' => __('Email'), 'type' => 'email', 'auto' => 'email', 'required' => false, 'kind' => 'email',
                'help' => __('Helps you recover your card if you change phones.')],
            ['name' => 'birthday', 'key' => 'birthday', 'id' => 'f_birthday', 'label' => __('Date of birth'), 'type' => 'date', 'auto' => 'bday', 'required' => false, 'kind' => 'birthday'],
        ];
    $input = 'block h-12 w-full appearance-none rounded-xl border-0 bg-slate-50 px-4 text-base text-slate-900 ring-1 ring-inset ring-slate-200 transition '
        .'placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-inset focus:ring-(--tenant) aria-[invalid=true]:bg-red-50/40 aria-[invalid=true]:ring-red-400';
    $consents = [
        ['accept_terms', __('I accept the program terms and the processing of my data to manage my card.'), true],
        ['marketing_whatsapp', __('I want to receive promotions by WhatsApp'), false],
        ['marketing_email', __('I want to receive promotions by email'), false],
    ];
@endphp
<x-layouts.public :tenant="$tenant" :title="$program->name" :color="$bg" bare>
    <section class="px-6 pb-14 pt-8 text-center sm:rounded-t-3xl" style="background: {{ $bg }}; color: {{ $fg }}">
        <div class="flex items-center justify-center gap-2.5">
            <x-ui.tenant-logo :tenant="$tenant" class="size-11 ring-1 ring-white/25" />
            <span class="text-left text-sm font-semibold leading-tight">{{ $tenant->name }}</span>
        </div>
        <p class="mt-7 text-[11px] font-semibold uppercase tracking-[0.18em] opacity-75">{{ __($program->typeLabel()) }}</p>
        <h1 class="mt-1.5 text-[1.75rem] font-bold leading-tight tracking-tight">{{ $program->name }}</h1>
        @if ($program->description)<p class="mx-auto mt-2 max-w-xs text-[15px] leading-snug opacity-90">{{ $program->description }}</p>@endif
        @if ($program->welcome_bonus > 0 && in_array($program->type, ['stamps', 'points']))
            <p class="mt-4 inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3.5 py-1.5 text-sm font-medium ring-1 ring-white/20">🎁 {{ __('Welcome gift: :gift', ['gift' => $program->engine()->formatUnits($program->welcome_bonus)]) }}</p>
        @endif
    </section>

    <div class="relative -mt-7 rounded-t-[1.75rem] bg-white px-5 pb-8 pt-7 shadow-[0_-16px_40px_-28px_rgba(15,23,42,.5)] sm:rounded-3xl sm:px-7 sm:ring-1 sm:ring-slate-200">
        <x-ui.flash />
        @if (! $available)
            <div class="py-6 text-center">
                <p class="text-lg font-semibold text-slate-900">{{ __('This program is not available right now.') }}</p>
                <p class="mt-1 text-slate-600">{{ __('Ask the staff at :business.', ['business' => $tenant->name]) }}</p>
            </div>
        @else
            <h2 class="text-xl font-semibold tracking-tight text-slate-900">{{ __('Get your card') }}</h2>
            <p class="mt-1 text-[15px] text-slate-600">{{ __('Fill in your details and save it on your phone.') }}</p>

            <form method="POST" action="{{ url()->full() }}" class="mt-6 space-y-5">
                @csrf
                <input type="hidden" name="ref" value="{{ old('ref', $ref) }}">
                <div class="hidden" aria-hidden="true"><label>{{ __('Do not fill in') }} <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

                @foreach ($fields as $f)
                    <div>
                        <label for="{{ $f['id'] }}" class="mb-1.5 block text-sm font-medium text-slate-800">
                            {{ $f['label'] }} @if ($f['required'])<span class="text-red-500" aria-hidden="true">*</span>@else<span class="font-normal text-slate-500">{{ __('(optional)') }}</span>@endif
                        </label>
                        <input id="{{ $f['id'] }}" name="{{ $f['name'] }}" type="{{ $f['type'] }}" value="{{ old($f['key']) }}" autocomplete="{{ $f['auto'] }}" class="{{ $input }}"
                               @if ($f['required']) required @endif
                               @if ($f['kind'] === 'phone') inputmode="tel" placeholder="{{ \App\Onboarding\CreatorCatalog::phonePlaceholder($tenant->country) }}" maxlength="20" @endif
                               @if ($f['kind'] === 'number') step="any" inputmode="decimal" @endif
                               @if ($f['type'] === 'date') max="{{ now()->toDateString() }}" @endif
                               @if ($f['key'] === 'name') maxlength="120" autocapitalize="words" @endif
                               @error($f['key']) aria-invalid="true" aria-describedby="{{ $f['id'] }}_error" @enderror>
                        @error($f['key'])
                            <p id="{{ $f['id'] }}_error" class="mt-1.5 text-sm font-medium text-red-600">{{ $message }}</p>
                        @else
                            @if ($f['kind'] === 'birthday' && $program->birthday_bonus)
                                <p class="mt-1.5 text-sm text-slate-500">{{ __('We give you a gift on your birthday.') }}</p>
                            @elseif ($f['help'] ?? null)
                                <p class="mt-1.5 text-sm text-slate-500">{{ $f['help'] }}</p>
                            @endif
                        @enderror
                    </div>
                @endforeach

                <fieldset class="space-y-2.5 pt-1">
                    <legend class="sr-only">{{ __('Your permissions') }}</legend>
                    @foreach ($consents as [$name, $label, $required])
                        <div>
                            <input type="hidden" name="{{ $name }}" value="0">
                            <label class="flex cursor-pointer items-start gap-3 rounded-xl p-3 ring-1 ring-inset transition has-checked:bg-slate-50 {{ $errors->has($name) ? 'ring-red-400' : 'ring-slate-200' }}">
                                <input type="checkbox" name="{{ $name }}" value="1" @checked(old($name)) @if ($required) required @endif
                                       class="mt-0.5 size-5 shrink-0 accent-(--tenant)" @error($name) aria-invalid="true" aria-describedby="{{ $name }}_error" @enderror>
                                <span class="text-[15px] leading-snug text-slate-700">{{ $label }} @unless ($required)<span class="text-slate-500">{{ __('(optional)') }}</span>@endunless</span>
                            </label>
                            @error($name)<p id="{{ $name }}_error" class="mt-1.5 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
                        </div>
                    @endforeach
                </fieldset>

                @if ($program->terms)
                    <details class="group rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-600">
                        <summary class="flex cursor-pointer list-none items-center justify-between font-medium text-slate-800">{{ __('View program terms') }} <span class="transition group-open:rotate-45" aria-hidden="true">+</span></summary>
                        <p class="mt-2 whitespace-pre-line">{{ $program->terms }}</p>
                    </details>
                @endif

                <button class="flex h-14 w-full items-center justify-center rounded-2xl text-base font-semibold shadow-lg shadow-slate-900/15 transition active:scale-[.99] disabled:opacity-60"
                        style="background: {{ $bg }}; color: {{ $fg }}">{{ __('Get my card') }}</button>

                <p class="text-center text-sm text-slate-500">{{ __('Works with Apple Wallet and Google Wallet.') }}<br>{{ __('No app download needed.') }}</p>
                @if ($url = $tenant->setting('privacy_policy_url'))
                    <p class="text-center text-xs text-slate-500">{!! __('See the <a href=":url" class="underline" target="_blank" rel="noopener">privacy policy of :business</a>.', ['url' => e($url), 'business' => e($tenant->name)]) !!}</p>
                @endif
            </form>
        @endif
    </div>
    <p class="mt-6 text-center text-sm"><a href="{{ route('public.recover', $tenant) }}" class="font-medium text-slate-600 underline underline-offset-4">{{ __('Already have a card? Recover it') }}</a></p>
</x-layouts.public>
