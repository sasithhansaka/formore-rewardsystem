
<?php
    $change = $card['change'];
    $good = $change === null ? null : (($lowerIsBetter ?? false) ? $change <= 0 : $change >= 0);
?>
<div class="card p-5">
    <p class="text-sm font-medium text-slate-500"><?php echo e($label); ?></p>
    <p class="mt-2 text-2xl font-bold tracking-tight text-slate-900"><?php echo e($value); ?></p>
    <p class="mt-1 text-xs">
        <?php if($change === null): ?>
            <span class="text-slate-400" title="<?php echo e(__('The previous period of the same length has no data to compare')); ?>"><?php echo e(__('No previous period to compare')); ?></span>
        <?php else: ?>
            <span class="<?php echo \Illuminate\Support\Arr::toCssClasses(['font-semibold', 'text-emerald-600' => $good, 'text-red-600' => ! $good]); ?>" title="<?php echo e(__('Compared with the previous period of the same length')); ?>">
                <?php echo e($change >= 0 ? '▲' : '▼'); ?> <?php echo e(number_format(abs($change), 1)); ?> %
            </span>
            <span class="text-slate-400"><?php echo e(__('vs. previous period')); ?></span>
        <?php endif; ?>
    </p>
    <?php if(isset($hint)): ?><p class="mt-1 text-xs text-slate-500"><?php echo e($hint); ?></p><?php endif; ?>
</div>
<?php /**PATH /var/www/fidelia/resources/views/admin/analytics/partials/kpi.blade.php ENDPATH**/ ?>