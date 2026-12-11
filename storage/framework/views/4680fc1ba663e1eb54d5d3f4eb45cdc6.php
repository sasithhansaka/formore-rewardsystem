
<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['size' => 'size-9', 'text' => 'text-lg', 'name' => true, 'dark' => false]));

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

foreach (array_filter((['size' => 'size-9', 'text' => 'text-lg', 'name' => true, 'dark' => false]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>
<?php $logo = \App\Support\Brand::logoUrl(); ?>
<span <?php echo e($attributes->merge(['class' => 'flex min-w-0 items-center gap-2'])); ?>>
    <?php if($logo): ?>
        
        <img src="<?php echo e($logo); ?>" alt="<?php echo e($name ? '' : platform_name()); ?>" class="<?php echo \Illuminate\Support\Arr::toCssClasses([$size, 'shrink-0 rounded-xl object-contain', 'bg-white p-0.5' => $dark]); ?>">
    <?php else: ?>
        <span class="grid <?php echo e($size); ?> shrink-0 place-items-center rounded-xl bg-gradient-to-br from-brand-500 to-fuchsia-500 font-bold text-white" <?php if($name): ?> aria-hidden="true" <?php else: ?> role="img" aria-label="<?php echo e(platform_name()); ?>" <?php endif; ?>><?php echo e(mb_strtoupper(mb_substr(platform_name(), 0, 1))); ?></span>
    <?php endif; ?>
    <?php if($name): ?><span class="<?php echo \Illuminate\Support\Arr::toCssClasses(['truncate font-semibold', $text, 'text-white' => $dark, 'text-slate-900' => ! $dark]); ?>"><?php echo e(platform_name()); ?></span><?php endif; ?>
</span>
<?php /**PATH /var/www/fidelia/resources/views/components/brand-mark.blade.php ENDPATH**/ ?>