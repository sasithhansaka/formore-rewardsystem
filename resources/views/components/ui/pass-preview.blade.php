@props(['program', 'card' => null, 'fields' => null, 'platform' => 'apple', 'live' => false])
{{--
    Vista previa del pase (aproximación visual). El pase real lo generan AppleWallet/GoogleWallet con el mismo
    contenido (PassContent). Los atributos data-* permiten la edición en vivo en el diseñador (resources/js/designer.js).
--}}
@php
    $design = fn ($k) => $program->designValue($k);
    $fields ??= \App\Wallet\PassContent::fields($card ?? \App\Support\SampleCard::for($program));
    $logo = $program->assetUrl($design('logo_path')) ?? $program->tenant->logoUrl();
    $icon = $program->assetUrl($design('icon_path')) ?? $logo;
    $strip = $program->assetUrl($design('strip_path'));
    $code = $card?->serial ?? __('PREVIEW');
    $barcode = $design('barcode_format') === 'pdf417' ? 'pdf417' : 'qr';
    // Colores e íconos de sellos: misma fuente que la imagen real del pase (valores por defecto incluidos).
    $stamp = \App\Wallet\StampStrip::style($program);
    $progress = $fields['progress'] ?? null;
    $secondary = array_merge($fields['secondary'] ?? [], $fields['auxiliary'] ?? []);

    // Diseñador: Dato 1 / Dato 2 llevan el valor de ejemplo de cada fuente para cambiarlos en vivo sin volver al servidor.
    $slots = [];
    $isStamps = $program->type === 'stamps';
    $primaryDefault = null;
    if ($live) {
        $sample = \App\Support\SampleCard::for($program);
        $engineFields = $sample->engine()->walletFields($sample);
        $base = $engineFields['secondary'] ?? [];
        $primaryDefault = $engineFields['primary'][0]['label'] ?? null;
        $primaryValues = array_map('strval', array_column($engineFields['primary'] ?? [], 'value'));
        $bySource = [];
        foreach (array_keys(\App\Wallet\PassContent::FIELD_SOURCES) as $source) {
            if (! in_array($source, ['default', 'none'], true)) {
                $value = \App\Wallet\PassContent::sourceValue($sample, $source, $engineFields);
                // dup: igual al principal. Sellos: el principal no se repite abajo; resto (nombre/progreso): solo lo reetiqueta (PassContent).
                $dup = in_array($value, $primaryValues, true) && ($isStamps || in_array($source, ['name', 'progress'], true));
                $bySource[$source] = ['label' => __(\App\Wallet\PassContent::FIELD_SOURCES[$source]), 'value' => $value, 'dup' => $dup];
            }
        }
        foreach (['field_1', 'field_2'] as $i => $slot) {
            $cfg = $design($slot);
            $source = is_array($cfg) && isset(\App\Wallet\PassContent::FIELD_SOURCES[$cfg['source'] ?? '']) ? $cfg['source'] : 'default';
            $default = isset($base[$i]) ? ['label' => $base[$i]['label'], 'value' => $base[$i]['value'], 'dup' => $isStamps && in_array((string) $base[$i]['value'], $primaryValues, true)] : null;
            $variants = ['default' => $default, 'none' => null] + $bySource;
            $label = is_array($cfg) && is_string($cfg['label'] ?? null) ? trim($cfg['label']) : '';
            $slots[$slot] = ['variants' => $variants, 'current' => $variants[$source], 'label' => $label];
        }
        // PassContent pone primero los datos visibles que se muestran (sin los que solo reetiquetan el principal).
        $secondary = array_slice($secondary, count(array_filter(array_column($slots, 'current'), fn ($c) => $c && ($isStamps || ! $c['dup']))));
    }
    // Sellos: como el pase real, el principal ("3 / 10") no se repite si Dato 1/Dato 2 ya lo muestran.
    $stampsPrimary = $isStamps ? \App\Wallet\PassContent::primaryNotShown($fields) : [];
    $cols = $progress ? ($progress['target'] <= 5 ? $progress['target'] : ($progress['target'] <= 10 ? (int) ceil($progress['target'] / 2) : min(10, (int) ceil($progress['target'] / 3)))) : 1;

    // Bloque con aspecto de PDF417 (patrones de inicio/fin reales y filas derivadas del código). Solo ilustrativo.
    $pdf417 = '';
    foreach (range(0, 7) as $r) {
        $bits = '11111111010101000'.substr(implode('', array_map(fn ($h) => sprintf('%04b', hexdec($h)), str_split(md5($code.$r)))), 0, 64).'111111101000101001';
        preg_match_all('/1+/', $bits, $runs, PREG_OFFSET_CAPTURE);
        foreach ($runs[0] as [$run, $x]) {
            $pdf417 .= '<rect x="'.$x.'" y="'.($r * 3).'" width="'.strlen($run).'" height="3"/>';
        }
    }
