<x-layouts.staff :title="__('Card')" :branch="$branch">
    @php
        $ops = $engine->operations();
        $currency = tenant()->currency;
        $action = fn ($op) => route('staff.operate', [$card->serial, $op]);
        $fields = $engine->walletFields($card);
    @endphp

    @if (session('last_redemption_code'))
        <div class="mb-4 rounded-2xl bg-emerald-600 p-5 text-center text-white">
            <p class="text-sm opacity-90">{{ __('Redemption code') }}</p>
            <p class="font-mono text-3xl font-bold tracking-widest">{{ session('last_redemption_code') }}</p>
        </div>
    @endif

    <div class="card overflow-hidden">
        <div class="flex items-start justify-between gap-4 p-5" style="background: {{ $card->program->designValue('background_color') }}; color: {{ $card->program->designValue('foreground_color') }}">
            <div>
                <p class="text-xs opacity-80">{{ $card->program->name }} · {{ __($engine->label()) }}</p>
                <p class="mt-1 text-xl font-semibold">{{ $card->customer->maskedName() }}</p>
                <p class="font-mono text-xs opacity-70">{{ $card->serial }}</p>
            </div>
            <div class="text-right">
                @foreach ($fields['primary'] as $f)<p class="text-[10px] uppercase opacity-80">{{ $f['label'] }}</p><p class="text-3xl font-light">{{ $f['value'] }}</p>@endforeach
            </div>
        </div>
        <div class="grid grid-cols-2 gap-3 p-4 text-sm sm:grid-cols-4">
            @foreach (array_merge($fields['secondary'] ?? [], $fields['auxiliary'] ?? []) as $f)
                <div><p class="text-xs text-slate-500">{{ $f['label'] }}</p><p class="font-medium text-slate-900">{{ $f['value'] }}</p></div>
            @endforeach
            <div><p class="text-xs text-slate-500">{{ __('Status') }}</p><x-ui.badge :color="$card->isUsable() ? 'green' : 'red'">{{ __($card->isUsable() ? \App\Models\LoyaltyCard::STATUSES['active'] : ($card->expires_at?->isPast() ? \App\Models\LoyaltyCard::STATUSES['expired'] : $card->statusLabel())) }}</x-ui.badge></div>
        </div>
    </div>

    {{-- Premios de los juegos sin usar: «Aplicar» abre «Aplicar cupón» con el código ya escrito. --}}
    @if ($prizes->isNotEmpty())
        <div class="mt-4 rounded-2xl bg-amber-50 p-4 ring-1 ring-amber-200" data-unused-prizes>
            <p class="flex items-center gap-2 text-sm font-semibold text-amber-900"><x-ui.icon name="gift" class="size-4" /> {{ trans_choice('{1} This customer has a prize to use|[2,*] This customer has :count prizes to use', $prizes->count()) }}</p>
            <ul class="mt-3 grid gap-2">
                @foreach ($prizes as $prize)
                    <li class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-white px-3 py-2 text-sm ring-1 ring-amber-100">
                        <span class="min-w-0">
                            <span class="font-medium text-slate-900">{{ $prize->prize_label }}</span>
                            <span class="block text-xs text-slate-500"><span class="font-mono">{{ $prize->coupon->code }}</span> · {{ __('Valid until :date', ['date' => $prize->coupon->ends_at->timezone(tenant()->timezone)->format('d/m/Y')]) }}</span>
                        </span>
                        <a href="{{ route('staff.card', ['serial' => $card->serial, 'coupon' => $prize->coupon->code]) }}#coupon" class="btn-secondary text-xs">{{ __('Apply') }}</a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="mt-4 grid gap-4">
        @if (in_array('purchase', $ops))
            <form method="POST" action="{{ $action('purchase') }}" class="card p-4">
                @csrf <input type="hidden" name="reference" value="{{ $reference }}">
                <label for="amount" class="field-label">{{ __('Record purchase (:currency)', ['currency' => $currency]) }}</label>
                <div class="flex gap-2">
                    <input id="amount" name="amount" type="number" step="0.01" min="0.01" inputmode="decimal" required class="field-input text-lg" placeholder="0.00">
                    <button class="btn-primary btn-lg">{{ __('Credit') }}</button>
                </div>
                <p class="field-help">{{ match ($engine->unit()) { 'none' => __('The system calculates the discount to apply using the program rules.'), 'stamps' => __('The system calculates the stamps using the program rules.'), 'points' => __('The system calculates the points using the program rules.'), default => __('The system calculates the benefits using the program rules.') } }}</p>
            </form>
        @endif

        @if (in_array('add_units', $ops))
            <form method="POST" action="{{ $action('add_units') }}" class="card flex items-end gap-2 p-4">
                @csrf <input type="hidden" name="reference" value="{{ $reference }}">
                {{-- Tope: «Máximo de sellos por compra» del programa (el servidor rechaza más). --}}
                <x-ui.input name="units" type="number" min="1" :max="(int) $card->program->cfg('max_stamps_per_purchase', 5)" value="1" :label="__('Stamp without amount (visit)')" class="flex-1" />
                <button class="btn-secondary btn-lg">{{ __('+ Stamp') }}</button>
            </form>
        @endif

        @if (in_array('redeem', $ops))
            <div class="card p-4">
                <p class="field-label">{{ __('Redeem reward') }}</p>
                <div class="grid gap-2">
                    @forelse ($rewards as $reward)
                        @php $can = $card->balance >= $reward->cost && $card->isUsable(); @endphp
                        <form method="POST" action="{{ $action('redeem') }}" data-confirm="{{ __('Redeem “:reward” for :cost?', ['reward' => $reward->name, 'cost' => $engine->formatUnits($reward->cost)]) }}">
                            @csrf <input type="hidden" name="reference" value="{{ $reference }}"><input type="hidden" name="reward_id" value="{{ $reward->id }}">
                            <button @disabled(! $can) class="flex w-full items-center justify-between rounded-xl border px-4 py-3 text-left text-sm {{ $can ? 'border-emerald-300 bg-emerald-50 hover:bg-emerald-100' : 'border-slate-200 text-slate-400' }}">
                                <span class="font-medium">{{ $reward->name }}</span><span>{{ $engine->formatUnits($reward->cost) }}</span>
                            </button>
                        </form>
                    @empty
                        <p class="text-sm text-slate-500">{{ __('The program has no rewards set up.') }}</p>
                    @endforelse
                </div>
            </div>
        @endif

        @if (in_array('use_coupon', $ops))
            <form method="POST" action="{{ $action('use_coupon') }}" class="card p-4" data-confirm="{{ __('The coupon will be marked as used. Continue?') }}">
                @csrf <input type="hidden" name="reference" value="{{ $reference }}">
                <p class="text-sm font-medium text-slate-900">{{ $card->program->cfg('offer_title') }}</p>
                <div class="mt-2 flex gap-2">
                    <input name="amount" type="number" step="0.01" min="0.01" inputmode="decimal" required class="field-input" placeholder="{{ __('Purchase amount') }}">
                    <button class="btn-primary" @disabled($card->balance < 1)>{{ __('Use coupon') }}</button>
                </div>
            </form>
        @endif

        @if (in_array('credit', $ops))
            <form method="POST" action="{{ $action('credit') }}" class="card flex items-end gap-2 p-4" data-confirm="{{ __('Confirm that the customer paid for the balance top-up.') }}">
                @csrf <input type="hidden" name="reference" value="{{ $reference }}">
                <x-ui.input name="amount" type="number" step="0.01" min="0.01" :label="__('Load gift balance (:currency)', ['currency' => $currency])" class="flex-1" />
                <button class="btn-secondary">{{ __('Load') }}</button>
            </form>
        @endif

        @if (in_array('debit', $ops))
            <form method="POST" action="{{ $action('debit') }}" class="card grid gap-2 p-4 sm:grid-cols-[1fr_1fr_auto] sm:items-end" data-confirm="{{ __('Deduct from the customer balance?') }}">
                @csrf <input type="hidden" name="reference" value="{{ $reference }}">
                @if ($engine->unit() === 'money')
                    <x-ui.input name="amount" type="number" step="0.01" min="0.01" :label="$card->program->type === 'cashback' ? __('Balance to apply (:currency)', ['currency' => $currency]) : __('Spend (:currency)', ['currency' => $currency])" />
                    @if ($card->program->type === 'cashback')<x-ui.input name="purchase_amount" type="number" step="0.01" min="0.01" :label="__('Purchase total (:currency)', ['currency' => $currency])" required />@endif
                @else
                    <x-ui.input name="units" type="number" min="1" value="1" :label="__('Use :units', ['units' => mb_strtolower($card->program->cfg('uses_label') ?? $card->program->cfg('service_label') ?? __('uses'))])" />
                @endif
                <button class="btn-secondary">{{ __('Deduct') }}</button>
            </form>
        @endif

        @if (in_array('renew', $ops))
            <form method="POST" action="{{ $action('renew') }}" class="card flex items-center justify-between gap-2 p-4" data-confirm="{{ __('Confirm that the customer paid for the renewal / new pack.') }}">
                @csrf <input type="hidden" name="reference" value="{{ $reference }}">
                <p class="text-sm text-slate-700">{{ $card->program->type === 'visits' ? __('New pack of :count :service', ['count' => $card->program->cfg('package_size'), 'service' => mb_strtolower($card->program->cfg('service_label'))]) : __('Renew membership for :days days', ['days' => $card->program->cfg('period_days')]) }}</p>
                <button class="btn-secondary">{{ $card->program->type === 'visits' ? __('Load pack') : __('Renew') }}</button>
            </form>
        @endif

        <details id="coupon" class="card p-4" @if (request('coupon') || $errors->hasAny(['code', 'amount'])) open @endif>
            <summary class="cursor-pointer text-sm font-semibold text-slate-900">{{ __('Apply promo coupon') }}</summary>
            <form method="POST" action="{{ $action('coupon_code') }}" class="mt-3 grid gap-2 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                @csrf <input type="hidden" name="reference" value="{{ $reference }}">
                <x-ui.input name="code" :label="__('Code')" :value="request('coupon')" autocapitalize="characters" />
                <x-ui.input name="amount" type="number" step="0.01" min="0.01" :label="__('Amount (:currency)', ['currency' => $currency])" :help="request('coupon') ? __('Enter the purchase total to apply the prize.') : null" />
                <button class="btn-secondary">{{ __('Validate and apply') }}</button>
                @if (in_array('purchase', $ops))
                    <x-ui.checkbox name="record_purchase" :label="__('Also record the purchase')" :checked="true" :help="__('Credits the purchase to the card for the amount after the discount.')" class="sm:col-span-3" />
                @endif
            </form>
        </details>

        <details class="card p-4">
            <summary class="cursor-pointer text-sm font-semibold text-slate-900">{{ __('Give the card to the customer') }}</summary>
            <p class="mt-2 text-sm text-slate-600">{{ __('The customer scans this code with their phone to open their card and save it in Apple Wallet or Google Wallet.') }}</p>
            <div class="mx-auto mt-3 w-48 [&_svg]:h-auto [&_svg]:w-full">{!! \App\Support\Qr::svg($card->publicUrl(), 200) !!}</div>
        </details>
    </div>

    <div class="card mt-4 overflow-hidden">
        <p class="border-b border-slate-100 px-4 py-3 text-sm font-semibold text-slate-900">{{ __('Recent transactions') }}</p>
        @forelse ($transactions as $tx)
            <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-4 py-3 text-sm last:border-0">
                <div class="min-w-0">
                    <p class="truncate text-slate-800">{{ $tx->description ?? __($tx->typeLabel()) }}</p>
                    <p class="text-xs text-slate-400">{{ $tx->created_at->timezone(tenant()->timezone)->format('d/m H:i') }} · {{ $tx->user?->name ?? __('System') }} · {{ $tx->branch?->name ?? '—' }}</p>
                </div>
                <div class="flex shrink-0 items-center gap-3">
                    <span class="font-medium {{ $tx->amount >= 0 ? 'text-emerald-700' : 'text-slate-600' }}">{{ $tx->amount > 0 ? '+' : '' }}{{ $engine->unit() === 'none' ? '—' : $engine->formatUnits((int) $tx->amount, $currency) }}</span>
                    @can('cards.reverse')
                        @if ($tx->isReversible() && ! $tx->reversal)
                            <form method="POST" action="{{ route('staff.reverse', $tx) }}" class="flex items-center gap-1" data-confirm="{{ __('An audited offsetting transaction will be recorded. Reverse?') }}">
                                @csrf
                                <input name="reason" required minlength="5" maxlength="200" placeholder="{{ __('Reason') }}" class="field-input w-28 py-1 text-xs">
                                <button class="text-xs font-medium text-red-600 hover:underline">{{ __('Reverse') }}</button>
                            </form>
                        @elseif ($tx->reversal)
                            <x-ui.badge>{{ __('Reversed') }}</x-ui.badge>
                        @endif
                    @endcan
                </div>
            </div>
        @empty
            <p class="px-4 py-6 text-center text-sm text-slate-500">{{ __('No transactions.') }}</p>
        @endforelse
    </div>

    <a href="{{ route('staff.scan') }}" class="btn-secondary btn-lg mt-6 w-full"><x-ui.icon name="qr" /> {{ __('Scan another card') }}</a>
</x-layouts.staff>
