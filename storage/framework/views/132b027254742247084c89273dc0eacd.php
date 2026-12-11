<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['label', 'value', 'hint' => null, 'icon' => null, 'tone' => 'brand', 'trend' => null]));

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

foreach (array_filter((['label', 'value', 'hint' => null, 'icon' => null, 'tone' => 'brand', 'trend' => null]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>
<?php
    $tones = ['brand' => 'bg-brand-50 text-brand-600', 'green' => 'bg-emerald-50 text-emerald-600', 'amber' => 'bg-amber-50 text-amber-600', 'red' => 'bg-red-50 text-red-600', 'slate' => 'bg-slate-100 text-slate-600'];
?>
<div <?php echo e($attributes->merge(['class' => 'card p-5'])); ?>>
    <div class="flex items-start justify-between gap-3">
        <p class="text-sm font-medium text-slate-500"><?php echo e($label); ?></p>
        <?php if($icon): ?><span class="grid size-8 place-items-center rounded-lg <?php echo e($tones[$tone]); ?>"><?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => $icon,'class' => 'size-4']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($icon),'class' => 'size-4']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $attributes = $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $component = $__componentOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?></span><?php endif; ?>
    </div>
    <p class="mt-2 flex flex-wrap items-baseline gap-2 text-2xl font-bold tracking-tight text-slate-900"><?php echo e($value); ?><?php if (isset($component)) { $__componentOriginal5ab6cb645a9d0afcdf64827d12ed3dec = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal5ab6cb645a9d0afcdf64827d12ed3dec = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.trend','data' => ['value' => $trend]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.trend'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($trend)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal5ab6cb645a9d0afcdf64827d12ed3dec)): ?>
<?php $attributes = $__attributesOriginal5ab6cb645a9d0afcdf64827d12ed3dec; ?>
<?php unset($__attributesOriginal5ab6cb645a9d0afcdf64827d12ed3dec); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal5ab6cb645a9d0afcdf64827d12ed3dec)): ?>
<?php $component = $__componentOriginal5ab6cb645a9d0afcdf64827d12ed3dec; ?>
<?php unset($__componentOriginal5ab6cb645a9d0afcdf64827d12ed3dec); ?>
<?php endif; ?></p>
    <?php if($hint): ?><p class="mt-1 text-xs text-slate-500"><?php echo e($hint); ?></p><?php endif; ?>
</div>
<?php /**PATH /var/www/fidelia/resources/views/components/ui/stat.blade.php ENDPATH**/ ?>