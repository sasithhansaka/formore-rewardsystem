<x-layouts.admin :title="$plan->exists ? __('Edit plan') : __('New plan')">
    <x-ui.page-header :title="$plan->exists ? __('Edit :name', ['name' => $plan->name]) : __('New plan')" :back="route('admin.plans.index')" />
    <form method="POST" action="{{ $plan->exists ? route('admin.plans.update', $plan) : route('admin.plans.store') }}" class="card card-body grid max-w-3xl gap-5 sm:grid-cols-3">
        @csrf @if ($plan->exists) @method('PUT') @endif
        <x-ui.input name="code" :label="__('Code')" :value="$plan->code" required />
        <x-ui.input name="name" :label="__('Name')" :value="$plan->name" required class="sm:col-span-2" />
        <x-ui.input name="price" type="number" step="0.01" min="0" :label="__('Price')" :value="$plan->price / 100" required />
        <x-ui.input name="currency" :label="__('Currency')" :value="$plan->currency" required />
        <x-ui.select name="interval" :label="__('Period')" :options="['month' => __('Monthly'), 'year' => __('Yearly')]" :value="$plan->interval" />
        <x-ui.input name="trial_days" type="number" min="0" :label="__('Trial days')" :value="$plan->trial_days" required />
        <x-ui.input name="sort" type="number" :label="__('Sort order')" :value="$plan->sort" />
        <div></div>
        @foreach (\App\Models\SubscriptionPlan::LIMITS as $key => $label)
            <x-ui.input name="limits[{{ $key }}]" type="number" min="0" :label="__($label)" :value="$plan->limits[$key] ?? null" placeholder="∞" />
        @endforeach
        <x-ui.input name="limits[subaccounts]" type="number" min="0" :label="__('Agency sub-accounts')" :value="$plan->limits['subaccounts'] ?? null" placeholder="0" :help="__('Empty or 0: not an agency plan.')" />
        <x-ui.input name="extra_subaccount_price" type="number" step="0.01" min="0" :label="__('Price per extra sub-account')" :value="isset($plan->limits['extra_subaccount_price']) ? $plan->limits['extra_subaccount_price'] / 100 : null" :help="__('Monthly, in the plan currency.')" />
        <fieldset class="sm:col-span-3"><legend class="field-label">{{ __('Features') }}</legend>
            <div class="grid gap-2 sm:grid-cols-3">
                @foreach (\App\Models\SubscriptionPlan::features() as $key => $label)<x-ui.checkbox name="features[]" :value="$key" :label="__($label)" :checked="in_array($key, $plan->features ?? [])" />@endforeach
            </div>
        </fieldset>
        <x-ui.checkbox name="is_active" :label="__('Available for new subscriptions')" :checked="$plan->exists ? $plan->is_active : true" class="sm:col-span-3" />
        <div class="sm:col-span-3"><button class="btn-primary">{{ __('Save plan') }}</button></div>
    </form>
</x-layouts.admin>
