<x-layouts.app :title="$rule->exists ? __('Edit automation') : __('New automation')">
    <x-ui.page-header :title="$rule->exists ? __('Edit: :name', ['name' => $rule->name]) : __('New automation')" :back="route('app.automations.index')" />
    @php $c = $rule->conditions ?? []; $a = $rule->action_config ?? []; @endphp
    <form method="POST" action="{{ $rule->exists ? route('app.automations.update', $rule) : route('app.automations.store') }}" class="grid max-w-5xl gap-6 lg:grid-cols-3">
        @csrf @if ($rule->exists) @method('PUT') @endif
        <div class="space-y-6 lg:col-span-2">
            <div class="card card-body space-y-5">
                <h2 class="font-semibold text-slate-900">{{ __('1. When') }}</h2>
                <x-ui.input name="name" :label="__('Name')" :value="$rule->name" required />
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.select name="trigger" :label="__('Trigger')" :options="collect(\App\Models\AutomationRule::TRIGGERS)->map(fn ($l) => __($l))" :value="$rule->trigger" />
                    <x-ui.input name="days" type="number" min="1" max="365" :label="__('Days (inactivity / expiration)')" :value="$rule->trigger_config['days'] ?? null" />
                </div>
            </div>
            <div class="card card-body space-y-5">
                <h2 class="font-semibold text-slate-900">{{ __('2. Only if') }}</h2>
                <fieldset>
                    <legend class="field-label">{{ __('RFM segment (empty = any)') }}</legend>
                    <div class="grid gap-2 sm:grid-cols-3">
                        @foreach (config('loyalty.rfm_segments') as $key => $label)
                            <x-ui.checkbox name="segments[]" :value="$key" :label="__($label)" :checked="in_array($key, $c['segments'] ?? [])" />
                        @endforeach
                    </div>
                </fieldset>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.select name="loyalty_program_id" :label="__('Program')" :options="$programs" :value="$c['loyalty_program_id'] ?? null" :placeholder="__('Any')" />
                    <x-ui.input name="min_balance" type="number" min="0" :label="__('Minimum card balance')" :value="$c['min_balance'] ?? null" />
                </div>
                <p class="text-xs text-slate-500">{{ __('Channel consent is always checked when sending.') }}</p>
            </div>
            <div class="card card-body space-y-5">
                <h2 class="font-semibold text-slate-900">{{ __('3. Do') }}</h2>
                <x-ui.select name="action" :label="__('Action')" :options="collect(\App\Models\AutomationRule::ACTIONS)->map(fn ($l) => __($l))" :value="$rule->action" />
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.select name="channel" :label="__('Channel (message)')" :options="collect(\App\Models\Campaign::CHANNELS)->map(fn ($l) => __($l))" :value="$a['channel'] ?? 'wallet'" />
                    <x-ui.input name="amount" type="number" min="1" :label="__('Bonus amount (stamps/points/cents)')" :value="$a['amount'] ?? null" />
                </div>
                <x-ui.input name="subject" :label="__('Subject / title')" :value="$a['subject'] ?? null" />
                <x-ui.textarea name="message" :label="__('Message')" :value="$a['message'] ?? null" rows="4" :help="__('Variables: {name}, {business}, {program}, {balance}, {link}')" />
            </div>
        </div>
        <div class="space-y-6">
            <div class="card card-body space-y-5">
                <h2 class="font-semibold text-slate-900">{{ __('Limits') }}</h2>
                <x-ui.input name="delay_minutes" type="number" min="0" :label="__('Wait (minutes) before running')" :value="$rule->delay_minutes ?? 0" />
                <x-ui.input name="cooldown_days" type="number" min="0" :label="__('Minimum days between runs per customer')" :value="$rule->cooldown_days ?? 0" />
                <x-ui.input name="max_per_customer" type="number" min="1" :label="__('Maximum per customer (empty = no limit)')" :value="$rule->max_per_customer" />
                <x-ui.checkbox name="is_active" :label="__('Active')" :checked="$rule->exists ? $rule->is_active : true" />
                <button class="btn-primary w-full">{{ __('Save') }}</button>
            </div>
        </div>
    </form>
</x-layouts.app>
