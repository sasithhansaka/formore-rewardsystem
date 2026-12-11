
<?php use \App\Support\Brand; ?>
<?php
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
?>
<?php if (isset($component)) { $__componentOriginalc8c9fd5d7827a77a31381de67195f0c3 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalc8c9fd5d7827a77a31381de67195f0c3 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.layouts.admin','data' => ['title' => __('Branding & SEO')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('layouts.admin'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Branding & SEO'))]); ?>
    <?php if (isset($component)) { $__componentOriginal91a231a9270579fa1ae9246bd51fb785 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal91a231a9270579fa1ae9246bd51fb785 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.page-header','data' => ['title' => __('Branding & SEO'),'description' => __('Platform name, tagline and images (dashboard, public site and emails), and how the site appears in search engines, social networks and AI search engines.')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.page-header'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Branding & SEO')),'description' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Platform name, tagline and images (dashboard, public site and emails), and how the site appears in search engines, social networks and AI search engines.'))]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal91a231a9270579fa1ae9246bd51fb785)): ?>
<?php $attributes = $__attributesOriginal91a231a9270579fa1ae9246bd51fb785; ?>
<?php unset($__attributesOriginal91a231a9270579fa1ae9246bd51fb785); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal91a231a9270579fa1ae9246bd51fb785)): ?>
<?php $component = $__componentOriginal91a231a9270579fa1ae9246bd51fb785; ?>
<?php unset($__componentOriginal91a231a9270579fa1ae9246bd51fb785); ?>
<?php endif; ?>

    <form method="POST" action="<?php echo e(route('admin.branding.update')); ?>" enctype="multipart/form-data" class="grid max-w-4xl gap-6" data-branding>
        <?php echo csrf_field(); ?> <?php echo method_field('PUT'); ?>

        <section class="card card-body grid gap-5 sm:grid-cols-2" aria-labelledby="marca-title">
            <h2 id="marca-title" class="font-semibold text-slate-900 sm:col-span-2"><?php echo e(__('Identity')); ?></h2>
            <?php if (isset($component)) { $__componentOriginal65bd7e7dbd93cec773ad6501ce127e46 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal65bd7e7dbd93cec773ad6501ce127e46 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.input','data' => ['name' => 'platform_name','label' => __('Platform name'),'value' => $values['platform_name'] ?? platform_name(),'maxlength' => '60','required' => true,'help' => __('Site title and the name shown in the dashboard, emails and passes.')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.input'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'platform_name','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Platform name')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($values['platform_name'] ?? platform_name()),'maxlength' => '60','required' => true,'help' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Site title and the name shown in the dashboard, emails and passes.'))]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal65bd7e7dbd93cec773ad6501ce127e46)): ?>
<?php $attributes = $__attributesOriginal65bd7e7dbd93cec773ad6501ce127e46; ?>
<?php unset($__attributesOriginal65bd7e7dbd93cec773ad6501ce127e46); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal65bd7e7dbd93cec773ad6501ce127e46)): ?>
<?php $component = $__componentOriginal65bd7e7dbd93cec773ad6501ce127e46; ?>
<?php unset($__componentOriginal65bd7e7dbd93cec773ad6501ce127e46); ?>
<?php endif; ?>
            <div>
                <?php if (isset($component)) { $__componentOriginal65bd7e7dbd93cec773ad6501ce127e46 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal65bd7e7dbd93cec773ad6501ce127e46 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.input','data' => ['name' => 'platform_tagline','label' => __('Tagline'),'value' => $values['platform_tagline'],'maxlength' => '120','placeholder' => __(Brand::DEFAULT_TAGLINE),'help' => __('Short phrase that goes with the brand, for example in the site footer.')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.input'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'platform_tagline','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Tagline')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($values['platform_tagline']),'maxlength' => '120','placeholder' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__(Brand::DEFAULT_TAGLINE)),'help' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Short phrase that goes with the brand, for example in the site footer.'))]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal65bd7e7dbd93cec773ad6501ce127e46)): ?>
