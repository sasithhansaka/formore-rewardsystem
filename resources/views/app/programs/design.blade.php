<x-layouts.app :title="__('Card design')">
    <x-ui.page-header :title="__('Design: :name', ['name' => $program->name])" :description="__('Changes show live. When you save, cards already issued in Apple Wallet and Google Wallet are updated.')" :back="route('app.programs.show', $program)">
        <x-slot:actions>
            <x-ui.badge color="slate">{{ __('Version :version', ['version' => $program->design_version]) }}</x-ui.badge>
            @if ($program->status !== 'active')
                <form method="POST" action="{{ route('app.programs.status', $program) }}">@csrf<input type="hidden" name="status" value="active"><button class="btn-primary">{{ __('Publish program') }}</button></form>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    @php
        $value = fn ($key, $default = null) => old($key, $program->designValue($key) ?? $default);
        $fileClass = 'block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-brand-700';
        // Mismos valores por defecto que la imagen real de sellos: guardar sin tocar los colores no cambia nada.
        $stampStyle = \App\Wallet\StampStrip::style($program);
        // Se conservan las claves de old() para que cada error (links.{clave}.url) quede en su fila.
        $links = array_filter((array) old('links', $program->designValue('links') ?: [['label' => '', 'url' => '']]), 'is_array');
        $str = fn ($v) => is_scalar($v) ? (string) $v : '';
    @endphp

    <div class="grid gap-6 lg:grid-cols-[1fr_380px]">
        <form method="POST" action="{{ route('app.programs.design', $program) }}" enctype="multipart/form-data" data-designer class="min-w-0 space-y-6">
            @csrf @method('PUT')

            <div class="card card-body space-y-4" role="radiogroup" aria-labelledby="code_title">
                <div>
                    <h2 id="code_title" class="font-semibold text-slate-900">{{ __('Code') }}</h2>
                    <p class="text-sm text-slate-500">{{ __('The code your team scans to stamp or redeem.') }}</p>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach (['qr' => [__('QR (recommended)'), __('Square. Any camera and the scanning app can read it.')], 'pdf417' => ['PDF417', __('Elongated. Useful if your register scanners only read this format.')]] as $format => [$title, $text])
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-300 p-4 has-checked:border-brand-600 has-checked:ring-1 has-checked:ring-brand-600">
                            <input type="radio" name="barcode_format" value="{{ $format }}" data-preview="barcode_format" class="mt-1 size-4 text-brand-600 focus:ring-brand-600" @checked($value('barcode_format', 'qr') === $format)>
                            <span><span class="block text-sm font-semibold text-slate-900">{{ $title }}</span><span class="block text-xs text-slate-500">{{ $text }}</span></span>
                        </label>
                    @endforeach
                </div>
                @error('barcode_format')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <div class="card card-body space-y-5">
                <h2 class="font-semibold text-slate-900">{{ __('Colors') }}</h2>
                <div class="grid gap-4 sm:grid-cols-3">
                    @foreach (['background_color' => __('Background'), 'foreground_color' => __('Text'), 'label_color' => __('Labels')] as $key => $label)
                        <div>
                            <label for="c_{{ $key }}" class="field-label">{{ $label }}</label>
                            <div class="flex items-center gap-2">
                                <input id="c_{{ $key }}" type="color" name="{{ $key }}" value="{{ $value($key) }}" data-preview="{{ $key }}" class="h-10 w-14 cursor-pointer rounded-lg border border-slate-300 bg-white p-1">
                                <code class="text-xs text-slate-500" data-hex>{{ $value($key) }}</code>
                            </div>
                            @error($key)<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                    @endforeach
                </div>
                <p class="text-xs text-slate-500">{{ __('Tip: use high contrast between background and text so the pass is readable outdoors.') }}</p>
            </div>

            <div class="card card-body space-y-5">
                <h2 class="font-semibold text-slate-900">{{ __('Wording') }}</h2>
                <x-ui.input name="logo_text" :label="__('Text next to the logo')" :value="$program->designValue('logo_text')" maxlength="30" data-preview="logo_text" />
                <x-ui.input name="header_message" :label="__('Featured message (optional)')" :value="$program->designValue('header_message')" maxlength="60" data-preview="header_message" :help="__('E.g. “2-for-1 on Fridays”. Changing it sends a notification to the customer’s phone.')" />
                <x-ui.textarea name="back_text" :label="__('Info on the back of the pass')" :value="$program->designValue('back_text')" rows="3" :help="__('Hours, address, social media. The program terms are added automatically.')" />
            </div>

            <div class="card card-body space-y-5">
                <h2 class="font-semibold text-slate-900">{{ __('Images') }}</h2>
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="logo" class="field-label">{{ __('Logo (PNG or JPG)') }}</label>
                        <input id="logo" type="file" name="logo" accept="image/png,image/jpeg" data-preview-image="logo" class="{{ $fileClass }}">
                        @error('logo')<p class="field-error">{{ $message }}</p>@else<p class="field-help">{{ __('Min. 160×50 px, max. 1 MB. Transparent background recommended.') }}</p>@enderror
                    </div>
                    <div>
                        <label for="icon" class="field-label">{{ __('Square icon (PNG or JPG)') }}</label>
                        <input id="icon" type="file" name="icon" accept="image/png,image/jpeg" data-preview-image="icon" class="{{ $fileClass }}">
                        @error('icon')<p class="field-error">{{ $message }}</p>@else<p class="field-help">{{ __('Min. 87×87 px, max. 1 MB. It appears in notifications and, in Google Wallet, inside a circle. If you don’t upload one, the logo is used.') }}</p>@enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="strip" class="field-label">{{ __('Strip / main image') }}</label>
                        <input id="strip" type="file" name="strip" accept="image/png,image/jpeg" data-preview-image="strip" class="{{ $fileClass }}">
                        @error('strip')<p class="field-error">{{ $message }}</p>@else<p class="field-help">{{ __('Ratio ~3:1, min. 750×246 px (ideal 1125×369). Apple: strip; Google: main image.') }}{{ $program->type === 'stamps' ? ' '.__('On stamp cards it sits in the background under the stamps.') : '' }}</p>@enderror
                        @if ($program->designValue('strip_path'))<x-ui.checkbox name="remove_strip" :label="__('Remove the current strip')" class="mt-2" />@endif
                    </div>
                </div>
            </div>

            @if ($program->type === 'stamps')
                <div class="card card-body space-y-5">
                    <div>
                        <h2 class="font-semibold text-slate-900">{{ __('Stamps') }}</h2>
                        <p class="text-sm text-slate-500">{!! __('Choose how each stamp looks. The number of stamps is changed in <a href=":url" class="font-medium text-brand-700 hover:underline">Rules</a>.', ['url' => e(route('app.programs.edit', $program))]) !!}</p>
                    </div>
                    @foreach (['stamp_icon_active' => __('Earned stamp icon'), 'stamp_icon_inactive' => __('Pending stamp icon')] as $key => $label)
                        <fieldset>
                            <legend class="field-label">{{ $label }}</legend>
                            <div class="flex flex-wrap gap-2">
                                @foreach (\App\Support\StampIcons::keys() as $icon)
                                    <label class="cursor-pointer" title="{{ __(\App\Support\StampIcons::LABELS[$icon] ?? $icon) }}">
                                        <input type="radio" name="{{ $key }}" value="{{ $icon }}" data-preview="{{ $key }}" class="peer sr-only" @checked($value($key, $stampStyle[$key === 'stamp_icon_active' ? 'icon_active' : 'icon_inactive']) === $icon)>
                                        <span class="grid size-11 place-items-center rounded-xl border border-slate-300 bg-white peer-checked:border-brand-600 peer-checked:bg-brand-50 peer-checked:ring-2 peer-checked:ring-brand-600 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand-600 [&_svg]:size-6">
                                            {!! \App\Support\StampIcons::svg($icon, '#0F172A', 24) !!}<span class="sr-only">{{ __(\App\Support\StampIcons::LABELS[$icon] ?? $icon) }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                            @error($key)<p class="field-error">{{ $message }}</p>@enderror
                        </fieldset>
                    @endforeach
                </div>

                <div class="card card-body space-y-5">
                    <h2 class="font-semibold text-slate-900">{{ __('Stamp colors') }}</h2>
                    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach (['stamp_area_color' => [__('Stamp area background'), 'area'], 'stamp_bg_color' => [__('Background of each stamp'), 'bg'], 'stamp_border_color' => [__('Stamp outline'), 'border'], 'stamp_active_color' => [__('Earned stamp'), 'active'], 'stamp_inactive_color' => [__('Pending stamp'), 'inactive']] as $key => [$label, $styleKey])
                            <div>
                                <label for="c_{{ $key }}" class="field-label">{{ $label }}</label>
                                <div class="flex items-center gap-2">
                                    <input id="c_{{ $key }}" type="color" name="{{ $key }}" value="{{ $value($key, $stampStyle[$styleKey]) }}" data-preview="{{ $key }}" class="h-10 w-14 cursor-pointer rounded-lg border border-slate-300 bg-white p-1">
                                    <code class="text-xs text-slate-500" data-hex>{{ $value($key, $stampStyle[$styleKey]) }}</code>
                                </div>
                                @error($key)<p class="field-error">{{ $message }}</p>@enderror
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="card card-body space-y-5">
                <div>
                    <h2 class="font-semibold text-slate-900">{{ __('Visible fields') }}</h2>
                    <p class="text-sm text-slate-500">{{ __('Two details shown on the front of the card. The preview shows them with sample data.') }}</p>
                </div>
                @foreach (['field_1' => __('Field 1'), 'field_2' => __('Field 2')] as $key => $label)
                    @php $field = $program->designValue($key) ?? []; @endphp
                    <div class="grid gap-3 sm:grid-cols-2">
                        <x-ui.select :name="$key.'[source]'" :label="$label" :options="collect($fieldSources)->map(fn ($l) => __($l))" :value="$field['source'] ?? 'default'" />
                        <x-ui.input :name="$key.'[label]'" :label="__('Label for :field (optional)', ['field' => mb_strtolower($label)])" :value="$field['label'] ?? ''" maxlength="20" :placeholder="__('E.g.: Your stamps')" />
                    </div>
                @endforeach
            </div>

            <div class="card card-body space-y-4" data-links>
                <div>
                    <h2 class="font-semibold text-slate-900">{{ __('Links') }}</h2>
                    <p class="text-sm text-slate-500">{{ __('Up to 5 links on the back of the pass: WhatsApp, Instagram, your website… https:// addresses only.') }}</p>
                </div>
                <div class="space-y-3" data-links-list>
                    @foreach ($links + ['__i__' => ['label' => '', 'url' => '']] as $i => $link)
                        @if ($i === '__i__')<template data-link-template>@endif
                        <div class="grid gap-2 sm:grid-cols-[1fr_2fr_auto] sm:items-start" data-link-row>
                            <div>
                                <label for="link_{{ $i }}_label" class="sr-only">{{ __('Link text') }}</label>
                                <input id="link_{{ $i }}_label" name="links[{{ $i }}][label]" value="{{ $str($link['label'] ?? '') }}" maxlength="30" placeholder="Instagram" class="field-input" @error("links.$i.label") aria-invalid="true" @enderror>
                                @error("links.$i.label")<p class="field-error">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="link_{{ $i }}_url" class="sr-only">{{ __('Link address (https)') }}</label>
                                <input id="link_{{ $i }}_url" type="url" name="links[{{ $i }}][url]" value="{{ $str($link['url'] ?? '') }}" maxlength="255" placeholder="{{ __('https://instagram.com/yourbusiness') }}" class="field-input" @error("links.$i.url") aria-invalid="true" @enderror>
                                @error("links.$i.url")<p class="field-error">{{ $message }}</p>@enderror
                            </div>
                            <button type="button" class="btn-ghost justify-self-end" data-link-remove aria-label="{{ __('Remove link') }}"><x-ui.icon name="trash" class="size-4" /></button>
                        </div>
                        @if ($i === '__i__')</template>@endif
                    @endforeach
                </div>
                @error('links')<p class="field-error">{{ $message }}</p>@enderror
                <button type="button" class="btn-secondary" data-link-add><x-ui.icon name="plus" class="size-4" /> {{ __('Add link') }}</button>
            </div>

            <div class="card card-body space-y-5">
                <h2 class="font-semibold text-slate-900">{{ __('Terms') }}</h2>
                <x-ui.input name="terms_url" type="url" :label="__('Link to your full terms (optional)')" :value="$program->designValue('terms_url')" maxlength="255" :placeholder="__('https://yourbusiness.com/terms')" :help="__('Shown on the back next to the program terms (edited in Rules).')" />
            </div>

            <div class="card card-body text-sm">
                <h2 class="font-semibold text-slate-900">{{ __('What can be changed after issuing?') }}</h2>
                <div class="mt-3 grid gap-4 sm:grid-cols-2">
                    <div class="rounded-xl bg-emerald-50 p-4 text-emerald-900">
                        <p class="font-semibold">{{ __('Updates on issued cards') }}</p>
                        <ul class="mt-2 list-disc space-y-1 pl-4 text-xs"><li>{{ __('Colors, logo, icon, strip and text') }}</li><li>{{ __('Balance, stamps, tier, rewards') }}</li><li>{{ __('Featured message, back and links') }}</li><li>{{ __('Branch locations (Apple)') }}</li></ul>
                    </div>
                    <div class="rounded-xl bg-slate-100 p-4 text-slate-700">
                        <p class="font-semibold">{{ __('Can’t be changed') }}</p>
                        <ul class="mt-2 list-disc space-y-1 pl-4 text-xs"><li>{{ __('Program type') }}</li><li>{{ __('Card number (QR / serial)') }}</li><li>{{ __('Pass type identifier (Apple) and issuer/class (Google)') }}</li><li>{{ __('Pass format (storeCard / loyalty)') }}</li></ul>
                    </div>
                </div>
            </div>

            <div class="flex justify-end"><button class="btn-primary btn-lg">{{ __('Save design') }}</button></div>
        </form>

        <aside class="lg:sticky lg:top-24 lg:self-start">
            <div class="card card-body">
                <div class="mb-4 flex gap-6 border-b border-slate-200">
                    <button type="button" class="tab tab-active" data-preview-platform="apple">Apple Wallet</button>
                    <button type="button" class="tab" data-preview-platform="google">Google Wallet</button>
                </div>
                <x-ui.pass-preview :program="$program" live />
                <p class="mt-4 text-center text-xs text-slate-500">{{ __('Approximate view with sample data. Each operating system applies its own final style.') }}</p>
            </div>
        </aside>
    </div>
</x-layouts.app>
