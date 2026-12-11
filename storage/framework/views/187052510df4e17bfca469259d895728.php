<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['data' => [], 'format' => null, 'color' => '#6366f1', 'height' => 180]));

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

foreach (array_filter((['data' => [], 'format' => null, 'color' => '#6366f1', 'height' => 180]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<?php
    $values = array_values($data);
    $labels = array_keys($data);
    $fmt = $format ?? fn ($v) => number_format($v);
    $max = max(1, ...($values ?: [0]));
    $w = 600;
    $h = $height;
    $pad = 6;
    $n = count($values);
    $x = fn ($i) => $n > 1 ? round($pad + $i * ($w - 2 * $pad) / ($n - 1), 1) : $w / 2;
    $y = fn ($v) => round($h - $pad - ($v / $max) * ($h - 2 * $pad), 1);
    $points = collect($values)->map(fn ($v, $i) => $x($i).','.$y($v))->join(' ');
    $id = 'g'.substr(md5($points.$color), 0, 8);
?>
<?php if($n === 0 || array_sum($values) == 0): ?>
    <div class="grid place-items-center rounded-xl bg-slate-50 text-sm text-slate-400" style="height: <?php echo e($h); ?>px"><?php echo e(__('No data for the period')); ?></div>
<?php else: ?>
    <div class="relative">
        <div class="pointer-events-none absolute inset-y-0 left-0 flex flex-col justify-between py-1 text-[10px] text-slate-400" aria-hidden="true">
            <span><?php echo e($fmt($max)); ?></span><span><?php echo e($fmt(intdiv($max, 2))); ?></span><span>0</span>
        </div>
        <svg viewBox="0 0 <?php echo e($w); ?> <?php echo e($h); ?>" class="ml-10 block w-[calc(100%-2.5rem)]" style="height: <?php echo e($h); ?>px" preserveAspectRatio="none" role="img" aria-label="<?php echo e(__('Area chart')); ?>">
            <defs>
                <linearGradient id="<?php echo e($id); ?>" x1="0" x2="0" y1="0" y2="1">
                    <stop offset="0%" stop-color="<?php echo e($color); ?>" stop-opacity=".28" />
                    <stop offset="100%" stop-color="<?php echo e($color); ?>" stop-opacity="0" />
                </linearGradient>
            </defs>
            <?php $__currentLoopData = [0.25, 0.5, 0.75]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $g): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <line x1="0" x2="<?php echo e($w); ?>" y1="<?php echo e(round($h * $g, 1)); ?>" y2="<?php echo e(round($h * $g, 1)); ?>" stroke="#e2e8f0" stroke-dasharray="4 4" vector-effect="non-scaling-stroke" />
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            <polygon points="<?php echo e($x(0)); ?>,<?php echo e($h); ?> <?php echo e($points); ?> <?php echo e($x($n - 1)); ?>,<?php echo e($h); ?>" fill="url(#<?php echo e($id); ?>)" />
            <polyline points="<?php echo e($points); ?>" fill="none" stroke="<?php echo e($color); ?>" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke" />
            <?php $__currentLoopData = $values; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <circle cx="<?php echo e($x($i)); ?>" cy="<?php echo e($y($v)); ?>" r="7" fill="transparent" class="peer"><title><?php echo e($labels[$i]); ?>: <?php echo e($fmt($v)); ?></title></circle>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </svg>
        <div class="ml-10 mt-2 flex justify-between text-[11px] text-slate-400">
            <span><?php echo e($labels[0]); ?></span><?php if($n > 2): ?><span><?php echo e($labels[intdiv($n, 2)]); ?></span><?php endif; ?><span><?php echo e($labels[$n - 1]); ?></span>
        </div>
    </div>
<?php endif; ?>
<?php /**PATH /var/www/fidelia/resources/views/components/ui/area-chart.blade.php ENDPATH**/ ?>