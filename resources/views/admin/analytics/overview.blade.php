@php
    use App\WebAnalytics\Report;

    $s = $cards['summary'];
    $deviceNames = array_map(fn ($d) => $d[0], Report::DEVICES);
    $chart = [];
    foreach ($daily as $date => $d) {
        $chart[\Carbon\CarbonImmutable::parse($date)->format('d/m')] = $d['visits'];
    }
    $hourChart = [];
    foreach ($hours as $h => $v) {
        $hourChart[sprintf('%02d:00', $h)] = $v;
    }
    $peak = array_sum($hours) > 0 ? array_search(max($hours), $hours, true) : null;
@endphp
<x-layouts.admin :title="__('Web analytics')">
    <x-ui.page-header :title="__('Web analytics')" :description="__('Public site visits measured by the platform itself: no cookies, no third-party services and no stored IP addresses.')">
        <x-slot:actions>
            <a href="{{ route('admin.analytics.heatmap', $r->params()) }}" class="btn-secondary"><x-ui.icon name="eye" class="size-4" /> {{ __('Heatmap') }}</a>
            <a href="{{ route('admin.analytics.export', $r->params()) }}" class="btn-secondary"><x-ui.icon name="download" class="size-4" /> {{ __('Export to Excel') }}</a>
            <a href="{{ route('admin.analytics.settings') }}" class="btn-ghost"><x-ui.icon name="cog" class="size-4" /> {{ __('Tracking settings') }}</a>
        </x-slot:actions>
    </x-ui.page-header>

    @include('admin.analytics.partials.filters', ['route' => 'admin.analytics.overview'])

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-3 xl:grid-cols-6">
        @include('admin.analytics.partials.kpi', ['label' => __('Page views'), 'card' => $cards['visits'], 'value' => number_format($s['visits'])])
        @include('admin.analytics.partials.kpi', ['label' => __('Unique visitors'), 'card' => $cards['visitors'], 'value' => number_format($s['visitors']), 'hint' => __('Per day: no one is tracked across days.')])
        @include('admin.analytics.partials.kpi', ['label' => __('Pages per visitor'), 'card' => $cards['pages_per_visitor'], 'value' => $s['pages_per_visitor'] !== null ? number_format($s['pages_per_visitor'], 1) : '—'])
        @include('admin.analytics.partials.kpi', ['label' => __('Average time'), 'card' => $cards['seconds'], 'value' => Report::duration($s['seconds']), 'hint' => __('Minutes per page view.')])
        @include('admin.analytics.partials.kpi', ['label' => __('Bounce rate'), 'card' => $cards['bounce'], 'value' => $s['bounce'] !== null ? number_format($s['bounce'], 1).' %' : '—', 'lowerIsBetter' => true, 'hint' => __('Viewed a single page.')])
        @include('admin.analytics.partials.kpi', ['label' => __('Average read depth'), 'card' => $cards['scroll'], 'value' => $s['scroll'] !== null ? round($s['scroll']).' %' : '—', 'hint' => __('How far down the page they scroll.')])
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <section class="card card-body lg:col-span-2">
            <h2 class="font-semibold text-slate-900">{{ __('Page views per day') }}</h2>
            <p class="mb-4 text-sm text-slate-500">{{ $r->rangeText() }}</p>
            <x-ui.bar-chart :data="$chart" />
        </section>
        @include('admin.analytics.partials.list', ['title' => __('Devices (visitors)'), 'rows' => array_map(fn ($k, $n) => ['label' => $deviceNames[$k] ?? $k, 'visitors' => $n], array_keys($devices), $devices)])
    </div>

    <section class="card mt-6 overflow-hidden">
        <h2 class="border-b border-slate-100 px-5 py-4 font-semibold text-slate-900">{{ __('Most viewed pages') }}</h2>
        @if (empty($pages))
            <x-ui.empty icon="chart" :title="__('No visits in this period yet')" :description="__('They are recorded when someone opens a page of the public site with tracking turned on.')" />
        @else
            <div class="overflow-x-auto"><table class="table-base">
                <thead><tr><th>{{ __('Page') }}</th><th class="text-right">{{ __('Views') }}</th><th class="text-right">{{ __('Visitors') }}</th><th class="text-right">{{ __('Average time') }}</th><th class="text-right">{{ __('Read depth') }}</th></tr></thead>
                <tbody>@foreach (array_slice($pages, 0, 10) as $p)
                    <tr>
                        <td class="max-w-md"><p class="truncate font-medium text-slate-900">{{ $p['title'] }}</p><p class="truncate font-mono text-xs text-slate-400">{{ $p['path'] }}</p></td>
                        <td class="text-right font-semibold tabular-nums">{{ number_format($p['visits']) }}</td>
                        <td class="text-right tabular-nums">{{ number_format($p['visitors']) }}</td>
                        <td class="text-right tabular-nums text-slate-500">{{ Report::duration($p['seconds']) }}</td>
                        <td class="text-right tabular-nums text-slate-500">{{ $p['scroll'] !== null ? round($p['scroll']).' %' : '—' }}</td>
                    </tr>
                @endforeach</tbody>
            </table></div>
            @if (count($pages) > 10)<p class="border-t border-slate-100 px-5 py-2 text-xs text-slate-400">{{ __('Showing 10 of :total; the rest is in the Excel file.', ['total' => count($pages)]) }}</p>@endif
        @endif
    </section>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        @include('admin.analytics.partials.list', ['title' => __('Where they come from'), 'rows' => $sources, 'note' => __('Only the referring domain; "Direct" includes links with no referrer (apps, bookmarks, typed by hand).')])
        <section class="card overflow-hidden">
            <h2 class="border-b border-slate-100 px-5 py-4 font-semibold text-slate-900">{{ __('Campaigns (UTM)') }}</h2>
            @if (empty($campaigns))
                <p class="px-5 py-8 text-center text-sm text-slate-500">{!! __('No campaign visits yet. Add :code to the links you publish to see which campaign brings each visit.', ['code' => '<code class="rounded bg-slate-100 px-1 text-xs">?utm_source=facebook&amp;utm_medium=post&amp;utm_campaign=lanzamiento</code>']) !!}</p>
            @else
                <div class="overflow-x-auto"><table class="table-base">
                    <thead><tr><th>{{ __('Campaign') }}</th><th class="text-right">{{ __('Visitors') }}</th><th class="text-right">{{ __('Views') }}</th></tr></thead>
                    <tbody>@foreach (array_slice($campaigns, 0, 10) as $c)
                        <tr>
                            <td><p class="font-medium text-slate-900">{{ $c['campaign'] }}</p><p class="text-xs text-slate-400">{{ $c['source'] }} · {{ $c['medium'] }}</p></td>
                            <td class="text-right font-semibold tabular-nums">{{ number_format($c['visitors']) }}</td>
                            <td class="text-right tabular-nums">{{ number_format($c['visits']) }}</td>
                        </tr>
                    @endforeach</tbody>
                </table></div>
            @endif
        </section>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        @include('admin.analytics.partials.list', ['title' => __('Browsers'), 'rows' => $browsers])
        @include('admin.analytics.partials.list', ['title' => __('Operating systems'), 'rows' => $systems])
        @include('admin.analytics.partials.list', ['title' => __('Countries'), 'rows' => array_map(fn ($c) => ['label' => $c['name'], 'visitors' => $c['visitors']], $countries), 'note' => __('Reported by Cloudflare on the live site; the IP is not stored. Without Cloudflare it shows "Unknown".')])
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="card card-body">
            <h2 class="font-semibold text-slate-900">{{ __('Page views per hour') }}</h2>
            <p class="mb-4 text-sm text-slate-500">
                {{ __('Honduras time.') }}@if ($peak !== null) {!! __('Busiest hour: :hour (:visits).', ['hour' => '<strong class="text-slate-700">'.e(sprintf('%02d:00 – %02d:59', $peak, $peak)).'</strong>', 'visits' => e(number_format($hours[$peak]))]) !!}@endif
            </p>
            <x-ui.bar-chart :data="$hourChart" />
        </section>
        <section class="card overflow-hidden">
            <h2 class="border-b border-slate-100 px-5 py-4 font-semibold text-slate-900">{{ __('Contact clicks and outbound links') }}</h2>
            @if (empty($events))
                <p class="px-5 py-8 text-center text-sm text-slate-500">{{ __('No clicks recorded yet. They appear when someone taps WhatsApp, a phone number, an email address or a link to another site.') }}</p>
            @else
                <div class="overflow-x-auto"><table class="table-base">
                    <thead><tr><th>{{ __('Action') }}</th><th>{{ __('Destination') }}</th><th class="text-right">{{ __('Times') }}</th><th class="text-right">{{ __('Visitors') }}</th></tr></thead>
                    <tbody>@foreach (array_slice($events, 0, 10) as $e)
                        <tr>
                            <td><x-ui.badge :color="$e['name'] === 'outbound' ? 'slate' : 'green'">{{ __($e['action']) }}</x-ui.badge></td>
                            <td class="max-w-xs truncate text-xs">{{ $e['label'] }}</td>
                            <td class="text-right font-semibold tabular-nums">{{ number_format($e['total']) }}</td>
                            <td class="text-right tabular-nums">{{ number_format($e['visitors']) }}</td>
                        </tr>
                    @endforeach</tbody>
                </table></div>
            @endif
        </section>
    </div>
</x-layouts.admin>
