
<?php ($social = \App\Support\Brand::socialLinks()); ?>
<footer class="mt-10 border-t border-slate-200 bg-slate-200/50">
    <div class="mx-auto max-w-6xl px-4 py-10 text-sm text-slate-600 sm:px-6">
        <div class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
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
                <p class="mt-2 max-w-md"><?php echo e(\App\Support\Brand::tagline()); ?></p>
            </div>
            <?php if($social): ?>
                <ul aria-label="<?php echo e(__('Social media')); ?>" class="flex flex-wrap gap-x-5 gap-y-2 font-medium text-slate-900">
                    <?php $__currentLoopData = $social; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $network => $url): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <li><a href="<?php echo e($url); ?>" rel="me noopener" class="hover:underline"><?php echo e(\App\Support\Brand::SOCIAL[$network]); ?></a></li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </ul>
            <?php endif; ?>
        </div>
        <nav aria-label="<?php echo e(__('Legal links')); ?>" class="flex flex-wrap gap-x-6 gap-y-2 font-medium text-slate-900">
            <a href="<?php echo e(route('legal', 'terminos')); ?>" class="hover:underline"><?php echo e(__('Terms and conditions')); ?></a>
            <a href="<?php echo e(route('legal', 'privacidad')); ?>" class="hover:underline"><?php echo e(__('Privacy policy')); ?></a>
            <a href="<?php echo e(route('legal', 'cookies')); ?>" class="hover:underline"><?php echo e(__('Cookie policy')); ?></a>
            <a href="<?php echo e(route('legal', 'reembolsos')); ?>" class="hover:underline"><?php echo e(__('Refunds')); ?></a>
            <a href="<?php echo e(route('agency')); ?>" class="hover:underline"><?php echo e(__('Agencies')); ?></a>
            <a href="<?php echo e(route('tutorials')); ?>" class="hover:underline"><?php echo e(__('Tutorials')); ?></a>
            <a href="<?php echo e(route('guides')); ?>" class="hover:underline"><?php echo e(__('Documentation')); ?></a>
            <a href="<?php echo e(route('docs.api')); ?>" class="hover:underline"><?php echo e(__('API documentation')); ?></a>
            <a href="<?php echo e(route('changelog')); ?>" class="hover:underline"><?php echo e(__('Changelog')); ?></a>
        </nav>
        <p class="mt-6 max-w-4xl text-xs leading-relaxed">
            <?php echo e(__('This site shows no ads and uses no social media pixels or third-party analytics tools. We measure visits with our own pseudonymous analytics: no tracking cookies, your IP is never stored in analytics, and we honor “Do Not Track”. We only use the cookies needed to keep you signed in and protect forms (CSRF). Fonts load from fonts.bunny.net, which uses no cookies. Your browser storage keeps track of whether you’ve seen the cookie notice and the card you’re building, so you don’t lose it.')); ?>

            <a href="<?php echo e(route('legal', 'cookies')); ?>" class="underline underline-offset-2 hover:text-slate-900"><?php echo e(__('Cookie policy')); ?></a>.
        </p>
        <p class="mt-3 text-xs">
            <?php echo e(__('Apple Wallet is a trademark of Apple Inc. Google Wallet is a trademark of Google LLC.')); ?>

            © <?php echo e(date('Y')); ?> <?php echo e(platform_name()); ?>.
        </p>
        <?php if (isset($component)) { $__componentOriginal7b69d71eac2771bb6249ff4d7cc262ee = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal7b69d71eac2771bb6249ff4d7cc262ee = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.locale-switcher','data' => ['up' => true,'class' => 'mt-3 w-fit text-xs']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('locale-switcher'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['up' => true,'class' => 'mt-3 w-fit text-xs']); ?>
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
    </div>
</footer>
<?php /**PATH /var/www/fidelia/resources/views/landing/partials/footer.blade.php ENDPATH**/ ?>