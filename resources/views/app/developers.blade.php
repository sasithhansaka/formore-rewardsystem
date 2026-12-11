<x-layouts.app :title="__('Developers')">
    <x-ui.page-header :title="__('API, webhooks and MCP')" :description="__('Connect your POS, ecommerce, other systems or an AI assistant (MCP: :mcp, with the mcp:use permission). Public documentation at :docs.', ['mcp' => url('/api/mcp'), 'docs' => route('docs.api')])" />

    @unless ($hasApi)
        <div class="mb-6 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900 ring-1 ring-amber-200">{{ __('Your current plan doesn’t include API access.') }}</div>
    @endunless

    @foreach (['plain_key' => __('Your new API key'), 'plain_secret' => __('Webhook signing secret')] as $key => $label)
        @if (session($key))
            <div class="mb-6 rounded-xl bg-slate-900 p-4 text-white">
                <p class="text-sm font-semibold">{{ __(':label (shown only once)', ['label' => $label]) }}</p>
                <div class="mt-2 flex gap-2"><code class="flex-1 overflow-x-auto rounded bg-white/10 px-3 py-2 text-xs">{{ session($key) }}</code><button type="button" class="btn-secondary" data-copy="{{ session($key) }}">{{ __('Copy') }}</button></div>
            </div>
        @endif
    @endforeach

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="card overflow-hidden">
            <h2 class="border-b border-slate-100 px-5 py-4 font-semibold text-slate-900">{{ __('API keys') }}</h2>
            <ul class="divide-y divide-slate-100">
                @forelse ($keys as $key)
                    <li class="flex items-center justify-between gap-3 px-5 py-3 text-sm">
                        <div class="min-w-0">
                            <p class="font-medium text-slate-900">{{ $key->name }} <code class="text-xs text-slate-500">{{ $key->prefix }}…</code></p>
                            <p class="truncate text-xs text-slate-500">@if ($key->oauth_client_id){{ __('OAuth connection · expires :date', ['date' => $key->expires_at?->format('d/m/Y')]) }} · @endif{{ implode(', ', $key->abilities) }} · {{ __('last used: :when', ['when' => $key->last_used_at?->diffForHumans() ?? __('never')]) }}</p>
                        </div>
                        @if ($key->revoked_at)
                            <x-ui.badge color="red">{{ __('Revoked') }}</x-ui.badge>
                        @else
                            <form method="POST" action="{{ route('app.developers.keys.revoke', $key) }}" data-confirm="{{ __('Integrations using this key will stop working. Revoke?') }}">@csrf<button class="text-xs font-medium text-red-600 hover:underline">{{ __('Revoke') }}</button></form>
                        @endif
                    </li>
                @empty
                    <li class="px-5 py-6 text-sm text-slate-500">{{ __('No keys.') }}</li>
                @endforelse
            </ul>
            <form method="POST" action="{{ route('app.developers.keys.store') }}" class="space-y-3 border-t border-slate-100 bg-slate-50/60 p-5">
                @csrf
                <x-ui.input name="name" :label="__('Integration name')" required :placeholder="__('Downtown branch POS')" />
                <fieldset><legend class="field-label">{{ __('Permissions') }}</legend>
                    @foreach (\App\Models\ApiKey::ABILITIES as $ability => $label)<x-ui.checkbox name="abilities[]" :value="$ability" :label="__($label)" class="mb-1" />@endforeach
                </fieldset>
                <x-ui.input name="expires_at" type="date" :label="__('Expires (optional)')" />
                <button class="btn-primary" @disabled(! $hasApi)>{{ __('Create key') }}</button>
            </form>
        </section>

        <section class="card overflow-hidden">
            <h2 class="border-b border-slate-100 px-5 py-4 font-semibold text-slate-900">Webhooks</h2>
            <ul class="divide-y divide-slate-100">
                @forelse ($webhooks as $hook)
                    <li class="flex items-center justify-between gap-3 px-5 py-3 text-sm">
                        <div class="min-w-0"><p class="truncate font-medium text-slate-900">{{ $hook->url }}</p><p class="truncate text-xs text-slate-500">{{ implode(', ', $hook->events) }}</p></div>
                        <form method="POST" action="{{ route('app.developers.webhooks.toggle', $hook) }}">@csrf<button><x-ui.badge :color="$hook->is_active ? 'green' : 'slate'">{{ $hook->is_active ? __('Enabled') : __('Not active') }}</x-ui.badge></button></form>
                    </li>
                @empty
                    <li class="px-5 py-6 text-sm text-slate-500">{{ __('No webhooks.') }}</li>
                @endforelse
            </ul>
            <form method="POST" action="{{ route('app.developers.webhooks.store') }}" class="space-y-3 border-t border-slate-100 bg-slate-50/60 p-5">
                @csrf
                <x-ui.input name="url" type="url" :label="__('URL (HTTPS)')" required :placeholder="__('https://my-system.com/webhooks/loyalty')" />
                <fieldset><legend class="field-label">{{ __('Events') }}</legend>
                    @foreach (\App\Models\WebhookEndpoint::EVENTS as $event => $label)<x-ui.checkbox name="events[]" :value="$event" :label="$event.' — '.__($label)" class="mb-1" />@endforeach
                </fieldset>
                <button class="btn-primary" @disabled(! $hasApi)>{{ __('Create webhook') }}</button>
                <p class="text-xs text-slate-500">{!! __('Each delivery includes <code>X-Webhook-Id</code> (unique), <code>X-Webhook-Event</code> and <code>X-Webhook-Signature: t=…,v1=HMAC-SHA256</code>. Retries: 1 min, 5 min, 30 min, 2 h and 6 h.') !!}</p>
            </form>
        </section>
    </div>

    <section class="card mt-6 overflow-hidden">
        <h2 class="border-b border-slate-100 px-5 py-4 font-semibold text-slate-900">{{ __('Recent deliveries') }}</h2>
        @if ($deliveries->isEmpty())
            <p class="px-5 py-6 text-sm text-slate-500">{{ __('No deliveries.') }}</p>
        @else
            <div class="overflow-x-auto"><table class="table-base">
                <thead><tr><th>{{ __('Event') }}</th><th>{{ __('Destination') }}</th><th>{{ __('Status') }}</th><th class="text-right">{{ __('Attempts') }}</th><th class="text-right">HTTP</th><th></th></tr></thead>
                <tbody>@foreach ($deliveries as $d)
                    <tr>
                        <td><p class="font-mono text-xs">{{ $d->event_type }}</p><p class="font-mono text-[10px] text-slate-400">{{ $d->event_id }}</p></td>
                        <td class="max-w-xs truncate text-xs">{{ $d->endpoint?->url }}</td>
                        <td><x-ui.badge :color="['delivered' => 'green', 'pending' => 'amber', 'failed' => 'red'][$d->status]">{{ $d->status }}</x-ui.badge></td>
                        <td class="text-right">{{ $d->attempts }}</td>
                        <td class="text-right">{{ $d->response_status ?? '—' }}</td>
                        <td class="text-right">@if ($d->status === 'failed')<form method="POST" action="{{ route('app.developers.deliveries.retry', $d) }}">@csrf<button class="text-xs font-medium text-brand-700 hover:underline">{{ __('Retry') }}</button></form>@endif</td>
                    </tr>
                @endforeach</tbody>
            </table></div>
        @endif
    </section>
</x-layouts.app>
