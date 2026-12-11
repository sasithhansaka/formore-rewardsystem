{{--
    Árbol de propiedades/parámetros (recursivo). Las descripciones son markdown del OpenAPI con html_input=escape.
    Se repite cientos de veces: clases cortas de docs.css en vez de utilidades. "ref" enlaza a la sección del esquema.
--}}
<ul class="docs-schema">
    @foreach ($nodes as $node)
        <li class="docs-prop">
            <div class="docs-prop-name">
                <code @class(['docs-key', 'line-through' => $node['deprecated']])>{{ $node['name'] }}</code>
                @if ($node['required'])
                    <span class="docs-required">{{ __('required') }}</span>
                @endif
            </div>
            <div class="docs-prop-info">
                <div class="docs-meta">
                    <span class="docs-type">{{ $node['type'] }}</span>
                    @if ($node['ref'])
                        <a href="#schema/{{ $node['ref'] }}" class="docs-ref">{{ __('Schema :name', ['name' => $node['ref']]) }}</a>
                    @endif
                    @foreach ($node['constraints'] as $constraint)
                        <span class="docs-chip">{{ $constraint }}</span>
                    @endforeach
                    @if ($node['deprecated'])
                        <span class="docs-chip docs-chip-warn">{{ __('deprecated') }}</span>
                    @endif
                </div>
                @if ($node['description'])
                    <div class="docs-prose docs-prose-sm docs-desc">{!! $node['description'] !!}</div>
                @endif
                @if ($node['enum'])
                    <div class="docs-meta docs-note">
                        <span>{{ __('Values:') }}</span>
                        @foreach ($node['enum'] as $value)
                            <code class="docs-chip">{{ $value }}</code>
                        @endforeach
                    </div>
                @endif
                @if ($node['default'] !== null)
                    <p class="docs-note">{{ __('Default:') }} <code class="docs-chip">{{ $node['default'] }}</code></p>
                @endif
                @if ($node['example'] !== null)
                    <p class="docs-note">{{ __('Example:') }} <code class="docs-chip break-all">{{ $node['example'] }}</code></p>
                @endif
                @if ($node['children'])
                    <details class="docs-children">
                        <summary>{{ __('Properties of :name (:count)', ['name' => $node['name'], 'count' => count($node['children'])]) }}</summary>
                        @include('docs.partials.schema', ['nodes' => $node['children']])
                    </details>
                @endif
            </div>
        </li>
    @endforeach
</ul>
