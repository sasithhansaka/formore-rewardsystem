{{-- Marca y SEO (superadmin). Guarda en platform_settings; ver App\Http\Controllers\Admin\BrandingController. --}}
@use('App\Support\Brand')
@php
    $images = [
        // campo => [título, URL actual, vista previa sin imagen, accept, ayuda]
        'logo' => ['Logo', Brand::logoUrl(), null, 'image/png,image/jpeg,image/webp',
            __('Square or nearly square, ideally a PNG with a transparent background. 64 to 2000 px per side and up to 1 MB. Without a logo, the first letter of the name is shown.')],
        'favicon' => ['Favicon', Brand::faviconUrl(), asset('favicon.svg'), 'image/png,image/jpeg,image/webp,image/x-icon,.ico',
            __('Icon for the browser tab and the phone home-screen shortcut. Square: 512 × 512 px PNG or ICO, up to 512 KB.')],
        'og_image' => [__('Social sharing image'), Brand::ogImageUrl(), asset('images/brand/og-default.png'), 'image/png,image/jpeg,image/webp',
            __('Shown when a site link is shared on WhatsApp, Facebook, LinkedIn or X. Recommended 1200 × 630 px, PNG or JPG, up to 2 MB.')],
    ];
    $file = 'block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-brand-700';
