
<?php
    $data = require resource_path('changelog.php');
    $badge = ['New' => 'bg-emerald-50 text-emerald-700 ring-emerald-200', 'Improved' => 'bg-sky-50 text-sky-700 ring-sky-200',
        'Fixed' => 'bg-amber-50 text-amber-800 ring-amber-200', 'Update notes' => 'bg-slate-100 text-slate-700 ring-slate-200'];
?>
<?php if (isset($component)) { $__componentOriginalf103f87f9e6975b672a2453f5462c100 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalf103f87f9e6975b672a2453f5462c100 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.layouts.marketing','data' => ['title' => __('Changelog'),'description' => __('What’s new in each version of :platform and how to update.', ['platform' => platform_name()])]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('layouts.marketing'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Changelog')),'description' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('What’s new in each version of :platform and how to update.', ['platform' => platform_name()]))]); ?>
    <div class="mx-auto max-w-4xl px-4 pb-16 pt-28 sm:px-6">
        <h1 class="text-4xl font-semibold tracking-tight text-slate-900 sm:text-6xl"><?php echo e(__('Changelog')); ?></h1>
        <p class="mt-4 max-w-2xl text-lg text-slate-600"><?php echo e(__('What’s new in each version of :platform and how to update.', ['platform' => platform_name()])); ?></p>
        <p class="mt-3 text-sm text-slate-500"><?php echo e(__('Latest version: :version', ['version' => $data['versions'][0]['version']])); ?> · <a href="#update" class="font-semibold text-slate-900 underline decoration-slate-300 underline-offset-4 hover:decoration-slate-900"><?php echo e(__('How to update →')); ?></a></p>

        <ol class="mt-12 space-y-8">
            <?php $__currentLoopData = $data['versions']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $release): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <li id="v<?php echo e($release['version']); ?>" class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200/80 sm:p-8">
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <h2 class="text-2xl font-semibold tracking-tight text-slate-900"><?php echo e(__('Version :version', ['version' => $release['version']])); ?></h2>
                        <time datetime="<?php echo e($release['date']); ?>" class="text-sm text-slate-500"><?php echo e(\Illuminate\Support\Carbon::parse($release['date'])->locale(app()->getLocale())->translatedFormat(__('F j, Y'))); ?></time>
                    </div>
                    <?php $__currentLoopData = $release['sections']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $section => $items): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <h3 class="mt-6"><span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 <?php echo e($badge[$section] ?? $badge['Update notes']); ?>"><?php echo e(__($section)); ?></span></h3>
                        <ul class="mt-3 list-disc space-y-2 pl-5 text-slate-700">
                            <?php $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><?php echo e(__($item)); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </ul>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </li>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </ol>

        <section id="update" aria-labelledby="update-title" class="mt-12 rounded-2xl bg-slate-900 p-6 text-slate-200 sm:p-8">
            <h2 id="update-title" class="text-2xl font-semibold tracking-tight text-white"><?php echo e(__('How to update')); ?></h2>
            <ol class="mt-4 list-decimal space-y-2 pl-5">
                <?php $__currentLoopData = $data['update_steps']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $step): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><?php echo e(__($step)); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </ol>
            <p class="mt-4 text-sm text-slate-400"><?php echo e(__('Your .env file and the storage folder are never replaced. If you modified Fidelia files, keep a copy of your changes before updating.')); ?></p>
        </section>
    </div>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalf103f87f9e6975b672a2453f5462c100)): ?>
<?php $attributes = $__attributesOriginalf103f87f9e6975b672a2453f5462c100; ?>
<?php unset($__attributesOriginalf103f87f9e6975b672a2453f5462c100); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalf103f87f9e6975b672a2453f5462c100)): ?>
<?php $component = $__componentOriginalf103f87f9e6975b672a2453f5462c100; ?>
<?php unset($__componentOriginalf103f87f9e6975b672a2453f5462c100); ?>
<?php endif; ?>
<?php /**PATH /var/www/fidelia/resources/views/public/changelog.blade.php ENDPATH**/ ?>