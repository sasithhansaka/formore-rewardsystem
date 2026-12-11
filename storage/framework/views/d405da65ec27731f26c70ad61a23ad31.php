
<ul class="docs-schema">
    <?php $__currentLoopData = $nodes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $node): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <li class="docs-prop">
            <div class="docs-prop-name">
                <code class="<?php echo \Illuminate\Support\Arr::toCssClasses(['docs-key', 'line-through' => $node['deprecated']]); ?>"><?php echo e($node['name']); ?></code>
                <?php if($node['required']): ?>
                    <span class="docs-required"><?php echo e(__('required')); ?></span>
                <?php endif; ?>
            </div>
            <div class="docs-prop-info">
                <div class="docs-meta">
                    <span class="docs-type"><?php echo e($node['type']); ?></span>
                    <?php if($node['ref']): ?>
                        <a href="#schema/<?php echo e($node['ref']); ?>" class="docs-ref"><?php echo e(__('Schema :name', ['name' => $node['ref']])); ?></a>
                    <?php endif; ?>
                    <?php $__currentLoopData = $node['constraints']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $constraint): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <span class="docs-chip"><?php echo e($constraint); ?></span>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    <?php if($node['deprecated']): ?>
                        <span class="docs-chip docs-chip-warn"><?php echo e(__('deprecated')); ?></span>
                    <?php endif; ?>
                </div>
                <?php if($node['description']): ?>
                    <div class="docs-prose docs-prose-sm docs-desc"><?php echo $node['description']; ?></div>
                <?php endif; ?>
                <?php if($node['enum']): ?>
                    <div class="docs-meta docs-note">
                        <span><?php echo e(__('Values:')); ?></span>
                        <?php $__currentLoopData = $node['enum']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <code class="docs-chip"><?php echo e($value); ?></code>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                <?php endif; ?>
                <?php if($node['default'] !== null): ?>
                    <p class="docs-note"><?php echo e(__('Default:')); ?> <code class="docs-chip"><?php echo e($node['default']); ?></code></p>
                <?php endif; ?>
                <?php if($node['example'] !== null): ?>
                    <p class="docs-note"><?php echo e(__('Example:')); ?> <code class="docs-chip break-all"><?php echo e($node['example']); ?></code></p>
                <?php endif; ?>
                <?php if($node['children']): ?>
                    <details class="docs-children">
                        <summary><?php echo e(__('Properties of :name (:count)', ['name' => $node['name'], 'count' => count($node['children'])])); ?></summary>
                        <?php echo $__env->make('docs.partials.schema', ['nodes' => $node['children']], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                    </details>
                <?php endif; ?>
            </div>
        </li>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</ul>
<?php /**PATH /var/www/fidelia/resources/views/docs/partials/schema.blade.php ENDPATH**/ ?>