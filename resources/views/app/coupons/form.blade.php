<x-layouts.app :title="$coupon->exists ? __('Edit coupon') : __('New coupon')">
    <x-ui.page-header :title="$coupon->exists ? __('Edit coupon :code', ['code' => $coupon->code]) : __('New coupon')" :back="route('app.coupons.index')" />
    <form method="POST" action="{{ $coupon->exists ? route('app.coupons.update', $coupon) : route('app.coupons.store') }}" class="card card-body grid max-w-3xl gap-5 sm:grid-cols-2">
        @csrf @if ($coupon->exists) @method('PUT') @endif
        <x-ui.input name="code" :label="__('Code')" :value="$coupon->code" required class="font-mono" :help="__('Letters, numbers and hyphens. Saved in uppercase.')" />
        <x-ui.input name="name" :label="__('Internal name / product')" :value="$coupon->name" required />
        <x-ui.select name="discount_type" :label="__('Benefit type')" :options="collect(\App\Models\Coupon::DISCOUNT_TYPES)->map(fn ($l) => __($l))" :value="$coupon->discount_type" />
        <x-ui.input name="value" type="number" step="0.01" min="0" :label="__('Value (% or amount)')" :value="$coupon->value ? $coupon->value / 100 : null" :help="__('For “Free product”, leave 0 and type the product in the name.')" />
        <x-ui.input name="min_purchase" type="number" step="0.01" min="0" :label="__('Minimum purchase (:currency)', ['currency' => tenant()->currency])" :value="$coupon->min_purchase / 100" />
        <x-ui.input name="max_uses" type="number" min="1" :label="__('Total uses (empty = unlimited)')" :value="$coupon->max_uses" />
        <x-ui.input name="max_uses_per_customer" type="number" min="1" :label="__('Uses per customer')" :value="$coupon->max_uses_per_customer" required />
        <x-ui.input name="customer" :label="__('Personal coupon (optional)')" :value="$coupon->customer?->phone ?? $coupon->customer?->email" :placeholder="__('Customer’s full phone number or email')"
            :help="$coupon->customer ? __('Only for :name. Leave it empty so any customer can use it.', ['name' => $coupon->customer->name]) : __('Only that customer can use it. Empty = any customer.')" />
        <x-ui.input name="starts_at" type="date" :label="__('From')" :value="$coupon->starts_at?->timezone(tenant()->timezone)->toDateString()" />
        <x-ui.input name="ends_at" type="date" :label="__('To')" :value="$coupon->ends_at?->timezone(tenant()->timezone)->toDateString()" />
        <x-ui.checkbox name="is_active" :label="__('Active coupon')" :checked="$coupon->exists ? $coupon->is_active : true" class="sm:col-span-2" />
        <div class="sm:col-span-2"><button class="btn-primary">{{ __('Save coupon') }}</button></div>
    </form>
</x-layouts.app>