@endphp
<x-layouts.admin :title="__('Branding & SEO')">
    <x-ui.page-header :title="__('Branding & SEO')" :description="__('Platform name, tagline and images (dashboard, public site and emails), and how the site appears in search engines, social networks and AI search engines.')" />

    <form method="POST" action="{{ route('admin.branding.update') }}" enctype="multipart/form-data" class="grid max-w-4xl gap-6" data-branding>
        @csrf @method('PUT')

        <section class="card card-body grid gap-5 sm:grid-cols-2" aria-labelledby="marca-title">
            <h2 id="marca-title" class="font-semibold text-slate-900 sm:col-span-2">{{ __('Identity') }}</h2>
            <x-ui.input name="platform_name" :label="__('Platform name')" :value="$values['platform_name'] ?? platform_name()" maxlength="60" required
                        :help="__('Site title and the name shown in the dashboard, emails and passes.')" />
            <div>
                <x-ui.input name="platform_tagline" :label="__('Tagline')" :value="$values['platform_tagline']" maxlength="120" :placeholder="__(Brand::DEFAULT_TAGLINE)"
                            :help="__('Short phrase that goes with the brand, for example in the site footer.')" />
                <p class="mt-1 text-right text-xs text-slate-500"><span data-counter="f_platform_tagline">0</span> / 120</p>
            </div>
        </section>

        <section class="card card-body" aria-labelledby="imagenes-title">
            <h2 id="imagenes-title" class="font-semibold text-slate-900">{{ __('Images') }}</h2>
            <p class="mt-1 text-sm text-slate-500">{{ __('PNG, JPG or WebP (ICO also for the favicon). SVG is not accepted for security reasons. Uploading a new image deletes the previous one.') }}</p>
            <div class="mt-5 grid gap-6 lg:grid-cols-3">
                @foreach ($images as $field => [$label, $current, $fallback, $accept, $help])
                    <div class="flex flex-col gap-3">
                        <label for="f_{{ $field }}" class="field-label">{{ $label }}</label>
                        <div @class(['grid place-items-center rounded-xl bg-slate-100 p-4 ring-1 ring-slate-200', 'h-32' => $field !== 'og_image'])>
                            @if ($field === 'logo' && ! $current)
                                <x-brand-mark size="size-16" :name="false" class="text-3xl" data-preview-fallback="logo" />
                            @endif
                            <img src="{{ $current ?? $fallback }}" alt="{{ __('Preview: :image', ['image' => mb_strtolower($label)]) }}" data-preview="{{ $field }}" @if (! ($current ?? $fallback)) hidden @endif
                                 @class(['rounded-lg', 'size-16 object-contain' => $field !== 'og_image', 'aspect-[1200/630] w-full object-cover' => $field === 'og_image'])>
                        </div>
                        <input id="f_{{ $field }}" type="file" name="{{ $field }}" accept="{{ $accept }}" class="{{ $file }}" data-preview-input
                               aria-describedby="f_{{ $field }}_help" @error($field) aria-invalid="true" @enderror>
                        @error($field)<p class="field-error">{{ $message }}</p>@enderror
                        <p id="f_{{ $field }}_help" class="field-help">{{ $help }}</p>
                        @if ($current)
                            <x-ui.checkbox name="remove[]" :value="$field" :label="__('Remove current :image', ['image' => mb_strtolower($label)])" />
                        @else
                            <p class="text-xs text-slate-500">{{ $fallback ? __('The default image is used for now.') : __('The first letter is used for now.') }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>

        <section class="card card-body grid gap-6 lg:grid-cols-2" aria-labelledby="seo-title">
            <div class="grid content-start gap-5">
                <div>
                    <h2 id="seo-title" class="font-semibold text-slate-900">{{ __('Search engines and shared links') }}</h2>
                    <p class="mt-1 text-sm text-slate-500">{{ __('The description is used on the home page and on pages that do not have their own.') }}</p>
                </div>
                <div>
                    <x-ui.textarea name="seo_description" :label="__('Search engine description')" :value="$values['seo_description']" maxlength="160" rows="4"
                                   :placeholder="__(Brand::DEFAULT_DESCRIPTION)" :help="__('Between 120 and 160 characters. Empty = the default one.')" />
                    <p class="mt-1 text-right text-xs text-slate-500"><span data-counter="f_seo_description">0</span> / 160</p>
                </div>
                <x-ui.input name="seo_keywords" :label="__('Keywords (optional)')" :value="$values['seo_keywords']" maxlength="255"
                            :placeholder="__('loyalty card, points program, Apple Wallet')" :help="__('Comma-separated. Google does not use them for ranking; other search engines may read them.')" />
            </div>
            <figure>
                <figcaption class="field-label">{{ __('Preview when sharing the home page') }}</figcaption>
                <div class="overflow-hidden rounded-xl bg-white ring-1 ring-slate-200">
                    <img src="{{ Brand::shareImageUrl() }}" alt="" data-preview="og_image" class="aspect-[1200/630] w-full bg-slate-100 object-cover">
                    <div class="border-t border-slate-200 bg-slate-50 px-4 py-3">
                        <p class="truncate text-xs uppercase tracking-wide text-slate-500">{{ parse_url(url('/'), PHP_URL_HOST) }}</p>
                        <p class="mt-0.5 truncate font-semibold text-slate-900" data-share-title>{{ platform_name() }}</p>
                        <p class="mt-0.5 line-clamp-2 text-sm text-slate-600" data-share-description data-default="{{ __(Brand::DEFAULT_DESCRIPTION) }}">{{ Brand::description() }}</p>
                    </div>
                </div>
                <p class="mt-2 text-xs text-slate-500">{{ __('Each network builds its card its own way and keeps a copy for a while: a change may take time to show on links already shared.') }}</p>
            </figure>
        </section>

        <section class="card card-body" aria-labelledby="redes-title">
            <h2 id="redes-title" class="font-semibold text-slate-900">{{ __('Social media profiles') }}</h2>
            <p class="mt-1 text-sm text-slate-500">{{ __('Optional. They appear in the site footer and in the structured data (sameAs) so search engines and AI assistants link those profiles to the brand.') }}</p>
            <div class="mt-5 grid gap-5 sm:grid-cols-2">
                @foreach (Brand::SOCIAL as $network => $label)
                    <x-ui.input :name="'social['.$network.']'" type="url" :label="$label" :value="$social[$network] ?? null" maxlength="255" placeholder="https://" inputmode="url" />
                @endforeach
            </div>
        </section>

        <section class="card card-body" aria-labelledby="ia-title">
            <h2 id="ia-title" class="font-semibold text-slate-900">{{ __('AI search engines') }}</h2>
            <div class="mt-4">
                <x-ui.checkbox name="seo_allow_ai" :label="__('Allow AI crawlers')" :checked="$allowAi"
                               :help="__('Lets ChatGPT, Claude, Perplexity, Gemini and others read the public site to cite it in their answers. If you uncheck it, robots.txt asks them not to crawl the site; known crawlers respect this request, but it is not a block.')" />
            </div>
            <p class="mt-3 text-xs text-slate-500">{{ __('Crawlers included: :list. The dashboard, the login and customer cards are never crawled.', ['list' => implode(', ', Brand::AI_CRAWLERS)]) }}</p>
            <p class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-sm font-medium">
                <a href="{{ url('robots.txt') }}" target="_blank" rel="noopener" class="text-brand-700 hover:underline">{{ __('View :file', ['file' => 'robots.txt']) }}</a>
                <a href="{{ url('llms.txt') }}" target="_blank" rel="noopener" class="text-brand-700 hover:underline">{{ __('View :file', ['file' => 'llms.txt']) }}</a>
                <a href="{{ url('llms-full.txt') }}" target="_blank" rel="noopener" class="text-brand-700 hover:underline">{{ __('View :file', ['file' => 'llms-full.txt']) }}</a>
            </p>
        </section>

        <div><button class="btn-primary">{{ __('Save') }}</button></div>
    </form>

    <script>
        // Vista previa local de las imágenes elegidas, contadores de caracteres y textos de la tarjeta compartida.
        (() => {
            const form = document.querySelector('[data-branding]');
            form.querySelectorAll('[data-preview-input]').forEach((input) => input.addEventListener('change', () => {
                const file = input.files[0];
                if (!file) return;
                const url = URL.createObjectURL(file);
                form.querySelectorAll(`[data-preview="${input.name}"]`).forEach((img) => { img.src = url; img.hidden = false; });
                form.querySelector(`[data-preview-fallback="${input.name}"]`)?.remove();
            }));
            const bind = (id, apply) => {
                const field = document.getElementById(id);
                if (!field) return;
                const update = () => apply(field.value);
                field.addEventListener('input', update);
                update();
            };
            form.querySelectorAll('[data-counter]').forEach((el) => bind(el.dataset.counter, (v) => { el.textContent = v.length; }));
            const title = form.querySelector('[data-share-title]');
            const description = form.querySelector('[data-share-description]');
            bind('f_platform_name', (v) => { title.textContent = v.trim() || title.textContent; });
            bind('f_seo_description', (v) => { description.textContent = v.trim() || description.dataset.default; });
        })();
    </script>
</x-layouts.admin>
