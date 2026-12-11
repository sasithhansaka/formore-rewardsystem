<x-layouts.admin :title="__('Queues & jobs')">
    <x-ui.page-header :title="__('Queues & jobs')" :description="__('Queues: default, wallet, messages, webhooks. On your own server use supervisor; on shared hosting (cPanel, HostGator) the cron below is enough (see docs/DEPLOYMENT.md).')" />
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        @forelse ($queues as $q)
            <x-ui.stat :label="__('Queue :name', ['name' => $q->queue])" :value="number_format($q->n)" :hint="__('Oldest: :time', ['time' => \Carbon\Carbon::createFromTimestamp($q->oldest)->diffForHumans()])" icon="server" />
        @empty
            <x-ui.stat :label="__('Queues')" :value="__('Empty')" icon="check" tone="green" />
        @endforelse
        @php $late = ! $cron['last_run'] || $cron['last_run']->lt(now()->subMinutes(20)); @endphp
        <x-ui.stat :label="__('Last cron run')" :value="$cron['last_run']?->diffForHumans() ?? __('Never')" icon="clock" :tone="$late ? 'amber' : 'green'"
                   :hint="$late ? __('Add the cron below: without it, scheduled tasks do not run.') : $cron['last_run']->timezone('America/Tegucigalpa')->format('d/m/Y H:i')" />
    </div>

    <section class="card mt-6 overflow-hidden" aria-labelledby="cron-title">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 id="cron-title" class="font-semibold text-slate-900">{{ __('Cron for cPanel / HostGator') }}</h2>
            <p class="mt-1 text-sm text-slate-500">{!! __('In cPanel go to <strong>Advanced › Cron Jobs</strong>, under “Common Settings” choose <strong>Once Per Fifteen Minutes (*/15)</strong>, paste the command and click <strong>Add New Cron Job</strong>. It is the only cron Fidelia needs.') !!}</p>
        </div>
        <div class="overflow-x-auto"><table class="table-base">
            <thead><tr><th>{{ __('Minute') }}</th><th>{{ __('Hour') }}</th><th>{{ __('Day') }}</th><th>{{ __('Month') }}</th><th>{{ __('Day of week') }}</th><th>{{ __('Command') }}</th><th></th></tr></thead>
            <tbody><tr>
                <td class="font-mono">*/15</td><td class="font-mono">*</td><td class="font-mono">*</td><td class="font-mono">*</td><td class="font-mono">*</td>
                <td class="font-mono text-xs break-all text-rose-700">{{ $cron['command'] }}</td>
                <td class="whitespace-nowrap"><button type="button" class="btn-secondary" data-copy="{{ $cron['command'] }}">{{ __('Copy command') }}</button></td>
            </tr></tbody>
        </table></div>
        <div class="space-y-2 border-t border-slate-100 px-5 py-4 text-sm text-slate-600">
            <p class="flex flex-wrap items-center gap-2">{!! __('Full line for <code>crontab</code> (SSH):') !!}
                <code class="rounded bg-slate-100 px-2 py-1 font-mono text-xs break-all">{{ $cron['line'] }}</code>
                <button type="button" class="text-xs font-medium text-brand-700 hover:underline" data-copy="{{ $cron['line'] }}">{{ __('Copy line') }}</button></p>
            <p>@if ($cron['via_scheduler']){{ __('Every 15 minutes the cron runs the scheduled tasks and processes the queues (messages, campaigns, webhooks).') }}@else{!! __('Every 15 minutes the cron runs the scheduled tasks; for it to process the queues too, set <code>QUEUE_VIA_SCHEDULER=true</code> in the .env.') !!}@endif
                {{ $cron['wallet_connection'] === 'deferred' ? __('Wallet passes are updated instantly, without waiting for the cron.') : __('Wallet passes are updated when the queue is processed; to make it instant, set QUEUE_WALLET_CONNECTION=deferred in the .env.') }}</p>
            <p>{!! __('Use */15 (not */17 or */20) so it lines up with the daily tasks at 05:00, 06:00, 07:00… If the command-line PHP is not 8.2+, change the path with <code>CRON_PHP_BINARY</code> (for example <code>/usr/local/bin/ea-php82</code>). Do not add crons for <code>optimize:clear</code> or <code>storage:link</code>: they are run once from Terminal.') !!}</p>
        </div>
    </section>

    <div class="card mt-6 overflow-hidden">
        <h2 class="border-b border-slate-100 px-5 py-4 font-semibold text-slate-900">{{ __('Failed jobs') }}</h2>
        @if ($failed->isEmpty())
            <x-ui.empty icon="check" :title="__('No failed jobs')" />
        @else
            <div class="overflow-x-auto"><table class="table-base">
                <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Queue') }}</th><th>{{ __('Job') }}</th><th>Error</th><th></th></tr></thead>
                <tbody>@foreach ($failed as $job)
                    @php $payload = json_decode($job->payload, true); @endphp
                    <tr>
                        <td class="whitespace-nowrap text-xs text-slate-500">{{ $job->failed_at }}</td>
                        <td>{{ $job->queue }}</td>
                        <td class="font-mono text-xs">{{ class_basename($payload['displayName'] ?? '') }}</td>
                        <td class="max-w-lg truncate text-xs text-red-700" title="{{ \Illuminate\Support\Str::limit($job->exception, 2000) }}">{{ \Illuminate\Support\Str::before($job->exception, "\n") }}</td>
                        <td class="flex gap-2">
                            <form method="POST" action="{{ route('admin.jobs.retry', $job->uuid) }}">@csrf<button class="text-xs font-medium text-brand-700 hover:underline">{{ __('Retry') }}</button></form>
                            <form method="POST" action="{{ route('admin.jobs.forget', $job->uuid) }}" data-confirm="{{ __('Discard this failed job?') }}">@csrf<button class="text-xs text-slate-500 hover:underline">{{ __('Discard') }}</button></form>
                        </td>
                    </tr>
                @endforeach</tbody>
            </table></div>
        @endif
    </div>
</x-layouts.admin>
