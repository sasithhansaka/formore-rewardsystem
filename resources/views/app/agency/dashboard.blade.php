<x-layouts.app :title="__('Franchise dashboard')">
    <x-ui.page-header :title="__('Franchise dashboard')" :description="__('The numbers of all your sub-accounts together, from :from to :to. They come from the purchases and customers recorded at each business.', ['from' => $metrics->from->format('d/m/Y'), 'to' => $metrics->to->format('d/m/Y')])">
        <x-slot:actions>
            <a href="{{ route('app.agency.subaccounts') }}" class="btn-secondary"><x-ui.icon name="building" class="size-4" /> {{ __('Sub-accounts') }}</a>
            <a href="{{ route('app.agency.cards') }}" class="btn-primary"><x-ui.icon name="card" class="size-4" /> {{ __('Assign cards') }}</a>
        </x-slot:actions>
    </x-ui.page-header>

    @include('app.agency._period', ['route' => 'app.agency.dashboard'])

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <x-ui.stat :label="__('Purchases')" :value="number_format($totals['purchases'])" :hint="__('Not reversed, in the period')" icon="ledger" tone="green" />
        <x-ui.stat :label="__('Total sales')" :value="collect($totals['revenue'])->map(fn ($v, $cur) => money($v, $cur))->join(' · ') ?: money(0)"
            :hint="count($totals['revenue']) > 1 ? __('By currency: your sub-accounts use different currencies') : __('Sum of those purchases')" icon="chart" tone="green" />
        <x-ui.stat :label="__('Registered customers')" :value="number_format($totals['customers'])" :hint="__('+:count new in the period', ['count' => number_format($totals['new_customers'])])" icon="users" />
        <x-ui.stat :label="__('Returning customers')" :value="number_format($totals['returning'])" :hint="__('2 or more purchases in the period')" icon="user-group" />
        <x-ui.stat :label="__('Referrals')" :value="number_format($totals['referrals'])" :hint="__('Invitations in the period')" icon="share" tone="amber" />
        <x-ui.stat :label="__('Sub-accounts')" :value="number_format($childrenCount).' / '.number_format($seats)" :hint="__('In use / included in your plan')" icon="building" tone="slate" />
    </div>

    <div class="card card-body mt-6">
        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <h2 class="font-semibold text-slate-900">{{ __('Purchases per day across all your sub-accounts') }}</h2>
            <p class="text-xs text-slate-500">{{ __('Time zone: :timezone', ['timezone' => tenant()->timezone]) }}</p>
        </div>
        <div class="mt-6"><x-ui.bar-chart :data="$daily" /></div>
    </div>

    @php
        $shortcuts = [
            ['app.agency.cards', 'card', __('Cards'), __('Design a program once and copy it to the businesses you choose.')],
            ['app.agency.subaccounts', 'building', __('Sub-accounts'), __('Create businesses, check your seats and step in to manage any of them.')],
            ['app.agency.leaderboard', 'ledger', __('Leaderboard'), __('Compare purchases, revenue and new customers for each business.')],
        ];
    @endphp
    <div class="mt-6 grid gap-4 md:grid-cols-3">
        @foreach ($shortcuts as [$route, $icon, $title, $text])
            <a href="{{ route($route) }}" class="card group flex flex-col gap-3 p-5 transition hover:shadow-md hover:ring-brand-200 focus-visible:outline-2 focus-visible:outline-brand-600">
                <span class="grid size-10 place-items-center rounded-xl bg-brand-50 text-brand-600 transition group-hover:bg-brand-600 group-hover:text-white"><x-ui.icon :name="$icon" class="size-5" /></span>
                <span class="font-semibold text-slate-900">{{ $title }}</span>
                <span class="text-sm text-slate-500">{{ $text }}</span>
            </a>
        @endforeach
    </div>

    @if ($childrenCount === 0)
        <div class="card mt-6"><x-ui.empty icon="building" :title="__('No sub-accounts yet')" :description="__('Create the first one to see its numbers here alongside the other businesses.')">
            <a href="{{ route('app.agency.subaccounts') }}" class="btn-primary">{{ __('Create sub-account') }}</a>
        </x-ui.empty></div>
    @endif

    <details class="card mt-6 p-5 text-sm">
        <summary class="cursor-pointer font-semibold text-slate-900">{{ __('How each number is calculated') }}</summary>
        <dl class="mt-4 grid gap-3 sm:grid-cols-2">
            @foreach (\App\Agency\AgencyMetrics::DEFINITIONS as $key => $def)
                <div><dt class="font-mono text-xs text-slate-400">{{ $key }}</dt><dd class="text-slate-600">{{ __($def) }}</dd></div>
            @endforeach
        </dl>
    </details>
</x-layouts.app>
