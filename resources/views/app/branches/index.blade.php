<x-layouts.app :title="__('Branches')">
    <x-ui.page-header :title="__('Branches')" :description="__('Every operation records the branch. Coordinates let Apple Wallet show the pass when the customer is nearby (without a push notification).')">
        <x-slot:actions><a data-offcanvas href="{{ route('app.branches.create') }}" class="btn-primary"><x-ui.icon name="plus" class="size-4" /> {{ __('New branch') }}</a></x-slot:actions>
    </x-ui.page-header>
    <div class="card overflow-hidden">
        <div class="overflow-x-auto"><table class="table-base">
            <thead><tr><th>{{ __('Branch') }}</th><th>{{ __('Code') }}</th><th>{{ __('Location') }}</th><th class="text-right">{{ __('Assigned users') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
            <tbody>@foreach ($branches as $b)
                <tr>
                    <td><p class="font-medium text-slate-900">{{ $b->name }}</p><p class="text-xs text-slate-500">{{ $b->address }} {{ $b->city }}</p></td>
                    <td class="font-mono text-xs">{{ $b->code }}</td>
                    <td class="text-xs text-slate-500">{{ $b->latitude ? $b->latitude.', '.$b->longitude : __('No coordinates') }}</td>
                    <td class="text-right">{{ $b->users_count }}</td>
                    <td><x-ui.badge :color="$b->is_active ? 'green' : 'slate'">{{ $b->is_active ? __('Active') : __('Inactive') }}</x-ui.badge></td>
                    <td class="text-right"><a data-offcanvas href="{{ route('app.branches.edit', $b) }}" class="text-sm font-medium text-brand-700 hover:underline">{{ __('Edit') }}</a></td>
                </tr>
            @endforeach</tbody>
        </table></div>
    </div>
</x-layouts.app>
