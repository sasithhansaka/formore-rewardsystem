<x-layouts.app :title="__('Settings')">
    <x-ui.page-header :title="__('Settings')" :description="__('Business details, segmentation and protection rules, and integrations.')" />

    @php
        $countries = collect(\App\Onboarding\CreatorCatalog::countries());
        $zones = collect(\DateTimeZone::listIdentifiers())->mapWithKeys(fn ($z) => [$z => str_replace('_', ' ', $z)]);
        $sections = [
            'business' => ['Business and brand', 'building'], 'segmentation' => ['RFM segmentation', 'chart'],
            'protection' => ['Messaging and protection', 'shield'], 'reviews' => ['Google reviews', 'star'], 'whatsapp' => ['WhatsApp', 'chat'], 'email' => ['Email (SMTP)', 'mail'],
        ];
        $more = [
            ['Branches', 'app.branches.index', 'building', 'branches.manage'], ['Team', 'app.staff.index', 'user-group', 'staff.manage'],
            ['Developers', 'app.developers.index', 'code', 'api.manage'], ['Plan & billing', 'app.billing', 'credit', 'billing.manage'],
        ];
        $links = array_filter($more, fn ($l) => auth()->user()->can($l[3]));
    @endphp

    <div class="grid gap-6 lg:grid-cols-[220px_minmax(0,1fr)]">
        {{-- Secciones (como un menú de ajustes) y accesos a la configuración que vive en otras pantallas --}}
        <nav class="card h-fit p-2 lg:sticky lg:top-20" aria-label="{{ __('Settings sections') }}">
            <p class="px-3 pb-1 pt-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">{{ __('Settings') }}</p>
            @foreach ($sections as $id => [$label, $icon])
                <a href="#{{ $id }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900">
                    <x-ui.icon :name="$icon" class="size-4 opacity-70" />{{ __($label) }}
                </a>
            @endforeach
            @if ($links)
                <p class="mt-2 border-t border-slate-100 px-3 pb-1 pt-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400">{{ __('More settings') }}</p>
                @foreach ($links as [$label, $route, $icon])
                    <a href="{{ route($route) }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-slate-600 hover:bg-slate-50 hover:text-slate-900">
                        <x-ui.icon :name="$icon" class="size-4 opacity-70" />{{ __($label) }}
                    </a>
                @endforeach
            @endif
        </nav>

        <div class="space-y-6">
            <form id="business" method="POST" action="{{ route('app.settings.business') }}" enctype="multipart/form-data" class="card scroll-mt-24 p-6">
                @csrf @method('PUT')
                <h2 class="text-base font-semibold text-slate-900">{{ __('Business and brand') }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ __('Name, contact details, language and brand that your customers see on the card, the sign-up page and the messages.') }}</p>
                <div class="mt-5 grid gap-5 sm:grid-cols-2">
                    <x-ui.input name="name" :label="__('Trade name')" :value="$tenant->name" required />
                    <x-ui.input name="legal_name" :label="__('Legal name')" :value="$tenant->legal_name" />
                    <x-ui.input name="email" type="email" :label="__('Contact email')" :value="$tenant->email" :help="__('Shown to customers for privacy requests.')" />
                    <x-ui.input name="phone" :label="__('Phone')" :value="$tenant->phone" />
                    <x-ui.input name="website" type="url" :label="__('Website')" :value="$tenant->website" />
                    <x-ui.input name="address" :label="__('Address')" :value="$tenant->address" />
                    {{-- Al cambiar el país se sugieren su moneda y zona horaria (resources/js/app.js); se pueden ajustar después. --}}
                    <x-ui.select name="country" :label="__('Country')" :options="$countries->map(fn ($c) => __($c['name']))" :value="$tenant->country"
                        :data-country-defaults="$countries->map(fn ($c) => ['currency' => $c['currency'], 'timezone' => $c['timezone']])->toJson()" />
                    <x-ui.select name="currency" :label="__('Currency')" :options="collect(\App\Onboarding\CreatorCatalog::currencies())->map(fn ($l) => __($l))" :value="$tenant->currency" />
                    <x-ui.select name="timezone" :label="__('Time zone')" :options="$zones" :value="$tenant->timezone" required :help="__('Sets the day for reports, expirations and happy hours.')" />
                    <x-ui.select name="locale" :label="__('Language for your customers')" :options="available_locales()" :value="$tenant->locale" required
                                 :help="__('Sign-up page, card page, Wallet passes, emails and messages. Customers can still switch on the web.')" />
                </div>
                <div class="mt-5 grid gap-5 rounded-xl border border-slate-200 bg-slate-50/50 p-4 sm:grid-cols-[auto_minmax(0,1fr)]">
                    <div>
                        <label for="brand_color" class="field-label">{{ __('Brand color') }}</label>
                        <input id="brand_color" type="color" name="brand_color" value="{{ $tenant->brand_color }}" class="h-10 w-16 rounded-lg border border-slate-300 bg-white p-1">
                    </div>
                    <div>
                        <label for="logo" class="field-label">{{ __('Business logo') }}</label>
                        <input id="logo" type="file" name="logo" accept="image/png,image/jpeg" class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-brand-700">
                        @error('logo')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <x-ui.input name="custom_domain" :label="__('Custom domain (optional)')" :value="$tenant->custom_domain" :placeholder="__('loyalty.mybusiness.com')" class="sm:col-span-2"
                                :help="__('For now your links use the platform address. To activate your domain, write to us at :email and we’ll give you the CNAME record.', ['email' => platform_setting('support_email', config('mail.from.address'))])" />
                </div>
                <div class="mt-6 flex justify-end border-t border-slate-100 pt-5"><button class="btn-primary">{{ __('Save business') }}</button></div>
            </form>

            {{-- Segmentación y protección se guardan juntas (un solo formulario), cada una con su título. --}}
            <form method="POST" action="{{ route('app.settings.rules') }}" class="card p-6">
                @csrf @method('PUT')
                <section id="segmentation" class="scroll-mt-24">
                    <h2 class="text-base font-semibold text-slate-900">{{ __('RFM segmentation') }}</h2>
                    <p class="mt-1 text-sm text-slate-500">{{ __('Recency: days since the last purchase · Frequency: purchases in the window · Monetary: amount in the window.') }}</p>
                    <div class="mt-5 grid gap-5 sm:grid-cols-2">
                        <x-ui.input name="rfm[period_days]" type="number" :label="__('Analysis window (days)')" :value="$tenant->setting('rfm.period_days')" />
                        <x-ui.input name="rfm[recent_days]" type="number" :label="__('Recent: bought ≤ (days) ago')" :value="$tenant->setting('rfm.recent_days')" />
                        <x-ui.input name="rfm[at_risk_days]" type="number" :label="__('At risk: no purchase for > (days)')" :value="$tenant->setting('rfm.at_risk_days')" />
                        <x-ui.input name="rfm[lost_days]" type="number" :label="__('Lost: no purchase for > (days)')" :value="$tenant->setting('rfm.lost_days')" />
                        <x-ui.input name="rfm[loyal_min_purchases]" type="number" :label="__('Loyal: minimum purchases')" :value="$tenant->setting('rfm.loyal_min_purchases')" />
                        <x-ui.input name="rfm[champion_min_purchases]" type="number" :label="__('Champion: minimum purchases')" :value="$tenant->setting('rfm.champion_min_purchases')" />
                        <x-ui.input name="rfm[champion_min_spend]" type="number" step="0.01" :label="__('Champion: minimum spend (:currency)', ['currency' => $tenant->currency])" :value="$tenant->setting('rfm.champion_min_spend') / 100" />
                    </div>
                </section>
                <section id="protection" class="mt-8 scroll-mt-24 border-t border-slate-100 pt-6">
                    <h2 class="text-base font-semibold text-slate-900">{{ __('Messaging and protection') }}</h2>
                    <p class="mt-1 text-sm text-slate-500">{{ __('Limits that protect your customers from too many messages and your cards from repeated scans.') }}</p>
                    <div class="mt-5 grid gap-5 sm:grid-cols-2">
                        <x-ui.input name="messaging[max_marketing_per_week]" type="number" :label="__('Max. marketing messages per customer / week')" :value="$tenant->setting('messaging.max_marketing_per_week')" :help="__('0 = no cap')" />
                        <x-ui.input name="operations[scan_cooldown_seconds]" type="number" :label="__('Wait between earns on the same card (s)')" :value="$tenant->setting('operations.scan_cooldown_seconds')" />
                        <x-ui.input name="operations[max_earn_operations_per_day]" type="number" :label="__('Max. earns per card / day')" :value="$tenant->setting('operations.max_earn_operations_per_day')" />
                        <x-ui.input name="privacy_policy_url" type="url" :label="__('Your privacy policy URL')" :value="$tenant->setting('privacy_policy_url')" />
                    </div>
                </section>
                <div class="mt-6 flex justify-end border-t border-slate-100 pt-5"><button class="btn-primary">{{ __('Save rules') }}</button></div>
            </form>

            {{-- Reseñas de Google: después de la visita N, un aviso en el pase de Wallet, una sola vez por cliente. --}}
            @php
                $reviews = \App\Marketing\ReviewRequests::settings($tenant);
                $reviewStats = \App\Marketing\ReviewRequests::stats($tenant);
            @endphp
            <form id="reviews" method="POST" action="{{ route('app.settings.reviews') }}" class="card scroll-mt-24 p-6">
                @csrf @method('PUT')
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">{{ __('Google reviews') }}</h2>
                        <p class="mt-1 text-sm text-slate-500">{{ __('After a visit, ask your customers once to leave you a review on Google: a notice on their Wallet card and a button on the back of the card and on their card page.') }}</p>
                    </div>
                    <p class="text-xs text-slate-500">{{ __(':requested asked · :clicked opened the link', ['requested' => number_format($reviewStats['requested']), 'clicked' => number_format($reviewStats['clicked'])]) }}</p>
                </div>
                <div class="mt-5 grid gap-5 sm:grid-cols-2">
                    <x-ui.switch name="enabled" :label="__('Ask for Google reviews')" :description="__('Only customers who have a Wallet card receive the notice.')" :checked="$reviews['enabled']" class="sm:col-span-2" />
                    <x-ui.input name="url" type="url" :label="__('Google review link')" :value="old('url', $reviews['url'])" placeholder="https://g.page/r/…/review" class="sm:col-span-2"
                                :help="__('In your Google Business Profile, choose “Ask for reviews” (or “Get more reviews”) and copy the link.')" />
                    <x-ui.input name="after_visits" type="number" min="1" max="50" :label="__('Ask from visit number')" :value="old('after_visits', $reviews['after_visits'])" required
                                :help="__('Counted when the customer earns stamps, points or a purchase. 1 = after the first visit.')" />
                    <x-ui.select name="delay_minutes" :label="__('Send the notice')" :options="collect(\App\Marketing\ReviewRequests::DELAYS)->map(fn ($l) => __($l))->all()" :value="old('delay_minutes', $reviews['delay_minutes'])"
                                 :help="__('Waiting a while lets the customer leave the store first.')" />
                    <x-ui.textarea name="message" rows="2" maxlength="150" :label="__('Notice text (optional)')" :value="old('message', $reviews['message'])" class="sm:col-span-2"
                                   :placeholder="\App\Marketing\ReviewRequests::defaultMessage($tenant)" :help="__('Up to 150 characters. Leave it empty to use the suggested text in your customers’ language.')" />
                </div>
                <div class="mt-6 flex flex-wrap items-center justify-end gap-3 border-t border-slate-100 pt-5">
                    @if ($reviews['url'])<a href="{{ $reviews['url'] }}" target="_blank" rel="noopener" class="btn-ghost">{{ __('Test the link') }}</a>@endif
                    <button class="btn-primary">{{ __('Save Google reviews') }}</button>
                </div>
            </form>

            <form id="whatsapp" method="POST" action="{{ route('app.settings.whatsapp') }}" class="card scroll-mt-24 p-6">
                @csrf @method('PUT')
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <h2 class="text-base font-semibold text-slate-900">WhatsApp Cloud API (Meta)</h2>
                    @if ($whatsapp?->last_verified_at)
                        <x-ui.badge color="green">{{ __('Verified with Meta :date', ['date' => $whatsapp->last_verified_at->timezone(tenant()->timezone)->format('d/m/Y H:i')]) }}</x-ui.badge>
                    @endif
                </div>
                <p class="mt-1 text-sm text-slate-500">{!! __('Requires a verified WhatsApp Business account on Meta, an enabled number and an approved template with one body variable <code>:variable</code>. Meta charges each conversation by category and country; Meta bills that cost directly.', ['variable' => '{'.'{1}}']) !!}</p>
                @unless (tenant()->hasFeature('whatsapp'))<p class="mt-3 rounded-lg bg-amber-50 p-3 text-xs text-amber-800">{{ __('Your plan doesn’t include WhatsApp.') }}</p>@endunless
                @if (($whatsapp?->settings['verified_name'] ?? null) || ($whatsapp?->settings['display_phone'] ?? null))
                    <p class="mt-2 text-xs text-emerald-700">{{ collect([$whatsapp->settings['verified_name'] ?? null, $whatsapp->settings['display_phone'] ?? null])->filter()->join(' · ') }}</p>
                @endif
                <x-ui.switch name="is_active" class="mt-5" :checked="$whatsapp?->is_active ?? false" :label="__('Integration active')" :description="__('Campaigns and automations can send WhatsApp messages.')" />
                <div class="mt-5 grid gap-5 rounded-xl border border-slate-200 bg-slate-50/50 p-4 sm:grid-cols-2">
                    <x-ui.input name="phone_number_id" label="Phone number ID" :value="$whatsapp?->credentials['phone_number_id'] ?? null" autocomplete="off" data-1p-ignore />
                    <x-ui.input name="access_token" type="password" :label="__('Permanent access token')" :help="$whatsapp ? __('Token saved (encrypted). Leave it empty to keep it.') : __('The token is stored encrypted.')" autocomplete="new-password" />
                    <x-ui.input name="template_name" :label="__('Template name')" :value="$whatsapp?->credentials['template_name'] ?? null" :placeholder="__('generic_promo')" />
                    <x-ui.input name="template_language" :label="__('Template language')" :value="$whatsapp?->credentials['template_language'] ?? 'es'" />
                </div>
                <div class="mt-6 flex justify-end border-t border-slate-100 pt-5">
                    <button class="btn-primary" @disabled(! tenant()->hasFeature('whatsapp'))>{{ __('Verify and save') }}</button>
                </div>
            </form>

            @if ($whatsapp?->is_active && tenant()->hasFeature('whatsapp'))
                <form method="POST" action="{{ route('app.settings.whatsapp.test') }}" class="card flex flex-wrap items-end gap-3 p-6">
                    @csrf
                    <x-ui.input name="test_phone" :label="__('Send a test message to')" placeholder="+50499999999" class="min-w-56 flex-1" :help="__('Use your own number. Meta counts it as a conversation.')" />
                    <button class="btn-secondary">{{ __('Send test') }}</button>
                </form>
            @endif

            <form id="email" method="POST" action="{{ route('app.settings.smtp') }}" class="card scroll-mt-24 p-6">
                @csrf @method('PUT')
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <h2 class="text-base font-semibold text-slate-900">{{ __('Email from your own sender (SMTP)') }}</h2>
                    @if ($smtp?->is_active && $smtp->last_verified_at)
                        <x-ui.badge color="green">{{ __('Active · tested :date', ['date' => $smtp->last_verified_at->timezone(tenant()->timezone)->format('d/m/Y H:i')]) }}</x-ui.badge>
                    @endif
                </div>
                <p class="mt-1 text-sm text-slate-500">{{ __('Email campaigns and automations will be sent from your address (for example, your Google Workspace, Microsoft 365 or hosting one). When you turn it on we send you a test email; if it fails, it isn’t turned on. Without this, the platform’s email is used.') }}</p>
                <x-ui.switch name="is_active" class="mt-5" :checked="$smtp?->is_active ?? false" :label="__('Use this sender')" :description="__('We send a test email before turning it on.')" />
                <div class="mt-5 grid gap-5 rounded-xl border border-slate-200 bg-slate-50/50 p-4 sm:grid-cols-2">
                    <x-ui.input name="host" :label="__('SMTP server')" :value="$smtp?->credentials['host'] ?? null" :placeholder="__('smtp.mybusiness.com')" />
                    <div class="grid grid-cols-2 gap-4">
                        <x-ui.select name="port" :label="__('Port')" :options="[587 => '587', 465 => '465', 2525 => '2525', 25 => '25']" :value="$smtp?->credentials['port'] ?? 587" />
                        <x-ui.select name="encryption" :label="__('Security')" :options="['tls' => 'TLS (STARTTLS)', 'ssl' => 'SSL']" :value="$smtp?->credentials['encryption'] ?? 'tls'" />
                    </div>
                    <x-ui.input name="username" :label="__('Username')" :value="$smtp?->credentials['username'] ?? null" autocomplete="off" />
                    <x-ui.input name="password" type="password" :label="__('Password or app password')" :help="($smtp?->credentials['password'] ?? null) ? __('Password saved (encrypted). Leave it empty to keep it.') : __('The password is stored encrypted.')" autocomplete="new-password" />
                    <x-ui.input name="from_address" type="email" :label="__('Sender email')" :value="$smtp?->credentials['from_address'] ?? $tenant->email" />
                    <x-ui.input name="from_name" :label="__('Sender name')" :value="$smtp?->credentials['from_name'] ?? $tenant->name" />
                </div>
                <div class="mt-6 flex justify-end border-t border-slate-100 pt-5"><button class="btn-primary">{{ __('Test and save') }}</button></div>
            </form>
        </div>
    </div>
</x-layouts.app>
