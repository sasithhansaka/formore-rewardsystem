<x-layouts.admin :title="__('Platform settings')">
    <x-ui.page-header :title="__('Platform settings')" :description="__('Support, free trial, legal details, payments and the AI assistant. The name, logo and search engine texts are in Branding & SEO.')">
        <x-slot:actions><a href="{{ route('admin.branding.edit') }}" class="btn-secondary">{{ __('Branding & SEO') }}</a></x-slot:actions>
    </x-ui.page-header>

    @php
        $sections = [
            'general' => ['General', 'cog'], 'legal' => ['Legal details', 'shield'],
            'payments' => ['PayPal payments', 'credit'], 'assistant' => ['AI Assistant', 'bolt'],
        ];
        $provider = old('ai_provider', $values['ai_provider'] ?? 'anthropic');
        $providers = [
            'anthropic' => ['Claude (Anthropic)', 'platform.claude.com → API keys.', 'anthropic_api_key', 'sk-ant-…', $anthropicKeySaved, 'Anthropic API key'],
            'openai' => ['ChatGPT (OpenAI)', 'platform.openai.com → API keys.', 'openai_api_key', 'sk-…', $openaiKeySaved, 'OpenAI API key'],
        ];
    @endphp

    <div class="grid gap-6 lg:grid-cols-[220px_minmax(0,1fr)]">
        {{-- Secciones (como un menú de ajustes) y accesos a las demás configuraciones de la plataforma --}}
        <nav class="card h-fit p-2 lg:sticky lg:top-20" aria-label="{{ __('Settings sections') }}">
            <p class="px-3 pb-1 pt-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">{{ __('Settings') }}</p>
            @foreach ($sections as $id => [$label, $icon])
                <a href="#{{ $id }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900">
                    <x-ui.icon :name="$icon" class="size-4 opacity-70" />{{ __($label) }}
                </a>
            @endforeach
            <p class="mt-2 border-t border-slate-100 px-3 pb-1 pt-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400">{{ __('More settings') }}</p>
            @foreach ([['Apple / Google Wallet', 'admin.wallet', 'wallet'], ['Branding & SEO', 'admin.branding.edit', 'share'], ['Countries & currencies', 'admin.locations.index', 'globe'], ['Plans', 'admin.plans.index', 'credit']] as [$label, $route, $icon])
                <a href="{{ route($route) }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-slate-600 hover:bg-slate-50 hover:text-slate-900">
                    <x-ui.icon :name="$icon" class="size-4 opacity-70" />{{ __($label) }}
                </a>
            @endforeach
        </nav>

        <form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-6" data-ai-settings>
            @csrf @method('PUT')

            <section id="general" class="card scroll-mt-24 p-6">
                <h2 class="text-base font-semibold text-slate-900">{{ __('General') }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ __('Language, support contact and free trial for new businesses.') }}</p>
                <div class="mt-5 grid gap-5 sm:grid-cols-2">
                    <x-ui.select name="default_locale" :label="__('Default language')" :options="available_locales()" :value="$values['default_locale'] ?? default_locale()" class="sm:col-span-2"
                                 :help="__('For visitors, new users and new businesses. Everyone can switch language from the menu; each business chooses the language of its cards and messages.')" />
                    <x-ui.input name="support_email" type="email" :label="__('Support email')" :value="$values['support_email']" class="sm:col-span-2" :help="__('Shown as the contact on the public site (also in llms.txt).')" />
                    <x-ui.select name="trial_plan_code" :label="__('Free trial plan')" :options="$plans" :value="$values['trial_plan_code']" :placeholder="__('First active plan')" />
                    <x-ui.input name="trial_days" type="number" min="0" max="90" :label="__('Trial days (empty = plan default)')" :value="$values['trial_days']" />
                    <x-ui.textarea name="status_message" :label="__('Service status notice')" :value="$values['status_message']" class="sm:col-span-2" :help="__('Shown to businesses (e.g. scheduled maintenance).')" />
                </div>
            </section>

            <section id="legal" class="card scroll-mt-24 p-6">
                <h2 class="text-base font-semibold text-slate-900">{{ __('Legal details') }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ __('They appear in the site terms, privacy, cookie and refund pages. While any of them is missing, those pages are shown as a template.') }}</p>
                <div class="mt-5 grid gap-5 sm:grid-cols-2">
                    <x-ui.input name="legal_name" :label="__('Legal name')" :value="$values['legal_name']" maxlength="150" />
                    <x-ui.input name="legal_rtn" label="RTN" :value="$values['legal_rtn']" maxlength="16" inputmode="numeric" :help="__('14 digits, with or without dashes.')" />
                    <x-ui.input name="legal_address" :label="__('Registered address')" :value="$values['legal_address']" maxlength="255" class="sm:col-span-2" />
                    <x-ui.input name="legal_email" type="email" :label="__('Email for legal and privacy matters')" :value="$values['legal_email']" maxlength="150" />
                    <x-ui.input name="legal_updated_at" type="date" :label="__('Documents last updated')" :value="$values['legal_updated_at']" />
                </div>
            </section>

            <section id="payments" class="card scroll-mt-24 p-6">
                <h2 class="text-base font-semibold text-slate-900">{{ __('PayPal payments') }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ __('Businesses pay for their plan (in USD) from Plan & billing with their PayPal account or with a debit or credit card inside PayPal. Card details go to PayPal: they are not stored here.') }}</p>
                <x-ui.switch name="paypal_enabled" class="mt-5" :checked="(bool) $values['paypal_enabled']" :label="__('Charge plans through PayPal')" :description="__('Shows the PayPal button in Plan & billing.')" />
                <div class="mt-5 grid gap-5 rounded-xl border border-slate-200 bg-slate-50/50 p-4 sm:grid-cols-2">
                    <x-ui.select name="paypal_mode" :label="__('Environment')" :options="['sandbox' => __('Sandbox (testing)'), 'live' => __('Live (production)')]" :value="$values['paypal_mode'] ?? 'sandbox'" />
                    <x-ui.input name="paypal_client_id" label="Client ID" :value="$values['paypal_client_id']" maxlength="200" autocomplete="off" />
                    <x-ui.input name="paypal_secret" type="password" label="Secret" maxlength="200" autocomplete="new-password" class="sm:col-span-2"
                                :placeholder="$paypalSecretSaved ? __('•••••••• secret saved (leave empty to keep it)') : null"
                                :help="__('developer.paypal.com → Apps & Credentials → create a REST app and copy the Client ID and the Secret. Use Sandbox with test accounts before switching to Live.')" />
                </div>
            </section>

            <section id="assistant" class="card scroll-mt-24 p-6">
                <h2 class="text-base font-semibold text-slate-900">{{ __('AI Assistant') }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ __('Adds “Assistant” to the business dashboard and to the mobile app: it answers how-to questions with the public documentation and suggests ideas for their program. Choose the provider; each question is billed to that account, with a cap of 60 questions per day per business.') }}</p>
                <x-ui.switch name="ai_enabled" class="mt-5" :checked="(bool) $values['ai_enabled']" :label="__('Show the assistant in the dashboard and the app')"
                             :description="__('Business users with the “View dashboard and metrics” permission see it.')" />

                <p class="field-label mt-6">{{ __('Active provider') }}</p>
                <div class="mt-2 grid gap-4 md:grid-cols-2" role="radiogroup" aria-label="{{ __('Active provider') }}">
                    @foreach ($providers as $key => [$name, $where, , , $saved])
                        <label class="block cursor-pointer rounded-xl border border-slate-200 p-4 transition hover:border-slate-300 has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50/40 has-[:checked]:ring-2 has-[:checked]:ring-brand-500/20">
                            <span class="flex items-center justify-between gap-3">
                                <span class="flex items-center gap-2"><input type="radio" name="ai_provider" value="{{ $key }}" @checked($provider === $key) class="size-4 text-brand-600 focus:ring-brand-600">
                                    <span class="font-semibold text-slate-900">{{ $name }}</span></span>
                                <x-ui.badge :color="$saved ? 'green' : 'slate'">{{ $saved ? __('Key saved') : __('No key') }}</x-ui.badge>
                            </span>
                            <span class="mt-1 block text-xs text-slate-500">{{ __('Get the key at :where', ['where' => $where]) }}</span>
                        </label>
                    @endforeach
                </div>

                {{-- Un bloque por proveedor: con JavaScript solo se ve el del proveedor activo; sin JavaScript se ven ambos. --}}
                @foreach ($providers as $key => [$name, , $field, $placeholder, $saved, $keyLabel])
                    <div class="mt-5 rounded-xl border border-slate-200 bg-slate-50/50 p-4" data-provider-panel="{{ $key }}">
                        <p class="text-sm font-semibold text-slate-900">{{ $name }}</p>
                        <div class="mt-3 grid gap-5 sm:grid-cols-2">
                            <x-ui.input :name="$field" type="password" :label="__($keyLabel)" maxlength="300" autocomplete="new-password"
                                        :placeholder="$saved ? __('•••••••• key saved (leave empty to keep it)') : $placeholder"
                                        :help="__('Stored encrypted and never shown again.')" />
                            <x-ui.select :name="$key.'_model'" :label="__('Model')" :options="array_map('__', \App\Assistant\HelpAssistant::MODELS[$key])"
                                         :value="old($key.'_model', \App\Assistant\HelpAssistant::model($key))"
                                         :help="__('The first one is recommended: good answers at a reasonable cost.')" />
                        </div>
                    </div>
                @endforeach
            </section>

            <div class="sticky bottom-4 z-10 flex justify-end">
                <button class="btn-primary btn-lg shadow-lg">{{ __('Save settings') }}</button>
            </div>
        </form>
    </div>
</x-layouts.admin>
