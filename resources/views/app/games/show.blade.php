<x-layouts.app :title="$game->name">
    @php
        $tz = tenant()->timezone; $r = $report; $status = $game->status();
        $dates = $game->starts_at || $game->ends_at
            ? __(':from to :to', ['from' => $game->starts_at?->timezone($tz)->format('d/m/Y') ?? __('now'), 'to' => $game->ends_at?->timezone($tz)->format('d/m/Y') ?? __('no end date')])
            : __('No dates');
    @endphp
    <x-ui.page-header :title="$game->name" :description="__(\App\Models\PrizeGame::STATUSES[$status]).' · '.__(\App\Models\PrizeGame::STYLES[$game->style]).' · '.$dates" :back="route('app.games.index')">
        <x-slot:actions>
            @if (tenant()->hasFeature('export') && $r['given'])
                <a href="{{ route('app.games.export', $game) }}" class="btn-secondary" data-no-ajax><x-ui.icon name="download" class="size-4" /> {{ __('Export CSV') }}</a>
            @endif
            @can('campaigns.manage')
                <a href="{{ route('app.games.edit', $game) }}" class="btn-secondary">{{ __('Edit') }}</a>
                @unless ($r['given'])
                    <form method="POST" action="{{ route('app.games.destroy', $game) }}" data-confirm="{{ __('Delete the game :name?', ['name' => $game->name]) }}">@csrf @method('DELETE')<button class="btn-ghost text-red-600">{{ __('Delete') }}</button></form>
                @endunless
            @endcan
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat :label="__('Chances given')" :value="number_format($r['given'])" icon="gift" :hint="trans_choice('{1} A chance every visit|[2,*] A chance every :count visits', $game->every_visits)" />
        <x-ui.stat :label="__('Played')" :value="number_format($r['played'])" icon="bolt" :hint="__(':rate% of the chances', ['rate' => $r['play_rate']])" />
        <x-ui.stat :label="__('Prizes won')" :value="number_format($r['won'])" icon="star" tone="green" :hint="__(':rate% of the plays', ['rate' => $r['win_rate']])" />
        <x-ui.stat :label="__('Prizes used')" :value="number_format($r['used'])" icon="check" tone="green" :hint="__(':rate% of the prizes won', ['rate' => $r['use_rate']])" />
    </div>

    <div class="grid gap-6 lg:grid-cols-5">
        <div class="card card-body lg:col-span-3">
            <h2 class="font-semibold text-slate-900">{{ __('Plays in the last 30 days') }}</h2>
            <div class="mt-5"><x-ui.bar-chart :data="$r['plays_by_day']" /></div>
        </div>
        <div class="card overflow-hidden lg:col-span-2">
            <h2 class="border-b border-slate-100 px-5 py-4 font-semibold text-slate-900">{{ __('Prizes') }}</h2>
            <div class="overflow-x-auto"><table class="table-base">
                <thead><tr><th>{{ __('Prize') }}</th><th class="text-right">{{ __('Chance') }}</th><th class="text-right">{{ __('Won') }}</th><th class="text-right">{{ __('Used') }}</th><th class="text-right">{{ __('Left') }}</th></tr></thead>
                <tbody>@foreach ($r['prizes'] as $row)
                    <tr>
                        <td><span class="font-medium text-slate-800">{{ $row['prize']->label }}</span><span class="block text-xs text-slate-500">{{ __(\App\Models\PrizeGamePrize::TYPES[$row['prize']->type]) }}</span></td>
                        <td class="text-right tabular-nums">{!! $row['prize']->chance ? e($row['prize']->chance).' %' : '<span class="text-slate-400">'.e(__('Off')).'</span>' !!}</td>
                        <td class="text-right tabular-nums">{{ number_format($row['won']) }}</td>
                        <td class="text-right tabular-nums">{{ number_format($row['used']) }}</td>
                        <td class="text-right tabular-nums">{{ $row['left'] === null ? '∞' : number_format($row['left']) }}</td>
                    </tr>
                @endforeach</tbody>
            </table></div>
        </div>
    </div>

    <div class="card mt-6 overflow-hidden">
        <h2 class="border-b border-slate-100 px-5 py-4 font-semibold text-slate-900">{{ __('Latest plays') }}</h2>
        @if ($plays->isEmpty())
            <p class="px-5 py-6 text-sm text-slate-500">{{ __('No chances given yet. Customers get one after their visits while the game is running.') }}</p>
        @else
            <div class="overflow-x-auto"><table class="table-base">
                <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Customer') }}</th><th>{{ __('Prize') }}</th><th>{{ __('Code') }}</th><th>{{ __('Status') }}</th></tr></thead>
                <tbody>@foreach ($plays as $play)
                    @php [$label, $color] = \App\Marketing\PrizeGames::status($play, in_array($play->coupon_id, $used, true)); @endphp
                    <tr>
                        <td class="text-slate-500">{{ ($play->played_at ?? $play->created_at)->timezone($tz)->format('d/m/Y H:i') }}</td>
                        <td>@if ($play->customer)<a href="{{ route('app.customers.show', $play->customer) }}" class="hover:underline">{{ $play->customer->name }}</a>@else — @endif</td>
                        <td>{{ $play->prize_label ?? '—' }}</td>
                        <td class="font-mono text-xs">{{ $play->coupon?->code ?? '' }}</td>
                        <td><x-ui.badge :color="$color">{{ __($label) }}</x-ui.badge></td>
                    </tr>
                @endforeach</tbody>
            </table></div>
            @if ($plays->hasPages())<div class="border-t border-slate-100 px-4 py-3">{{ $plays->links() }}</div>@endif
        @endif
    </div>
</x-layouts.app>
