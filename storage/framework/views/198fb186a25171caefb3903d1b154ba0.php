<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['segments' => [], 'center' => null, 'caption' => null]));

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

foreach (array_filter((['segments' => [], 'center' => null, 'caption' => null]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<?php
    $total = array_sum(array_column($segments, 'value'));
    $r = 15.915; // circunferencia 100: los porcentajes son longitudes directas
    $offset = 25;
?>
<div class="flex flex-wrap items-center gap-6">
    <div class="relative size-36 shrink-0">
        <svg viewBox="0 0 42 42" class="size-36 -rotate-0" role="img" aria-label="<?php echo e(__('Donut chart')); ?>">
            <circle cx="21" cy="21" r="<?php echo e($r); ?>" fill="none" stroke="#f1f5f9" stroke-width="6" />
            <?php if($total > 0): ?>
                <?php $__currentLoopData = $segments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php if($s['value'] <= 0) continue; ?>
                    <?php $pct = $s['value'] / $total * 100; ?>
                    <circle cx="21" cy="21" r="<?php echo e($r); ?>" fill="none" stroke="<?php echo e($s['color']); ?>" stroke-width="6"
                            stroke-dasharray="<?php echo e(round($pct, 2)); ?> <?php echo e(round(100 - $pct, 2)); ?>" stroke-dashoffset="<?php echo e(round($offset, 2)); ?>"><title><?php echo e($s['label']); ?>: <?php echo e(number_format($s['value'])); ?></title></circle>
                    <?php $offset -= $pct; ?>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            <?php endif; ?>
        </svg>
        <div class="absolute inset-0 grid place-items-center text-center">
            <div><p class="text-2xl font-bold text-slate-900"><?php echo e($center ?? number_format($total)); ?></p><?php if($caption): ?><p class="text-[11px] text-slate-500"><?php echo e($caption); ?></p><?php endif; ?></div>
        </div>
    </div>
    <ul class="min-w-0 flex-1 space-y-2 text-sm">
        <?php $__currentLoopData = $segments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <li class="flex items-center gap-2">
                <span class="size-2.5 shrink-0 rounded-full" style="background: <?php echo e($s['color']); ?>"></span>
                <span class="flex-1 truncate text-slate-600"><?php echo e($s['label']); ?></span>
                <span class="font-semibold text-slate-900"><?php echo e(number_format($s['value'])); ?></span>
                <span class="w-10 text-right text-xs text-slate-400"><?php echo e($total > 0 ? round($s['value'] / $total * 100) : 0); ?>%</span>
            </li>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </ul>
</div>
<?php /**PATH /var/www/fidelia/resources/views/components/ui/donut.blade.php ENDPATH**/ ?>