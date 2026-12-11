<?php if (isset($component)) { $__componentOriginal511d4862ff04963c3c16115c05a86a9d = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal511d4862ff04963c3c16115c05a86a9d = $attributes; } ?>
<?php $component = Illuminate\View\DynamicComponent::resolve(['component' => 'layouts.'.$layout] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('dynamic-component'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\DynamicComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => __('Audit log')]); ?>
    <?php if (isset($component)) { $__componentOriginal91a231a9270579fa1ae9246bd51fb785 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal91a231a9270579fa1ae9246bd51fb785 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.page-header','data' => ['title' => __('Audit log'),'description' => __('Append-only record of important actions: who, what, when and from where.')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.page-header'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Audit log')),'description' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Append-only record of important actions: who, what, when and from where.'))]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal91a231a9270579fa1ae9246bd51fb785)): ?>
<?php $attributes = $__attributesOriginal91a231a9270579fa1ae9246bd51fb785; ?>
<?php unset($__attributesOriginal91a231a9270579fa1ae9246bd51fb785); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal91a231a9270579fa1ae9246bd51fb785)): ?>
<?php $component = $__componentOriginal91a231a9270579fa1ae9246bd51fb785; ?>
<?php unset($__componentOriginal91a231a9270579fa1ae9246bd51fb785); ?>
<?php endif; ?>
    <form method="GET" class="card mb-6 flex gap-2 p-3">
        <input name="action" value="<?php echo e(request('action')); ?>" class="field-input" placeholder="<?php echo e(__('Filter by action (e.g. transaction., customer., support.)')); ?>">
        <button class="btn-secondary"><?php echo e(__('Filter')); ?></button>
    </form>
    <div class="card overflow-hidden">
        <div class="overflow-x-auto"><table class="table-base">
            <thead><tr><th><?php echo e(__('Date')); ?></th><?php if($layout === 'admin'): ?><th><?php echo e(__('Company')); ?></th><?php endif; ?><th><?php echo e(__('Actor')); ?></th><th><?php echo e(__('Action')); ?></th><th><?php echo e(__('Object')); ?></th><th><?php echo e(__('Data')); ?></th><th><?php echo e(__('IP')); ?></th></tr></thead>
            <tbody><?php $__empty_1 = true; $__currentLoopData = $logs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $log): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                    <td class="whitespace-nowrap text-xs text-slate-500"><?php echo e($log->created_at->timezone($tz)->format('d/m/Y H:i:s')); ?></td>
                    <?php if($layout === 'admin'): ?><td class="text-xs"><?php echo e($log->tenant_id ? '#'.$log->tenant_id : '—'); ?></td><?php endif; ?>
                    <td class="text-xs"><?php echo e($log->user?->name ?? ucfirst($log->actor_type)); ?><p class="text-[10px] text-slate-400"><?php echo e($log->actor_type); ?></p></td>
                    <td><code class="text-xs"><?php echo e($log->action); ?></code></td>
                    <td class="text-xs text-slate-500"><?php echo e($log->subject_type); ?> <?php echo e($log->subject_id ? '#'.$log->subject_id : ''); ?></td>
                    <td class="max-w-sm truncate font-mono text-[11px] text-slate-500" title="<?php echo e(json_encode($log->data, JSON_UNESCAPED_UNICODE)); ?>"><?php echo e($log->data ? json_encode($log->data, JSON_UNESCAPED_UNICODE) : ''); ?></td>
                    <td class="text-xs text-slate-400"><?php echo e($log->ip); ?></td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr><td colspan="7" class="py-8 text-center text-slate-500"><?php echo e(__('No records.')); ?></td></tr>
            <?php endif; ?></tbody>
        </table></div>
        <div class="border-t border-slate-100 px-4 py-3"><?php echo e($logs->links()); ?></div>
    </div>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal511d4862ff04963c3c16115c05a86a9d)): ?>
<?php $attributes = $__attributesOriginal511d4862ff04963c3c16115c05a86a9d; ?>
<?php unset($__attributesOriginal511d4862ff04963c3c16115c05a86a9d); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal511d4862ff04963c3c16115c05a86a9d)): ?>
<?php $component = $__componentOriginal511d4862ff04963c3c16115c05a86a9d; ?>
<?php unset($__componentOriginal511d4862ff04963c3c16115c05a86a9d); ?>
<?php endif; ?>
<?php /**PATH /var/www/fidelia/resources/views/audit.blade.php ENDPATH**/ ?>