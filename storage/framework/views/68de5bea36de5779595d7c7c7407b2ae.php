
<div class="docs-tabs" data-docs-tabs>
    <div role="tablist" aria-label="<?php echo e($label); ?>" class="flex flex-wrap gap-1.5">
        <?php $__currentLoopData = $tabs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $tab): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <button type="button" role="tab" id="<?php echo e($id); ?>-t<?php echo e($i); ?>" aria-controls="<?php echo e($id); ?>-p<?php echo e($i); ?>"
                    aria-selected="<?php echo e($i === 0 ? 'true' : 'false'); ?>" tabindex="<?php echo e($i === 0 ? '0' : '-1'); ?>"
                    class="docs-tab <?php echo e(isset($tab['tone']) ? 'docs-tab-'.$tab['tone'] : ''); ?>"><?php echo e($tab['label']); ?></button>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
    <?php $__currentLoopData = $tabs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $tab): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php if(isset($tab['from'])): ?>
            <div role="tabpanel" id="<?php echo e($id); ?>-p<?php echo e($i); ?>" aria-labelledby="<?php echo e($id); ?>-t<?php echo e($i); ?>" class="docs-code-box" data-sample-from="<?php echo e($tab['from']); ?>" <?php if($i > 0): ?> hidden <?php endif; ?>></div>
        <?php else: ?>
            <div role="tabpanel" id="<?php echo e($id); ?>-p<?php echo e($i); ?>" aria-labelledby="<?php echo e($id); ?>-t<?php echo e($i); ?>" class="docs-code-box" <?php if(isset($tab['id'])): ?> data-sample="<?php echo e($tab['id']); ?>" <?php endif; ?> <?php if($i > 0): ?> hidden <?php endif; ?>>
                <div class="docs-code-head">
                    <span class="docs-code-meta"><?php echo e($tab['meta'] ?? ''); ?></span>
                    <button type="button" class="docs-copy" data-copy data-docs-copy><?php echo e(__('Copy')); ?></button>
                </div>
                <pre class="docs-pre" tabindex="0"><code><?php echo $tab['html']; ?></code></pre>
            </div>
        <?php endif; ?>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>
<?php /**PATH /var/www/fidelia/resources/views/docs/partials/code-tabs.blade.php ENDPATH**/ ?>