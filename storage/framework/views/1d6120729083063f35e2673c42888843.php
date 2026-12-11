
<!doctype html>
<html lang="<?php echo e(str_replace('_', '-', app()->getLocale())); ?>">
<head>
    
    <?php echo $__env->make('partials.head', ['title' => __('API documentation'), 'indexable' => $docs !== null,
        'description' => __(':platform REST API v1 reference: customers, cards, purchases, redemptions, webhooks and MCP server for AI assistants, with examples and the OpenAPI specification.', ['platform' => platform_name()])], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</head>
<body class="bg-white text-slate-800">
<div data-api-docs class="docs-root">
    <a href="#contenido" class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:shadow-lg"><?php echo e(__('Skip to content')); ?></a>

    <header class="docs-topbar">
        <?php if($docs): ?>
            <button type="button" class="docs-icon-btn" data-docs-drawer-toggle aria-controls="docs-sidebar" aria-expanded="false" aria-label="<?php echo e(__('Open the API index')); ?>">
                <?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => 'menu']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'menu']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $attributes = $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $component = $__componentOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?>
            </button>
        <?php endif; ?>
        <a href="<?php echo e(route('landing')); ?>" class="flex shrink-0 items-center gap-2 font-semibold text-ink">
            <?php if (isset($component)) { $__componentOriginal282477a66be4db050d8fe3eab27ef4c6 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal282477a66be4db050d8fe3eab27ef4c6 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.brand-mark','data' => ['name' => false,'size' => 'size-7','class' => 'shrink-0 text-xs','ariaHidden' => 'true']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('brand-mark'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(false),'size' => 'size-7','class' => 'shrink-0 text-xs','aria-hidden' => 'true']); ?>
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
            <span class="sr-only sm:not-sr-only"><?php echo e(platform_name()); ?></span>
        </a>
        <span class="hidden text-slate-300 lg:inline" aria-hidden="true">/</span>
        <span class="hidden shrink-0 text-sm font-medium text-slate-600 lg:inline">API<?php echo e(! empty($docs['version']) ? ' v'.$docs['version'] : ''); ?></span>
        
        <nav class="docs-links" aria-label="<?php echo e(__('Site')); ?>">
            <a href="<?php echo e(route('landing')); ?>"><?php echo e(__('Home')); ?></a>
            <a href="<?php echo e(route('landing')); ?>#precios"><?php echo e(__('Pricing')); ?></a>
            <a href="<?php echo e(route('agency')); ?>"><?php echo e(__('Agencies')); ?></a>
            <a href="<?php echo e(route('docs.api')); ?>" aria-current="page">API</a>
            <span class="docs-links-sep" aria-hidden="true"></span>
            <a href="<?php echo e($specUrl); ?>" download="openapi.json"><?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => 'download','class' => 'size-4']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'download','class' => 'size-4']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $attributes = $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $component = $__componentOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?> <?php echo e(__('Download OpenAPI')); ?></a>
            <a href="<?php echo e(route('app.developers.index')); ?>"><?php echo e(__('My API keys')); ?></a>
        </nav>
        <?php if (isset($component)) { $__componentOriginal7b69d71eac2771bb6249ff4d7cc262ee = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal7b69d71eac2771bb6249ff4d7cc262ee = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.locale-switcher','data' => ['compact' => true,'class' => 'shrink-0 text-sm text-slate-600']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('locale-switcher'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['compact' => true,'class' => 'shrink-0 text-sm text-slate-600']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal7b69d71eac2771bb6249ff4d7cc262ee)): ?>
<?php $attributes = $__attributesOriginal7b69d71eac2771bb6249ff4d7cc262ee; ?>
<?php unset($__attributesOriginal7b69d71eac2771bb6249ff4d7cc262ee); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal7b69d71eac2771bb6249ff4d7cc262ee)): ?>
<?php $component = $__componentOriginal7b69d71eac2771bb6249ff4d7cc262ee; ?>
<?php unset($__componentOriginal7b69d71eac2771bb6249ff4d7cc262ee); ?>
<?php endif; ?>
        <a href="<?php echo e(route('landing')); ?>#crear" class="btn shrink-0 whitespace-nowrap bg-ink text-white hover:bg-slate-700"><?php echo e(__('Create my card')); ?></a>
    </header>

    <div class="docs-layout">
        <?php if($docs): ?>
            <?php echo $__env->make('docs.partials.sidebar', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <div class="docs-backdrop" data-docs-backdrop hidden></div>
        <?php endif; ?>

        <main id="contenido" class="docs-main" tabindex="-1">
            <?php if($error): ?>
                <section class="mx-auto max-w-xl px-4 py-24 text-center" role="alert">
                    <span class="mx-auto grid size-12 place-items-center rounded-2xl bg-amber-100 text-amber-700"><?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => 'alert','class' => 'size-6']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'alert','class' => 'size-6']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $attributes = $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $component = $__componentOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?></span>
                    <h1 class="mt-5 text-2xl font-semibold tracking-tight text-ink"><?php echo e(__('The documentation is not available right now')); ?></h1>
                    <p class="mt-3 text-slate-600"><?php echo e($error); ?> <?php echo e(__('We are looking into it; meanwhile you can download the specification or go back to the home page.')); ?></p>
                    <div class="mt-6 flex flex-wrap justify-center gap-3">
                        <a href="<?php echo e($specUrl); ?>" class="btn-secondary"><?php echo e(__('Download OpenAPI')); ?></a>
                        <a href="<?php echo e(url('/')); ?>" class="btn bg-ink text-white hover:bg-slate-700"><?php echo e(__('Back to home')); ?></a>
                    </div>
                </section>
            <?php else: ?>
                <?php echo $__env->make('docs.partials.intro', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

                
                <?php echo $docs['html']; ?>


                <footer class="docs-row">
                    <div class="docs-center py-10 text-sm text-slate-500">
                        © <?php echo e(date('Y')); ?> <?php echo e(platform_name()); ?> ·
                        <a href="<?php echo e($specUrl); ?>" class="font-medium text-brand-700 underline-offset-2 hover:underline">openapi.json</a>
                    </div>
                    <div class="docs-dark" aria-hidden="true"></div>
                </footer>
            <?php endif; ?>
        </main>
    </div>
</div>
<?php if ($__env->exists('partials.analytics')) echo $__env->make('partials.analytics', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</body>
</html>
<?php /**PATH /var/www/fidelia/resources/views/docs/api.blade.php ENDPATH**/ ?>