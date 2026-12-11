@php
    $frequencies = ['always' => __('Always'), 'hourly' => __('Hourly'), 'daily' => __('Daily'), 'weekly' => __('Weekly'), 'monthly' => __('Monthly'), 'yearly' => __('Yearly'), 'never' => __('Never')];
    $sitemapUrl = url('sitemap.xml');
@endphp
<x-layouts.admin :title="__('Sitemap & llms.txt')">
    <x-ui.page-header :title="__('Sitemap & llms.txt')" :description="__('The sitemap lists the indexable public pages for search engines; llms.txt and llms-full.txt summarize the product for AI search engines and assistants. All three are regenerated together every day at 05:00 (:timezone), when branding, plans or settings are saved, and here when you publish changes.', ['timezone' => config('app.schedule_timezone', config('app.timezone'))])">
        <x-slot:actions>
            <a href="{{ $sitemapUrl }}" target="_blank" rel="noopener" class="btn-secondary">{{ __('Open sitemap') }}</a>
            <form method="POST" action="{{ route('admin.sitemap.regenerate') }}">@csrf<button class="btn-primary">{{ __('Regenerate sitemap & llms.txt') }}</button></form>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-ui.stat :label="__('Status')" :value="! $exists ? __('Not generated') : ($valid ? __('Published') : __('Invalid file'))" icon="search" :tone="! $exists ? 'amber' : ($valid ? 'green' : 'red')" :hint="$exists ? null : __('It is generated the first time it is opened, or with the button.')" />
        <x-ui.stat :label="__('Generated')" :value="$generatedAt ? \Illuminate\Support\Carbon::parse($generatedAt)->timezone('America/Tegucigalpa')->format('d/m/Y H:i') : '—'" icon="clock" tone="slate" />
        <x-ui.stat label="URLs" :value="number_format(count($urls))" icon="ledger" tone="slate" />
        <x-ui.stat :label="__('Size')" :value="$bytes !== null ? number_format($bytes / 1024, 1).' KB' : '—'" icon="server" tone="slate" :hint="__('Limit: 50,000 URLs or 50 MB')" />
    </div>

    <div class="card mt-6 overflow-hidden">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="font-semibold text-slate-900">{{ $exists && $valid ? __('Published URLs') : __('URLs to be included') }}</h2>
        </div>
        <div class="overflow-x-auto"><table class="table-base">
            <thead><tr><th>URL</th><th>{{ __('Last modified') }}</th><th>{{ __('Frequency') }}</th><th class="text-right">{{ __('Priority') }}</th></tr></thead>
            <tbody>@foreach ($urls as $url)
                <tr>
                    <td class="font-mono text-xs"><a href="{{ $url['loc'] }}" target="_blank" rel="noopener" class="break-all text-brand-700 hover:underline">{{ $url['loc'] }}</a></td>
                    <td class="text-xs text-slate-500">{{ $url['lastmod'] ? \Illuminate\Support\Carbon::parse($url['lastmod'])->timezone('America/Tegucigalpa')->format('d/m/Y H:i') : '—' }}</td>
                    <td class="text-xs">{{ $frequencies[$url['changefreq']] ?? $url['changefreq'] }}</td>
                    <td class="text-right">{{ $url['priority'] }}</td>
                </tr>
            @endforeach</tbody>
        </table></div>
    </div>

    <div class="card mt-6 overflow-hidden">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="font-semibold text-slate-900">{{ __('Files for AI search engines') }}</h2>
            <p class="mt-1 text-sm text-slate-500">{!! __('ChatGPT, Claude, Perplexity and others read <code>llms.txt</code> (summary with links) and <code>llms-full.txt</code> (full description). Their content comes from the name, the description, the plans and the guides.') !!}@if ($llmsGeneratedAt) {{ __('Last generated: :date.', ['date' => \Illuminate\Support\Carbon::parse($llmsGeneratedAt)->timezone('America/Tegucigalpa')->format('d/m/Y H:i')]) }}@endif</p>
        </div>
        <div class="overflow-x-auto"><table class="table-base">
            <thead><tr><th>{{ __('File') }}</th><th>{{ __('Status') }}</th><th>{{ __('Modified') }}</th><th class="text-right">{{ __('Size') }}</th></tr></thead>
            <tbody>@foreach ($llms as $file => $info)
                <tr>
                    <td class="font-mono text-xs"><a href="{{ url($file) }}" target="_blank" rel="noopener" class="text-brand-700 hover:underline">{{ url($file) }}</a></td>
                    <td><x-ui.badge :color="$info['exists'] ? 'green' : 'amber'">{{ $info['exists'] ? __('Published') : __('Not generated') }}</x-ui.badge></td>
                    <td class="text-xs text-slate-500">{{ $info['modified'] ? \Illuminate\Support\Carbon::createFromTimestamp($info['modified'])->timezone('America/Tegucigalpa')->format('d/m/Y H:i') : '—' }}</td>
                    <td class="text-right text-xs">{{ $info['bytes'] !== null ? number_format($info['bytes'] / 1024, 1).' KB' : '—' }}</td>
                </tr>
            @endforeach</tbody>
        </table></div>
    </div>

    <div class="card card-body mt-6 max-w-3xl">
        <h2 class="font-semibold text-slate-900">{{ __('Submit it to search engines') }}</h2>
        <p class="mt-2 text-sm text-slate-600">{!! __('Add this address once in <strong>Google Search Console</strong> (Indexing › Sitemaps) and in <strong>Bing Webmaster Tools</strong> (Sitemaps):') !!}</p>
        <p class="mt-3 rounded-lg bg-slate-50 px-3 py-2 font-mono text-sm break-all">{{ $sitemapUrl }}</p>
        <p class="mt-3 text-xs text-slate-500">{{ __('There is no automatic notification: Google retired the sitemap “ping”. Search engines re-read the file on their own and robots.txt announces it. The dashboard, superadmin, cashier, login, sign-up, cards and API are left out.') }}</p>
    </div>
</x-layouts.admin>