<?php $attributes = $__attributesOriginal65bd7e7dbd93cec773ad6501ce127e46; ?>
<?php unset($__attributesOriginal65bd7e7dbd93cec773ad6501ce127e46); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal65bd7e7dbd93cec773ad6501ce127e46)): ?>
<?php $component = $__componentOriginal65bd7e7dbd93cec773ad6501ce127e46; ?>
<?php unset($__componentOriginal65bd7e7dbd93cec773ad6501ce127e46); ?>
<?php endif; ?>
                <p class="mt-1 text-right text-xs text-slate-500"><span data-counter="f_platform_tagline">0</span> / 120</p>
            </div>
        </section>

        <section class="card card-body" aria-labelledby="imagenes-title">
            <h2 id="imagenes-title" class="font-semibold text-slate-900"><?php echo e(__('Images')); ?></h2>
            <p class="mt-1 text-sm text-slate-500"><?php echo e(__('PNG, JPG or WebP (ICO also for the favicon). SVG is not accepted for security reasons. Uploading a new image deletes the previous one.')); ?></p>
            <div class="mt-5 grid gap-6 lg:grid-cols-3">
                <?php $__currentLoopData = $images; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $field => [$label, $current, $fallback, $accept, $help]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div class="flex flex-col gap-3">
                        <label for="f_<?php echo e($field); ?>" class="field-label"><?php echo e($label); ?></label>
                        <div class="<?php echo \Illuminate\Support\Arr::toCssClasses(['grid place-items-center rounded-xl bg-slate-100 p-4 ring-1 ring-slate-200', 'h-32' => $field !== 'og_image']); ?>">
                            <?php if($field === 'logo' && ! $current): ?>
                                <?php if (isset($component)) { $__componentOriginal282477a66be4db050d8fe3eab27ef4c6 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal282477a66be4db050d8fe3eab27ef4c6 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.brand-mark','data' => ['size' => 'size-16','name' => false,'class' => 'text-3xl','dataPreviewFallback' => 'logo']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('brand-mark'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['size' => 'size-16','name' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(false),'class' => 'text-3xl','data-preview-fallback' => 'logo']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal282477a66be4db050d8fe3eab27ef4c6)): ?>
<?php $attributes = $__attributesOriginal282477a66be4db050d8fe3eab27ef4c6; ?>
<?php unset($__attributesOriginal282477a66be4db050d8fe3eab27ef4c6); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal282477a66be4db050d8fe3eab27ef4c6)): ?>
<?php $component = $__componentOriginal282477a66be4db050d8fe3eab27ef4c6; ?>
<?php unset($__componentOriginal282477a66be4db050d8fe3eab27ef4c6); ?>
<?php endif; ?>
                            <?php endif; ?>
                            <img src="<?php echo e($current ?? $fallback); ?>" alt="<?php echo e(__('Preview: :image', ['image' => mb_strtolower($label)])); ?>" data-preview="<?php echo e($field); ?>" <?php if(! ($current ?? $fallback)): ?> hidden <?php endif; ?>
                                 class="<?php echo \Illuminate\Support\Arr::toCssClasses(['rounded-lg', 'size-16 object-contain' => $field !== 'og_image', 'aspect-[1200/630] w-full object-cover' => $field === 'og_image']); ?>">
                        </div>
                        <input id="f_<?php echo e($field); ?>" type="file" name="<?php echo e($field); ?>" accept="<?php echo e($accept); ?>" class="<?php echo e($file); ?>" data-preview-input
                               aria-describedby="f_<?php echo e($field); ?>_help" <?php $__errorArgs = [$field];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> aria-invalid="true" <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>>
                        <?php $__errorArgs = [$field];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="field-error"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        <p id="f_<?php echo e($field); ?>_help" class="field-help"><?php echo e($help); ?></p>
                        <?php if($current): ?>
                            <?php if (isset($component)) { $__componentOriginala40cc9faf0a70b4042aba6747c772818 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginala40cc9faf0a70b4042aba6747c772818 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.checkbox','data' => ['name' => 'remove[]','value' => $field,'label' => __('Remove current :image', ['image' => mb_strtolower($label)])]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.checkbox'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'remove[]','value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($field),'label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Remove current :image', ['image' => mb_strtolower($label)]))]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginala40cc9faf0a70b4042aba6747c772818)): ?>
<?php $attributes = $__attributesOriginala40cc9faf0a70b4042aba6747c772818; ?>
<?php unset($__attributesOriginala40cc9faf0a70b4042aba6747c772818); ?>
<?php endif; ?>
<?php if (isset($__componentOriginala40cc9faf0a70b4042aba6747c772818)): ?>
<?php $component = $__componentOriginala40cc9faf0a70b4042aba6747c772818; ?>
<?php unset($__componentOriginala40cc9faf0a70b4042aba6747c772818); ?>
<?php endif; ?>
                        <?php else: ?>
                            <p class="text-xs text-slate-500"><?php echo e($fallback ? __('The default image is used for now.') : __('The first letter is used for now.')); ?></p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        </section>

        <section class="card card-body grid gap-6 lg:grid-cols-2" aria-labelledby="seo-title">
            <div class="grid content-start gap-5">
                <div>
                    <h2 id="seo-title" class="font-semibold text-slate-900"><?php echo e(__('Search engines and shared links')); ?></h2>
                    <p class="mt-1 text-sm text-slate-500"><?php echo e(__('The description is used on the home page and on pages that do not have their own.')); ?></p>
                </div>
                <div>
                    <?php if (isset($component)) { $__componentOriginal62d1193389a71cd99ff302a00abbf991 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal62d1193389a71cd99ff302a00abbf991 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.textarea','data' => ['name' => 'seo_description','label' => __('Search engine description'),'value' => $values['seo_description'],'maxlength' => '160','rows' => '4','placeholder' => __(Brand::DEFAULT_DESCRIPTION),'help' => __('Between 120 and 160 characters. Empty = the default one.')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.textarea'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'seo_description','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Search engine description')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($values['seo_description']),'maxlength' => '160','rows' => '4','placeholder' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__(Brand::DEFAULT_DESCRIPTION)),'help' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Between 120 and 160 characters. Empty = the default one.'))]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal62d1193389a71cd99ff302a00abbf991)): ?>
