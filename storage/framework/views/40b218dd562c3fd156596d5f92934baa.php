
<?php
    $intro = [
        'introduccion' => __('Introduction'),
        'autenticacion' => __('Authentication and scopes'),
        'convenciones' => __('Amounts and idempotency'),
        'errores' => __('Errors and limits'),
        'webhooks' => 'Webhooks',
        'mcp' => __('MCP (AI assistants)'),
        'mcp-ejemplo' => __('MCP usage example'),
        'mcp-skill' => __('Skill for assistants'),
    ];
    $short = ['delete' => 'DEL', 'options' => 'OPT', 'trace' => 'TRC'];
?>
<aside id="docs-sidebar" class="docs-sidebar" data-docs-sidebar aria-label="<?php echo e(__('API index')); ?>">
    <div class="border-b border-slate-200 p-3">
        <label for="docs-search" class="sr-only"><?php echo e(__('Search operations')); ?></label>
        <div class="relative">
            <?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => 'search','class' => 'pointer-events-none absolute left-2.5 top-1/2 size-4 -translate-y-1/2 text-slate-400']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'search','class' => 'pointer-events-none absolute left-2.5 top-1/2 size-4 -translate-y-1/2 text-slate-400']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $attributes = $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $component = $__componentOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?>
            <input id="docs-search" type="search" autocomplete="off" placeholder="<?php echo e(__('Search…')); ?>" data-docs-search
                   class="w-full rounded-lg border-0 bg-white py-2 pl-8 pr-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-300 placeholder:text-slate-400 focus:ring-2 focus:ring-brand-600">
        </div>
    </div>

    <nav class="docs-nav" data-docs-nav aria-label="<?php echo e(__('Sections and operations')); ?>">
        <details open class="docs-group" data-docs-group>
            <summary class="docs-group-title"><?php echo e(__('Getting started')); ?></summary>
            <ul>
                <?php $__currentLoopData = $intro; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $id => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <li data-docs-item data-search="<?php echo e($label); ?>">
                        <a href="#<?php echo e($id); ?>" class="docs-nav-link" data-docs-link><?php echo e($label); ?></a>
                    </li>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </ul>
        </details>

        <?php $__currentLoopData = $docs['tags']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tag): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <details open class="docs-group" data-docs-group>
                <summary class="docs-group-title"><?php echo e($tag['title']); ?></summary>
                <ul>
                    <?php $__currentLoopData = $tag['operations']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $op): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <li data-docs-item data-search="<?php echo e($op['summary']); ?> <?php echo e($op['method']); ?> <?php echo e($op['path']); ?> <?php echo e($tag['title']); ?>">
                            <a href="#<?php echo e($op['id']); ?>" class="docs-nav-link" data-docs-link>
                                <span class="docs-method docs-method-<?php echo e($op['method']); ?>"><?php echo e($short[$op['method']] ?? strtoupper($op['method'])); ?></span>
                                <span class="min-w-0 <?php echo e($op['deprecated'] ? 'line-through' : ''); ?>"><?php echo e($op['summary']); ?></span>
                            </a>
                        </li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </ul>
            </details>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

        <?php if(! empty($docs['schemas'])): ?>
            <details class="docs-group" data-docs-group>
                <summary class="docs-group-title"><?php echo e(__('Schemas')); ?></summary>
                <ul>
                    <?php $__currentLoopData = $docs['schemas']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $schema): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <li data-docs-item data-search="<?php echo e($schema['name']); ?> <?php echo e(__('schema')); ?>">
                            <a href="#<?php echo e($schema['id']); ?>" class="docs-nav-link font-mono" data-docs-link><?php echo e($schema['name']); ?></a>
                        </li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </ul>
            </details>
        <?php endif; ?>

        <p class="px-4 py-6 text-center text-sm text-slate-500" data-docs-empty hidden><?php echo e(__('No operations match.')); ?></p>
    </nav>

    <div class="border-t border-slate-200 p-3 text-xs text-slate-500">
        <a href="<?php echo e($specUrl); ?>" download="openapi.json" class="inline-flex items-center gap-1.5 font-medium text-slate-700 hover:text-brand-700">
            <?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => 'download','class' => 'size-4']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'download','class' => 'size-4']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $attributes = $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $component = $__componentOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?> <?php echo e(__('Download OpenAPI (JSON)')); ?>

        </a>
    </div>
</aside>
<?php /**PATH /var/www/fidelia/resources/views/docs/partials/sidebar.blade.php ENDPATH**/ ?>