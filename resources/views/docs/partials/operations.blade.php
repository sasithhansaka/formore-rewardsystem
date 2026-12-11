{{--
    Etiquetas y operaciones. ApiDocsController lo renderiza una vez y guarda el HTML en caché: aquí no puede haber datos
    de sesión ni de usuario (csrf, auth), solo lo que sale de la especificación.
--}}
@foreach ($tags as $tag)
    <section id="{{ $tag['id'] }}" class="docs-row docs-tag" data-docs-section aria-labelledby="{{ $tag['id'] }}-title">
        <div class="docs-center">
            <h2 id="{{ $tag['id'] }}-title" class="text-3xl font-semibold tracking-tight text-ink">
                <a href="#{{ $tag['id'] }}" class="docs-anchor">{{ $tag['title'] }}</a>
            </h2>
            @if ($tag['description'])
                {{-- HTML generado desde markdown del archivo OpenAPI con html_input=escape. --}}
                <div class="docs-prose mt-3">{!! $tag['description'] !!}</div>
            @endif
        </div>
        <div class="docs-dark" aria-hidden="true"></div>
    </section>

    @foreach ($tag['operations'] as $op)
        @include('docs.partials.operation', ['op' => $op, 'uid' => 'op'.$loop->parent->index.'-'.$loop->index])
    @endforeach
@endforeach

@if ($schemas)
    {{-- Cada esquema de components se dibuja una sola vez; las operaciones enlazan aquí en vez de repetirlo. --}}
    <section id="esquemas" class="docs-row docs-tag" data-docs-section aria-labelledby="esquemas-title">
        <div class="docs-center">
            <h2 id="esquemas-title" class="text-3xl font-semibold tracking-tight text-ink">
                <a href="#esquemas" class="docs-anchor">{{ __('Schemas') }}</a>
            </h2>
            <p class="docs-prose mt-3">{{ __('Data models used by the operations. Fields that refer to another schema link to its definition.') }}</p>
        </div>
        <div class="docs-dark" aria-hidden="true"></div>
    </section>

    @foreach ($schemas as $schema)
        <article id="{{ $schema['id'] }}" class="docs-row docs-op" data-docs-section aria-labelledby="schema-{{ $loop->index }}-title">
            <div class="docs-center">
                <h3 id="schema-{{ $loop->index }}-title" class="text-2xl font-semibold tracking-tight text-ink">
                    <a href="#{{ $schema['id'] }}" class="docs-anchor font-mono">{{ $schema['name'] }}</a>
                </h3>
                @if ($schema['type'])
                    <p class="mt-1 docs-type">{{ $schema['type'] }}</p>
                @endif
                @if ($schema['description'])
                    <div class="docs-prose mt-3">{!! $schema['description'] !!}</div>
                @endif
                @if ($schema['nodes'])
                    <div class="mt-4">@include('docs.partials.schema', ['nodes' => $schema['nodes']])</div>
                @endif
            </div>
            <div class="docs-dark" aria-hidden="true"></div>
        </article>
    @endforeach
@endif
