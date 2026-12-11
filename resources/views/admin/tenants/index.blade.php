<x-layouts.admin :title="__('Businesses')">
    <x-ui.page-header :title="__('Businesses')" :description="__(':count businesses', ['count' => number_format($tenants->total())])" />
    <form method="GET" class="card mb-6 flex flex-wrap gap-2 p-3">
        <input name="q" value="{{ request('q') }}" class="field-input max-w-sm" placeholder="{{ __('Name, email or slug') }}">
        <select name="status" class="field-input max-w-48"><option value="">{{ __('All statuses') }}</option>@foreach (\App\Models\Subscription::STATUSES as $k => $l)<option value="{{ $k }}" @selected(request('status') === $k)>{{ __($l) }}</option>@endforeach</select>
        <button class="btn-secondary">{{ __('Filter') }}</button>
    </form>
    <div class="card overflow-hidden">
        <div class="overflow-x-auto"><table class="table-base">
            <thead><tr><th>{{ __('Company') }}</th><th>Plan</th><th>{{ __('Status') }}</th><th class="text-right">{{ __('Programs') }}</th><th class="text-right">{{ __('Customers') }}</th><th class="text-right">{{ __('Users') }}</th><th>{{ __('Joined') }}</th><th><span class="sr-only">{{ __('Access') }}</span></th></tr></thead>
            <tbody>@foreach ($tenants as $t)
                <tr>
                    <td><a href="{{ route('admin.tenants.show', $t) }}" class="font-medium text-slate-900 hover:text-brand-700">{{ $t->name }}</a><p class="text-xs text-slate-500">{{ $t->email }} · /{{ $t->slug }}</p></td>
                    <td>{{ $t->subscription?->plan?->name }}</td>
                    <td><x-ui.badge :color="$t->subscription?->isOperational() ? 'green' : 'red'">{{ __($t->subscription?->statusLabel()) }}</x-ui.badge></td>
                    <td class="text-right">{{ $t->programs_count }}</td>
                    <td class="text-right">{{ number_format($t->customers_count) }}</td>
                    <td class="text-right">{{ $t->users_count }}</td>
                    <td class="text-xs text-slate-500">{{ $t->created_at->format('d/m/Y') }}</td>
                    <td class="text-right">@include('admin.partials.impersonate-button', ['user' => $t->users->first()])</td>
                </tr>
            @endforeach</tbody>
        </table></div>
        <div class="border-t border-slate-100 px-4 py-3">{{ $tenants->links() }}</div>
    </div>
</x-layouts.admin>
