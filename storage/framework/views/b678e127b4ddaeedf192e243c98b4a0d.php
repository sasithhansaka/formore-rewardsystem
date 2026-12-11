<?php if (isset($component)) { $__componentOriginal5863877a5171c196453bfa0bd807e410 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal5863877a5171c196453bfa0bd807e410 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.layouts.app','data' => ['title' => __('QR and links')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('layouts.app'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('QR and links'))]); ?>
    <?php
        // Con ?src= (constructor de abajo) todos los enlaces y QR de la página llevan la etiqueta de origen.
        $url = $program->enrollmentUrl(array_filter(['src' => $src]));
        $text = __('Get your :program card from :business here: ', ['program' => $program->name, 'business' => tenant()->name]);
    ?>
    <?php if (isset($component)) { $__componentOriginal91a231a9270579fa1ae9246bd51fb785 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal91a231a9270579fa1ae9246bd51fb785 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.page-header','data' => ['title' => __('Share your card'),'description' => __('Your customers scan the QR or open the link, sign up in seconds and save the card to their Wallet.'),'back' => route('app.programs.show', $program)]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.page-header'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Share your card')),'description' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Your customers scan the QR or open the link, sign up in seconds and save the card to their Wallet.')),'back' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route('app.programs.show', $program))]); ?>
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

    <?php if(! $program->isActive()): ?>
        <div class="mb-6 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900 ring-1 ring-amber-200"><?php echo e(__('The program isn’t active: the sign-up page will show that it isn’t available yet.')); ?></div>
    <?php endif; ?>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="card card-body text-center">
            <h2 class="font-semibold text-slate-900"><?php echo e(__('General QR')); ?></h2>
            <div class="mx-auto mt-4 w-56 rounded-xl bg-white p-3 ring-1 ring-slate-200 [&_svg]:h-auto [&_svg]:w-full"><?php echo \App\Support\Qr::svg($url, 220); ?></div>
            <a href="<?php echo e(route('app.programs.qr', [$program] + array_filter(['src' => $src]))); ?>" class="btn-secondary mt-4"><?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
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
<?php endif; ?> <?php echo e(__('Download SVG for printing')); ?></a>
        </div>

        <div class="card card-body space-y-5 lg:col-span-2">
            <div>
                <label class="field-label" for="enroll_url"><?php echo e(__('Sign-up link')); ?></label>
                <div class="flex gap-2">
                    <input id="enroll_url" class="field-input font-mono text-xs" value="<?php echo e($url); ?>" readonly>
                    <button type="button" class="btn-secondary" data-copy="<?php echo e($url); ?>"><?php echo e(__('Copy')); ?></button>
                </div>
            </div>
            <div>
                <p class="field-label"><?php echo e(__('Share')); ?></p>
                <div class="flex flex-wrap gap-2">
                    <a class="btn-secondary" target="_blank" rel="noopener" href="https://wa.me/?text=<?php echo e(urlencode($text.$url)); ?>">WhatsApp</a>
                    <a class="btn-secondary" href="mailto:?subject=<?php echo e(rawurlencode($program->name)); ?>&body=<?php echo e(rawurlencode($text.$url)); ?>"><?php echo e(__('Email')); ?></a>
                    <a class="btn-secondary" target="_blank" rel="noopener" href="https://www.facebook.com/sharer/sharer.php?u=<?php echo e(urlencode($url)); ?>">Facebook</a>
                    <a class="btn-secondary" target="_blank" rel="noopener" href="https://x.com/intent/post?text=<?php echo e(urlencode($text)); ?>&url=<?php echo e(urlencode($url)); ?>">X</a>
                </div>
            </div>
            <form method="GET" action="<?php echo e(route('app.programs.share', $program)); ?>" class="rounded-xl bg-slate-50 p-4 text-sm text-slate-600">
                <p class="font-medium text-slate-800"><?php echo e(__('Track where sign-ups come from')); ?></p>
                <p class="mt-1"><?php echo __('Choose or type a tag and every link and QR on this page will carry it (<code class="rounded bg-white px-1">?src=</code>). Use a different link per channel: the source is saved on each customer’s profile.'); ?></p>
                <div class="mt-3 flex flex-wrap items-end gap-2">
                    <div class="min-w-0 flex-1">
                        <label for="src" class="sr-only"><?php echo e(__('Source tag')); ?></label>
                        <input id="src" name="src" value="<?php echo e($src); ?>" maxlength="40" placeholder="<?php echo e(__('instagram, flyer, radio…')); ?>" class="field-input">
                    </div>
                    <button class="btn-secondary"><?php echo e(__('Apply tag')); ?></button>
                    <?php if($src): ?><a href="<?php echo e(route('app.programs.share', $program)); ?>" class="btn-ghost"><?php echo e(__('Remove')); ?></a><?php endif; ?>
                </div>
                <div class="mt-3 flex flex-wrap gap-2">
                    <?php $__currentLoopData = ['instagram', 'facebook', 'whatsapp', 'volante']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tag): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <a href="<?php echo e(route('app.programs.share', [$program, 'src' => $tag])); ?>" class="rounded-full bg-white px-3 py-1 text-xs font-medium ring-1 <?php echo e($src === $tag ? 'text-brand-700 ring-brand-600' : 'text-slate-600 ring-slate-200 hover:text-slate-900'); ?>" <?php if($src === $tag): ?> aria-current="true" <?php endif; ?>><?php echo e($tag); ?></a>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
                <?php if($src): ?><p class="mt-3 text-xs text-slate-500"><?php echo e(__('Links and QR codes with the tag “:src”. Customers who sign up with them will show the source “Public form · :src”.', ['src' => $src])); ?></p><?php endif; ?>
            </form>
        </div>
    </div>

    <div class="card mt-6 overflow-hidden">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="font-semibold text-slate-900"><?php echo e(__('QR per branch')); ?></h2>
            <p class="text-xs text-slate-500"><?php echo e(__('The customer is linked to the branch where they signed up (useful for per-branch reports and campaigns).')); ?></p>
        </div>
        <div class="grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-4">
            <?php $__empty_1 = true; $__currentLoopData = $branches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $branch): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <?php $branchUrl = $program->enrollmentUrl(array_filter(['b' => $branch->code, 'src' => $src])); ?>
                <div class="rounded-xl border border-slate-200 p-4 text-center">
                    <p class="font-medium text-slate-900"><?php echo e($branch->name); ?></p>
                    <div class="mx-auto mt-3 w-32 [&_svg]:h-auto [&_svg]:w-full"><?php echo \App\Support\Qr::svg($branchUrl, 128); ?></div>
                    <div class="mt-3 flex justify-center gap-2">
                        <a href="<?php echo e(route('app.programs.qr', [$program, 'b' => $branch->code] + array_filter(['src' => $src]))); ?>" class="btn-ghost text-xs"><?php echo e(__('Download')); ?></a>
                        <button type="button" class="btn-ghost text-xs" data-copy="<?php echo e($branchUrl); ?>"><?php echo e(__('Copy link')); ?></button>
                    </div>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <p class="text-sm text-slate-500"><?php echo e(__('There are no active branches.')); ?></p>
            <?php endif; ?>
        </div>
    </div>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal5863877a5171c196453bfa0bd807e410)): ?>
<?php $attributes = $__attributesOriginal5863877a5171c196453bfa0bd807e410; ?>
<?php unset($__attributesOriginal5863877a5171c196453bfa0bd807e410); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal5863877a5171c196453bfa0bd807e410)): ?>
<?php $component = $__componentOriginal5863877a5171c196453bfa0bd807e410; ?>
<?php unset($__componentOriginal5863877a5171c196453bfa0bd807e410); ?>
<?php endif; ?>
<?php /**PATH /var/www/fidelia/resources/views/app/programs/share.blade.php ENDPATH**/ ?>