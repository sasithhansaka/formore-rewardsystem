<x-layouts.admin :title="__('Platform overview')">
    <x-ui.page-header :title="__('Platform overview')" :description="__('Aggregate metrics for all businesses.')">
        <x-slot:actions>
            <a href="{{ route('admin.tenants.index') }}" class="btn-secondary"><x-ui.icon name="building" class="size-4" /> {{ __('Businesses') }}</a>
            <a href="{{ route('admin.settings.edit') }}" class="btn-primary"><x-ui.icon name="cog" class="size-4" /> {{ __('Settings') }}</a>
        </x-slot:actions>
    </x-ui.page-header>
    <x-business-app-banner />
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-ui.stat :label="__('Businesses')" :value="number_format($tenants)" :hint="collect(\App\Models\Subscription::STATUSES)->map(fn ($l, $k) => __($l).': '.($subscriptions[$k] ?? 0))->join(' · ')" icon="building" />
        <x-ui.stat :label="__('End customers')" :value="number_format($customers)" icon="users" />
        <x-ui.stat :label="__('Cards')" :value="number_format($cards)" :hint="__('Apple :apple · Google :google passes', ['apple' => $passes['apple'] ?? 0, 'google' => $passes['google'] ?? 0])" icon="card" />
        <x-ui.stat :label="__('Transactions (30 days)')" :value="number_format($transactions30)" icon="ledger" tone="green" />
        <x-ui.stat :label="__('Collected (30 days)')" :value="$revenue30->map(fn ($t, $c) => money($t, $c))->join(' · ') ?: '—'" icon="credit" tone="green" />
        <x-ui.stat :label="__('Failed Wallet syncs')" :value="number_format($walletFailed)" icon="wallet" :tone="$walletFailed ? 'red' : 'slate'" />
        <x-ui.stat :label="__('Failed jobs')" :value="number_format($failedJobs)" icon="server" :tone="$failedJobs ? 'red' : 'slate'" />
        <x-ui.stat :label="__('Queued jobs')" :value="number_format($pendingJobs)" icon="clock" tone="slate" />
    </div>

    {{-- Gráficas: actividad diaria y mezcla de suscripciones --}}
    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <section class="card card-body lg:col-span-2" aria-labelledby="chart-activity">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 id="chart-activity" class="font-semibold text-slate-900">{{ __('Loyalty activity') }}</h2>
                    <p class="text-xs text-slate-500">{{ __('Transactions per day across all businesses (last 30 days).') }}</p>
                </div>
                <x-ui.badge color="brand">{{ __('30 days') }}</x-ui.badge>
            </div>
            <div class="mt-5"><x-ui.area-chart :data="$dailyTransactions" color="#6366f1" /></div>
        </section>
        <section class="card card-body" aria-labelledby="chart-subscriptions">
            <h2 id="chart-subscriptions" class="font-semibold text-slate-900">{{ __('Subscriptions') }}</h2>
            <p class="text-xs text-slate-500">{{ __('Businesses by subscription status.') }}</p>
            @php $statusColors = ['trial' => '#6366f1', 'active' => '#10b981', 'suspended' => '#f59e0b', 'canceled' => '#94a3b8']; @endphp
            <div class="mt-5"><x-ui.donut :segments="collect($subscriptionMix)->map(fn ($s) => ['label' => $s['label'], 'value' => $s['count'], 'color' => $statusColors[$s['key']] ?? '#94a3b8'])->all()" :caption="__('businesses')" /></div>
        </section>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <section class="card card-body">
            <h2 class="font-semibold text-slate-900">{{ __('New businesses') }}</h2>
            <p class="text-xs text-slate-500">{{ __('Sign-ups per month (last 12 months).') }}</p>
            <div class="mt-5"><x-ui.bar-chart :data="$monthlyTenants" color="bg-emerald-500" /></div>
        </section>
        <section class="card card-body">
            <h2 class="font-semibold text-slate-900">{{ __('Collected per month') }}</h2>
            <p class="text-xs text-slate-500">{{ $monthlyRevenue['currency'] ? __('Paid subscriptions in :currency (last 12 months).', ['currency' => $monthlyRevenue['currency']]) : __('No payments recorded yet.') }}</p>
            <div class="mt-5"><x-ui.bar-chart :data="$monthlyRevenue['months']" color="bg-brand-500" :format="fn ($v) => money($v, $monthlyRevenue['currency'])" /></div>
        </section>
        <section class="card card-body">
            <h2 class="font-semibold text-slate-900">{{ __('New end customers') }}</h2>
            <p class="text-xs text-slate-500">{{ __('Customers who joined any program (last 30 days).') }}</p>
            <div class="mt-5"><x-ui.bar-chart :data="$dailyCustomers" color="bg-fuchsia-500" /></div>
        </section>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <section class="card overflow-hidden lg:col-span-2">
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="font-semibold text-slate-900">{{ __('Most active businesses') }}</h2>
                <p class="text-xs text-slate-500">{{ __('By transactions in the last 30 days.') }}</p>
            </div>
            @if (empty($topTenants))
                <x-ui.empty icon="building" :title="__('No activity in the last 30 days')" />
            @else
                @php $topMax = max(1, ...array_column($topTenants, 'transactions')); @endphp
                <div class="overflow-x-auto"><table class="table-base">
                    <thead><tr><th>{{ __('Business') }}</th><th>{{ __('Plan') }}</th><th class="w-1/3">{{ __('Transactions') }}</th><th class="text-right">{{ __('New customers') }}</th></tr></thead>
                    <tbody>@foreach ($topTenants as $t)
                        <tr>
                            <td><a href="{{ route('admin.tenants.show', $t['id']) }}" class="font-medium text-slate-900 hover:text-brand-700">{{ $t['name'] }}</a></td>
                            <td class="text-xs text-slate-500">{{ $t['plan'] ?? '—' }}</td>
                            <td><div class="flex items-center gap-2"><div class="h-2 flex-1 rounded-full bg-slate-100"><div class="h-2 rounded-full bg-brand-500" style="width: {{ round($t['transactions'] / $topMax * 100) }}%"></div></div><span class="w-10 text-right text-sm font-semibold">{{ number_format($t['transactions']) }}</span></div></td>
                            <td class="text-right">{{ number_format($t['new_customers']) }}</td>
                        </tr>
                    @endforeach</tbody>
                </table></div>
            @endif
        </section>
        <section class="card card-body">
            <h2 class="font-semibold text-slate-900">{{ __('Quick actions') }}</h2>
            <p class="text-xs text-slate-500">{{ __('Shortcuts for common platform tasks.') }}</p>
            <div class="mt-4 space-y-2">
                @foreach ([
                    ['Review businesses', 'Plans, usage and support mode', 'admin.tenants.index', 'building'],
                    ['Edit plans and prices', 'Limits, features and trial days', 'admin.plans.index', 'credit'],
                    ['Apple / Google Wallet', 'Certificates and pass syncs', 'admin.wallet', 'wallet'],
                    ['Install an update', 'Upload update_X.Y.Z.zip', 'admin.updates', 'download'],
                    ['Branding & SEO', 'Logo, colors and search engines', 'admin.branding.edit', 'share'],
                    ...array_map(fn ($i) => [$i[0], 'Module', $i[1], $i[2]], array_merge(...array_values(app(\App\Modules\ModuleManager::class)->menu('admin')))),
                ] as [$label, $hint, $route, $icon])
                    @continue(! Route::has($route))
                    <a href="{{ route($route) }}" class="flex items-center gap-3 rounded-xl border border-slate-200 px-3 py-2.5 transition hover:border-brand-300 hover:bg-brand-50/40">
                        <span class="grid size-9 place-items-center rounded-lg bg-slate-100 text-slate-600"><x-ui.icon :name="$icon" class="size-4" /></span>
                        <span class="min-w-0"><span class="block text-sm font-medium text-slate-900">{{ __($label) }}</span><span class="block truncate text-xs text-slate-500">{{ __($hint) }}</span></span>
                    </a>
                @endforeach
            </div>
        </section>
    </div>

    @php $pending = collect($goLive)->where('ok', false); @endphp
    <section class="card card-body mt-6" aria-labelledby="go-live">
        <h2 id="go-live" class="flex flex-wrap items-center gap-2 font-semibold text-slate-900">{{ __('Ready for real users') }}
            <x-ui.badge :color="$pending->isEmpty() ? 'green' : 'amber'">{{ $pending->isEmpty() ? __('All set') : __(':count pending', ['count' => $pending->count()]) }}</x-ui.badge></h2>
        <ul class="mt-3 grid gap-x-6 gap-y-2 text-sm md:grid-cols-2">
            @foreach ($goLive as $check)
                <li class="flex gap-2">
                    <span @class(['mt-0.5 grid size-5 shrink-0 place-items-center rounded-full text-xs font-bold', 'bg-green-100 text-green-700' => $check['ok'], 'bg-amber-100 text-amber-800' => ! $check['ok']]) aria-hidden="true">{{ $check['ok'] ? '✓' : '!' }}</span>
                    <span><span class="font-medium text-slate-900">{{ __($check['label']) }}</span><span class="sr-only">: {{ $check['ok'] ? __('ready') : __('pending') }}</span>
                        @unless ($check['ok'])<span class="block text-xs text-slate-600">{{ __($check['fix']) }}</span>@endunless</span>
                </li>
            @endforeach
        </ul>
    </section>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="card card-body">
            <h2 class="font-semibold text-slate-900">{{ __('Wallet integration status') }}</h2>
            @foreach (['Apple Wallet' => $appleMissing, 'Google Wallet' => $googleMissing] as $name => $missing)
                <div class="mt-4">
                    <p class="flex items-center gap-2 text-sm font-medium">{{ $name }} <x-ui.badge :color="$missing ? 'amber' : 'green'">{{ $missing ? __('Setup pending') : __('Ready') }}</x-ui.badge></p>
                    @if ($missing)<ul class="mt-1 list-disc pl-5 text-xs text-slate-600">@foreach ($missing as $m)<li>{{ __($m) }}</li>@endforeach</ul>@endif
                </div>
            @endforeach
            <a href="{{ route('admin.wallet') }}" class="btn-secondary mt-4">{{ __('View syncs') }}</a>
        </div>
        <div class="card overflow-hidden">
            <h2 class="border-b border-slate-100 px-5 py-4 font-semibold text-slate-900">{{ __('Recent businesses') }}</h2>
            <ul class="divide-y divide-slate-100">
                @foreach ($newTenants as $t)
                    <li class="flex items-center justify-between px-5 py-3 text-sm">
                        <a href="{{ route('admin.tenants.show', $t) }}" class="font-medium text-slate-900 hover:text-brand-700">{{ $t->name }}</a>
                        <span class="text-xs text-slate-500">{{ $t->subscription?->plan?->name }} · {{ __($t->subscription?->statusLabel()) }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
        <div class="card overflow-hidden">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="font-semibold text-slate-900">{{ __('Recent activity') }}</h2>
                <a href="{{ route('admin.audit') }}" class="text-xs font-medium text-brand-700 hover:underline">{{ __('View all') }}</a>
            </div>
            <ul class="divide-y divide-slate-100">
                @forelse ($activity as $log)
                    <li class="px-5 py-2.5 text-sm">
                        <p class="flex items-center justify-between gap-2"><code class="truncate text-xs text-slate-700">{{ $log->action }}</code><span class="shrink-0 text-[11px] text-slate-400">{{ $log->created_at->diffForHumans() }}</span></p>
                        <p class="text-xs text-slate-500">{{ $log->user?->name ?? __('System') }}</p>
                    </li>
                @empty
                    <li class="px-5 py-6 text-center text-sm text-slate-400">{{ __('No activity yet.') }}</li>
                @endforelse
            </ul>
        </div>
    </div>
</x-layouts.admin>
