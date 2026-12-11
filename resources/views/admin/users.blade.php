<x-layouts.admin :title="__('Users')">
    <x-ui.page-header :title="__('Platform users')" />
    <form method="GET" class="card mb-6 flex gap-2 p-3"><input name="q" value="{{ request('q') }}" class="field-input max-w-sm" placeholder="{{ __('Name or email') }}"><button class="btn-secondary">{{ __('Search') }}</button></form>
    <div class="card overflow-hidden">
        <div class="overflow-x-auto"><table class="table-base">
            <thead><tr><th>{{ __('User') }}</th><th>{{ __('Company') }}</th><th>{{ __('Role') }}</th><th>2FA</th><th>{{ __('Last login') }}</th><th>{{ __('Status') }}</th><th><span class="sr-only">{{ __('Access') }}</span></th></tr></thead>
            <tbody>@foreach ($users as $u)
                <tr>
                    <td><p class="font-medium text-slate-900">{{ $u->name }}</p><p class="text-xs text-slate-500">{{ $u->email }}</p></td>
                    <td>{{ $u->tenant?->name ?? '—' }}</td>
                    <td><x-ui.badge :color="$u->is_superadmin ? 'purple' : 'brand'">{{ __($u->roleLabel()) }}</x-ui.badge></td>
                    <td>{{ $u->two_factor_confirmed_at ? __('Yes') : 'No' }}</td>
                    <td class="text-xs text-slate-500">{{ $u->last_login_at?->diffForHumans() ?? __('Never') }}</td>
                    <td>
                        <form method="POST" action="{{ route('admin.users.toggle', $u) }}" data-confirm="{{ __('Change the status of :email?', ['email' => $u->email]) }}">@csrf
                            <button @disabled($u->is(auth()->user()))><x-ui.badge :color="$u->is_active ? 'green' : 'red'">{{ $u->is_active ? __('Enabled') : __('Disabled') }}</x-ui.badge></button>
                        </form>
                    </td>
                    <td class="text-right">@include('admin.partials.impersonate-button', ['user' => $u])</td>
                </tr>
            @endforeach</tbody>
        </table></div>
        <div class="border-t border-slate-100 px-4 py-3">{{ $users->links() }}</div>
    </div>
</x-layouts.admin>
