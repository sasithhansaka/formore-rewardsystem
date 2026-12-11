<x-layouts.app :title="__('Team')">
    <x-ui.page-header :title="__('Team')" :description="__('Owners and admins work across all branches; managers and cashiers only in their assigned ones.')">
        <x-slot:actions><a data-offcanvas href="{{ route('app.staff.create') }}" class="btn-primary"><x-ui.icon name="plus" class="size-4" /> {{ __('New user') }}</a></x-slot:actions>
    </x-ui.page-header>
    <div class="card overflow-hidden">
        <div class="overflow-x-auto"><table class="table-base">
            <thead><tr><th>{{ __('User') }}</th><th>{{ __('Role') }}</th><th>{{ __('Branches') }}</th><th>{{ __('Last login') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
            <tbody>@foreach ($users as $u)
                <tr>
                    <td><a data-offcanvas href="{{ route('app.staff.edit', $u) }}" class="font-medium text-slate-900 hover:text-brand-700">{{ $u->name }}</a><p class="text-xs text-slate-500">{{ $u->email }}</p></td>
                    <td><x-ui.badge color="brand">{{ __($u->roleLabel()) }}</x-ui.badge>@if ($u->hasCustomAbilities())<span class="mt-1 block text-xs text-slate-500">{{ trans_choice(':count custom permission|:count custom permissions', count($u->abilityList())) }}</span>@endif</td>
                    <td class="text-xs text-slate-500">{{ $u->worksInAllBranches() ? __('All branches') : ($u->branches->pluck('name')->join(', ') ?: __('No branches')) }}</td>
                    <td class="text-xs text-slate-500">{{ $u->last_login_at?->timezone(tenant()->timezone)->diffForHumans() ?? __('Never') }}</td>
                    <td><x-ui.badge :color="$u->is_active ? 'green' : 'slate'">{{ $u->is_active ? __('Enabled') : __('Deactivated') }}</x-ui.badge>@if ($u->two_factor_confirmed_at)<x-ui.badge color="blue" class="ml-1">2FA</x-ui.badge>@endif</td>
                    <td class="text-right"><a data-offcanvas href="{{ route('app.staff.edit', $u) }}" class="text-sm font-medium text-brand-700 hover:underline">{{ __('Edit') }}</a></td>
                </tr>
            @endforeach</tbody>
        </table></div>
    </div>
    <details class="card mt-6 p-5 text-sm">
        <summary class="cursor-pointer font-semibold text-slate-900">{{ __('Permissions by role') }}</summary>
        <div class="mt-4 overflow-x-auto"><table class="table-base">
            <thead><tr><th>{{ __('Permission') }}</th>@foreach (config('roles.roles') as $r)<th class="text-center">{{ __($r['label']) }}</th>@endforeach</tr></thead>
            <tbody>@foreach (config('roles.abilities') as $ability => $label)
                <tr><td>{{ __($label) }}</td>@foreach (config('roles.roles') as $r)<td class="text-center">{{ in_array('*', $r['abilities']) || in_array($ability, $r['abilities']) ? '✓' : '—' }}</td>@endforeach</tr>
            @endforeach</tbody>
        </table></div>
    </details>
</x-layouts.app>
