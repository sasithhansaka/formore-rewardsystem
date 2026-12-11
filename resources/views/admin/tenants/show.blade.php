<x-layouts.admin :title="$tenant->name">
    @php $sub = $tenant->subscription; @endphp
    <x-ui.page-header :title="$tenant->name" :description="($tenant->email ?? __('No email')).' · '.$tenant->country.' · '.$tenant->currency.' · '.$tenant->timezone" :back="route('admin.tenants.index')" />

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        @foreach (\App\Models\SubscriptionPlan::LIMITS as $key => $label)
            <x-ui.stat :label="__($label)" :value="number_format($usage[$key]).' / '.($sub->plan->limit($key) ?? '∞')" />
        @endforeach
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <form method="POST" action="{{ route('admin.tenants.subscription', $tenant) }}" class="card card-body space-y-4">
            @csrf @method('PUT')
            <h2 class="font-semibold text-slate-900">{{ __('Subscription') }}</h2>
            <x-ui.select name="subscription_plan_id" label="Plan" :options="$plans" :value="$sub->subscription_plan_id" />
            <x-ui.select name="status" :label="__('Status')" :options="array_map('__', \App\Models\Subscription::STATUSES)" :value="$sub->status" />
            <x-ui.input name="trial_ends_at" type="date" :label="__('Trial end')" :value="$sub->trial_ends_at?->toDateString()" />
            <x-ui.input name="current_period_end" type="date" :label="__('Paid period end')" :value="$sub->current_period_end?->toDateString()" />
            <button class="btn-primary w-full">{{ __('Save') }}</button>
        </form>

        <form method="POST" action="{{ route('admin.tenants.payments', $tenant) }}" class="card card-body space-y-4">
            @csrf
            <h2 class="font-semibold text-slate-900">{{ __('Record payment') }}</h2>
            <div class="grid grid-cols-2 gap-3">
                <x-ui.input name="amount" type="number" step="0.01" :label="__('Amount')" :value="$sub->plan->price / 100" required />
                <x-ui.input name="currency" :label="__('Currency')" :value="$sub->plan->currency" required />
            </div>
            <x-ui.select name="status" :label="__('Status')" :options="array_map('__', \App\Models\SubscriptionPayment::STATUSES)" value="paid" />
            <x-ui.input name="method" :label="__('Method')" :value="__('transfer')" required />
            <x-ui.input name="reference" :label="__('Reference')" />
            <div class="grid grid-cols-2 gap-3">
                <x-ui.input name="period_start" type="date" :label="__('From')" :value="now()->toDateString()" />
                <x-ui.input name="period_end" type="date" :label="__('To')" :value="now()->addMonth()->toDateString()" />
            </div>
            <x-ui.checkbox name="activate" :label="__('Activate the subscription with this payment')" :checked="true" />
            <button class="btn-secondary w-full">{{ __('Record') }}</button>
        </form>

        <form method="POST" action="{{ route('admin.tenants.support', $tenant) }}" class="card card-body space-y-4">
            @csrf
            <h2 class="font-semibold text-slate-900">{{ __('Support access') }}</h2>
            <p class="text-sm text-slate-500">{{ __('Read-only access to the business dashboard. It is recorded in the platform and business audit logs.') }}</p>
            <x-ui.textarea name="reason" :label="__('Reason (required)')" rows="3" required />
            <button class="btn-secondary w-full"><x-ui.icon name="eye" class="size-4" /> {{ __('Enter support mode') }}</button>
        </form>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <div class="card overflow-hidden">
            <h2 class="border-b border-slate-100 px-5 py-4 font-semibold text-slate-900">{{ __('Users') }}</h2>
            <ul class="divide-y divide-slate-100">@foreach ($users as $u)
                <li class="flex items-center justify-between gap-3 px-5 py-3 text-sm"><span class="min-w-0">{{ $u->name }} <span class="text-xs text-slate-500">{{ $u->email }}</span></span><span class="ml-auto text-xs text-slate-500">{{ __($u->roleLabel()) }} · {{ $u->is_active ? __('enabled') : __('disabled') }}</span>@include('admin.partials.impersonate-button', ['user' => $u])</li>
            @endforeach</ul>
        </div>
        <div class="card overflow-hidden">
            <h2 class="border-b border-slate-100 px-5 py-4 font-semibold text-slate-900">{{ __('Payments') }}</h2>
            <ul class="divide-y divide-slate-100">@forelse ($payments as $p)
                <li class="flex justify-between px-5 py-3 text-sm"><span>{{ money($p->amount, $p->currency) }} · {{ $p->method }} {{ $p->reference }}</span><span class="text-xs text-slate-500">{{ __(\App\Models\SubscriptionPayment::STATUSES[$p->status]) }} · {{ $p->paid_at?->format('d/m/Y') }}</span></li>
            @empty
                <li class="px-5 py-6 text-sm text-slate-500">{{ __('No payments.') }}</li>
            @endforelse</ul>
        </div>
    </div>

    {{-- Zona de peligro: borra la empresa con todos sus datos (pensado para las de prueba o demostración, o a pedido del comercio). --}}
    <form method="POST" action="{{ route('admin.tenants.destroy', $tenant) }}" class="card card-body mt-6 space-y-3 border border-red-200"
          data-confirm="{{ __(':name will be deleted with all its customers, cards, transactions and users. This cannot be undone. Continue?', ['name' => $tenant->name]) }}">
        @csrf @method('DELETE')
        <h2 class="font-semibold text-red-700">{{ __('Delete business') }}</h2>
        <p class="text-sm text-slate-600">{!! __('Deletes the business, its users, customers, cards, transactions, campaigns and images. <strong>This cannot be undone.</strong> Passes its customers already saved on their phones will stop updating. It asks for your password and is recorded in the platform audit log.') !!}</p>
        <x-ui.input name="confirm_slug" :label="__('To confirm, type the identifier: :slug', ['slug' => $tenant->slug])" autocomplete="off" required />
        <button class="btn bg-red-600 text-white hover:bg-red-700">{{ __('Permanently delete business') }}</button>
    </form>
</x-layouts.admin>
