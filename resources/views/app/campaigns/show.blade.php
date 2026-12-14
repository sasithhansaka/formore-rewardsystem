<x-layouts.app :title="$campaign->name">
    @php $tz = tenant()->timezone; $aud = $campaign->audience ?? []; @endphp
    <x-ui.page-header :title="$campaign->name" :description="__(\App\Models\Campaign::CHANNELS[$campaign->channel]).' · '.__(\App\Models\Campaign::STATUSES[$campaign->status])" :back="route('app.campaigns.index')">
        <x-slot:actions>
            @can('campaigns.manage')
                @if ($campaign->isEditable())
                    <a data-offcanvas="wide" href="{{ route('app.campaigns.edit', $campaign) }}" class="btn-secondary">{{ __('Edit') }}</a>
                    <form method="POST" action="{{ route('app.campaigns.cancel', $campaign) }}" data-confirm="{{ __('Cancel this campaign?') }}">@csrf<button class="btn-ghost">{{ __('Cancel') }}</button></form>
                    @if ($campaign->status === 'draft')
                        <form method="POST" action="{{ route('app.campaigns.launch', $campaign) }}" data-confirm="{{ $campaign->scheduled_at ? __('The send will be scheduled.') : __('It will be sent now to :count customer(s) (minus the control group).', ['count' => number_format($audienceCount)]) }}{{ $campaign->gift_amount ? ' '.__('Each one also gets the gift on their card.') : '' }} {{ __('Continue?') }}">
                            @csrf<button class="btn-primary" @disabled(! $audienceCount)>{{ $campaign->scheduled_at ? __('Schedule') : __('Send now') }}</button>
                        </form>
                    @endif
                @endif
            @endcan
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            @if ($performance)
                @php $p = $performance; @endphp
                <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                    <x-ui.stat :label="__('Messages sent')" :value="number_format($p['counts']['sent'])" :hint="$p['counts']['pending'] ? __(':count queued', ['count' => $p['counts']['pending']]) : null" />
                    <x-ui.stat :label="__('Skipped / failed')" :value="number_format($p['counts']['skipped']).' / '.number_format($p['counts']['failed'])" :hint="__('No consent, weekly cap or error')" />
                    <x-ui.stat :label="__('Conversion')" :value="$p['treatment']['rate'] === null ? '—' : round($p['treatment']['rate'] * 100, 1).' %'" :hint="__(':buyers bought · :revenue', ['buyers' => $p['treatment']['buyers'], 'revenue' => money($p['treatment']['revenue'])])" tone="green" />
                    <x-ui.stat :label="__('Control group')" :value="$p['control']['rate'] === null ? __('No control') : round($p['control']['rate'] * 100, 1).' %'" :hint="__(':count customers', ['count' => $p['counts']['control']])" tone="slate" />
                </div>
                <div class="card card-body text-sm">
                    <h2 class="font-semibold text-slate-900">{{ __('Reading the results') }}</h2>
                    <p class="mt-2 text-slate-600">{{ __('Measurement window: :from to :to :state.', ['from' => $p['window'][0]->timezone($tz)->format('d/m/Y'), 'to' => $p['window'][1]->timezone($tz)->format('d/m/Y'), 'state' => $p['window_closed'] ? __('(closed)') : __('(in progress: results may change)')]) }}</p>
                    @if ($p['enough_control'])
                        <p class="mt-2 text-slate-800">{!! __('Conversion difference vs. control: <strong>:points points</strong>. Estimated incremental revenue: <strong>:revenue</strong>.', ['points' => e(($p['lift_points'] > 0 ? '+' : '').$p['lift_points']), 'revenue' => e(money($p['incremental_revenue']))]) !!}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ __('Simple statistical estimate with a random control group; it doesn’t prove causality with small samples.') }}</p>
                    @else
                        <p class="mt-2 text-amber-800">{{ __('There isn’t a large enough control group (minimum :min), so incremental impact isn’t calculated. Only the recipients’ activity is shown.', ['min' => \App\Marketing\CampaignService::MIN_CONTROL_SIZE]) }}</p>
                    @endif
                    <p class="mt-3 text-slate-600">{{ __('Before sending (same length): :before_buyers recipients bought · :before_revenue. After: :after_buyers · :after_revenue.', ['before_buyers' => $p['before']['buyers'], 'before_revenue' => money($p['before']['revenue']), 'after_buyers' => $p['treatment']['buyers'], 'after_revenue' => money($p['treatment']['revenue'])]) }}</p>
                </div>
            @endif

            <div class="card card-body">
                <h2 class="font-semibold text-slate-900">{{ __('Message') }}</h2>
                @if ($campaign->subject)<p class="mt-3 text-sm font-medium text-slate-800">{{ $campaign->subject }}</p>@endif
                <p class="mt-2 whitespace-pre-line rounded-xl bg-slate-50 p-4 text-sm text-slate-700">{{ $campaign->message }}</p>
            </div>
        </div>
        <div class="card card-body h-fit space-y-3 text-sm">
            <h2 class="font-semibold text-slate-900">{{ __('Audience') }}</h2>
            @if ($audienceCount !== null)<p class="text-2xl font-bold text-slate-900">{{ number_format($audienceCount) }} <span class="text-sm font-normal text-slate-500">{{ __('eligible customers today') }}</span></p>@endif
            <p><span class="text-slate-500">{{ __('Segments:') }}</span> {{ collect($aud['segments'] ?? [])->map(fn ($s) => __(config('loyalty.rfm_segments.'.$s) ?? $s))->join(', ') ?: __('All segments') }}</p>
            <p><span class="text-slate-500">{{ __('Tags:') }}</span> {{ implode(', ', $aud['tags'] ?? []) ?: '—' }}</p>
            <p><span class="text-slate-500">{{ __('Program:') }}</span> {{ $programs[$aud['loyalty_program_id'] ?? 0] ?? __('Any') }}</p>
            <p><span class="text-slate-500">{{ __('Branch:') }}</span> {{ $branches[$aud['branch_id'] ?? 0] ?? __('All branches') }}</p>
            @if ($campaign->gift_amount)
                <p><span class="text-slate-500">{{ __('Gift:') }}</span> +{{ number_format($campaign->gift_amount) }} {{ __('on each card') }}@if ($performance) · {{ trans_choice('{0} not given yet|{1} given to :count customer|[2,*] given to :count customers', $gifted, ['count' => number_format($gifted)]) }}@endif</p>
            @endif
            <p><span class="text-slate-500">{{ __('Control group:') }}</span> {{ $campaign->holdout_percent }} %</p>
            @if ($campaign->scheduled_at)<p><span class="text-slate-500">{{ __('Scheduled:') }}</span> {{ $campaign->scheduled_at->timezone($tz)->format('d/m/Y H:i') }}</p>@endif
        </div>
    </div>
</x-layouts.app>
