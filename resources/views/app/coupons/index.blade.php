<x-layouts.app :title="__('Coupons')">
    <x-ui.page-header :title="__('Promotional coupons')" :description="__('Codes with a validity period and overall and per-customer use limits. Redemption is checked at the register with the customer’s card.')">
        <x-slot:actions><a data-offcanvas href="{{ route('app.coupons.create') }}" class="btn-primary"><x-ui.icon name="plus" class="size-4" /> {{ __('New coupon') }}</a></x-slot:actions>
    </x-ui.page-header>
    <div class="card overflow-hidden">
        @if ($coupons->isEmpty())
            <x-ui.empty icon="ticket" :title="__('No coupons')" :description="__('Create codes like WELCOME10 or 2X1FRIDAY.')"><a data-offcanvas href="{{ route('app.coupons.create') }}" class="btn-primary">{{ __('Create coupon') }}</a></x-ui.empty>
        @else
            <div class="overflow-x-auto"><table class="table-base">
                <thead><tr><th>{{ __('Code') }}</th><th>{{ __('Benefit') }}</th><th>{{ __('Validity') }}</th><th class="text-right">{{ __('Uses') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
                <tbody>@foreach ($coupons as $coupon)
                    <tr>
                        <td><span class="font-mono font-semibold text-slate-900">{{ $coupon->code }}</span><p class="text-xs text-slate-500">{{ $coupon->name }}</p>@if ($coupon->customer)<p class="text-xs text-brand-700">{{ __('Personal: :name', ['name' => $coupon->customer->name]) }}</p>@endif</td>
                        <td>{{ $coupon->describe() }}@if ($coupon->min_purchase)<p class="text-xs text-slate-500">{{ __('Min. :amount', ['amount' => money($coupon->min_purchase)]) }}</p>@endif</td>
                        <td class="text-xs text-slate-500">{{ $coupon->starts_at?->timezone(tenant()->timezone)->format('d/m/Y') ?? __('Starts now') }} — {{ $coupon->ends_at?->timezone(tenant()->timezone)->format('d/m/Y') ?? __('no end') }}</td>
                        <td class="text-right">{{ $coupon->uses_count }}{{ $coupon->max_uses ? ' / '.$coupon->max_uses : '' }}</td>
                        <td><x-ui.badge :color="$coupon->is_active && (! $coupon->ends_at || $coupon->ends_at->isFuture()) ? 'green' : 'slate'">{{ $coupon->is_active ? ($coupon->ends_at?->isPast() ? __('Ended') : __('Enabled')) : __('Not active') }}</x-ui.badge></td>
                        <td class="text-right"><a data-offcanvas href="{{ route('app.coupons.edit', $coupon) }}" class="text-sm font-medium text-brand-700 hover:underline">{{ __('Edit') }}</a></td>
                    </tr>
                @endforeach</tbody>
            </table></div>
            <div class="border-t border-slate-100 px-4 py-3">{{ $coupons->links() }}</div>
        @endif
    </div>
</x-layouts.app>
