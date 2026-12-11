@php
    use App\WebAnalytics\Report;

    [$deviceName, $width, $height] = Report::DEVICES[$device];
    $maxElement = max(array_column($elements, 'total') ?: [1]) ?: 1;
    $title = $pages[$path]['title'] ?? $path;
@endphp
<x-layouts.admin :title="__('Heatmap')">
    <x-ui.page-header :title="__('Heatmap')" :description="__('Where visitors click on each page of the public site, shown on the page as it looks today.')" :back="route('admin.analytics.overview', $r->params())" />

    @include('admin.analytics.partials.filters', ['route' => 'admin.analytics.heatmap', 'keep' => ['device' => $device, 'path' => $path]])

    <div class="card mb-6 flex flex-wrap items-end gap-4 p-4">
        <form method="GET" action="{{ route('admin.analytics.heatmap') }}" class="flex min-w-64 flex-1 items-end gap-3">
            @foreach ($r->params() + ['device' => $device] as $name => $value)<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endforeach
            <x-ui.select name="path" :label="__('Page')" :options="collect($pages)->mapWithKeys(fn ($p, $k) => [$k => $p['title'].' — '.$k.' ('.number_format($p['clicks']).' '.($p['clicks'] === 1 ? __('click') : __('clicks')).')'])" :value="$path" class="min-w-0 flex-1" data-wa-autosubmit />
            <button class="btn-secondary">{{ __('View') }}</button>
        </form>
        <div>
            <p class="field-label">{{ __('Device') }}</p>
            <div class="flex flex-wrap gap-1 rounded-xl bg-slate-100 p-1">
                @foreach (Report::DEVICES as $key => [$name])
                    <a href="{{ route('admin.analytics.heatmap', $r->params() + ['device' => $key, 'path' => $path]) }}" @if ($key === $device) aria-current="true" @endif
                       @class(['rounded-lg px-3 py-1.5 text-sm font-medium transition focus-visible:outline-2 focus-visible:outline-brand-600',
                           'bg-white text-slate-900 shadow-sm' => $key === $device, 'text-slate-600 hover:text-slate-900' => $key !== $device])>{{ __($name) }}</a>
                @endforeach
            </div>
        </div>
        <dl class="flex gap-6 text-center lg:pb-1">
            <div><dt class="text-xs text-slate-500">{{ __('Clicks') }}</dt><dd class="text-lg font-bold tabular-nums text-slate-900">{{ number_format($clicks) }}</dd></div>
            <div><dt class="text-xs text-slate-500">{{ __('Visits') }}</dt><dd class="text-lg font-bold tabular-nums text-slate-900">{{ number_format($views) }}</dd></div>
            <div><dt class="text-xs text-slate-500">{{ __('Clicks per visit') }}</dt><dd class="text-lg font-bold tabular-nums text-slate-900">{{ $views > 0 ? number_format($clicks / $views, 1) : '—' }}</dd></div>
        </dl>
    </div>

    <div class="grid gap-6 xl:grid-cols-4">
        <section class="card overflow-hidden xl:col-span-3" aria-label="{{ __('Page with its heatmap') }}">
            <div class="flex flex-wrap items-center gap-3 border-b border-slate-100 px-4 py-2.5 text-xs text-slate-500">
                <span class="min-w-0 flex-1 truncate font-mono" title="{{ $pageUrl }}">{{ $pageUrl }}</span>
                <span class="flex items-center gap-2" aria-hidden="true">{{ __('Few clicks') }}
                    <span class="h-2 w-24 rounded-full" style="background: linear-gradient(90deg, #0040ff, #00d5ff, #00e050, #ffe600, #ff1e00)"></span> {{ __('Many') }}</span>
            </div>
            @if ($clicks === 0)
                <p class="border-b border-amber-100 bg-amber-50 px-4 py-2 text-sm text-amber-900">{{ __('This page has no :device clicks in this period yet. They are saved when the visitor leaves the page or switches tabs.', ['device' => mb_strtolower(__($deviceName))]) }}</p>
            @endif
            <div data-wa-heatmap data-width="{{ $width }}" data-height="{{ $height }}" class="relative overflow-hidden bg-slate-100" style="height: {{ $height }}px">
                {{-- Página propia (mismo origen, solo rutas del sitio público): necesita sus scripts para verse igual que en vivo.
                     sandbox solo impide formularios, ventanas y navegar la pestaña; el overlay bloquea los clics sobre la página. --}}
                <iframe src="{{ $pageUrl }}" title="{{ __(':title with its heatmap', ['title' => $title]) }}" width="{{ $width }}" height="{{ $height }}" sandbox="allow-same-origin allow-scripts"
                        class="absolute left-0 top-0 origin-top-left border-0 bg-white"></iframe>
                <div data-wa-loading class="absolute inset-0 grid place-items-center bg-slate-100/80 text-sm text-slate-500">{{ __('Loading the page…') }}</div>
            </div>
            <p class="border-t border-slate-100 px-4 py-2 text-xs text-slate-500">
                {{ __('Shown at :width px wide (:device); you can scroll inside the page. Each click is placed on the element where it happened or, if that element no longer exists, at its position on the page.', ['width' => $width, 'device' => mb_strtolower(__($deviceName))]) }}@if ($clicks > count($points)) {{ __('The :count most recent clicks are drawn.', ['count' => number_format(count($points))]) }}@endif
            </p>
        </section>

        <aside class="card overflow-hidden">
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="font-semibold text-slate-900">{{ __('Most clicked elements') }}</h2>
                <p class="text-xs text-slate-500">{{ __('Tap one to see it on the page.') }}</p>
            </div>
            @if (empty($elements))
                <p class="px-5 py-8 text-center text-sm text-slate-400">{{ __('No clicks yet.') }}</p>
            @else
                <ol class="divide-y divide-slate-100">
                    @foreach ($elements as $i => $el)
                        <li>
                            <button type="button" data-wa-selector="{{ $el['selector'] }}" title="{{ $el['text'] }}" class="relative block w-full px-5 py-2.5 text-left text-sm hover:bg-slate-50">
                                <span class="absolute inset-y-1 left-0 rounded-r bg-brand-50" style="width: {{ round($el['total'] / $maxElement * 100, 1) }}%" aria-hidden="true"></span>
                                <span class="relative flex items-center gap-3">
                                    <span class="w-5 shrink-0 text-xs text-slate-400">{{ $i + 1 }}</span>
                                    <span class="min-w-0 flex-1"><span class="block truncate text-slate-800">{{ $el['text'] }}</span><span class="text-xs text-slate-400">{{ __($el['type']) }}</span></span>
                                    <span class="shrink-0 text-xs tabular-nums"><strong class="text-slate-900">{{ number_format($el['total']) }}</strong> · {{ $clicks ? round($el['total'] / $clicks * 100) : 0 }} %</span>
                                </span>
                            </button>
                        </li>
                    @endforeach
                </ol>
            @endif
        </aside>
    </div>

    <script type="application/json" data-wa-points>@json($points)</script>
</x-layouts.admin>
