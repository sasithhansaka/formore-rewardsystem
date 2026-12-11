
<?php if(session('impersonator')): ?>
    <div class="flex flex-wrap items-center gap-3 bg-rose-600 px-4 py-2 text-sm font-medium text-white sm:px-8" role="status">
        <?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => 'shield']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'shield']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $attributes = $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $component = $__componentOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?> <?php echo e(__('You signed in as :name (:email) from the superadmin console. Everything you do is recorded in the audit log under your user.', ['name' => auth()->user()->name, 'email' => auth()->user()->email])); ?>

        <form method="POST" action="<?php echo e(route('impersonate.leave')); ?>" class="ml-auto"><?php echo csrf_field(); ?><button class="rounded-md bg-white/15 px-2.5 py-1 underline-offset-2 hover:bg-white/25 hover:underline"><?php echo e(__('Back to superadmin')); ?></button></form>
    </div>
<?php endif; ?>
<?php /**PATH /var/www/fidelia/resources/views/partials/impersonation-banner.blade.php ENDPATH**/ ?>