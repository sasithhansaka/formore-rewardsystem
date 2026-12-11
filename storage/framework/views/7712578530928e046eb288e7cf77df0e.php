<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['value' => null]));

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

foreach (array_filter((['value' => null]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<?php if($value !== null): ?>
    <span <?php echo e($attributes->class(['inline-flex items-center gap-0.5 rounded-full px-1.5 py-0.5 text-[11px] font-semibold',
        'bg-emerald-50 text-emerald-700' => $value > 0, 'bg-red-50 text-red-700' => $value < 0, 'bg-slate-100 text-slate-600' => $value == 0])); ?>

          title="<?php echo e(__('vs. previous period')); ?>">
        <?php echo e($value > 0 ? '▲' : ($value < 0 ? '▼' : '•')); ?> <?php echo e(($value > 0 ? '+' : '').rtrim(rtrim(number_format($value, 1), '0'), '.')); ?>%
    </span>
<?php endif; ?>
<?php /**PATH /var/www/fidelia/resources/views/components/ui/trend.blade.php ENDPATH**/ ?>