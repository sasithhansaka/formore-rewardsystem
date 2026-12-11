<?php if (isset($component)) { $__componentOriginalc8c9fd5d7827a77a31381de67195f0c3 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalc8c9fd5d7827a77a31381de67195f0c3 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.layouts.admin','data' => ['title' => __('Queues & jobs')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('layouts.admin'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Queues & jobs'))]); ?>
    <?php if (isset($component)) { $__componentOriginal91a231a9270579fa1ae9246bd51fb785 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal91a231a9270579fa1ae9246bd51fb785 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.page-header','data' => ['title' => __('Queues & jobs'),'description' => __('Queues: default, wallet, messages, webhooks. On your own server use supervisor; on shared hosting (cPanel, HostGator) the cron below is enough (see docs/DEPLOYMENT.md).')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.page-header'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Queues & jobs')),'description' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Queues: default, wallet, messages, webhooks. On your own server use supervisor; on shared hosting (cPanel, HostGator) the cron below is enough (see docs/DEPLOYMENT.md).'))]); ?>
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
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <?php $__empty_1 = true; $__currentLoopData = $queues; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $q): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <?php if (isset($component)) { $__componentOriginal01e87901d1d4257641ca1465090a996e = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal01e87901d1d4257641ca1465090a996e = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.stat','data' => ['label' => __('Queue :name', ['name' => $q->queue]),'value' => number_format($q->n),'hint' => __('Oldest: :time', ['time' => \Carbon\Carbon::createFromTimestamp($q->oldest)->diffForHumans()]),'icon' => 'server']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.stat'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Queue :name', ['name' => $q->queue])),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(number_format($q->n)),'hint' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Oldest: :time', ['time' => \Carbon\Carbon::createFromTimestamp($q->oldest)->diffForHumans()])),'icon' => 'server']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal01e87901d1d4257641ca1465090a996e)): ?>
<?php $attributes = $__attributesOriginal01e87901d1d4257641ca1465090a996e; ?>
<?php unset($__attributesOriginal01e87901d1d4257641ca1465090a996e); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal01e87901d1d4257641ca1465090a996e)): ?>
<?php $component = $__componentOriginal01e87901d1d4257641ca1465090a996e; ?>
<?php unset($__componentOriginal01e87901d1d4257641ca1465090a996e); ?>
<?php endif; ?>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <?php if (isset($component)) { $__componentOriginal01e87901d1d4257641ca1465090a996e = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal01e87901d1d4257641ca1465090a996e = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.stat','data' => ['label' => __('Queues'),'value' => __('Empty'),'icon' => 'check','tone' => 'green']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.stat'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Queues')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Empty')),'icon' => 'check','tone' => 'green']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal01e87901d1d4257641ca1465090a996e)): ?>
<?php $attributes = $__attributesOriginal01e87901d1d4257641ca1465090a996e; ?>
<?php unset($__attributesOriginal01e87901d1d4257641ca1465090a996e); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal01e87901d1d4257641ca1465090a996e)): ?>
<?php $component = $__componentOriginal01e87901d1d4257641ca1465090a996e; ?>
<?php unset($__componentOriginal01e87901d1d4257641ca1465090a996e); ?>
<?php endif; ?>
        <?php endif; ?>
        <?php $late = ! $cron['last_run'] || $cron['last_run']->lt(now()->subMinutes(20)); ?>
        <?php if (isset($component)) { $__componentOriginal01e87901d1d4257641ca1465090a996e = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal01e87901d1d4257641ca1465090a996e = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.stat','data' => ['label' => __('Last cron run'),'value' => $cron['last_run']?->diffForHumans() ?? __('Never'),'icon' => 'clock','tone' => $late ? 'amber' : 'green','hint' => $late ? __('Add the cron below: without it, scheduled tasks do not run.') : $cron['last_run']->timezone('America/Tegucigalpa')->format('d/m/Y H:i')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.stat'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Last cron run')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($cron['last_run']?->diffForHumans() ?? __('Never')),'icon' => 'clock','tone' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($late ? 'amber' : 'green'),'hint' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($late ? __('Add the cron below: without it, scheduled tasks do not run.') : $cron['last_run']->timezone('America/Tegucigalpa')->format('d/m/Y H:i'))]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal01e87901d1d4257641ca1465090a996e)): ?>
<?php $attributes = $__attributesOriginal01e87901d1d4257641ca1465090a996e; ?>
<?php unset($__attributesOriginal01e87901d1d4257641ca1465090a996e); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal01e87901d1d4257641ca1465090a996e)): ?>
<?php $component = $__componentOriginal01e87901d1d4257641ca1465090a996e; ?>
<?php unset($__componentOriginal01e87901d1d4257641ca1465090a996e); ?>
<?php endif; ?>
    </div>

    <section class="card mt-6 overflow-hidden" aria-labelledby="cron-title">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 id="cron-title" class="font-semibold text-slate-900"><?php echo e(__('Cron for cPanel / HostGator')); ?></h2>
            <p class="mt-1 text-sm text-slate-500"><?php echo __('In cPanel go to <strong>Advanced › Cron Jobs</strong>, under “Common Settings” choose <strong>Once Per Fifteen Minutes (*/15)</strong>, paste the command and click <strong>Add New Cron Job</strong>. It is the only cron Fidelia needs.'); ?></p>
        </div>
        <div class="overflow-x-auto"><table class="table-base">
            <thead><tr><th><?php echo e(__('Minute')); ?></th><th><?php echo e(__('Hour')); ?></th><th><?php echo e(__('Day')); ?></th><th><?php echo e(__('Month')); ?></th><th><?php echo e(__('Day of week')); ?></th><th><?php echo e(__('Command')); ?></th><th></th></tr></thead>
            <tbody><tr>
                <td class="font-mono">*/15</td><td class="font-mono">*</td><td class="font-mono">*</td><td class="font-mono">*</td><td class="font-mono">*</td>
                <td class="font-mono text-xs break-all text-rose-700"><?php echo e($cron['command']); ?></td>
                <td class="whitespace-nowrap"><button type="button" class="btn-secondary" data-copy="<?php echo e($cron['command']); ?>"><?php echo e(__('Copy command')); ?></button></td>
            </tr></tbody>
        </table></div>
        <div class="space-y-2 border-t border-slate-100 px-5 py-4 text-sm text-slate-600">
            <p class="flex flex-wrap items-center gap-2"><?php echo __('Full line for <code>crontab</code> (SSH):'); ?>

                <code class="rounded bg-slate-100 px-2 py-1 font-mono text-xs break-all"><?php echo e($cron['line']); ?></code>
                <button type="button" class="text-xs font-medium text-brand-700 hover:underline" data-copy="<?php echo e($cron['line']); ?>"><?php echo e(__('Copy line')); ?></button></p>
            <p><?php if($cron['via_scheduler']): ?><?php echo e(__('Every 15 minutes the cron runs the scheduled tasks and processes the queues (messages, campaigns, webhooks).')); ?><?php else: ?><?php echo __('Every 15 minutes the cron runs the scheduled tasks; for it to process the queues too, set <code>QUEUE_VIA_SCHEDULER=true</code> in the .env.'); ?><?php endif; ?>
                <?php echo e($cron['wallet_connection'] === 'deferred' ? __('Wallet passes are updated instantly, without waiting for the cron.') : __('Wallet passes are updated when the queue is processed; to make it instant, set QUEUE_WALLET_CONNECTION=deferred in the .env.')); ?></p>
            <p><?php echo __('Use */15 (not */17 or */20) so it lines up with the daily tasks at 05:00, 06:00, 07:00… If the command-line PHP is not 8.2+, change the path with <code>CRON_PHP_BINARY</code> (for example <code>/usr/local/bin/ea-php82</code>). Do not add crons for <code>optimize:clear</code> or <code>storage:link</code>: they are run once from Terminal.'); ?></p>
        </div>
    </section>

    <div class="card mt-6 overflow-hidden">
        <h2 class="border-b border-slate-100 px-5 py-4 font-semibold text-slate-900"><?php echo e(__('Failed jobs')); ?></h2>
        <?php if($failed->isEmpty()): ?>
            <?php if (isset($component)) { $__componentOriginal0d34c8741b1a71c3623a1c9c1f10e756 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal0d34c8741b1a71c3623a1c9c1f10e756 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.empty','data' => ['icon' => 'check','title' => __('No failed jobs')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.empty'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['icon' => 'check','title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('No failed jobs'))]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal0d34c8741b1a71c3623a1c9c1f10e756)): ?>
<?php $attributes = $__attributesOriginal0d34c8741b1a71c3623a1c9c1f10e756; ?>
<?php unset($__attributesOriginal0d34c8741b1a71c3623a1c9c1f10e756); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal0d34c8741b1a71c3623a1c9c1f10e756)): ?>
<?php $component = $__componentOriginal0d34c8741b1a71c3623a1c9c1f10e756; ?>
<?php unset($__componentOriginal0d34c8741b1a71c3623a1c9c1f10e756); ?>
<?php endif; ?>
        <?php else: ?>
            <div class="overflow-x-auto"><table class="table-base">
                <thead><tr><th><?php echo e(__('Date')); ?></th><th><?php echo e(__('Queue')); ?></th><th><?php echo e(__('Job')); ?></th><th>Error</th><th></th></tr></thead>
                <tbody><?php $__currentLoopData = $failed; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $job): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php $payload = json_decode($job->payload, true); ?>
                    <tr>
                        <td class="whitespace-nowrap text-xs text-slate-500"><?php echo e($job->failed_at); ?></td>
                        <td><?php echo e($job->queue); ?></td>
                        <td class="font-mono text-xs"><?php echo e(class_basename($payload['displayName'] ?? '')); ?></td>
                        <td class="max-w-lg truncate text-xs text-red-700" title="<?php echo e(\Illuminate\Support\Str::limit($job->exception, 2000)); ?>"><?php echo e(\Illuminate\Support\Str::before($job->exception, "\n")); ?></td>
                        <td class="flex gap-2">
                            <form method="POST" action="<?php echo e(route('admin.jobs.retry', $job->uuid)); ?>"><?php echo csrf_field(); ?><button class="text-xs font-medium text-brand-700 hover:underline"><?php echo e(__('Retry')); ?></button></form>
                            <form method="POST" action="<?php echo e(route('admin.jobs.forget', $job->uuid)); ?>" data-confirm="<?php echo e(__('Discard this failed job?')); ?>"><?php echo csrf_field(); ?><button class="text-xs text-slate-500 hover:underline"><?php echo e(__('Discard')); ?></button></form>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></tbody>
            </table></div>
        <?php endif; ?>
    </div>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalc8c9fd5d7827a77a31381de67195f0c3)): ?>
<?php $attributes = $__attributesOriginalc8c9fd5d7827a77a31381de67195f0c3; ?>
<?php unset($__attributesOriginalc8c9fd5d7827a77a31381de67195f0c3); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalc8c9fd5d7827a77a31381de67195f0c3)): ?>
<?php $component = $__componentOriginalc8c9fd5d7827a77a31381de67195f0c3; ?>
<?php unset($__componentOriginalc8c9fd5d7827a77a31381de67195f0c3); ?>
<?php endif; ?>
<?php /**PATH /var/www/fidelia/resources/views/admin/jobs.blade.php ENDPATH**/ ?>