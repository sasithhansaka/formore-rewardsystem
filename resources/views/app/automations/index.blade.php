<x-layouts.app :title="__('Automations')">
    <x-ui.page-header :title="__('Automations')" :description="__('Trigger → conditions → action. Each event runs a rule at most once per customer (deduplication), with cooldown and limits.')">
        <x-slot:actions><a data-offcanvas href="{{ route('app.automations.create') }}" class="btn-primary"><x-ui.icon name="plus" class="size-4" /> {{ __('New automation') }}</a></x-slot:actions>
    </x-ui.page-header>

    @unless (tenant()->hasFeature('automations'))
        <div class="mb-6 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900 ring-1 ring-amber-200">{{ __('Your current plan doesn’t include automations: the rules won’t run.') }}</div>
    @endunless

    <div class="mb-6 flex flex-wrap gap-2">
        <span class="self-center text-sm text-slate-500">{{ __('Templates:') }}</span>
        @foreach (\App\Http\Controllers\App\AutomationController::PRESETS as $key => $preset)
            <a data-offcanvas href="{{ route('app.automations.create', ['preset' => $key]) }}" class="btn-secondary text-xs">{{ __($preset['name']) }}</a>
        @endforeach
    </div>

    <div class="card overflow-hidden">
        @if ($rules->isEmpty())
            <x-ui.empty icon="bolt" :title="__('No automations')" :description="__('Start with a template: welcome, birthday or “we miss you”.')" />
        @else
            <ul class="divide-y divide-slate-100">
                @foreach ($rules as $rule)
                    <li class="flex flex-wrap items-center justify-between gap-4 px-5 py-4">
                        <div>
                            <p class="font-medium text-slate-900">{{ $rule->name }}</p>
                            <p class="text-sm text-slate-500">
                                {{ __(\App\Models\AutomationRule::TRIGGERS[$rule->trigger]) }}{{ isset($rule->trigger_config['days']) ? ' '.__('(:count days)', ['count' => $rule->trigger_config['days']]) : '' }}
                                → {{ $rule->action === 'grant_bonus' ? __('Bonus of :amount', ['amount' => $rule->action_config['amount']]) : __(\App\Models\Campaign::CHANNELS[$rule->action_config['channel']] ?? '') }}
                                · {{ __(':count runs', ['count' => number_format($rule->done_count)]) }}
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            <form method="POST" action="{{ route('app.automations.toggle', $rule) }}">@csrf<button class="btn-ghost text-xs"><x-ui.badge :color="$rule->is_active ? 'green' : 'slate'">{{ $rule->is_active ? __('Active') : __('On hold') }}</x-ui.badge></button></form>
                            <a data-offcanvas href="{{ route('app.automations.edit', $rule) }}" class="btn-secondary text-xs">{{ __('Edit') }}</a>
                            <form method="POST" action="{{ route('app.automations.destroy', $rule) }}" data-confirm="{{ __('Delete the automation :name?', ['name' => $rule->name]) }}">@csrf @method('DELETE')<button class="btn-ghost text-xs text-red-600">{{ __('Delete') }}</button></form>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    <div class="card mt-6 overflow-hidden">
        <h2 class="border-b border-slate-100 px-5 py-4 font-semibold text-slate-900">{{ __('Run log') }}</h2>
        @if ($executions->isEmpty())
            <p class="px-5 py-6 text-sm text-slate-500">{{ __('No runs yet.') }}</p>
        @else
            <div class="overflow-x-auto"><table class="table-base">
                <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Rule') }}</th><th>{{ __('Customer') }}</th><th>{{ __('Status') }}</th><th>{{ __('Result') }}</th></tr></thead>
                <tbody>@foreach ($executions as $e)
                    <tr>
                        <td class="text-slate-500">{{ ($e->executed_at ?? $e->scheduled_for)->timezone(tenant()->timezone)->format('d/m/Y H:i') }}</td>
                        <td>{{ $e->rule?->name }}</td>
                        <td>{{ $e->customer?->name }}</td>
                        <td><x-ui.badge :color="['done' => 'green', 'scheduled' => 'blue', 'running' => 'amber', 'skipped' => 'slate', 'failed' => 'red'][$e->status] ?? 'slate'">{{ $e->status }}</x-ui.badge></td>
                        <td class="text-xs text-slate-500">{{ ['no_consent' => __('No consent'), 'frequency_cap' => __('Weekly cap reached'), 'no_wallet_pass' => __('No Wallet pass'), 'sent' => __('Sent to customer')][$e->result] ?? $e->result }}</td>
                    </tr>
                @endforeach</tbody>
            </table></div>
        @endif
    </div>
</x-layouts.app>
