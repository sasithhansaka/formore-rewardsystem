<x-layouts.app :title="$game->exists ? __('Edit game') : __('New game')">
    @php $tz = tenant()->timezone; @endphp
    <x-ui.page-header :title="$game->exists ? __('Edit: :name', ['name' => $game->name]) : __('New game')" :back="$game->exists ? route('app.games.show', $game) : route('app.games.index')" />

    <form method="POST" action="{{ $game->exists ? route('app.games.update', $game) : route('app.games.store') }}" class="space-y-6">
        @csrf @if ($game->exists) @method('PUT') @endif
        <div class="card card-body grid gap-5 sm:grid-cols-2">
            <x-ui.input name="name" :label="__('Name')" :value="$game->name" maxlength="80" required :placeholder="__('e.g. Christmas wheel')"
                        :help="__('Customers see it on their card and in the Wallet notice.')" />
            <x-ui.select name="style" :label="__('Game')" :options="collect(\App\Models\PrizeGame::STYLES)->map(fn ($l) => __($l))->all()" :value="$game->style" />
            <x-ui.input name="starts_on" type="date" :label="__('Starts (optional)')" :value="$game->starts_at?->timezone($tz)->format('Y-m-d')" :help="__('Empty: starts now.')" />
            <x-ui.input name="ends_on" type="date" :label="__('Ends (optional)')" :value="$game->ends_at?->timezone($tz)->format('Y-m-d')"
                        :help="__('Empty: no end date. Unplayed chances expire when the game ends.')" />
            <x-ui.input name="every_visits" type="number" min="1" max="20" :label="__('A chance every')" :value="$game->every_visits" required
                        :help="__('Visits in which the customer earns stamps, points or a purchase. 1 = after every visit.')" />
            <x-ui.input name="coupon_days" type="number" min="1" max="365" :label="__('Days to use the prize')" :value="$game->coupon_days" required
                        :help="__('Discounts and products become a one-time code the customer shows at checkout.')" />
            <x-ui.textarea name="message" rows="2" maxlength="150" :label="__('Notice text (optional)')" :value="$game->message"
                           :placeholder="\App\Marketing\PrizeGames::defaultMessage(tenant())" class="sm:col-span-2" :help="__('Up to 150 characters. Leave it empty to use the suggested text in your customers’ language.')" />
            <x-ui.switch name="is_active" :label="__('Game turned on')" :description="__('Turn it off to pause the game without losing its prizes or its report.')" :checked="$game->is_active" class="sm:col-span-2" />
        </div>

        <div class="card card-body">
            <h2 class="text-base font-semibold text-slate-900">{{ __('Prizes') }}</h2>
            <p class="mt-1 text-sm text-slate-500">{{ __('The chances add up to 100% or less; the rest is the chance of not winning. With a quantity, the prize stops coming out once that many have been won. A prize someone already won can’t be removed: set its chance to 0.') }}</p>
            @error('prizes')<p class="field-error mt-2">{{ $message }}</p>@enderror

            @php
                // Filas: las del envío anterior si volvió con errores (con sus premios por id; las nuevas que quedaron vacías no
                // vuelven), si no los premios guardados; un juego nuevo empieza con una.
                $old = old('prizes');
                $rows = is_array($old)
                    ? collect($old)->filter(fn ($row) => ! empty($row['id']) || collect($row)->only(['label', 'value', 'chance', 'stock'])->contains(fn ($v) => trim((string) $v) !== ''))
                        ->map(fn ($row) => $prizes->firstWhere('id', (int) ($row['id'] ?? 0)))
                    : collect();
                $rows = $rows->isEmpty() ? ($prizes->isEmpty() || is_array($old) ? collect([null]) : $prizes) : $rows;
            @endphp
            <div class="mt-4 overflow-x-auto" data-prize-rows data-max="{{ \App\Marketing\PrizeGames::MAX_PRIZES }}">
                <table class="w-full min-w-[720px] text-sm">
                    <thead><tr class="text-left text-xs font-medium text-slate-500">
                        <th class="pb-2 pr-2">{{ __('Prize') }}</th><th class="pb-2 pr-2">{{ __('Type') }}</th><th class="pb-2 pr-2">{{ __('Value') }}</th>
                        <th class="pb-2 pr-2">{{ __('Chance (%)') }}</th><th class="pb-2 pr-2">{{ __('Quantity (optional)') }}</th><th class="pb-2 text-right">{{ __('Won') }}</th>
                    </tr></thead>
                    <tbody>
                        @foreach ($rows->all() + ['__i__' => null] as $i => $prize)
                            @if ($i === '__i__')<template>@endif
                            {{-- Un premio guardado que se quitó (nombre vacío) vuelve oculto, salvo que tenga un error que mostrar. --}}
                            <tr class="align-top" @if ($prize && is_array($old) && trim((string) ($old[$i]['label'] ?? '')) === '' && ! $errors->has("prizes.$i.label")) hidden @endif>
                                <td class="py-1.5 pr-2">
                                    @php $number = $i === '__i__' ? '__n__' : $loop->iteration; @endphp
                                    @if ($prize)<input type="hidden" name="prizes[{{ $i }}][id]" value="{{ $prize->id }}">@endif
                                    <input name="prizes[{{ $i }}][label]" value="{{ old("prizes.$i.label", $prize?->label) }}" maxlength="40" class="field-input"
                                           placeholder="{{ $prizes->isEmpty() && ! is_array($old) ? ([__('10% off'), __('Free coffee'), __('+1 stamp')][$i] ?? '') : '' }}" aria-label="{{ __('Prize :number', ['number' => $number]) }}">
                                    @error("prizes.$i.label")<p class="field-error">{{ $message }}</p>@enderror
                                </td>
                                <td class="py-1.5 pr-2">
                                    <select name="prizes[{{ $i }}][type]" class="field-input" aria-label="{{ __('Type of prize :number', ['number' => $number]) }}">
                                        @foreach (\App\Models\PrizeGamePrize::TYPES as $value => $label)
                                            <option value="{{ $value }}" @selected(old("prizes.$i.type", $prize?->type ?? 'percent') === $value)>{{ __($label) }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="py-1.5 pr-2">
                                    <input name="prizes[{{ $i }}][value]" type="number" min="0" step="0.01" value="{{ old("prizes.$i.value", $prize?->value) }}" class="field-input w-28"
                                           aria-label="{{ __('Value of prize :number (percentage, amount or quantity; empty for a product)', ['number' => $number]) }}">
                                    @error("prizes.$i.value")<p class="field-error">{{ $message }}</p>@enderror
                                </td>
                                <td class="py-1.5 pr-2">
                                    <input name="prizes[{{ $i }}][chance]" type="number" min="0" max="100" value="{{ old("prizes.$i.chance", $prize?->chance) }}" class="field-input w-24"
                                           aria-label="{{ __('Chance of prize :number in %', ['number' => $number]) }}">
                                    @error("prizes.$i.chance")<p class="field-error">{{ $message }}</p>@enderror
                                </td>
                                <td class="py-1.5 pr-2">
                                    <input name="prizes[{{ $i }}][stock]" type="number" min="1" value="{{ old("prizes.$i.stock", $prize?->stock) }}" class="field-input w-28"
                                           aria-label="{{ __('Quantity of prize :number', ['number' => $number]) }}">
                                    @error("prizes.$i.stock")<p class="field-error">{{ $message }}</p>@enderror
                                </td>
                                <td class="py-1.5 text-right tabular-nums text-slate-600">
                                    @if ($prize?->wins_count)
                                        <span class="inline-block py-2.5" title="{{ __('Customers already won it: it can’t be removed.') }}">{{ number_format($prize->wins_count).($prize->stock ? ' / '.number_format($prize->stock) : '') }}</span>
                                    @else
                                        <span class="inline-flex items-center gap-1">
                                            @if ($prize)<span class="px-1">0</span>@endif
                                            <button type="button" class="btn-ghost" data-prize-remove hidden aria-label="{{ __('Remove prize :number', ['number' => $number]) }}"><x-ui.icon name="trash" class="size-4" /></button>
                                        </span>
                                    @endif
                                </td>
                            </tr>
                            @if ($i === '__i__')</template>@endif
                        @endforeach
                    </tbody>
                </table>
                <div class="mt-3 flex flex-wrap items-center gap-3">
                    <button type="button" class="btn-secondary" data-prize-add hidden><x-ui.icon name="plus" class="size-4" /> {{ __('Add prize') }}</button>
                    <p class="text-xs text-slate-500">{{ __('Up to :max prizes per game; on the wheel, up to :wheel with a chance above 0%.', ['max' => \App\Marketing\PrizeGames::MAX_PRIZES, 'wheel' => \App\Marketing\PrizeGames::MAX_ON_WHEEL]) }}</p>
                </div>
            </div>
            <p class="mt-2 text-xs text-slate-500">{{ __('Value: the percentage (10), the amount (5.00) or the number of stamps or points (1). Leave it empty for a free product: its name is the prize. Extra stamps or points only come out on stamp, points and cashback cards.') }}</p>
        </div>

        <div class="flex justify-end"><button class="btn-primary">{{ __('Save game') }}</button></div>
    </form>
</x-layouts.app>
