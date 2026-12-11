<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['data' => [], 'format' => null, 'color' => 'bg-brand-500', 'height' => 'h-40']));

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

foreach (array_filter((['data' => [], 'format' => null, 'color' => 'bg-brand-500', 'height' => 'h-40']), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<?php
    $max = max(1, ...array_values($data ?: [0]));
    $fmt = $format ?? fn ($v) => number_format($v);
?>
<?php if(empty($data) || array_sum($data) == 0): ?>
    <div class="grid <?php echo e($height); ?> place-items-center rounded-xl bg-slate-50 text-sm text-slate-400"><?php echo e(__('No data for the period')); ?></div>
<?php else: ?>
    <div class="flex <?php echo e($height); ?> items-end gap-1" role="img" aria-label="<?php echo e(__('Bar chart')); ?>">
        <?php $__currentLoopData = $data; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $label => $value): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <div class="group relative flex h-full flex-1 flex-col justify-end">
                <div class="<?php echo e($color); ?> min-h-[2px] rounded-t-sm opacity-85 transition group-hover:opacity-100" style="height: <?php echo e(round($value / $max * 100, 1)); ?>%"></div>
                <div class="pointer-events-none absolute -top-8 left-1/2 z-10 hidden -translate-x-1/2 whitespace-nowrap rounded-md bg-slate-900 px-2 py-1 text-xs text-white group-hover:block"><?php echo e($label); ?>: <?php echo e($fmt($value)); ?></div>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
    <div class="mt-2 flex justify-between text-[11px] text-slate-400">
        <span><?php echo e(array_key_first($data)); ?></span><span><?php echo e(array_key_last($data)); ?></span>
    </div>
<?php endif; ?>
<?php /**PATH /var/www/fidelia/resources/views/components/ui/bar-chart.blade.php ENDPATH**/ ?>