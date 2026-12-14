<x-layouts.admin :title="__('Plans')">
    <x-ui.page-header :title="__('Subscription plans')" :description="__('Limits (empty = unlimited), features and trial period.')">
        <x-slot:actions><a data-offcanvas href="{{ route('admin.plans.create') }}" class="btn-primary"><x-ui.icon name="plus" class="size-4" /> {{ __('New plan') }}</a></x-slot:actions>
    </x-ui.page-header>
    <div class="grid gap-6 lg:grid-cols-3">
        @foreach ($plans as $plan)
            <div class="card card-body">
                <div class="flex items-start justify-between">
                    <div><p class="font-semibold text-slate-900">{{ $plan->name }}</p><p class="font-mono text-xs text-slate-500">{{ $plan->code }}</p></div>
                    <x-ui.badge :color="$plan->is_active ? 'green' : 'slate'">{{ $plan->is_active ? __('Active plan') : __('Inactive plan') }}</x-ui.badge>
                </div>
                <p class="mt-3 text-2xl font-bold">{{ money($plan->price, $plan->currency) }}<span class="text-sm font-normal text-slate-500"> / {{ $plan->interval === 'year' ? __('year') : __('month') }}</span></p>
                <p class="text-xs text-slate-500">{{ __(':days trial days · :count businesses', ['days' => $plan->trial_days, 'count' => $plan->subscriptions_count]) }}</p>
                <ul class="mt-3 space-y-1 text-sm text-slate-600">
                    @foreach (\App\Models\SubscriptionPlan::LIMITS as $k => $l)<li>{{ __($l) }}: {{ $plan->limit($k) ?? '∞' }}</li>@endforeach
                    @foreach ($plan->features as $f)<li>✓ {{ __(\App\Models\SubscriptionPlan::features()[$f] ?? $f) }}</li>@endforeach
                </ul>
                <div class="mt-4 flex items-center gap-2">
                    <a data-offcanvas href="{{ route('admin.plans.edit', $plan) }}" class="btn-secondary flex-1">{{ __('Edit') }}</a>
                    {{-- Solo los planes sin negocios ni pagos (y que no sean el de prueba): los demás se retiran desactivándolos. --}}
                    @if ($plan->subscriptions_count === 0 && $plan->payments_count === 0 && $plan->code !== $trialPlanCode)
                        <form method="POST" action="{{ route('admin.plans.destroy', $plan) }}" data-confirm="{{ __('Delete the plan :name? This cannot be undone.', ['name' => $plan->name]) }}">
                            @csrf @method('DELETE')
                            <button class="btn-ghost text-red-600"><x-ui.icon name="trash" class="size-4" /> {{ __('Delete') }}</button>
                        </form>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</x-layouts.admin>
