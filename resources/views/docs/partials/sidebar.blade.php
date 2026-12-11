{{-- Índice lateral: buscador + grupos por etiqueta. En <768px es un panel deslizable (resources/js/api-docs.js). --}}
@php
    $intro = [
        'introduccion' => __('Introduction'),
        'autenticacion' => __('Authentication and scopes'),
        'convenciones' => __('Amounts and idempotency'),
        'errores' => __('Errors and limits'),
        'webhooks' => 'Webhooks',
        'mcp' => __('MCP (AI assistants)'),
        'mcp-ejemplo' => __('MCP usage example'),
        'mcp-skill' => __('Skill for assistants'),
    ];
    $short = ['delete' => 'DEL', 'options' => 'OPT', 'trace' => 'TRC'];
@endphp
<aside id="docs-sidebar" class="docs-sidebar" data-docs-sidebar aria-label="{{ __('API index') }}">
    <div class="border-b border-slate-200 p-3">
        <label for="docs-search" class="sr-only">{{ __('Search operations') }}</label>
        <div class="relative">
            <x-ui.icon name="search" class="pointer-events-none absolute left-2.5 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
            <input id="docs-search" type="search" autocomplete="off" placeholder="{{ __('Search…') }}" data-docs-search
                   class="w-full rounded-lg border-0 bg-white py-2 pl-8 pr-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-300 placeholder:text-slate-400 focus:ring-2 focus:ring-brand-600">
        </div>
    </div>

    <nav class="docs-nav" data-docs-nav aria-label="{{ __('Sections and operations') }}">
        <details open class="docs-group" data-docs-group>
            <summary class="docs-group-title">{{ __('Getting started') }}</summary>
            <ul>
                @foreach ($intro as $id => $label)
                    <li data-docs-item data-search="{{ $label }}">
                        <a href="#{{ $id }}" class="docs-nav-link" data-docs-link>{{ $label }}</a>
                    </li>
                @endforeach
            </ul>
        </details>

        @foreach ($docs['tags'] as $tag)
            <details open class="docs-group" data-docs-group>
                <summary class="docs-group-title">{{ $tag['title'] }}</summary>
                <ul>
                    @foreach ($tag['operations'] as $op)
                        <li data-docs-item data-search="{{ $op['summary'] }} {{ $op['method'] }} {{ $op['path'] }} {{ $tag['title'] }}">
                            <a href="#{{ $op['id'] }}" class="docs-nav-link" data-docs-link>
                                <span class="docs-method docs-method-{{ $op['method'] }}">{{ $short[$op['method']] ?? strtoupper($op['method']) }}</span>
                                <span class="min-w-0 {{ $op['deprecated'] ? 'line-through' : '' }}">{{ $op['summary'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </details>
        @endforeach

        @if (! empty($docs['schemas']))
            <details class="docs-group" data-docs-group>
                <summary class="docs-group-title">{{ __('Schemas') }}</summary>
                <ul>
                    @foreach ($docs['schemas'] as $schema)
                        <li data-docs-item data-search="{{ $schema['name'] }} {{ __('schema') }}">
                            <a href="#{{ $schema['id'] }}" class="docs-nav-link font-mono" data-docs-link>{{ $schema['name'] }}</a>
                        </li>
                    @endforeach
                </ul>
            </details>
        @endif

        <p class="px-4 py-6 text-center text-sm text-slate-500" data-docs-empty hidden>{{ __('No operations match.') }}</p>
    </nav>

    <div class="border-t border-slate-200 p-3 text-xs text-slate-500">
        <a href="{{ $specUrl }}" download="openapi.json" class="inline-flex items-center gap-1.5 font-medium text-slate-700 hover:text-brand-700">
            <x-ui.icon name="download" class="size-4" /> {{ __('Download OpenAPI (JSON)') }}
        </a>
    </div>
</aside>
