<x-layouts.app :title="__('Business dashboard')">
    <x-ui.page-header :title="__('Hi, :name', ['name' => explode(' ', auth()->user()->name)[0]])" :description="__('Overview from :from to :to. All figures come from recorded purchases and transactions.', ['from' => $metrics->from->format('d/m/Y'), 'to' => $metrics->to->format('d/m/Y')])">
        <x-slot:actions>
            @can('cards.operate')<a href="{{ route('staff.scan') }}" class="btn-secondary"><x-ui.icon name="qr" class="size-4" /> {{ __('Open scanner') }}</a>@endcan
            @can('programs.manage')<a data-offcanvas="wide" href="{{ route('app.programs.create') }}" class="btn-primary"><x-ui.icon name="plus" class="size-4" /> {{ __('New program') }}</a>@endcan
        </x-slot:actions>
    </x-ui.page-header>

    <x-business-app-banner />

    @if (! $hasPrograms)
        <div class="card mb-6 overflow-hidden">
            <div class="grid gap-6 p-6 md:grid-cols-[1fr_auto] md:items-center">
                <div>
                    <h2 class="text-lg font-semibold text-slate-900">{{ __('Get started in 3 steps') }}</h2>
                    <ol class="mt-3 space-y-2 text-sm text-slate-600">
                        <li><span class="font-semibold text-brand-600">1.</span> {{ __('Create your program (stamps, points, cashback…).') }}</li>
                        <li><span class="font-semibold text-brand-600">2.</span> {{ __('Customize the card design.') }}</li>
                        <li><span class="font-semibold text-brand-600">3.</span> {{ __('Print the QR or share the sign-up link.') }}</li>
                    </ol>
                </div>
                @can('programs.manage')<a data-offcanvas="wide" href="{{ route('app.programs.create') }}" class="btn-primary btn-lg">{{ __('Create my first program') }}</a>@endcan
            </div>
        </div>
    @endif

    @php
        $tz = tenant()->timezone;
        $today = now($tz)->toDateString();
        $keep = array_filter(request()->only(['branch_id', 'program_id']));
        $presets = [
            'Today' => [$today, $today],
            '7 days' => [now($tz)->subDays(6)->toDateString(), $today],
            '30 days' => [now($tz)->subDays(29)->toDateString(), $today],
            '90 days' => [now($tz)->subDays(89)->toDateString(), $today],
            'This month' => [now($tz)->startOfMonth()->toDateString(), $today],
        ];
        $matched = false; // el último día de un mes de 30 días, «30 días» y «Este mes» son el mismo rango: se marca solo uno
    @endphp
    <div class="mb-3 flex flex-wrap items-center gap-2" role="group" aria-label="{{ __('Period') }}">
        @foreach ($presets as $label => [$presetFrom, $presetTo])
            @php $active = ! $matched && $metrics->from->toDateString() === $presetFrom && $metrics->to->toDateString() === $presetTo; $matched = $matched || $active; @endphp
            <a href="{{ route('app.dashboard', $keep + ['from' => $presetFrom, 'to' => $presetTo]) }}" @if ($active) aria-current="true" @endif
               @class(['rounded-full px-3.5 py-1.5 text-sm font-medium ring-1 transition', 'bg-slate-900 text-white ring-slate-900' => $active,
                   'bg-white text-slate-600 ring-slate-200 hover:text-slate-900' => ! $active])>{{ __($label) }}</a>
        @endforeach
    </div>
    <form method="GET" class="card mb-6 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-6 lg:items-end">
        <x-ui.input name="from" type="date" :label="__('From')" :value="$metrics->from->toDateString()" />
        <x-ui.input name="to" type="date" :label="__('To')" :value="$metrics->to->toDateString()" />
        <x-ui.select name="branch_id" :label="__('Branch')" :options="$branchOptions" :value="$filters['branch_id'] ?? null" :placeholder="__('All branches')" />
        <x-ui.select name="program_id" :label="__('Program')" :options="$programOptions" :value="$filters['program_id'] ?? null" :placeholder="__('All programs')" />
        <x-ui.select name="campaign_id" :label="__('Campaign')" :options="$campaignOptions" :value="$filters['campaign_id'] ?? null" :placeholder="__('From this period')" />
        <button class="btn-secondary">{{ __('Apply filters') }}</button>
    </form>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-ui.stat :label="__('Registered customers')" :value="number_format($summary['customers_total'])" :hint="__('+:count new in the period', ['count' => number_format($summary['new_customers'])])" icon="users" :trend="$trend['new_customers']" />
        <x-ui.stat :label="__('Cards issued')" :value="number_format($summary['cards_issued'])" :hint="__(':count active in the period', ['count' => number_format($summary['active_cards'])])" icon="card" :trend="$trend['cards_issued']" />
        <x-ui.stat :label="__('Purchases recorded')" :value="number_format($summary['purchases'])" :hint="__(':amount in total', ['amount' => money($summary['revenue'])])" icon="ledger" tone="green" :trend="$trend['purchases']" />
        <x-ui.stat :label="__('Average ticket')" :value="money($summary['avg_ticket'])" :hint="__('Frequency: :frequency purchases per customer', ['frequency' => $summary['frequency']])" icon="chart" tone="green" :trend="$trend['avg_ticket']" />
        <x-ui.stat :label="__('Returning customers')" :value="number_format($summary['returning'])" :hint="__('of :count who bought', ['count' => number_format($summary['buyers'])])" icon="user-group" :trend="$trend['returning']" />
        <x-ui.stat :label="__('Rewards redeemed')" :value="number_format($summary['rewards_redeemed'])" :hint="__('Estimated cost: :cost', ['cost' => money($summary['reward_cost'])])" icon="gift" tone="amber" :trend="$trend['rewards_redeemed']" />
        <x-ui.stat :label="__('At-risk customers')" :value="number_format($summary['at_risk'])" :hint="__('At risk + lost (RFM)')" icon="alert" tone="red" />
        <x-ui.stat :label="__('Wallet passes')" :value="number_format(array_sum($summary['wallet_passes']))" :hint="'Apple '.($summary['wallet_passes']['apple'] ?? 0).' · Google '.($summary['wallet_passes']['google'] ?? 0)" icon="wallet" tone="slate" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <section class="card card-body lg:col-span-2" aria-labelledby="chart-sales">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 id="chart-sales" class="font-semibold text-slate-900">{{ __('Sales per day') }}</h2>
                    <p class="text-xs text-slate-500">{{ __('Amount of the purchases recorded on loyalty cards.') }}</p>
                </div>
                <p class="flex items-center gap-2 text-xl font-bold text-slate-900">{{ money($summary['revenue']) }}<x-ui.trend :value="$trend['revenue']" /></p>
            </div>
            <div class="mt-5"><x-ui.area-chart :data="$dailyRevenue" color="#6366f1" :format="fn ($v) => money($v)" /></div>
        </section>
        <section class="card card-body" aria-labelledby="chart-programs">
            <h2 id="chart-programs" class="font-semibold text-slate-900">{{ __('Activity by program') }}</h2>
            <p class="text-xs text-slate-500">{{ __('Units credited in the period.') }}</p>
            @php $palette = ['#6366f1', '#d946ef', '#10b981', '#f59e0b', '#0ea5e9', '#ef4444']; @endphp
            <div class="mt-5">
                @if (collect($units)->sum('issued') > 0)
                    <x-ui.donut :segments="collect($units)->values()->map(fn ($u, $i) => ['label' => $u['name'], 'value' => $u['issued'], 'color' => $palette[$i % 6]])->all()" :caption="__('credited')" />
                @else
                    <x-ui.empty icon="card" :title="__('No transactions in the period')" />
                @endif
            </div>
        </section>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <div class="card card-body">
            <h2 class="font-semibold text-slate-900">{{ __('Purchases per day') }}</h2>
            <div class="mt-6"><x-ui.bar-chart :data="$dailyPurchases" /></div>
        </div>
        <div class="card card-body">
            <h2 class="font-semibold text-slate-900">{{ __('New customers per day') }}</h2>
            <div class="mt-6"><x-ui.bar-chart :data="$dailyCustomers" color="bg-fuchsia-500" /></div>
        </div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <div class="card overflow-hidden">
            <div class="border-b border-slate-100 px-5 py-4"><h2 class="font-semibold text-slate-900">{{ __('Issuance and redemption by program') }}</h2></div>
            @if (empty($units))
                <x-ui.empty icon="card" :title="__('No transactions in the period')" />
            @else
                <div class="overflow-x-auto"><table class="table-base">
                    <thead><tr><th>{{ __('Program') }}</th><th class="text-right">{{ __('Credited') }}</th><th class="text-right">{{ __('Redeemed') }}</th><th class="text-right">{{ __('Redemption rate') }}</th></tr></thead>
                    <tbody>@foreach ($units as $u)
                        @php $engine = app(config('loyalty.types.'.$u['type'])); @endphp
                        <tr><td class="font-medium">{{ $u['name'] }}</td><td class="text-right">{{ $engine->formatUnits($u['issued']) }}</td><td class="text-right">{{ $engine->formatUnits($u['redeemed']) }}</td><td class="text-right">{{ $u['rate'] === null ? '—' : $u['rate'].' %' }}</td></tr>
                    @endforeach</tbody>
                </table></div>
            @endif
        </div>
        <div class="card overflow-hidden">
            <div class="border-b border-slate-100 px-5 py-4"><h2 class="font-semibold text-slate-900">{{ __('Performance by branch') }}</h2></div>
            @if (empty($branches))
                <x-ui.empty icon="building" :title="__('No purchases in the period')" />
            @else
                <div class="overflow-x-auto"><table class="table-base">
                    <thead><tr><th>{{ __('Branch') }}</th><th class="text-right">{{ __('Purchases') }}</th><th class="text-right">{{ __('Revenue') }}</th></tr></thead>
                    <tbody>@foreach ($branches as $b)<tr><td class="font-medium">{{ $b['name'] }}</td><td class="text-right">{{ number_format($b['purchases']) }}</td><td class="text-right">{{ money($b['revenue']) }}</td></tr>@endforeach</tbody>
                </table></div>
            @endif
        </div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <section class="card card-body">
            <h2 class="font-semibold text-slate-900">{{ __('Team activity') }}</h2>
            <p class="text-xs text-slate-500">{{ __('Operations recorded by each person in the period.') }}</p>
            @if (empty($staff))
                <x-ui.empty icon="user-group" :title="__('No operations in the period')" />
            @else
                @php $staffMax = max(1, ...array_column($staff, 'operations')); @endphp
                <ul class="mt-4 space-y-3">
                    @foreach ($staff as $person)
                        <li>
                            <p class="flex justify-between text-sm"><span class="font-medium text-slate-700">{{ $person['name'] }}</span><span class="font-semibold text-slate-900">{{ number_format($person['operations']) }}</span></p>
                            <div class="mt-1 h-2 rounded-full bg-slate-100"><div class="h-2 rounded-full bg-gradient-to-r from-brand-500 to-fuchsia-500" style="width: {{ round($person['operations'] / $staffMax * 100) }}%"></div></div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
        <section class="card overflow-hidden">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="font-semibold text-slate-900">{{ __('Recent activity') }}</h2>
                @can('reports.view')<a href="{{ route('app.transactions.index') }}" class="text-xs font-medium text-brand-700 hover:underline">{{ __('View all') }}</a>@endcan
            </div>
            <ul class="divide-y divide-slate-100">
                @forelse ($activity as $tx)
                    <li class="flex items-center gap-3 px-5 py-2.5 text-sm">
                        <span class="grid size-8 shrink-0 place-items-center rounded-lg {{ $tx->amount >= 0 ? 'bg-emerald-50 text-emerald-600' : 'bg-amber-50 text-amber-600' }}"><x-ui.icon :name="$tx->amount >= 0 ? 'plus' : 'gift'" class="size-4" /></span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate font-medium text-slate-900">{{ $tx->card->customer?->name ?? __('Customer') }} · {{ $tx->description ?? $tx->typeLabel() }}</span>
                            <span class="block truncate text-xs text-slate-500">{{ $tx->card->program->name }} · {{ $tx->user?->name ?? __('System') }} · {{ $tx->created_at->diffForHumans() }}</span>
                        </span>
                        @if ($tx->card->engine()->unit() !== 'none')<span class="shrink-0 text-xs font-semibold text-slate-700">{{ ($tx->amount > 0 ? '+' : '').$tx->card->engine()->formatUnits((int) $tx->amount) }}</span>@endif
                    </li>
                @empty
                    <li class="px-5 py-6 text-center text-sm text-slate-400">{{ __('No activity yet.') }}</li>
                @endforelse
            </ul>
        </section>
        <section class="card card-body">
            <h2 class="font-semibold text-slate-900">{{ __('Quick actions') }}</h2>
            <div class="mt-3 rounded-xl bg-gradient-to-br from-brand-50 to-fuchsia-50 p-4 ring-1 ring-brand-100">
                <p class="text-xs font-medium text-brand-700">{{ __('Rewards ready to redeem') }}</p>
                <p class="mt-1 text-2xl font-bold text-slate-900">{{ number_format($rewardsReady) }}</p>
                <p class="text-xs text-slate-600">{{ __('Customers who already have enough for a reward: invite them back.') }}</p>
            </div>
            <div class="mt-4 space-y-2">
                @foreach ([
                    ['Open scanner', 'staff.scan', 'qr', 'cards.operate'], ['New program', 'app.programs.create', 'plus', 'programs.manage'],
                    ['New campaign', 'app.campaigns.create', 'megaphone', 'campaigns.manage'], ['New coupon', 'app.coupons.create', 'ticket', 'coupons.manage'],
                    ['Invite a team member', 'app.staff.create', 'user-group', 'staff.manage'],
                    ...array_merge(...array_values(app(\App\Modules\ModuleManager::class)->menu('merchant'))),
                ] as [$label, $route, $icon, $ability])
                    @continue(! Route::has($route) || ! auth()->user()->can($ability))
                    <a href="{{ route($route) }}" class="flex items-center gap-3 rounded-xl border border-slate-200 px-3 py-2 text-sm font-medium text-slate-800 transition hover:border-brand-300 hover:bg-brand-50/40">
                        <span class="grid size-8 place-items-center rounded-lg bg-slate-100 text-slate-600"><x-ui.icon :name="$icon" class="size-4" /></span>{{ __($label) }}
                    </a>
                @endforeach
            </div>
        </section>
    </div>

    <div class="card mt-6 overflow-hidden">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="font-semibold text-slate-900">{{ __('Campaign performance') }}</h2>
            <p class="text-xs text-slate-500">{{ __('Incremental impact is only calculated with a control group of at least :min customers.', ['min' => \App\Marketing\CampaignService::MIN_CONTROL_SIZE]) }}</p>
        </div>
        @if ($campaignStats->isEmpty())
            <x-ui.empty icon="megaphone" :title="__('No campaigns sent in the period')" />
        @else
            <div class="overflow-x-auto"><table class="table-base">
                <thead><tr><th>{{ __('Campaign') }}</th><th class="text-right">{{ __('Messages sent') }}</th><th class="text-right">{{ __('Conversion') }}</th><th class="text-right">{{ __('Control') }}</th><th class="text-right">{{ __('Difference') }}</th><th class="text-right">{{ __('Est. incremental revenue') }}</th></tr></thead>
                <tbody>@foreach ($campaignStats as $s)
                    <tr>
                        <td><a href="{{ route('app.campaigns.show', $s['campaign']) }}" class="font-medium text-brand-700 hover:underline">{{ $s['campaign']->name }}</a></td>
                        <td class="text-right">{{ number_format($s['counts']['sent']) }}</td>
                        <td class="text-right">{{ $s['treatment']['rate'] === null ? '—' : round($s['treatment']['rate'] * 100, 1).' %' }}</td>
                        <td class="text-right">{{ $s['control']['rate'] === null ? __('No control') : round($s['control']['rate'] * 100, 1).' %' }}</td>
                        <td class="text-right">{{ $s['lift_points'] === null ? __('Not enough data') : ($s['lift_points'] > 0 ? '+' : '').$s['lift_points'].' pp' }}</td>
                        <td class="text-right">{{ $s['incremental_revenue'] === null ? '—' : money($s['incremental_revenue']) }}</td>
                    </tr>
                @endforeach</tbody>
            </table></div>
        @endif
    </div>

    <details class="card mt-6 p-5 text-sm">
        <summary class="cursor-pointer font-semibold text-slate-900">{{ __('Metric definitions') }}</summary>
        <dl class="mt-4 grid gap-3 sm:grid-cols-2">
            @foreach (\App\Analytics\DashboardMetrics::DEFINITIONS as $key => $def)
                <div><dt class="font-mono text-xs text-slate-400">{{ $key }}</dt><dd class="text-slate-600">{{ __($def) }}</dd></div>
            @endforeach
        </dl>
    </details>
</x-layouts.app>