<?php $attributes = $__attributesOriginal62d1193389a71cd99ff302a00abbf991; ?>
<?php unset($__attributesOriginal62d1193389a71cd99ff302a00abbf991); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal62d1193389a71cd99ff302a00abbf991)): ?>
<?php $component = $__componentOriginal62d1193389a71cd99ff302a00abbf991; ?>
<?php unset($__componentOriginal62d1193389a71cd99ff302a00abbf991); ?>
<?php endif; ?>
                    <p class="mt-1 text-right text-xs text-slate-500"><span data-counter="f_seo_description">0</span> / 160</p>
                </div>
                <?php if (isset($component)) { $__componentOriginal65bd7e7dbd93cec773ad6501ce127e46 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal65bd7e7dbd93cec773ad6501ce127e46 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.input','data' => ['name' => 'seo_keywords','label' => __('Keywords (optional)'),'value' => $values['seo_keywords'],'maxlength' => '255','placeholder' => __('loyalty card, points program, Apple Wallet'),'help' => __('Comma-separated. Google does not use them for ranking; other search engines may read them.')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.input'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'seo_keywords','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Keywords (optional)')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($values['seo_keywords']),'maxlength' => '255','placeholder' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('loyalty card, points program, Apple Wallet')),'help' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Comma-separated. Google does not use them for ranking; other search engines may read them.'))]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal65bd7e7dbd93cec773ad6501ce127e46)): ?>
