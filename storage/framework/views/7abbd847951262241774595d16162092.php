
<?php
    $total = array_sum(array_column($rows, 'visitors')) ?: 1;
    $max = max(array_column($rows, 'visitors') ?: [1]) ?: 1;
?>
<section class="card overflow-hidden">
    <h2 class="border-b border-slate-100 px-5 py-4 font-semibold text-slate-900"><?php echo e($title); ?></h2>
    <?php if(empty($rows)): ?>
        <p class="px-5 py-8 text-center text-sm text-slate-400"><?php echo e(__('No data in this period.')); ?></p>
    <?php else: ?>
        <ul class="divide-y divide-slate-100">
            <?php $__currentLoopData = array_slice($rows, 0, 10); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <li class="relative px-5 py-2.5 text-sm">
                    <span class="absolute inset-y-1 left-0 rounded-r bg-brand-50" style="width: <?php echo e(round($row['visitors'] / $max * 100, 1)); ?>%" aria-hidden="true"></span>
                    <span class="relative flex items-center justify-between gap-3">
                        <span class="min-w-0 truncate text-slate-700"><?php echo e(__($row['label'] ?? 'Unknown')); ?><?php if(! empty($row['sub'])): ?><span class="ml-1 text-xs text-slate-400"><?php echo e($row['sub']); ?></span><?php endif; ?></span>
                        <span class="shrink-0 tabular-nums"><strong class="text-slate-900"><?php echo e(number_format($row['visitors'])); ?></strong> <span class="text-xs text-slate-400"><?php echo e(round($row['visitors'] / $total * 100)); ?> %</span></span>
                    </span>
                </li>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </ul>
        <?php if(count($rows) > 10): ?><p class="border-t border-slate-100 px-5 py-2 text-xs text-slate-400"><?php echo e(__('Showing 10 of :total; the rest is in the Excel file.', ['total' => count($rows)])); ?></p><?php endif; ?>
    <?php endif; ?>
    <?php if(isset($note)): ?><p class="border-t border-slate-100 px-5 py-2 text-xs text-slate-500"><?php echo e($note); ?></p><?php endif; ?>
</section>
<?php /**PATH /var/www/fidelia/resources/views/admin/analytics/partials/list.blade.php ENDPATH**/ ?>