<?php if (isset($component)) { $__componentOriginalc8c9fd5d7827a77a31381de67195f0c3 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalc8c9fd5d7827a77a31381de67195f0c3 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.layouts.admin','data' => ['title' => 'Terminal']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('layouts.admin'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => 'Terminal']); ?>
    <?php if (isset($component)) { $__componentOriginal91a231a9270579fa1ae9246bd51fb785 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal91a231a9270579fa1ae9246bd51fb785 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.page-header','data' => ['title' => __('Laravel terminal'),'description' => __('Run Artisan commands on the server without SSH, for example after uploading code or changing the .env. Every run is recorded in the audit log.')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.page-header'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Laravel terminal')),'description' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Run Artisan commands on the server without SSH, for example after uploading code or changing the .env. Every run is recorded in the audit log.'))]); ?>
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

    <section class="card p-5" data-terminal data-url="<?php echo e(route('admin.terminal.run')); ?>">
        <label for="terminal-command" class="field-label"><?php echo e(__('Command')); ?></label>
        <input id="terminal-command" type="text" class="field-input font-mono text-sm" value="php artisan migrate:status" spellcheck="false" autocomplete="off" autocapitalize="off"
               maxlength="500" placeholder="<?php echo e(__('e.g. :command', ['command' => 'php artisan db:seed --class="Database\Seeders\DatabaseSeeder" --force'])); ?>" data-terminal-input aria-describedby="terminal-help">
        <p id="terminal-help" class="mt-1.5 text-xs text-slate-500">
            <?php echo __('Whatever you type here is run; the <code>php artisan</code> prefix is optional and Enter also runs it. Options go with <code>=</code> (<code>--queue=wallet</code>).'); ?>

            <?php echo __('Commands that wipe the database (<code>migrate:fresh</code>, <code>db:wipe</code>…), change the key (<code>key:generate</code>), reveal secrets or never finish (<code>tinker</code>, <code>queue:listen</code>) are blocked.'); ?>

        </p>

        <label for="terminal-preset" class="field-label mt-4"><?php echo e(__('Common commands')); ?></label>
        <select id="terminal-preset" class="field-input font-mono text-sm" data-terminal-preset>
            <option value=""><?php echo e(__('Pick one to type it into the field…')); ?></option>
            <?php $__currentLoopData = $presets; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $group => $commands): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <optgroup label="<?php echo e(__($group)); ?>">
                    <?php $__currentLoopData = $commands; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $command => $description): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="php artisan <?php echo e($command); ?>" data-description="<?php echo e(__($description)); ?>">php artisan <?php echo e($command); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </optgroup>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
        <p class="mt-1.5 min-h-5 text-xs text-slate-500" data-terminal-hint aria-live="polite"></p>

        <div class="mt-4 flex gap-2">
            <button type="button" class="btn-primary" data-terminal-run><?php echo e(__('Run')); ?></button>
            <button type="button" class="btn-secondary" data-terminal-clear><?php echo e(__('Clear')); ?></button>
        </div>

        <pre class="mt-4 max-h-[32rem] min-h-[22rem] overflow-y-auto rounded-lg border border-slate-800 bg-[#0d1117] p-4 font-mono text-sm leading-relaxed whitespace-pre-wrap break-words text-[#58ff7e]"
             data-terminal-screen role="log" aria-live="polite" aria-label="<?php echo e(__('Terminal output')); ?>" tabindex="0"><?php echo e(__('Laravel terminal ready...')); ?></pre>
    </section>

    <p class="mt-6 text-sm text-slate-500"><?php echo e(__('Slow commands (migrations, queues) can take up to 2 minutes; do not close the page. To wipe or rebuild the database use SSH or phpMyAdmin: they are blocked here on purpose.')); ?></p>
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
<?php /**PATH /var/www/fidelia/resources/views/admin/terminal.blade.php ENDPATH**/ ?>