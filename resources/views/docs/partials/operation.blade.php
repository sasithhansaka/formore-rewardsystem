{{-- Una operación: centro (descripción, parámetros, cuerpo, respuestas) + panel oscuro (ruta y ejemplos). --}}
@php
    $locations = ['path' => __('Path parameters'), 'query' => __('Query parameters'), 'header' => __('Headers'), 'cookie' => __('Cookies')];
    $requestTabs = array_values(array_filter([
        $op['payload'] ? ['label' => 'Payload', 'meta' => $op['body']['mediaType'] ?? 'application/json'] + $op['payload'] : null,
        ['label' => 'cURL', 'meta' => 'Terminal', 'raw' => $op['curl'], 'html' => e($op['curl'])],
    ]));
@endphp
<article id="{{ $op['id'] }}" class="docs-row docs-op" data-docs-section aria-labelledby="{{ $uid }}-title">
    <div class="docs-center">
        <h3 id="{{ $uid }}-title" class="text-2xl font-semibold tracking-tight text-ink">
            <a href="#{{ $op['id'] }}" class="docs-anchor {{ $op['deprecated'] ? 'line-through' : '' }}">{{ $op['summary'] }}</a>
            @if ($op['deprecated'])
                <span class="docs-chip docs-chip-warn align-middle">{{ __('deprecated') }}</span>
            @endif
        </h3>

        @if ($op['description'])
            <div class="docs-prose mt-3">{!! $op['description'] !!}</div>
        @endif

        @if ($op['security'])
            <div class="docs-auth">
                <span class="docs-label">{{ __('Authorization:') }}</span>
                @foreach ($op['security'] as $auth)
                    <span class="font-medium text-ink">{{ $auth['label'] }}</span>
                    @foreach ($auth['scopes'] as $scope)
                        <code class="docs-chip">{{ $scope }}</code>
                    @endforeach
                @endforeach
            </div>
        @endif

        @foreach ($locations as $in => $label)
            @if (! empty($op['parameters'][$in]))
                <h4 class="docs-label">{{ $label }}</h4>
                @include('docs.partials.schema', ['nodes' => $op['parameters'][$in]])
            @endif
        @endforeach

        @if ($op['body'])
            <h4 class="docs-label">
                {{ __('Request body') }}
                @if ($op['body']['mediaType'])
                    <span class="font-mono normal-case tracking-normal text-slate-700">{{ $op['body']['mediaType'] }}</span>
                @endif
                @if ($op['body']['required'])
                    <span class="docs-required">{{ __('required') }}</span>
                @endif
            </h4>
            @if ($op['body']['description'])
                <div class="docs-prose docs-prose-sm mb-2">{!! $op['body']['description'] !!}</div>
            @endif
            @if ($op['body']['ref'])
                <p class="text-sm"><a href="#schema/{{ $op['body']['ref'] }}" class="docs-ref">{{ __('Schema :name', ['name' => $op['body']['ref']]) }}</a></p>
            @endif
            @if ($op['body']['nodes'])
                @include('docs.partials.schema', ['nodes' => $op['body']['nodes']])
            @elseif ($op['body']['type'])
                <p class="text-sm text-slate-600"><span class="docs-type">{{ $op['body']['type'] }}</span></p>
            @endif
        @endif

        @if ($op['responses'])
            <h4 class="docs-label">{{ __('Responses') }}</h4>
            <ul class="space-y-2">
                @foreach ($op['responses'] as $response)
                    @if ($response['nodes'])
                        <li>
                            <details class="docs-response docs-response-{{ $response['tone'] }}">
                                <summary>
                                    <span class="font-semibold tabular-nums">{{ $response['code'] }}</span>
                                    <span class="docs-prose docs-prose-sm">{!! $response['description'] !!}</span>
                                </summary>
                                <div class="docs-response-body">
                                    <p class="mb-2 text-xs uppercase tracking-wide text-slate-500">
                                        {{ __('Schema') }} <span class="font-mono normal-case">{{ $response['mediaType'] }}</span> · <span class="docs-type normal-case">{{ $response['type'] }}</span>
                                        @foreach ($response['refs'] as $ref)
                                            · <a href="#schema/{{ $ref }}" class="docs-ref normal-case tracking-normal">{{ __('Schema :name', ['name' => $ref]) }}</a>
                                        @endforeach
                                    </p>
                                    @include('docs.partials.schema', ['nodes' => $response['nodes']])
                                </div>
                            </details>
                        </li>
                    @else
                        {{-- Sin árbol propio: sin cuerpo, igual a otra respuesta de la operación o error común de components. --}}
                        <li class="docs-response docs-response-{{ $response['tone'] }} docs-response-head">
                            <span class="font-semibold tabular-nums">{{ $response['code'] }}</span>
                            <span class="docs-prose docs-prose-sm">
                                {!! $response['description'] !!}
                                @if ($response['same'])
                                    <span class="text-xs opacity-80">{{ __('Same schema as response :code.', ['code' => $response['same']]) }}</span>
                                @endif
                                @forelse ($response['refs'] as $ref)
                                    <a href="#schema/{{ $ref }}" class="docs-ref">{{ __('Schema :name', ['name' => $ref]) }}</a>
                                @empty
                                    @if ($response['type'] && ! $response['same'])
                                        <span class="docs-type">{{ $response['type'] }}</span>
                                    @endif
                                @endforelse
                            </span>
                        </li>
                    @endif
                @endforeach
            </ul>
        @endif
    </div>

    <div class="docs-dark">
        <div class="docs-dark-inner">
            <details class="docs-endpoint">
                <summary>
                    <span class="docs-method docs-method-{{ $op['method'] }}">{{ strtoupper($op['method']) }}</span>
                    <span class="min-w-0 flex-1 truncate font-mono text-[13px]">{{ $op['path'] }}</span>
                    <span class="sr-only">{{ __('View full URL') }}</span>
                </summary>
                <p class="break-all px-3 pb-3 font-mono text-xs text-slate-300">{{ $op['url'] }}</p>
            </details>

            <h4 class="docs-dark-title">{{ __('Request samples') }}</h4>
            @include('docs.partials.code-tabs', ['id' => $uid.'-req', 'label' => __('Request samples: :summary', ['summary' => $op['summary']]), 'tabs' => $requestTabs])

            @if ($op['responseSamples'])
                <h4 class="docs-dark-title">{{ __('Response samples') }}</h4>
                @include('docs.partials.code-tabs', ['id' => $uid.'-res', 'label' => __('Response samples: :summary', ['summary' => $op['summary']]), 'tabs' => $op['responseSamples']])
            @endif
        </div>
    </div>
</article>
