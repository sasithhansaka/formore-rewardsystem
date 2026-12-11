<x-layouts.app :title="__('Leaderboard')">
    @php
        $sorts = ['purchases' => __('Purchases'), 'revenue' => __('Revenue'), 'new_customers' => __('New customers')];
        $range = ['from' => $metrics->from->toDateString(), 'to' => $metrics->to->toDateString()];
        // La barra del importe se mide contra la subcuenta mayor de la misma moneda.
        $group = fn (array $row) => $sort === 'revenue' ? $row['tenant']->currency : '';
        $max = $rows->groupBy($group)->map(fn ($g) => max(1, (int) $g->max($sort)));
        $mixed = $sort === 'revenue' && $max->count() > 1;
        $ranks = []; // posición dentro de cada moneda (por importe) o global
    @endphp
    <x-ui.page-header :title="__('Leaderboard')" :description="__('Your sub-accounts ranked by results from :from to :to.', ['from' => $metrics->from->format('d/m/Y'), 'to' => $metrics->to->format('d/m/Y')])" :back="route('app.agency.dashboard')" />

    @include('app.agency._period', ['route' => 'app.agency.leaderboard', 'keep' => ['orden' => $sort]])

    <div class="card overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
            <h2 class="font-semibold text-slate-900">{{ __('Sort by') }}</h2>
            <nav class="flex flex-wrap gap-1 rounded-xl bg-slate-100 p-1" aria-label="{{ __('Sort the leaderboard') }}">
                @foreach ($sorts as $key => $label)
                    <a href="{{ route('app.agency.leaderboard', $range + ['orden' => $key]) }}" @if ($sort === $key) aria-current="true" @endif
                       @class(['rounded-lg px-3 py-1.5 text-sm font-medium transition focus-visible:outline-2 focus-visible:outline-brand-600',
                           'bg-white text-slate-900 shadow-sm' => $sort === $key, 'text-slate-600 hover:text-slate-900' => $sort !== $key])>{{ $label }}</a>
                @endforeach
            </nav>
            @if ($mixed)<p class="w-full text-xs text-slate-500">{{ __('Your sub-accounts use different currencies: revenue is ranked within each currency.') }}</p>@endif
        </div>
        @if ($rows->isEmpty())
            <x-ui.empty icon="ledger" :title="__('No sub-accounts to compare')" :description="__('Once you create sub-accounts, you’ll see here which one sells the most.')">
                <a href="{{ route('app.agency.subaccounts') }}" class="btn-primary">{{ __('Create sub-account') }}</a>
            </x-ui.empty>
        @else
            <div class="overflow-x-auto"><table class="table-base">
                <thead><tr>
                    <th class="w-12">#</th><th>{{ __('Business') }}</th>
                    <th class="text-right">{{ __('Purchases') }}</th><th class="text-right">{{ __('Revenue') }}</th><th class="text-right">{{ __('New customers') }}</th>
                    <th class="text-right">{{ __('Returning') }}</th><th class="text-right">{{ __('Referrals') }}</th>
                </tr></thead>
                <tbody>@foreach ($rows as $row)
                    @php $g = $group($row); $rank = $ranks[$g] = ($ranks[$g] ?? 0) + 1; @endphp
                    <tr>
                        <td class="whitespace-nowrap"><span @class(['inline-grid size-7 place-items-center rounded-full align-middle text-xs font-semibold',
                            'bg-amber-100 text-amber-800' => $rank === 1, 'bg-slate-200 text-slate-700' => $rank === 2, 'bg-orange-100 text-orange-800' => $rank === 3,
                            'text-slate-500' => $rank > 3])>{{ $rank }}</span>@if ($mixed) <span class="text-xs text-slate-500">{{ $g }}</span>@endif</td>
                        <td class="min-w-48">
                            <p class="font-medium text-slate-900">{{ $row['tenant']->name }}</p>
                            <div class="mt-1.5 h-1.5 w-full max-w-56 rounded-full bg-slate-100" aria-hidden="true"><div class="h-1.5 rounded-full bg-brand-500" style="width: {{ round($row[$sort] / $max[$group($row)] * 100, 1) }}%"></div></div>
                        </td>
                        <td @class(['text-right', 'font-semibold text-slate-900' => $sort === 'purchases'])>{{ number_format($row['purchases']) }}</td>
                        <td @class(['text-right whitespace-nowrap', 'font-semibold text-slate-900' => $sort === 'revenue'])>{{ money($row['revenue'], $row['tenant']->currency) }}</td>
                        <td @class(['text-right', 'font-semibold text-slate-900' => $sort === 'new_customers'])>{{ number_format($row['new_customers']) }}</td>
                        <td class="text-right">{{ number_format($row['returning']) }}</td>
                        <td class="text-right">{{ number_format($row['referrals']) }}</td>
                    </tr>
                @endforeach</tbody>
            </table></div>
        @endif
    </div>
</x-layouts.app>
