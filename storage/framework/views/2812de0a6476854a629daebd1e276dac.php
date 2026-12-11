
<?php
    $guides = \App\Support\Guides::all();
    $groups = \App\Support\Guides::tutorials();
    $total = array_sum(array_map(fn ($g) => count($g['items']), $groups));
?>
<?php if (isset($component)) { $__componentOriginalf103f87f9e6975b672a2453f5462c100 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalf103f87f9e6975b672a2453f5462c100 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.layouts.marketing','data' => ['title' => __('Tutorials'),'description' => __(':platform tutorials by topic: creating your card, each program type, the register app, customers, messages and your account.', ['platform' => platform_name()])]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('layouts.marketing'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Tutorials')),'description' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__(':platform tutorials by topic: creating your card, each program type, the register app, customers, messages and your account.', ['platform' => platform_name()]))]); ?>
    <div class="mx-auto max-w-6xl px-4 pb-16 pt-28 sm:px-6">
        <h1 class="text-4xl font-semibold tracking-tight text-slate-900 sm:text-6xl"><?php echo e(__('Tutorials')); ?></h1>
        <p class="mt-4 max-w-2xl text-lg text-slate-600"><?php echo e(__(':count tutorials by topic. Each one comes with written steps to follow with the dashboard open.', ['count' => $total])); ?></p>
        <p class="mt-3 flex flex-wrap gap-x-5 gap-y-1 text-sm font-semibold text-slate-900">
            <a href="<?php echo e(route('guides')); ?>" class="underline decoration-slate-300 underline-offset-4 hover:decoration-slate-900"><?php echo e(__('Step-by-step documentation →')); ?></a>
            <a href="<?php echo e(route('docs.api')); ?>" class="underline decoration-slate-300 underline-offset-4 hover:decoration-slate-900"><?php echo e(__('API documentation →')); ?></a>
        </p>

        <?php $__currentLoopData = $groups; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $n => $group): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <section aria-labelledby="tema-<?php echo e($n); ?>" class="mt-14">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500"><?php echo e(str_pad($n + 1, 2, '0', STR_PAD_LEFT)); ?> — <?php echo e(count($group['items'])); ?> <?php echo e(count($group['items']) === 1 ? __('tutorial') : __('tutorials')); ?></p>
                <h2 id="tema-<?php echo e($n); ?>" class="mt-1 text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl"><?php echo e($group['title']); ?></h2>
                <p class="mt-1 text-slate-600"><?php echo e($group['intro']); ?></p>

                <ul class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    <?php $__currentLoopData = $group['items']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php
                            $linked = array_values(array_filter($t['guides'], fn ($s) => isset($guides[$s])));
                            $steps = array_sum(array_map(fn ($s) => count($guides[$s]['steps']), $linked));
                            $video = $t['video'] ?? null;
                        ?>
                        <li class="flex flex-col overflow-hidden rounded-3xl bg-white shadow-[0_18px_50px_-30px_rgba(15,23,42,.45)] ring-1 ring-slate-200/70">
                            <div class="aspect-video bg-slate-900">
                                <?php if($video && str_ends_with(parse_url($video, PHP_URL_PATH) ?? '', '.mp4')): ?>
                                    <video src="<?php echo e($video); ?>" controls preload="none" class="size-full object-cover" aria-label="<?php echo e(__('Video: :title', ['title' => $t['title']])); ?>"></video>
                                <?php elseif($video): ?>
                                    <iframe src="<?php echo e($video); ?>" title="<?php echo e(__('Video: :title', ['title' => $t['title']])); ?>" loading="lazy" class="size-full" allow="accelerometer; encrypted-media; picture-in-picture" allowfullscreen></iframe>
                                <?php else: ?>
                                    <div class="grid size-full place-items-center bg-gradient-to-br from-slate-800 to-slate-950 text-center">
                                        <span>
                                            <span class="mx-auto grid size-12 place-items-center rounded-full bg-white/10 text-white" aria-hidden="true">
                                                <svg viewBox="0 0 24 24" class="ml-0.5 size-5" fill="currentColor"><path d="M8 5.5v13l11-6.5-11-6.5Z"/></svg>
                                            </span>
                                            <span class="mt-3 block text-xs font-medium text-white/70"><?php echo e(__('Video coming soon')); ?></span>
                                        </span>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="flex flex-1 flex-col p-5">
                                <h3 class="font-semibold leading-snug tracking-tight text-slate-900"><?php echo e($t['title']); ?></h3>
                                <p class="mt-1 text-sm text-slate-600"><?php echo e($t['summary']); ?></p>
                                <?php if($linked): ?>
                                    <p class="mt-auto pt-4 text-xs font-medium text-slate-500"><?php echo e(__(':count written steps', ['count' => $steps])); ?></p>
                                    <ul class="mt-1 space-y-1 text-sm">
                                        <?php $__currentLoopData = $linked; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <li><a href="<?php echo e(route('guides.show', $s)); ?>" class="font-semibold text-slate-900 underline decoration-slate-300 underline-offset-4 hover:decoration-slate-900"><?php echo e($guides[$s]['title']); ?></a></li>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </ul>
                                <?php endif; ?>
                            </div>
                        </li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </ul>
            </section>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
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
<?php /**PATH /var/www/fidelia/resources/views/guides/tutorials.blade.php ENDPATH**/ ?>