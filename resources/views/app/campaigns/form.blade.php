<x-layouts.app :title="$campaign->exists ? __('Edit campaign') : __('New campaign')">
    <x-ui.page-header :title="$campaign->exists ? __('Edit: :name', ['name' => $campaign->name]) : __('New campaign')" :back="route('app.campaigns.index')" />
    @php $aud = $campaign->audience ?? []; @endphp
    <form method="POST" action="{{ $campaign->exists ? route('app.campaigns.update', $campaign) : route('app.campaigns.store') }}" class="grid gap-6 lg:grid-cols-3">
        @csrf @if ($campaign->exists) @method('PUT') @endif
        <div class="space-y-6 lg:col-span-2">
            <div class="card card-body space-y-5">
                <x-ui.input name="name" :label="__('Internal name')" :value="$campaign->name" required />
                <x-ui.select name="channel" :label="__('Channel')" :options="collect(\App\Models\Campaign::CHANNELS)->map(fn ($l) => __($l))" :value="$campaign->channel" />
                <x-ui.input name="subject" :label="__('Subject (email) / title (Wallet)')" :value="$campaign->subject" maxlength="120" />
                <x-ui.textarea name="message" :label="__('Message')" :value="$campaign->message" rows="5" required maxlength="1000"
                               :help="__('Variables: {name}, {business}, {program}, {balance}, {link}. Wallet: the text appears on the pass and triggers a notification.')" />
            </div>
            <div class="card card-body space-y-5">
                <h2 class="font-semibold text-slate-900">{{ __('Audience') }}</h2>
                <fieldset>
                    <legend class="field-label">{{ __('RFM segments (empty = all)') }}</legend>
                    <div class="grid gap-2 sm:grid-cols-3">
                        @foreach (config('loyalty.rfm_segments') as $key => $label)
                            <x-ui.checkbox name="segments[]" :value="$key" :label="__($label).' ('.($segmentCounts[$key] ?? 0).')'" :checked="in_array($key, $aud['segments'] ?? [])" />
                        @endforeach
                    </div>
                </fieldset>
                <div class="grid gap-4 sm:grid-cols-3">
                    <x-ui.input name="tags" :label="__('Tags')" :value="implode(', ', $aud['tags'] ?? [])" :help="__('Comma-separated')" />
                    <x-ui.select name="loyalty_program_id" :label="__('Has a card from')" :options="$programs" :value="$aud['loyalty_program_id'] ?? null" :placeholder="__('Any program')" />
                    <x-ui.select name="branch_id" :label="__('Branch')" :options="$branches" :value="$aud['branch_id'] ?? null" :placeholder="__('All branches')" />
                </div>
                <x-ui.input name="gift_amount" type="number" min="1" max="100000" :label="__('Gift (optional)')" :value="$campaign->gift_amount"
                            :help="__('Stamps or points added to each recipient’s card from the program chosen in “Has a card from” (in cashback, cents of credit). The control group doesn’t get it.')" />
                <p class="rounded-lg bg-slate-50 p-3 text-xs text-slate-600">{{ __('Only sent to customers who consented to the channel (email/WhatsApp) or have the pass installed (Wallet). The weekly per-customer message cap set in Settings is respected.') }}</p>
            </div>
        </div>
        <div class="space-y-6">
            <div class="card card-body space-y-5">
                <h2 class="font-semibold text-slate-900">{{ __('Measurement') }}</h2>
                <x-ui.input name="holdout_percent" type="number" min="0" max="50" :label="__('Control group (%)')" :value="$campaign->holdout_percent" :help="__('Randomly chosen customers who do NOT get the message, for comparison. Recommended: 10 %.')" />
                <x-ui.input name="attribution_days" type="number" min="1" max="90" :label="__('Measurement window (days)')" :value="$campaign->attribution_days" />
                <x-ui.input name="scheduled_at" type="datetime-local" :label="__('Schedule send (optional)')" :value="$campaign->scheduled_at?->timezone(tenant()->timezone)->format('Y-m-d\TH:i')" :help="__(':timezone time', ['timezone' => tenant()->timezone])" />
            </div>
            <div class="card card-body space-y-3 text-xs text-slate-600">
                <p>{!! __('<strong>External costs:</strong> WhatsApp (Meta) charges per conversation by category and country; email depends on your SMTP provider. Wallet pass messages have no sending cost, but Google limits each pass to 3 notifications every 24 h.') !!}</p>
                <button class="btn-primary w-full">{{ __('Save draft') }}</button>
            </div>
        </div>
    </form>
</x-layouts.app>
