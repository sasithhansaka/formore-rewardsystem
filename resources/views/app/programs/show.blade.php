<x-layouts.app :title="$program->name">
    <x-ui.page-header :title="$program->name" :description="__($engine->label()).' · '.__($engine->description())" :back="route('app.programs.index')">
        <x-slot:actions>
            <x-ui.badge :color="['active' => 'green', 'draft' => 'slate', 'paused' => 'amber', 'archived' => 'red'][$program->status]" class="px-3 py-1">{{ __(\App\Models\LoyaltyProgram::STATUSES[$program->status]) }}</x-ui.badge>
            <a data-offcanvas="wide" href="{{ route('app.programs.edit', $program) }}" class="btn-secondary">{{ __('Rules') }}</a>
            <a href="{{ route('app.programs.design', $program) }}" class="btn-secondary">{{ __('Design') }}</a>
            <a href="{{ route('app.programs.share', $program) }}" class="btn-secondary"><x-ui.icon name="qr" class="size-4" /> {{ __('QR and links') }}</a>
            <form method="POST" action="{{ route('app.programs.duplicate', $program) }}" data-confirm="{{ __('A draft copy will be created with its rules, rewards, tiers and design. Continue?') }}">@csrf<button class="btn-secondary">{{ __('Duplicate') }}</button></form>
            @if ($program->status === 'archived')
                <form method="POST" action="{{ route('app.programs.status', $program) }}">@csrf<input type="hidden" name="status" value="paused"><button class="btn-primary">{{ __('Restore') }}</button></form>
            @else
                <form method="POST" action="{{ route('app.programs.status', $program) }}" data-confirm="{{ __('Once archived, nobody can sign up or use its cards until you restore it. Continue?') }}">@csrf<input type="hidden" name="status" value="archived"><button class="btn-secondary">{{ __('Archive') }}</button></form>
                @if ($program->status !== 'active')
                    <form method="POST" action="{{ route('app.programs.status', $program) }}">@csrf<input type="hidden" name="status" value="active"><button class="btn-primary">{{ __('Activate') }}</button></form>
                @else
                    <form method="POST" action="{{ route('app.programs.status', $program) }}" data-confirm="{{ __('Once paused, no new customers can sign up (issued cards keep working). Continue?') }}">@csrf<input type="hidden" name="status" value="paused"><button class="btn-secondary">{{ __('Pause') }}</button></form>
                @endif
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    @if ($program->status === 'archived')
        <div class="mb-6 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900 ring-1 ring-amber-200">{{ __('Archived program: it doesn’t accept sign-ups or register operations. “Restore” leaves it paused so you can activate it whenever you want.') }}</div>
    @endif

    @php
        // Edición en ventanas (<dialog>): si el servidor rechaza una, vuelve abierta con sus errores.
        $editing = $errors->any() ? old('_form') : null;
        $dialog = 'm-auto w-[min(92vw,26rem)] rounded-2xl p-0 text-left shadow-2xl backdrop:bg-slate-900/50';
    @endphp

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-ui.stat :label="__('Cards issued')" :value="number_format($stats['cards'])" icon="card" />
        <x-ui.stat :label="__('Active cards')" :value="number_format($stats['active'])" icon="check" tone="green" />
        <x-ui.stat :label="__('Wallet passes')" :value="number_format($stats['wallet'])" icon="wallet" tone="slate" />
        <x-ui.stat :label="__('Total outstanding balance')" :value="$engine->unit() === 'none' ? '—' : $engine->formatUnits($stats['balance'])" icon="ledger" tone="amber" :hint="__('Pending loyalty liability')" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            @if ($engine->usesRewards())
                <section class="card overflow-hidden">
                    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                        <h2 class="font-semibold text-slate-900">{{ __('Rewards') }}</h2>
                        <span class="text-xs text-slate-500">{{ __('Cost in :unit', ['unit' => $engine->unit() === 'stamps' ? __('stamps') : __('points')]) }}</span>
                    </div>
                    @if ($program->rewards->isEmpty())
                        <x-ui.empty icon="gift" :title="__('No rewards')" :description="__('Add at least one so customers can redeem.')" />
                    @else
                        <div class="overflow-x-auto"><table class="table-base">
                            <thead><tr><th>{{ __('Reward details') }}</th><th class="text-right">{{ __('Cost') }}</th><th class="text-right">{{ __('Stock') }}</th><th>{{ __('Minimum tier') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
                            <tbody>@foreach ($program->rewards as $reward)
                                <tr>
                                    <td>
                                        <p class="font-medium text-slate-900">{{ $reward->name }}</p>
                                        @if ($reward->description)<p class="text-xs text-slate-500">{{ $reward->description }}</p>@endif
                                        <p class="text-xs text-slate-500">{{ __('Cost to the business: :cost', ['cost' => money($reward->estimated_cost)]) }}{{ $reward->max_per_customer ? ' · '.__('Max. :count per customer', ['count' => $reward->max_per_customer]) : '' }}</p>
                                    </td>
                                    <td class="text-right">{{ number_format($reward->cost) }}</td>
                                    <td class="text-right">{{ $reward->stock ?? '∞' }}</td>
                                    <td>{{ $reward->minTier?->name ?? '—' }}</td>
                                    <td>
                                        <form method="POST" action="{{ route('app.programs.rewards.update', [$program, $reward]) }}">
                                            @csrf @method('PUT')
                                            @foreach (['name', 'description', 'cost', 'min_tier_id', 'stock', 'max_per_customer'] as $f)<input type="hidden" name="{{ $f }}" value="{{ $reward->$f }}">@endforeach
                                            <input type="hidden" name="estimated_cost" value="{{ $reward->estimated_cost / 100 }}">
                                            <input type="hidden" name="is_active" value="{{ $reward->is_active ? 0 : 1 }}">
                                            <button class="text-xs font-medium {{ $reward->is_active ? 'text-emerald-700' : 'text-slate-400' }} hover:underline">{{ $reward->is_active ? __('Active · deactivate') : __('Inactive · activate') }}</button>
                                        </form>
                                    </td>
                                    <td class="text-right">
                                        <div class="flex items-center justify-end gap-3">
                                            <button type="button" data-dialog-open="reward-{{ $reward->id }}" class="text-xs font-medium text-brand-700 hover:underline">{{ __('Edit') }}</button>
                                            <form method="POST" action="{{ route('app.programs.rewards.destroy', [$program, $reward]) }}" data-confirm="{{ __('Delete “:name”? If it already has redemptions, it’s only deactivated.', ['name' => $reward->name]) }}">@csrf @method('DELETE')<button class="text-slate-400 hover:text-red-600" aria-label="{{ __('Delete :name', ['name' => $reward->name]) }}"><x-ui.icon name="trash" class="size-4" /></button></form>
                                        </div>
                                        <dialog id="reward-{{ $reward->id }}" aria-labelledby="reward-{{ $reward->id }}-title" class="{{ $dialog }}" @if ($editing === 'reward-'.$reward->id) open @endif>
                                            <form method="POST" action="{{ route('app.programs.rewards.update', [$program, $reward]) }}">
                                                @csrf @method('PUT')
                                                <input type="hidden" name="_form" value="reward-{{ $reward->id }}">
                                                <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
                                                    <h2 id="reward-{{ $reward->id }}-title" class="font-semibold text-slate-900">{{ __('Edit reward') }}</h2>
                                                    <button type="button" data-dialog-close class="text-slate-400 hover:text-slate-700" aria-label="{{ __('Close') }}"><x-ui.icon name="x" class="size-5" /></button>
                                                </div>
                                                <div class="grid max-h-[70vh] gap-3 overflow-y-auto p-5 sm:grid-cols-2">
                                                    <x-ui.input name="name" :label="__('Name')" :value="$reward->name" required maxlength="80" class="sm:col-span-2" :id="'reward_'.$reward->id.'_name'" />
                                                    <x-ui.textarea name="description" :label="__('Description')" :value="$reward->description" rows="2" maxlength="300" class="sm:col-span-2" :id="'reward_'.$reward->id.'_description'" />
                                                    <x-ui.input name="cost" type="number" min="1" :label="__('Cost')" :value="$reward->cost" required :id="'reward_'.$reward->id.'_cost'" />
                                                    <x-ui.input name="stock" type="number" min="0" :label="__('Stock')" :value="$reward->stock" placeholder="∞" :id="'reward_'.$reward->id.'_stock'" />
                                                    <x-ui.input name="max_per_customer" type="number" min="1" :label="__('Max. per customer')" :value="$reward->max_per_customer" :placeholder="__('No limit')" :id="'reward_'.$reward->id.'_max'" />
                                                    <x-ui.input name="estimated_cost" type="number" step="0.01" min="0" :label="__('Actual cost (:currency)', ['currency' => tenant()->currency])" :value="$reward->estimated_cost / 100" :id="'reward_'.$reward->id.'_estimated'" />
                                                    @if ($program->tiers->isNotEmpty())
                                                        <x-ui.select name="min_tier_id" :label="__('Minimum tier')" :options="$program->tiers->pluck('name', 'id')" :value="$reward->min_tier_id" :placeholder="__('Any tier')" class="sm:col-span-2" :id="'reward_'.$reward->id.'_tier'" />
                                                    @endif
                                                    <x-ui.checkbox name="is_active" :label="__('Available to redeem')" :checked="$reward->is_active" class="sm:col-span-2" :id="'reward_'.$reward->id.'_active'" />
                                                </div>
                                                <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-4">
                                                    <button type="button" data-dialog-close class="btn-secondary">{{ __('Cancel') }}</button>
                                                    <button class="btn-primary">{{ __('Save') }}</button>
                                                </div>
                                            </form>
                                        </dialog>
                                    </td>
                                </tr>
                            @endforeach</tbody>
                        </table></div>
                    @endif
                    <form method="POST" action="{{ route('app.programs.rewards.store', $program) }}" class="grid gap-3 border-t border-slate-100 bg-slate-50/60 p-5 sm:grid-cols-6 sm:items-end">
                        @csrf
                        <x-ui.input name="name" :label="__('New reward')" required class="sm:col-span-2" :placeholder="__('House dessert')" />
                        <x-ui.input name="cost" type="number" min="1" :label="__('Cost')" required />
                        <x-ui.input name="stock" type="number" min="0" :label="__('Stock')" placeholder="∞" />
                        <x-ui.input name="estimated_cost" type="number" step="0.01" min="0" :label="__('Actual cost (:currency)', ['currency' => tenant()->currency])" />
                        <button class="btn-primary">{{ __('Add') }}</button>
                    </form>
                </section>
            @endif

            @if ($engine->usesTiers())
                <section class="card overflow-hidden">
                    <div class="border-b border-slate-100 px-5 py-4">
                        <h2 class="font-semibold text-slate-900">{{ __('VIP tiers') }}</h2>
                        <p class="text-xs text-slate-500">{{ __('Customers move up a tier automatically based on their total spend in this program.') }}</p>
                    </div>
                    @if ($program->tiers->isEmpty())
                        <x-ui.empty icon="shield" :title="__('No tiers')" :description="__('E.g.: Bronze from L 0, Silver from L 2,000, Gold from L 5,000, Platinum from L 10,000.')" />
                    @else
                        <div class="overflow-x-auto"><table class="table-base">
                            <thead><tr><th>{{ __('Tier') }}</th><th class="text-right">{{ __('From') }}</th><th class="text-right">{{ __('Discount') }}</th><th class="text-right">{{ __('Multiplier') }}</th><th class="text-right">{{ __('Uses') }}</th><th></th></tr></thead>
                            <tbody>@foreach ($program->tiers as $tier)
                                <tr>
                                    <td><span class="inline-flex items-center gap-2 font-medium"><span class="size-3 rounded-full" style="background: {{ $tier->color ?? '#94a3b8' }}"></span>{{ $tier->name }}</span>@if ($tier->benefits)<p class="text-xs text-slate-500">{{ $tier->benefits }}</p>@endif</td>
                                    <td class="text-right">{{ money($tier->threshold) }}</td>
                                    <td class="text-right">{{ $tier->discount_percent }} %</td>
                                    <td class="text-right">×{{ $tier->points_multiplier }}</td>
                                    <td class="text-right">{{ $tier->included_uses ?? '—' }}</td>
                                    <td class="text-right">
                                        <div class="flex items-center justify-end gap-3">
                                            <button type="button" data-dialog-open="tier-{{ $tier->id }}" class="text-xs font-medium text-brand-700 hover:underline">{{ __('Edit') }}</button>
                                            <form method="POST" action="{{ route('app.programs.tiers.destroy', [$program, $tier]) }}" data-confirm="{{ __('Delete the :name tier?', ['name' => $tier->name]) }}">@csrf @method('DELETE')<button class="text-slate-400 hover:text-red-600" aria-label="{{ __('Delete') }}"><x-ui.icon name="trash" class="size-4" /></button></form>
                                        </div>
                                        <dialog id="tier-{{ $tier->id }}" aria-labelledby="tier-{{ $tier->id }}-title" class="{{ $dialog }}" @if ($editing === 'tier-'.$tier->id) open @endif>
                                            <form method="POST" action="{{ route('app.programs.tiers.update', [$program, $tier]) }}">
                                                @csrf @method('PUT')
                                                <input type="hidden" name="_form" value="tier-{{ $tier->id }}">
                                                <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
                                                    <h2 id="tier-{{ $tier->id }}-title" class="font-semibold text-slate-900">{{ __('Edit tier') }}</h2>
                                                    <button type="button" data-dialog-close class="text-slate-400 hover:text-slate-700" aria-label="{{ __('Close') }}"><x-ui.icon name="x" class="size-5" /></button>
                                                </div>
                                                <div class="grid max-h-[70vh] gap-3 overflow-y-auto p-5 sm:grid-cols-2">
                                                    <x-ui.input name="name" :label="__('Tier')" :value="$tier->name" required maxlength="60" :id="'tier_'.$tier->id.'_name'" />
                                                    <x-ui.input name="threshold" type="number" step="0.01" min="0" :label="__('From (:currency)', ['currency' => tenant()->currency])" :value="$tier->threshold / 100" required :id="'tier_'.$tier->id.'_threshold'" />
                                                    <x-ui.input name="discount_percent" type="number" step="0.01" min="0" max="100" :label="__('Discount %')" :value="$tier->discount_percent" :id="'tier_'.$tier->id.'_discount'" />
                                                    <x-ui.input name="points_multiplier" type="number" step="0.1" min="1" max="10" :label="__('Multiplier')" :value="$tier->points_multiplier" :id="'tier_'.$tier->id.'_multiplier'" />
                                                    <x-ui.input name="included_uses" type="number" min="0" :label="__('Uses/period')" :value="$tier->included_uses" :id="'tier_'.$tier->id.'_uses'" />
                                                    <x-ui.input name="color" type="color" :label="__('Color')" :value="$tier->color ?? '#94A3B8'" :id="'tier_'.$tier->id.'_color'" />
                                                    <x-ui.textarea name="benefits" :label="__('Benefits')" :value="$tier->benefits" rows="2" maxlength="500" class="sm:col-span-2" :id="'tier_'.$tier->id.'_benefits'" :help="__('Shown in this list and in the API; it doesn’t appear on the customer’s pass.')" />
                                                </div>
                                                <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-4">
                                                    <button type="button" data-dialog-close class="btn-secondary">{{ __('Cancel') }}</button>
                                                    <button class="btn-primary">{{ __('Save') }}</button>
                                                </div>
                                            </form>
                                        </dialog>
                                    </td>
                                </tr>
                            @endforeach</tbody>
                        </table></div>
                    @endif
                    <form method="POST" action="{{ route('app.programs.tiers.store', $program) }}" class="grid gap-3 border-t border-slate-100 bg-slate-50/60 p-5 sm:grid-cols-6 sm:items-end">
                        @csrf
                        <x-ui.input name="name" :label="__('Tier')" required :placeholder="__('Gold')" />
                        <x-ui.input name="threshold" type="number" step="0.01" min="0" :label="__('From (:currency)', ['currency' => tenant()->currency])" required />
                        <x-ui.input name="discount_percent" type="number" step="0.01" min="0" max="100" :label="__('Discount %')" />
                        <x-ui.input name="points_multiplier" type="number" step="0.1" min="1" max="10" :label="__('Multiplier')" placeholder="1" />
                        <x-ui.input name="included_uses" type="number" min="0" :label="__('Uses/period')" />
                        <button class="btn-primary">{{ __('Add') }}</button>
                    </form>
                </section>
            @endif

            @if (in_array($program->type, ['stamps', 'points', 'cashback']))
                @php $weekdays = [1 => __('Monday'), 2 => __('Tuesday'), 3 => __('Wednesday'), 4 => __('Thursday'), 5 => __('Friday'), 6 => __('Saturday'), 7 => __('Sunday')]; @endphp
                <section class="card overflow-hidden">
                    <div class="border-b border-slate-100 px-5 py-4">
                        <h2 class="font-semibold text-slate-900">{{ __('Additional rules') }}</h2>
                        <p class="text-xs text-slate-500">{{ __('Multipliers or bonuses by branch, day of the week, time (happy hours), dates or minimum amount. Each transaction saves the rules applied.') }}</p>
                    </div>
                    @if ($program->rules->isNotEmpty())
                        <ul class="divide-y divide-slate-100">
                            @foreach ($program->rules as $rule)
                                <li class="flex items-center justify-between gap-4 px-5 py-3 text-sm">
                                    <div>
                                        <p class="font-medium text-slate-900">{{ $rule->name }} <span class="text-slate-500">· {{ $rule->kind === 'multiplier' ? '×'.$rule->value : '+'.$rule->value }}</span></p>
                                        <p class="text-xs text-slate-500">
                                            @php $c = $rule->conditions ?? []; $days = ['', __('Mon'), __('Tue'), __('Wed'), __('Thu'), __('Fri'), __('Sat'), __('Sun')]; @endphp
                                            {{ ! empty($c['weekdays']) ? __('Days: :days', ['days' => collect($c['weekdays'])->map(fn ($d) => $days[$d])->join(', ')]).' · ' : '' }}
                                            {{ ! empty($c['time_from']) ? __('From :from to :to', ['from' => $c['time_from'], 'to' => $c['time_to']]).($c['time_to'] < $c['time_from'] ? ' '.__('(next day)') : '').' · ' : '' }}
                                            {{ ! empty($c['branch_ids']) ? __('Branches: :branches', ['branches' => collect($c['branch_ids'])->map(fn ($id) => $branches[$id] ?? '#'.$id)->join(', ')]).' · ' : '' }}
                                            {{ ! empty($c['starts_at']) ? __('From :date', ['date' => $c['starts_at']]).' · ' : '' }}{{ ! empty($c['ends_at']) ? __('Until :date', ['date' => $c['ends_at']]).' · ' : '' }}
                                            {{ ! empty($c['min_amount']) ? __('Minimum purchase :amount', ['amount' => money($c['min_amount'])]) : '' }}
                                        </p>
                                    </div>
                                    <div class="flex shrink-0 items-center gap-3">
                                        <form method="POST" action="{{ route('app.programs.rules.toggle', [$program, $rule]) }}">@csrf<button class="text-xs font-medium {{ $rule->is_active ? 'text-emerald-700' : 'text-slate-400' }} hover:underline">{{ $rule->is_active ? __('Active') : __('Inactive') }}</button></form>
                                        <button type="button" data-dialog-open="rule-{{ $rule->id }}" class="text-xs font-medium text-brand-700 hover:underline">{{ __('Edit') }}</button>
                                        <form method="POST" action="{{ route('app.programs.rules.destroy', [$program, $rule]) }}" data-confirm="{{ __('Delete the rule “:name”? Past transactions keep what they earned.', ['name' => $rule->name]) }}">@csrf @method('DELETE')<button class="text-slate-400 hover:text-red-600" aria-label="{{ __('Delete :name', ['name' => $rule->name]) }}"><x-ui.icon name="trash" class="size-4" /></button></form>
                                    </div>
                                    <dialog id="rule-{{ $rule->id }}" aria-labelledby="rule-{{ $rule->id }}-title" class="{{ $dialog }}" @if ($editing === 'rule-'.$rule->id) open @endif>
                                        <form method="POST" action="{{ route('app.programs.rules.update', [$program, $rule]) }}">
                                            @csrf @method('PUT')
                                            <input type="hidden" name="_form" value="rule-{{ $rule->id }}">
                                            <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
                                                <h2 id="rule-{{ $rule->id }}-title" class="font-semibold text-slate-900">{{ __('Edit rule') }}</h2>
                                                <button type="button" data-dialog-close class="text-slate-400 hover:text-slate-700" aria-label="{{ __('Close') }}"><x-ui.icon name="x" class="size-5" /></button>
                                            </div>
                                            <div class="grid max-h-[70vh] gap-3 overflow-y-auto p-5 sm:grid-cols-2">
                                                <x-ui.input name="name" :label="__('Name')" :value="$rule->name" required maxlength="80" class="sm:col-span-2" :id="'rule_'.$rule->id.'_name'" />
                                                <x-ui.select name="kind" :label="__('Type')" :options="collect(\App\Models\LoyaltyRule::KINDS)->map(fn ($l) => __($l))" :value="$rule->kind" :id="'rule_'.$rule->id.'_kind'" />
                                                <x-ui.input name="value" type="number" step="0.1" min="0.1" :label="__('Value')" :value="$rule->value" required :id="'rule_'.$rule->id.'_value'" />
                                                <x-ui.select name="weekdays[]" :label="__('Days (optional)')" :options="$weekdays" :value="$c['weekdays'] ?? []" multiple size="3" :id="'rule_'.$rule->id.'_weekdays'" />
                                                <x-ui.select name="branch_ids[]" :label="__('Branches (optional)')" :options="$branches" :value="$c['branch_ids'] ?? []" multiple size="3" :id="'rule_'.$rule->id.'_branches'" />
                                                <x-ui.input name="starts_at" type="date" :label="__('From')" :value="$c['starts_at'] ?? null" :id="'rule_'.$rule->id.'_starts'" />
                                                <x-ui.input name="ends_at" type="date" :label="__('To')" :value="$c['ends_at'] ?? null" :id="'rule_'.$rule->id.'_ends'" />
                                                <x-ui.input name="time_from" type="time" :label="__('Start time')" :value="$c['time_from'] ?? null" :id="'rule_'.$rule->id.'_from'" />
                                                <x-ui.input name="time_to" type="time" :label="__('End time')" :value="$c['time_to'] ?? null" :id="'rule_'.$rule->id.'_to'" />
                                                <x-ui.input name="min_amount" type="number" step="0.01" min="0" :label="__('Minimum purchase (:currency)', ['currency' => tenant()->currency])" :value="isset($c['min_amount']) ? $c['min_amount'] / 100 : null" class="sm:col-span-2" :id="'rule_'.$rule->id.'_min'" />
                                                <p class="sm:col-span-2 text-xs text-slate-500">{{ __('Leave empty whatever you don’t want to limit. Transactions already recorded keep what they earned.') }}</p>
                                            </div>
                                            <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-4">
                                                <button type="button" data-dialog-close class="btn-secondary">{{ __('Cancel') }}</button>
                                                <button class="btn-primary">{{ __('Save') }}</button>
                                            </div>
                                        </form>
                                    </dialog>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                    <form method="POST" action="{{ route('app.programs.rules.store', $program) }}" class="grid gap-3 border-t border-slate-100 bg-slate-50/60 p-5 sm:grid-cols-4 sm:items-end">
                        @csrf
                        <x-ui.input name="name" :label="__('Name')" required :placeholder="__('Double on Tuesdays')" class="sm:col-span-2" />
                        <x-ui.select name="kind" :label="__('Type')" :options="collect(\App\Models\LoyaltyRule::KINDS)->map(fn ($l) => __($l))" />
                        <x-ui.input name="value" type="number" step="0.1" min="0.1" :label="__('Value')" required placeholder="2" />
                        <x-ui.select name="weekdays[]" :label="__('Days (optional)')" :options="$weekdays" multiple size="3" />
                        <x-ui.select name="branch_ids[]" :label="__('Branches (optional)')" :options="$branches" multiple size="3" />
                        <x-ui.input name="starts_at" type="date" :label="__('From')" />
                        <x-ui.input name="ends_at" type="date" :label="__('To')" />
                        <x-ui.input name="min_amount" type="number" step="0.01" min="0" :label="__('Minimum purchase (:currency)', ['currency' => tenant()->currency])" />
                        <x-ui.input name="time_from" type="time" :label="__('Start time (optional)')" />
                        <x-ui.input name="time_to" type="time" :label="__('End time')" />
                        <button class="btn-primary">{{ __('Add rule') }}</button>
                        <p class="text-xs text-slate-500 sm:col-span-4">{{ __('Happy hours: your business’s local time is used (:timezone). If the end time is earlier than the start time (e.g. 22:00 to 02:00), the window crosses midnight and the early hours count as part of the chosen day.', ['timezone' => tenant()->timezone]) }}</p>
                    </form>
                </section>
            @endif
        </div>

        <div class="space-y-6">
            <div class="card card-body">
                <h2 class="mb-4 font-semibold text-slate-900">{{ __('Preview') }}</h2>
                <x-ui.pass-preview :program="$program" />
                <a href="{{ route('app.programs.design', $program) }}" class="btn-secondary mt-4 w-full">{{ __('Edit design') }}</a>
            </div>

            @if (in_array($program->type, ['stamps', 'points', 'cashback']))
                <form method="POST" action="{{ route('app.programs.referral', $program) }}" class="card card-body space-y-4">
                    @csrf @method('PUT')
                    <h2 class="font-semibold text-slate-900">{{ __('Referral program') }}</h2>
                    @unless (tenant()->hasFeature('referrals'))<p class="rounded-lg bg-amber-50 p-3 text-xs text-amber-800">{{ __('Your current plan doesn’t include referrals.') }}</p>@endunless
                    <x-ui.checkbox name="enabled" :label="__('Turn on referrals')" :checked="$referral['enabled']" :help="__('Both get their reward when the invited person makes their first valid purchase.')" />
                    <div class="grid grid-cols-2 gap-3">
                        <x-ui.input name="referrer_reward" type="number" min="0" :label="__('Reward for the referrer')" :value="$referral['referrer_reward']" />
                        <x-ui.input name="referred_reward" type="number" min="0" :label="__('Reward for the invited person')" :value="$referral['referred_reward']" />
                        <x-ui.input name="max_per_referrer" type="number" min="1" :label="__('Max. invites')" :value="$referral['max_per_referrer']" />
                        <x-ui.input name="min_purchase" type="number" step="0.01" min="0" :label="__('Minimum purchase (:currency)', ['currency' => tenant()->currency])" :value="$referral['min_purchase'] / 100" />
                    </div>
                    <button class="btn-secondary w-full">{{ __('Save referrals') }}</button>
                </form>
            @endif
        </div>
    </div>
</x-layouts.app>
