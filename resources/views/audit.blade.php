<x-dynamic-component :component="'layouts.'.$layout" :title="__('Audit log')">
    <x-ui.page-header :title="__('Audit log')" :description="__('Append-only record of important actions: who, what, when and from where.')" />
    <form method="GET" class="card mb-6 flex gap-2 p-3">
        <input name="action" value="{{ request('action') }}" class="field-input" placeholder="{{ __('Filter by action (e.g. transaction., customer., support.)') }}">
        <button class="btn-secondary">{{ __('Filter') }}</button>
    </form>
    <div class="card overflow-hidden">
        <div class="overflow-x-auto"><table class="table-base">
            <thead><tr><th>{{ __('Date') }}</th>@if ($layout === 'admin')<th>{{ __('Company') }}</th>@endif<th>{{ __('Actor') }}</th><th>{{ __('Action') }}</th><th>{{ __('Object') }}</th><th>{{ __('Data') }}</th><th>{{ __('IP') }}</th></tr></thead>
            <tbody>@forelse ($logs as $log)
                <tr>
                    <td class="whitespace-nowrap text-xs text-slate-500">{{ $log->created_at->timezone($tz)->format('d/m/Y H:i:s') }}</td>
                    @if ($layout === 'admin')<td class="text-xs">{{ $log->tenant_id ? '#'.$log->tenant_id : '—' }}</td>@endif
                    <td class="text-xs">{{ $log->user?->name ?? ucfirst($log->actor_type) }}<p class="text-[10px] text-slate-400">{{ $log->actor_type }}</p></td>
                    <td><code class="text-xs">{{ $log->action }}</code></td>
                    <td class="text-xs text-slate-500">{{ $log->subject_type }} {{ $log->subject_id ? '#'.$log->subject_id : '' }}</td>
                    <td class="max-w-sm truncate font-mono text-[11px] text-slate-500" title="{{ json_encode($log->data, JSON_UNESCAPED_UNICODE) }}">{{ $log->data ? json_encode($log->data, JSON_UNESCAPED_UNICODE) : '' }}</td>
                    <td class="text-xs text-slate-400">{{ $log->ip }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-8 text-center text-slate-500">{{ __('No records.') }}</td></tr>
            @endforelse</tbody>
        </table></div>
        <div class="border-t border-slate-100 px-4 py-3">{{ $logs->links() }}</div>
    </div>
</x-dynamic-component>
