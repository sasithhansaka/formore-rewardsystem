<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['title' => null]));

foreach ($attributes->all() as $__key => $__value) {
    if (in_array($__key, $__propNames)) {
        $$__key = $$__key ?? $__value;
    } else {
        $__newAttributes[$__key] = $__value;
    }
}

$attributes = new \Illuminate\View\ComponentAttributeBag($__newAttributes);

unset($__propNames);
unset($__newAttributes);

foreach (array_filter((['title' => null]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>
<?php
    $tenant = tenant();
    $subscription = $tenant?->subscription;
?>
<?php if (isset($component)) { $__componentOriginalbd26f90b0e8ad6cc54a49c99a73eac08 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalbd26f90b0e8ad6cc54a49c99a73eac08 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.layouts.panel','data' => ['title' => $title,'nav' => App\Support\Navigation::merchant(auth()->user()),'subtitle' => $tenant?->name]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('layouts.panel'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($title),'nav' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(App\Support\Navigation::merchant(auth()->user())),'subtitle' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($tenant?->name)]); ?>
     <?php $__env->slot('header', null, []); ?> <?php echo e($title); ?> <?php $__env->endSlot(); ?>
     <?php $__env->slot('headerRight', null, []); ?> 
        <?php if (isset($component)) { $__componentOriginal2fbf52fea5f21f1987f8eea463e69c85 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal2fbf52fea5f21f1987f8eea463e69c85 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.header-tools','data' => ['links' => App\Support\Navigation::quickLinks(auth()->user(), false)]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('header-tools'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['links' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(App\Support\Navigation::quickLinks(auth()->user(), false))]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal2fbf52fea5f21f1987f8eea463e69c85)): ?>
<?php $attributes = $__attributesOriginal2fbf52fea5f21f1987f8eea463e69c85; ?>
<?php unset($__attributesOriginal2fbf52fea5f21f1987f8eea463e69c85); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal2fbf52fea5f21f1987f8eea463e69c85)): ?>
<?php $component = $__componentOriginal2fbf52fea5f21f1987f8eea463e69c85; ?>
<?php unset($__componentOriginal2fbf52fea5f21f1987f8eea463e69c85); ?>
<?php endif; ?>
        <?php if($subscription): ?>
            <a href="<?php echo e(auth()->user()->can('billing.manage') ? route('app.billing') : '#'); ?>" class="hidden items-center gap-2 rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-700 sm:inline-flex">
                <?php echo e($subscription->plan->name); ?>

                <?php if (isset($component)) { $__componentOriginalab7baa01105b3dfe1e0cf1dfc58879b4 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalab7baa01105b3dfe1e0cf1dfc58879b4 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.badge','data' => ['color' => $subscription->isOperational() ? 'green' : 'red']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.badge'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['color' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($subscription->isOperational() ? 'green' : 'red')]); ?><?php echo e(__($subscription->statusLabel())); ?> <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalab7baa01105b3dfe1e0cf1dfc58879b4)): ?>
<?php $attributes = $__attributesOriginalab7baa01105b3dfe1e0cf1dfc58879b4; ?>
<?php unset($__attributesOriginalab7baa01105b3dfe1e0cf1dfc58879b4); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalab7baa01105b3dfe1e0cf1dfc58879b4)): ?>
<?php $component = $__componentOriginalab7baa01105b3dfe1e0cf1dfc58879b4; ?>
<?php unset($__componentOriginalab7baa01105b3dfe1e0cf1dfc58879b4); ?>
<?php endif; ?>
            </a>
        <?php endif; ?>
     <?php $__env->endSlot(); ?>
     <?php $__env->slot('banner', null, []); ?> 
        <?php if($actingTenant ?? null): ?>
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 bg-sky-700 px-4 py-2 text-sm font-medium text-white sm:px-8" role="status">
                <?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => 'building','class' => 'size-5 shrink-0']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'building','class' => 'size-5 shrink-0']); ?>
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
                <span><?php echo e(__('You are managing “:business” from your agency.', ['business' => $actingTenant->name])); ?></span>
                <form method="POST" action="<?php echo e(route('app.agency.leave')); ?>" class="sm:ml-auto">
                    <?php echo csrf_field(); ?>
                    <button class="rounded-md underline underline-offset-2 hover:no-underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white"><?php echo e(__('Back to my agency')); ?></button>
                </form>
            </div>
        <?php endif; ?>
        <?php if($status = platform_setting('status_message')): ?>
            <div class="bg-slate-900 px-4 py-2 text-sm text-white sm:px-8"><?php echo e($status); ?></div>
        <?php endif; ?>
        <?php if($subscription && ! $subscription->isOperational()): ?>
            <div class="bg-red-600 px-4 py-2 text-sm font-medium text-white sm:px-8">
                <?php echo e(__('The subscription is not active: the account is read-only and no new customers can get your card.')); ?>

                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('billing.manage')): ?> <a href="<?php echo e(route('app.billing')); ?>" class="underline"><?php echo e(__('View plan')); ?></a> <?php endif; ?>
            </div>
        <?php elseif($subscription?->status === 'trial' && $subscription->trial_ends_at): ?>
            <div class="bg-brand-600 px-4 py-2 text-sm text-white sm:px-8">
                <?php ($trialDays = max(0, (int) ceil(now()->diffInDays($subscription->trial_ends_at)))); ?>
                <?php ($trialEnd = $subscription->trial_ends_at->timezone($tenant->timezone)->format('d/m/Y')); ?>
                <?php echo e($trialDays === 1 ? __('Free trial: 1 day left (ends :date).', ['date' => $trialEnd]) : __('Free trial: :days days left (ends :date).', ['days' => $trialDays, 'date' => $trialEnd])); ?>

            </div>
        <?php endif; ?>
     <?php $__env->endSlot(); ?>
    <?php echo e($slot); ?>

 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalbd26f90b0e8ad6cc54a49c99a73eac08)): ?>
<?php $attributes = $__attributesOriginalbd26f90b0e8ad6cc54a49c99a73eac08; ?>
<?php unset($__attributesOriginalbd26f90b0e8ad6cc54a49c99a73eac08); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalbd26f90b0e8ad6cc54a49c99a73eac08)): ?>
<?php $component = $__componentOriginalbd26f90b0e8ad6cc54a49c99a73eac08; ?>
<?php unset($__componentOriginalbd26f90b0e8ad6cc54a49c99a73eac08); ?>
<?php endif; ?>
<?php /**PATH /var/www/fidelia/resources/views/components/layouts/app.blade.php ENDPATH**/ ?>