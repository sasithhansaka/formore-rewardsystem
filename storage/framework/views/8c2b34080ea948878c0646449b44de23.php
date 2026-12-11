
<?php
    $locations = ['path' => __('Path parameters'), 'query' => __('Query parameters'), 'header' => __('Headers'), 'cookie' => __('Cookies')];
    $requestTabs = array_values(array_filter([
        $op['payload'] ? ['label' => 'Payload', 'meta' => $op['body']['mediaType'] ?? 'application/json'] + $op['payload'] : null,
        ['label' => 'cURL', 'meta' => 'Terminal', 'raw' => $op['curl'], 'html' => e($op['curl'])],
    ]));
?>
<article id="<?php echo e($op['id']); ?>" class="docs-row docs-op" data-docs-section aria-labelledby="<?php echo e($uid); ?>-title">
    <div class="docs-center">
        <h3 id="<?php echo e($uid); ?>-title" class="text-2xl font-semibold tracking-tight text-ink">
            <a href="#<?php echo e($op['id']); ?>" class="docs-anchor <?php echo e($op['deprecated'] ? 'line-through' : ''); ?>"><?php echo e($op['summary']); ?></a>
            <?php if($op['deprecated']): ?>
                <span class="docs-chip docs-chip-warn align-middle"><?php echo e(__('deprecated')); ?></span>
            <?php endif; ?>
        </h3>

        <?php if($op['description']): ?>
            <div class="docs-prose mt-3"><?php echo $op['description']; ?></div>
        <?php endif; ?>

        <?php if($op['security']): ?>
            <div class="docs-auth">
                <span class="docs-label"><?php echo e(__('Authorization:')); ?></span>
                <?php $__currentLoopData = $op['security']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $auth): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <span class="font-medium text-ink"><?php echo e($auth['label']); ?></span>
                    <?php $__currentLoopData = $auth['scopes']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $scope): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <code class="docs-chip"><?php echo e($scope); ?></code>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        <?php endif; ?>

        <?php $__currentLoopData = $locations; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $in => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <?php if(! empty($op['parameters'][$in])): ?>
                <h4 class="docs-label"><?php echo e($label); ?></h4>
                <?php echo $__env->make('docs.partials.schema', ['nodes' => $op['parameters'][$in]], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php endif; ?>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

        <?php if($op['body']): ?>
            <h4 class="docs-label">
                <?php echo e(__('Request body')); ?>

                <?php if($op['body']['mediaType']): ?>
                    <span class="font-mono normal-case tracking-normal text-slate-700"><?php echo e($op['body']['mediaType']); ?></span>
                <?php endif; ?>
                <?php if($op['body']['required']): ?>
                    <span class="docs-required"><?php echo e(__('required')); ?></span>
                <?php endif; ?>
            </h4>
            <?php if($op['body']['description']): ?>
                <div class="docs-prose docs-prose-sm mb-2"><?php echo $op['body']['description']; ?></div>
            <?php endif; ?>
            <?php if($op['body']['ref']): ?>
                <p class="text-sm"><a href="#schema/<?php echo e($op['body']['ref']); ?>" class="docs-ref"><?php echo e(__('Schema :name', ['name' => $op['body']['ref']])); ?></a></p>
            <?php endif; ?>
            <?php if($op['body']['nodes']): ?>
                <?php echo $__env->make('docs.partials.schema', ['nodes' => $op['body']['nodes']], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php elseif($op['body']['type']): ?>
                <p class="text-sm text-slate-600"><span class="docs-type"><?php echo e($op['body']['type']); ?></span></p>
            <?php endif; ?>
        <?php endif; ?>

        <?php if($op['responses']): ?>
            <h4 class="docs-label"><?php echo e(__('Responses')); ?></h4>
            <ul class="space-y-2">
                <?php $__currentLoopData = $op['responses']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $response): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php if($response['nodes']): ?>
                        <li>
                            <details class="docs-response docs-response-<?php echo e($response['tone']); ?>">
                                <summary>
                                    <span class="font-semibold tabular-nums"><?php echo e($response['code']); ?></span>
                                    <span class="docs-prose docs-prose-sm"><?php echo $response['description']; ?></span>
                                </summary>
                                <div class="docs-response-body">
                                    <p class="mb-2 text-xs uppercase tracking-wide text-slate-500">
                                        <?php echo e(__('Schema')); ?> <span class="font-mono normal-case"><?php echo e($response['mediaType']); ?></span> · <span class="docs-type normal-case"><?php echo e($response['type']); ?></span>
                                        <?php $__currentLoopData = $response['refs']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $ref): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            · <a href="#schema/<?php echo e($ref); ?>" class="docs-ref normal-case tracking-normal"><?php echo e(__('Schema :name', ['name' => $ref])); ?></a>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </p>
                                    <?php echo $__env->make('docs.partials.schema', ['nodes' => $response['nodes']], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                                </div>
                            </details>
                        </li>
                    <?php else: ?>
                        
                        <li class="docs-response docs-response-<?php echo e($response['tone']); ?> docs-response-head">
                            <span class="font-semibold tabular-nums"><?php echo e($response['code']); ?></span>
                            <span class="docs-prose docs-prose-sm">
                                <?php echo $response['description']; ?>

                                <?php if($response['same']): ?>
                                    <span class="text-xs opacity-80"><?php echo e(__('Same schema as response :code.', ['code' => $response['same']])); ?></span>
                                <?php endif; ?>
                                <?php $__empty_1 = true; $__currentLoopData = $response['refs']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $ref): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                    <a href="#schema/<?php echo e($ref); ?>" class="docs-ref"><?php echo e(__('Schema :name', ['name' => $ref])); ?></a>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                    <?php if($response['type'] && ! $response['same']): ?>
                                        <span class="docs-type"><?php echo e($response['type']); ?></span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </span>
                        </li>
                    <?php endif; ?>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </ul>
        <?php endif; ?>
    </div>

    <div class="docs-dark">
        <div class="docs-dark-inner">
            <details class="docs-endpoint">
                <summary>
                    <span class="docs-method docs-method-<?php echo e($op['method']); ?>"><?php echo e(strtoupper($op['method'])); ?></span>
                    <span class="min-w-0 flex-1 truncate font-mono text-[13px]"><?php echo e($op['path']); ?></span>
                    <span class="sr-only"><?php echo e(__('View full URL')); ?></span>
                </summary>
                <p class="break-all px-3 pb-3 font-mono text-xs text-slate-300"><?php echo e($op['url']); ?></p>
            </details>

            <h4 class="docs-dark-title"><?php echo e(__('Request samples')); ?></h4>
            <?php echo $__env->make('docs.partials.code-tabs', ['id' => $uid.'-req', 'label' => __('Request samples: :summary', ['summary' => $op['summary']]), 'tabs' => $requestTabs], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

            <?php if($op['responseSamples']): ?>
                <h4 class="docs-dark-title"><?php echo e(__('Response samples')); ?></h4>
                <?php echo $__env->make('docs.partials.code-tabs', ['id' => $uid.'-res', 'label' => __('Response samples: :summary', ['summary' => $op['summary']]), 'tabs' => $op['responseSamples']], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php endif; ?>
        </div>
    </div>
</article>
<?php /**PATH /var/www/fidelia/resources/views/docs/partials/operation.blade.php ENDPATH**/ ?>