@endphp
<div data-pass-preview data-stamps="{{ $isStamps ? 1 : 0 }}" data-platform="{{ $platform }}" data-barcode="{{ $barcode }}" {{ $attributes->merge(['class' => 'group mx-auto w-full max-w-[340px]']) }}
     style="--pass-bg: {{ $design('background_color') }}; --pass-fg: {{ $design('foreground_color') }}; --pass-label: {{ $design('label_color') }}; --stamp-area: {{ $stamp['area'] }}; --stamp-bg: {{ $stamp['bg'] }}; --stamp-border: {{ $stamp['border'] }}">
    <div class="overflow-hidden rounded-[18px] shadow-xl ring-1 ring-black/10 group-data-[platform=google]:rounded-[24px]" style="background: var(--pass-bg); color: var(--pass-fg)">
        {{-- Cabecera: Apple muestra el logo; Google, el ícono en un círculo --}}
        <div class="flex items-center gap-3 px-4 pt-4 group-data-[platform=google]:flex-col group-data-[platform=google]:items-start group-data-[platform=google]:gap-2 group-data-[platform=google]:px-5 group-data-[platform=google]:pt-5">
            <div class="flex items-center gap-2">
                <img data-image="logo" src="{{ $logo }}" alt="" @class(['h-8 max-w-[110px] object-contain group-data-[platform=google]:hidden', 'hidden' => ! $logo])>
                <span class="hidden group-data-[platform=google]:block"><img data-image="icon" src="{{ $icon }}" alt="" @class(['size-10 rounded-full bg-white object-cover p-0.5', 'hidden' => ! $icon])></span>
                <span class="text-sm font-semibold group-data-[platform=google]:text-xs group-data-[platform=google]:opacity-80" data-preview-text="logo_text" data-fallback="{{ $program->tenant->name }}">{{ $design('logo_text') ?: $program->tenant->name }}</span>
            </div>
            <span class="hidden text-lg font-semibold leading-tight group-data-[platform=google]:block">{{ $program->name }}</span>
            <div class="ml-auto text-right group-data-[platform=google]:hidden" data-optional @if (! $design('header_message') && ! $card?->wallet_message) hidden @endif>
                <p class="text-[10px] font-semibold uppercase tracking-wide" style="color: var(--pass-label)">{{ __('Notice') }}</p>
                <p class="max-w-[120px] truncate text-xs" data-preview-text="header_message">{{ $card?->wallet_message ?: $design('header_message') }}</p>
            </div>
        </div>

        @if ($progress)
            {{-- Área de sellos (la franja, si existe, queda de fondo) --}}
            <div class="relative mt-3" style="background: var(--stamp-area)">
                <img data-image="strip" src="{{ $strip }}" alt="" @class(['absolute inset-0 size-full object-cover', 'hidden' => ! $strip])>
                <div class="relative grid gap-1.5 px-4 py-3 group-data-[platform=google]:px-5" style="grid-template-columns: repeat({{ $cols }}, minmax(0, 1fr))"
                     role="img" aria-label="{{ __(':current of :target stamps', ['current' => $progress['current'], 'target' => $progress['target']]) }}">
                    @for ($i = 1; $i <= $progress['target']; $i++)
                        @php $on = $i <= $progress['current']; @endphp
                        <span data-stamp="{{ $on ? 'on' : 'off' }}" class="mx-auto grid aspect-square w-full max-w-9 place-items-center rounded-full border-2 [&_svg]:size-3/5" style="background: var(--stamp-bg); border-color: var(--stamp-border)">
                            {!! \App\Support\StampIcons::svg($on ? $stamp['icon_active'] : $stamp['icon_inactive'], $on ? $stamp['active'] : $stamp['inactive'], 16) !!}
                        </span>
                    @endfor
                </div>
            </div>
            <div class="flex gap-6 px-4 pt-3 group-data-[platform=google]:px-5" data-primary-row @if (! $stampsPrimary) hidden @endif>
                @foreach ($fields['primary'] ?? [] as $f)
                    <div class="min-w-0">
                        <p class="text-[10px] font-semibold uppercase tracking-wide" style="color: var(--pass-label)">{{ $f['label'] }}</p>
                        <p class="truncate text-2xl font-light leading-tight">{{ $f['value'] }}</p>
                    </div>
                @endforeach
            </div>
        @else
            {{-- Franja / imagen --}}
            <div class="relative mt-3">
                <img data-image="strip" src="{{ $strip }}" alt="" @class(['h-[112px] w-full object-cover', 'hidden' => ! $strip])>
                <div @class(['px-4 py-3 group-data-[platform=google]:px-5', 'absolute inset-0 flex flex-col justify-end bg-gradient-to-t from-black/40 to-transparent' => $strip])>
                    @foreach ($fields['primary'] ?? [] as $f)
                        <p class="text-[10px] font-semibold uppercase tracking-wide" style="color: var(--pass-label)" @if ($loop->first && $primaryDefault) data-primary-label data-default="{{ $primaryDefault }}" @endif>{{ $f['label'] }}</p>
                        <p class="text-3xl font-light leading-tight">{{ $f['value'] }}</p>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Campos secundarios y auxiliares --}}
        <div class="grid grid-cols-2 gap-x-4 gap-y-3 px-4 py-3 group-data-[platform=google]:px-5">
            @foreach ($slots as $slot => $s)
                <div class="min-w-0" data-field-slot="{{ $slot }}" data-variants="{{ json_encode($s['variants']) }}" @if (! $s['current'] || (! $isStamps && $s['current']['dup'])) hidden @endif>
                    <p class="text-[10px] font-semibold uppercase tracking-wide" style="color: var(--pass-label)" data-field-label>{{ $s['label'] ?: ($s['current']['label'] ?? '') }}</p>
                    <p class="truncate text-sm" data-field-value>{{ $s['current']['value'] ?? '' }}</p>
                </div>
            @endforeach
            @foreach ($secondary as $f)
                <div class="min-w-0">
                    <p class="text-[10px] font-semibold uppercase tracking-wide" style="color: var(--pass-label)">{{ $f['label'] }}</p>
                    <p class="truncate text-sm">{{ $f['value'] }}</p>
                </div>
            @endforeach
        </div>

        {{-- Código: QR o PDF417 según design.barcode_format (el diseñador cambia data-barcode en vivo) --}}
        <div class="flex flex-col items-center gap-1 px-4 pb-5 pt-2">
            <div data-barcode-block="qr" class="rounded-lg bg-white p-2 group-data-[barcode=pdf417]:hidden [&_svg]:size-32">{!! \App\Support\Qr::svg($code, 128) !!}</div>
            <div data-barcode-block="pdf417" class="hidden rounded-lg bg-white px-3 py-2 group-data-[barcode=pdf417]:block">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 99 24" preserveAspectRatio="none" shape-rendering="crispEdges" fill="#000" class="h-14 w-56" role="img" aria-label="{{ __('PDF417 code') }}">{!! $pdf417 !!}</svg>
            </div>
            <p class="font-mono text-[10px] tracking-wider opacity-80">{{ $code }}</p>
        </div>
    </div>
</div>
