
<?php $__currentLoopData = $tags; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tag): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <section id="<?php echo e($tag['id']); ?>" class="docs-row docs-tag" data-docs-section aria-labelledby="<?php echo e($tag['id']); ?>-title">
        <div class="docs-center">
            <h2 id="<?php echo e($tag['id']); ?>-title" class="text-3xl font-semibold tracking-tight text-ink">
                <a href="#<?php echo e($tag['id']); ?>" class="docs-anchor"><?php echo e($tag['title']); ?></a>
            </h2>
            <?php if($tag['description']): ?>
                
                <div class="docs-prose mt-3"><?php echo $tag['description']; ?></div>
            <?php endif; ?>
        </div>
        <div class="docs-dark" aria-hidden="true"></div>
    </section>

    <?php $__currentLoopData = $tag['operations']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $op): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php echo $__env->make('docs.partials.operation', ['op' => $op, 'uid' => 'op'.$loop->parent->index.'-'.$loop->index], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

<?php if($schemas): ?>
    
    <section id="esquemas" class="docs-row docs-tag" data-docs-section aria-labelledby="esquemas-title">
        <div class="docs-center">
            <h2 id="esquemas-title" class="text-3xl font-semibold tracking-tight text-ink">
                <a href="#esquemas" class="docs-anchor"><?php echo e(__('Schemas')); ?></a>
            </h2>
            <p class="docs-prose mt-3"><?php echo e(__('Data models used by the operations. Fields that refer to another schema link to its definition.')); ?></p>
        </div>
        <div class="docs-dark" aria-hidden="true"></div>
    </section>

    <?php $__currentLoopData = $schemas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $schema): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <article id="<?php echo e($schema['id']); ?>" class="docs-row docs-op" data-docs-section aria-labelledby="schema-<?php echo e($loop->index); ?>-title">
            <div class="docs-center">
                <h3 id="schema-<?php echo e($loop->index); ?>-title" class="text-2xl font-semibold tracking-tight text-ink">
                    <a href="#<?php echo e($schema['id']); ?>" class="docs-anchor font-mono"><?php echo e($schema['name']); ?></a>
                </h3>
                <?php if($schema['type']): ?>
                    <p class="mt-1 docs-type"><?php echo e($schema['type']); ?></p>
                <?php endif; ?>
                <?php if($schema['description']): ?>
                    <div class="docs-prose mt-3"><?php echo $schema['description']; ?></div>
                <?php endif; ?>
                <?php if($schema['nodes']): ?>
                    <div class="mt-4"><?php echo $__env->make('docs.partials.schema', ['nodes' => $schema['nodes']], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
                <?php endif; ?>
            </div>
            <div class="docs-dark" aria-hidden="true"></div>
        </article>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<?php endif; ?>
<?php /**PATH /var/www/fidelia/resources/views/docs/partials/operations.blade.php ENDPATH**/ ?>