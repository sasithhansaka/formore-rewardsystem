{{--
    Pestañas de código del panel oscuro. $id (único), $label (nombre accesible) y $tabs: [label, html, raw, meta?, tone?,
    id? (panel original), from? (panel vacío, copia de ese original que api-docs.js llena al mostrarlo)].
    "html" viene escapado token a token desde ApiDocsController::highlight() (o e() del texto plano), por eso se imprime con {!! !!}.
    El botón Copiar usa el manejador global [data-copy] de resources/js/app.js; para no repetir cada ejemplo dentro del
    atributo, api-docs.js lo llena al hacer clic con el texto del <pre> de su panel ([data-docs-copy]). No lleva
    aria-label propio: está dentro del panel, que ya se nombra por su pestaña.
--}}
<div class="docs-tabs" data-docs-tabs>
    <div role="tablist" aria-label="{{ $label }}" class="flex flex-wrap gap-1.5">
        @foreach ($tabs as $i => $tab)
            <button type="button" role="tab" id="{{ $id }}-t{{ $i }}" aria-controls="{{ $id }}-p{{ $i }}"
                    aria-selected="{{ $i === 0 ? 'true' : 'false' }}" tabindex="{{ $i === 0 ? '0' : '-1' }}"
                    class="docs-tab {{ isset($tab['tone']) ? 'docs-tab-'.$tab['tone'] : '' }}">{{ $tab['label'] }}</button>
        @endforeach
    </div>
    @foreach ($tabs as $i => $tab)
        @isset($tab['from'])
            <div role="tabpanel" id="{{ $id }}-p{{ $i }}" aria-labelledby="{{ $id }}-t{{ $i }}" class="docs-code-box" data-sample-from="{{ $tab['from'] }}" @if ($i > 0) hidden @endif></div>
        @else
            <div role="tabpanel" id="{{ $id }}-p{{ $i }}" aria-labelledby="{{ $id }}-t{{ $i }}" class="docs-code-box" @isset($tab['id']) data-sample="{{ $tab['id'] }}" @endisset @if ($i > 0) hidden @endif>
                <div class="docs-code-head">
                    <span class="docs-code-meta">{{ $tab['meta'] ?? '' }}</span>
                    <button type="button" class="docs-copy" data-copy data-docs-copy>{{ __('Copy') }}</button>
                </div>
                <pre class="docs-pre" tabindex="0"><code>{!! $tab['html'] !!}</code></pre>
            </div>
        @endisset
    @endforeach
</div>
