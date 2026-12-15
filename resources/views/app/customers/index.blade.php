<x-layouts.app :title="__('Customers')">
    <x-ui.page-header :title="__('Customers')" :description="__(':count customers with the current filters.', ['count' => number_format($customers->total())])">
        <x-slot:actions>
            @can('customers.manage')
                <a href="{{ route('app.customers.import') }}" class="btn-secondary"><x-ui.icon name="upload" class="size-4" /> {{ __('Import') }}</a>
            @endcan
            @can('customers.export')
                <a data-no-ajax href="{{ route('app.customers.export', request()->query() + ['format' => 'csv']) }}" class="btn-secondary"><x-ui.icon name="download" class="size-4" /> CSV</a>
                <a data-no-ajax href="{{ route('app.customers.export', request()->query() + ['format' => 'xlsx']) }}" class="btn-secondary"><x-ui.icon name="download" class="size-4" /> Excel</a>
            @endcan
        </x-slot:actions>
    </x-ui.page-header>

    <form method="GET" class="card mb-6 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-6 lg:items-end">
        <x-ui.input name="q" :label="__('Search')" :value="request('q')" :placeholder="__('Name, email or phone')" class="lg:col-span-2" />
        <x-ui.select name="segment" :label="__('RFM segment')" :options="collect($segments)->map(fn ($l) => __($l))" :value="request('segment')" :placeholder="__('All segments')" />
        <x-ui.select name="program_id" :label="__('Program')" :options="$programs" :value="request('program_id')" :placeholder="__('All programs')" />
        <x-ui.select name="tag" :label="__('Tag')" :options="$tags->combine($tags)" :value="request('tag')" :placeholder="__('All tags')" />
        <x-ui.select name="sort" :label="__('Sort')" :options="['recent' => __('Most recent'), 'name' => __('Name'), 'spent' => __('Highest spend'), 'last_purchase' => __('Last purchase')]" :value="request('sort')" />
        <x-ui.select name="consent" :label="__('Accepts promotions')" :options="['email' => __('By email'), 'whatsapp' => __('By WhatsApp')]" :value="request('consent')" :placeholder="__('Either')" />
        <div class="flex gap-2 lg:col-span-5 lg:justify-end">
            <a href="{{ route('app.customers.index') }}" class="btn-ghost">{{ __('Clear') }}</a>
            <button class="btn-primary">{{ __('Filter') }}</button>
        </div>
    </form>

    <div class="card overflow-hidden">
        @if ($customers->isEmpty())
            <x-ui.empty icon="users" :title="__('No customers match these filters')" :description="__('Customers show up here when they sign up with the QR, at the register or through the API.')" />
        @else
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead><tr><th>{{ __('Customer') }}</th><th>{{ __('Segment') }}</th><th class="text-right">{{ __('Purchases') }}</th><th class="text-right">{{ __('Total') }}</th><th>{{ __('Last purchase') }}</th><th>{{ __('Consent') }}</th><th class="text-right">{{ __('Card') }}</th></tr></thead>
                    <tbody>
                        @foreach ($customers as $c)
                            <tr>
                                <td>
                                    <a data-offcanvas="wide" href="{{ route('app.customers.show', $c) }}" class="font-medium text-slate-900 hover:text-brand-700">{{ $c->name }}</a>
                                    <p class="text-xs text-slate-500">{{ $c->phone ?? $c->email ?? '—' }}</p>
                                    @foreach ($c->tags ?? [] as $tag)<x-ui.badge color="brand" class="mr-1 mt-1">{{ $tag }}</x-ui.badge>@endforeach
                                </td>
                                <td>@if ($c->rfm_segment)<x-ui.badge :color="['champions' => 'green', 'loyal' => 'green', 'potential' => 'blue', 'new' => 'brand', 'at_risk' => 'amber', 'lost' => 'red'][$c->rfm_segment] ?? 'slate'">{{ __($segments[$c->rfm_segment] ?? $c->rfm_segment) }}</x-ui.badge>@else<span class="text-xs text-slate-400">{{ __('Not calculated') }}</span>@endif</td>
                                <td class="text-right">{{ number_format($c->purchases_count) }}</td>
                                <td class="text-right">{{ money($c->purchases_sum_amount) }}</td>
                                <td class="text-slate-500">{{ $c->purchases_max_purchased_at ? \Carbon\Carbon::parse($c->purchases_max_purchased_at)->timezone(tenant()->timezone)->format('d/m/Y') : '—' }}</td>
                                <td class="space-x-1">@if ($c->marketing_whatsapp)<x-ui.badge color="green">WhatsApp</x-ui.badge>@endif @if ($c->marketing_email)<x-ui.badge color="blue">{{ __('Email') }}</x-ui.badge>@endif</td>
                                <td class="text-right">
                                    @if ($c->cards->isNotEmpty())
                                        {{-- QR de cada tarjeta: el mismo código del pase de Wallet, para escanearlo con la app de caja. --}}
                                        <button type="button" data-dialog-open="qr-{{ $c->id }}" class="btn-secondary px-2.5 py-1.5 text-xs"><x-ui.icon name="qr" class="size-4" /> QR</button>
                                        <dialog id="qr-{{ $c->id }}" aria-labelledby="qr-{{ $c->id }}-title"
                                                class="m-auto w-[min(92vw,26rem)] rounded-2xl p-0 text-left shadow-2xl backdrop:bg-slate-900/50">
                                            <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
                                                <div>
                                                    <h2 id="qr-{{ $c->id }}-title" class="font-semibold text-slate-900">{{ $c->name }}</h2>
                                                    <p class="text-xs text-slate-500">{{ $c->phone ?? $c->email ?? '—' }}</p>
                                                </div>
                                                <button type="button" data-dialog-close class="text-slate-400 hover:text-slate-700" aria-label="{{ __('Close') }}"><x-ui.icon name="x" class="size-5" /></button>
                                            </div>
                                            <div class="max-h-[70vh] space-y-6 overflow-y-auto p-5">
                                                @foreach ($c->cards as $card)
                                                    <div class="text-center">
                                                        <p class="text-sm font-medium text-slate-900">{{ $card->program->name }}
                                                            <x-ui.badge :color="$card->isUsable() ? 'green' : 'red'" class="ml-1">{{ $card->isUsable() ? __('Active') : __($card->statusLabel()) }}</x-ui.badge></p>
                                                        <img src="{{ route('app.cards.qr', $card->serial) }}" loading="lazy" width="224" height="224" alt="{{ __('QR code for card :serial', ['serial' => $card->serial]) }}"
                                                             class="mx-auto mt-3 size-56 rounded-xl bg-white p-2 ring-1 ring-slate-200">
                                                        <p class="mt-2 font-mono text-xs tracking-wider text-slate-600">{{ $card->serial }}</p>
                                                        @can('cards.operate')<a href="{{ route('staff.card', $card->serial) }}" class="btn-secondary mt-3 text-xs">{{ __('Use at the register') }}</a>@endcan
                                                    </div>
                                                @endforeach
                                                <p class="text-center text-xs text-slate-500">{{ __('It’s the same code as the pass in Apple Wallet or Google Wallet. Scan it with the cashier app.') }}</p>
                                            </div>
                                        </dialog>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-4 py-3">{{ $customers->links() }}</div>
        @endif
    </div>
</x-layouts.app>
