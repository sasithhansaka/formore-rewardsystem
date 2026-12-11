<x-layouts.app :title="__('Transactions')">
    @php $tz = tenant()->timezone; @endphp
    <x-ui.page-header :title="__('Transactions')" :description="__('Immutable ledger. Corrections are recorded as reversals or adjustments; nothing is deleted.')">
        <x-slot:actions>
            <a data-no-ajax href="{{ route('app.transactions.export', request()->query() + ['format' => 'csv']) }}" class="btn-secondary"><x-ui.icon name="download" class="size-4" /> CSV</a>
            <a data-no-ajax href="{{ route('app.transactions.export', request()->query() + ['format' => 'xlsx']) }}" class="btn-secondary"><x-ui.icon name="download" class="size-4" /> Excel</a>
        </x-slot:actions>
    </x-ui.page-header>

    <form method="GET" class="card mb-6 grid gap-3 p-4 sm:grid-cols-3 lg:grid-cols-7 lg:items-end">
        <x-ui.input name="serial" :label="__('Card')" :value="request('serial')" :placeholder="__('Code')" />
        <x-ui.select name="type" :label="__('Type')" :options="collect(\App\Models\LoyaltyTransaction::TYPES)->map(fn ($l) => __($l))" :value="request('type')" :placeholder="__('All types')" />
        <x-ui.select name="program_id" :label="__('Program')" :options="$programs" :value="request('program_id')" :placeholder="__('All programs')" />
        <x-ui.select name="branch_id" :label="__('Branch')" :options="$branches" :value="request('branch_id')" :placeholder="__('All branches')" />
        <x-ui.input name="from" type="date" :label="__('From')" :value="request('from')" />
        <x-ui.input name="to" type="date" :label="__('To')" :value="request('to')" />
        <button class="btn-secondary">{{ __('Filter') }}</button>
    </form>

    <div class="card overflow-hidden">
        @if ($transactions->isEmpty())
            <x-ui.empty icon="ledger" :title="__('No transactions')" />
        @else
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Card') }}</th><th>{{ __('Type') }}</th><th class="text-right">{{ __('Quantity') }}</th><th class="text-right">{{ __('Balance') }}</th><th>{{ __('Details') }}</th><th>{{ __('User / branch') }}</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($transactions as $tx)
                            @php $engine = $tx->card->engine(); @endphp
                            <tr>
                                <td class="whitespace-nowrap text-slate-500">{{ $tx->created_at->timezone($tz)->format('d/m/Y H:i') }}</td>
                                <td><a data-offcanvas="wide" href="{{ route('app.customers.show', $tx->card->customer_id) }}" class="font-medium text-slate-900 hover:text-brand-700">{{ $tx->card->customer->name }}</a><p class="text-xs text-slate-500">{{ $tx->card->program->name }}</p></td>
                                <td><x-ui.badge :color="['earn' => 'green', 'bonus' => 'purple', 'redeem' => 'brand', 'reversal' => 'red', 'expiration' => 'amber', 'adjustment' => 'amber'][$tx->type] ?? 'slate'">{{ __($tx->typeLabel()) }}</x-ui.badge></td>
                                <td class="whitespace-nowrap text-right font-medium {{ $tx->amount >= 0 ? 'text-emerald-700' : 'text-slate-700' }}">{{ $tx->amount > 0 ? '+' : '' }}{{ $engine->formatUnits((int) $tx->amount) }}</td>
                                <td class="whitespace-nowrap text-right text-slate-500">{{ $engine->formatUnits((int) $tx->balance_after) }}</td>
                                <td class="max-w-xs">
                                    <p class="truncate">{{ $tx->description }}</p>
                                    @if (! empty($tx->rule_snapshot['rules']))<p class="truncate text-xs text-slate-500">{{ __('Rules: :rules', ['rules' => collect($tx->rule_snapshot['rules'])->pluck('name')->join(', ')]) }}</p>@endif
                                </td>
                                <td class="text-xs text-slate-500">{{ $tx->user?->name ?? __('System/API') }}<br>{{ $tx->branch?->name }}</td>
                                <td class="text-right">
                                    @if ($tx->reversal)
                                        <x-ui.badge>{{ __('Reversed') }}</x-ui.badge>
                                    @elseif ($tx->isReversible())
                                        @can('cards.reverse')
                                            <details class="relative inline-block text-left">
                                                <summary class="cursor-pointer list-none text-xs font-medium text-red-600 hover:underline">{{ __('Reverse') }}</summary>
                                                <form method="POST" action="{{ route('app.transactions.reverse', $tx) }}" class="absolute right-0 z-10 mt-2 w-64 space-y-2 rounded-xl bg-white p-3 shadow-lg ring-1 ring-slate-200" data-confirm="{{ __('An audited offsetting transaction will be created. Continue?') }}">
                                                    @csrf
                                                    <input name="reason" required minlength="5" maxlength="200" class="field-input text-xs" placeholder="{{ __('Reason (required)') }}">
                                                    <button class="btn-danger w-full text-xs">{{ __('Confirm reversal') }}</button>
                                                </form>
                                            </details>
                                        @endcan
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-4 py-3">{{ $transactions->links() }}</div>
        @endif
    </div>
</x-layouts.app>
