
<?php
    $home = request()->routeIs('landing');
    $anchor = fn (string $id) => ($home ? '' : route('landing')).'#'.$id;
    $ctaHref = ($ctaHref ?? null) ?: (request()->routeIs('landing', 'agency') ? '#crear' : $anchor('crear'));
    $cta = ($cta ?? null) ?: __('Create my card');
    $defaultLinks = [
        [__('How it works'), $anchor('como'), false],
        [__('Cards'), $anchor('tipos'), false],
        [__('Pricing'), $anchor('precios'), false],
        [__('Tutorials'), route('tutorials'), request()->routeIs('tutorials')],
        [__('Documentation'), route('guides'), request()->routeIs('guides*')],
        [__('Agencies'), route('agency'), request()->routeIs('agency')],
        ['API', route('docs.api'), request()->routeIs('docs.api')],
    ];
    $custom = isset($links) && filled((string) $links);
?>
<header class="pointer-events-none fixed inset-x-0 top-3 z-50 px-3 sm:top-4 sm:px-4" data-mk-nav>
    <nav aria-label="<?php echo e(__('Main')); ?>" class="pointer-events-auto relative mx-auto flex max-w-5xl items-center xl:max-w-6xl gap-2 rounded-2xl bg-white/80 py-2 pl-3 pr-2 shadow-[0_8px_30px_-12px_rgba(15,23,42,.25)] ring-1 ring-slate-900/5 backdrop-blur-xl sm:pl-4">
        <a href="<?php echo e(route('landing')); ?>" class="flex min-w-0 items-center rounded-lg py-1 pr-2 text-sm tracking-tight">
            <?php if (isset($component)) { $__componentOriginal282477a66be4db050d8fe3eab27ef4c6 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal282477a66be4db050d8fe3eab27ef4c6 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.brand-mark','data' => ['size' => 'size-8','text' => 'text-base']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('brand-mark'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['size' => 'size-8','text' => 'text-base']); ?>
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
        </a>

        <div class="mx-auto hidden items-center gap-1 text-sm text-slate-600 xl:flex [&_a]:rounded-lg [&_a]:whitespace-nowrap [&_a]:px-3 [&_a]:py-2 [&_a]:transition [&_a:hover]:bg-slate-900/5 [&_a:hover]:text-slate-900 [&_a[aria-current]]:font-medium [&_a[aria-current]]:text-slate-900">
            <?php if($custom): ?>
                <?php echo e($links); ?>

            <?php else: ?>
                <?php $__currentLoopData = $defaultLinks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$label, $href, $current]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <a href="<?php echo e($href); ?>" <?php if($current): ?> aria-current="page" <?php endif; ?>><?php echo e($label); ?></a>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            <?php endif; ?>
        </div>

        <div class="ml-auto flex items-center gap-1.5 xl:ml-0">
            <?php if (isset($component)) { $__componentOriginal7b69d71eac2771bb6249ff4d7cc262ee = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal7b69d71eac2771bb6249ff4d7cc262ee = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.locale-switcher','data' => ['compact' => true,'class' => 'px-2 text-xs text-slate-600']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('locale-switcher'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['compact' => true,'class' => 'px-2 text-xs text-slate-600']); ?>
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
            <?php if(auth()->guard()->check()): ?>
                <a href="<?php echo e(route('home')); ?>" class="hidden rounded-xl px-3 py-2.5 text-sm font-medium whitespace-nowrap text-slate-700 transition hover:bg-slate-900/5 sm:inline-flex"><?php echo e(__('Go to my dashboard')); ?></a>
            <?php else: ?>
                <a href="<?php echo e(route('login')); ?>" class="hidden rounded-xl px-3 py-2.5 text-sm font-medium whitespace-nowrap text-slate-700 transition hover:bg-slate-900/5 sm:inline-flex"><?php echo e(__('Log in')); ?></a>
            <?php endif; ?>
            <a href="<?php echo e($ctaHref); ?>" class="inline-flex items-center rounded-xl bg-ink px-3.5 py-2.5 text-sm font-semibold whitespace-nowrap text-white shadow-sm transition hover:bg-slate-700 sm:px-4"><?php echo e($cta); ?></a>

            
            <details class="group xl:hidden" data-mk-menu>
                <summary class="grid size-10 cursor-pointer list-none place-items-center rounded-xl text-slate-700 transition hover:bg-slate-900/5 [&::-webkit-details-marker]:hidden" aria-label="<?php echo e(__('Menu')); ?>">
                    <?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => 'menu','class' => 'size-6 group-open:hidden']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'menu','class' => 'size-6 group-open:hidden']); ?>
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
                    <?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => 'x','class' => 'hidden size-6 group-open:block']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'x','class' => 'hidden size-6 group-open:block']); ?>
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
                </summary>
                <div class="absolute inset-x-0 top-full mt-2 flex flex-col gap-1 rounded-2xl bg-white p-2 text-base text-slate-700 shadow-xl ring-1 ring-slate-900/5 [&_a]:rounded-xl [&_a]:px-4 [&_a]:py-3 [&_a:hover]:bg-slate-100 [&_a[aria-current]]:font-semibold [&_a[aria-current]]:text-slate-900">
                    <?php if($custom): ?>
                        <?php echo e($links); ?>

                    <?php else: ?>
                        <?php $__currentLoopData = $defaultLinks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$label, $href, $current]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <a href="<?php echo e($href); ?>" <?php if($current): ?> aria-current="page" <?php endif; ?>><?php echo e($label); ?></a>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    <?php endif; ?>
                    <hr class="my-1 border-slate-100">
                    <?php if(auth()->guard()->check()): ?>
                        <a href="<?php echo e(route('home')); ?>"><?php echo e(__('Go to my dashboard')); ?></a>
                    <?php else: ?>
                        <a href="<?php echo e(route('login')); ?>"><?php echo e(__('Log in')); ?></a>
                    <?php endif; ?>
                </div>
            </details>
        </div>
    </nav>
</header>
<?php /**PATH /var/www/fidelia/resources/views/landing/partials/nav.blade.php ENDPATH**/ ?>