<?php $attributes = $__attributesOriginal65bd7e7dbd93cec773ad6501ce127e46; ?>
<?php unset($__attributesOriginal65bd7e7dbd93cec773ad6501ce127e46); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal65bd7e7dbd93cec773ad6501ce127e46)): ?>
<?php $component = $__componentOriginal65bd7e7dbd93cec773ad6501ce127e46; ?>
<?php unset($__componentOriginal65bd7e7dbd93cec773ad6501ce127e46); ?>
<?php endif; ?>
            </div>
            <figure>
                <figcaption class="field-label"><?php echo e(__('Preview when sharing the home page')); ?></figcaption>
                <div class="overflow-hidden rounded-xl bg-white ring-1 ring-slate-200">
                    <img src="<?php echo e(Brand::shareImageUrl()); ?>" alt="" data-preview="og_image" class="aspect-[1200/630] w-full bg-slate-100 object-cover">
                    <div class="border-t border-slate-200 bg-slate-50 px-4 py-3">
                        <p class="truncate text-xs uppercase tracking-wide text-slate-500"><?php echo e(parse_url(url('/'), PHP_URL_HOST)); ?></p>
                        <p class="mt-0.5 truncate font-semibold text-slate-900" data-share-title><?php echo e(platform_name()); ?></p>
                        <p class="mt-0.5 line-clamp-2 text-sm text-slate-600" data-share-description data-default="<?php echo e(__(Brand::DEFAULT_DESCRIPTION)); ?>"><?php echo e(Brand::description()); ?></p>
                    </div>
                </div>
                <p class="mt-2 text-xs text-slate-500"><?php echo e(__('Each network builds its card its own way and keeps a copy for a while: a change may take time to show on links already shared.')); ?></p>
            </figure>
        </section>

        <section class="card card-body" aria-labelledby="redes-title">
            <h2 id="redes-title" class="font-semibold text-slate-900"><?php echo e(__('Social media profiles')); ?></h2>
            <p class="mt-1 text-sm text-slate-500"><?php echo e(__('Optional. They appear in the site footer and in the structured data (sameAs) so search engines and AI assistants link those profiles to the brand.')); ?></p>
            <div class="mt-5 grid gap-5 sm:grid-cols-2">
                <?php $__currentLoopData = Brand::SOCIAL; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $network => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php if (isset($component)) { $__componentOriginal65bd7e7dbd93cec773ad6501ce127e46 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal65bd7e7dbd93cec773ad6501ce127e46 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.input','data' => ['name' => 'social['.$network.']','type' => 'url','label' => $label,'value' => $social[$network] ?? null,'maxlength' => '255','placeholder' => 'https://','inputmode' => 'url']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.input'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute('social['.$network.']'),'type' => 'url','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($label),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($social[$network] ?? null),'maxlength' => '255','placeholder' => 'https://','inputmode' => 'url']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal65bd7e7dbd93cec773ad6501ce127e46)): ?>
<?php $attributes = $__attributesOriginal65bd7e7dbd93cec773ad6501ce127e46; ?>
<?php unset($__attributesOriginal65bd7e7dbd93cec773ad6501ce127e46); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal65bd7e7dbd93cec773ad6501ce127e46)): ?>
<?php $component = $__componentOriginal65bd7e7dbd93cec773ad6501ce127e46; ?>
<?php unset($__componentOriginal65bd7e7dbd93cec773ad6501ce127e46); ?>
<?php endif; ?>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        </section>

        <section class="card card-body" aria-labelledby="ia-title">
            <h2 id="ia-title" class="font-semibold text-slate-900"><?php echo e(__('AI search engines')); ?></h2>
            <div class="mt-4">
                <?php if (isset($component)) { $__componentOriginala40cc9faf0a70b4042aba6747c772818 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginala40cc9faf0a70b4042aba6747c772818 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.checkbox','data' => ['name' => 'seo_allow_ai','label' => __('Allow AI crawlers'),'checked' => $allowAi,'help' => __('Lets ChatGPT, Claude, Perplexity, Gemini and others read the public site to cite it in their answers. If you uncheck it, robots.txt asks them not to crawl the site; known crawlers respect this request, but it is not a block.')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.checkbox'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'seo_allow_ai','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Allow AI crawlers')),'checked' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($allowAi),'help' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Lets ChatGPT, Claude, Perplexity, Gemini and others read the public site to cite it in their answers. If you uncheck it, robots.txt asks them not to crawl the site; known crawlers respect this request, but it is not a block.'))]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginala40cc9faf0a70b4042aba6747c772818)): ?>
<?php $attributes = $__attributesOriginala40cc9faf0a70b4042aba6747c772818; ?>
<?php unset($__attributesOriginala40cc9faf0a70b4042aba6747c772818); ?>
<?php endif; ?>
<?php if (isset($__componentOriginala40cc9faf0a70b4042aba6747c772818)): ?>
<?php $component = $__componentOriginala40cc9faf0a70b4042aba6747c772818; ?>
<?php unset($__componentOriginala40cc9faf0a70b4042aba6747c772818); ?>
<?php endif; ?>
            </div>
            <p class="mt-3 text-xs text-slate-500"><?php echo e(__('Crawlers included: :list. The dashboard, the login and customer cards are never crawled.', ['list' => implode(', ', Brand::AI_CRAWLERS)])); ?></p>
            <p class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-sm font-medium">
                <a href="<?php echo e(url('robots.txt')); ?>" target="_blank" rel="noopener" class="text-brand-700 hover:underline"><?php echo e(__('View :file', ['file' => 'robots.txt'])); ?></a>
                <a href="<?php echo e(url('llms.txt')); ?>" target="_blank" rel="noopener" class="text-brand-700 hover:underline"><?php echo e(__('View :file', ['file' => 'llms.txt'])); ?></a>
                <a href="<?php echo e(url('llms-full.txt')); ?>" target="_blank" rel="noopener" class="text-brand-700 hover:underline"><?php echo e(__('View :file', ['file' => 'llms-full.txt'])); ?></a>
            </p>
        </section>

        <div><button class="btn-primary"><?php echo e(__('Save')); ?></button></div>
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
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalc8c9fd5d7827a77a31381de67195f0c3)): ?>
<?php $attributes = $__attributesOriginalc8c9fd5d7827a77a31381de67195f0c3; ?>
<?php unset($__attributesOriginalc8c9fd5d7827a77a31381de67195f0c3); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalc8c9fd5d7827a77a31381de67195f0c3)): ?>
<?php $component = $__componentOriginalc8c9fd5d7827a77a31381de67195f0c3; ?>
<?php unset($__componentOriginalc8c9fd5d7827a77a31381de67195f0c3); ?>
<?php endif; ?>
<?php /**PATH /var/www/fidelia/resources/views/admin/branding.blade.php ENDPATH**/ ?>