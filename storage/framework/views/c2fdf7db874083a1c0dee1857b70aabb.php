
<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['tenant']));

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

foreach (array_filter((['tenant']), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>
<?php if($tenant->logoUrl()): ?>
    <img src="<?php echo e($tenant->logoUrl()); ?>" alt="" <?php echo e($attributes->merge(['class' => 'shrink-0 rounded-xl bg-white object-contain p-1 shadow-sm'])); ?>>
<?php else: ?>
    <span <?php echo e($attributes->merge(['class' => 'grid shrink-0 place-items-center rounded-xl text-lg font-bold text-white shadow-sm'])); ?> style="background: var(--tenant)" aria-hidden="true"><?php echo e(mb_strtoupper(mb_substr(preg_replace('/\[[^\]]*\]|[^\pL\pN]/u', '', $tenant->name) ?: '•', 0, 1))); ?></span>
<?php endif; ?>
<?php /**PATH /var/www/fidelia/resources/views/components/ui/tenant-logo.blade.php ENDPATH**/ ?>