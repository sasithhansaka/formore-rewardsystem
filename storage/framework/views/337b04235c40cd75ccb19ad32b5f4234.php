
<?php
    $guides = \App\Support\Guides::all();
    $guide = $guides[$slug];
    $categories = \App\Support\Guides::grouped();
    $cat = $categories[$guide['category']];
    $siblings = array_keys($cat['guides']);
    $i = array_search($slug, $siblings, true);
    $prev = $siblings[$i - 1] ?? null;
    $next = $siblings[$i + 1] ?? null;
    $related = array_values(array_filter($guide['related'] ?? [], fn ($r) => isset($guides[$r]) && $r !== $slug));
    $plans = \App\Support\Marketing::plans();
    $badge = isset($guide['feature']) && $plans->isNotEmpty() ? \App\Support\Marketing::featurePlans($plans, $guide['feature']) : null;
?>
<?php if (isset($component)) { $__componentOriginalf103f87f9e6975b672a2453f5462c100 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalf103f87f9e6975b672a2453f5462c100 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.layouts.marketing','data' => ['title' => $guide['title'],'description' => __(':intro Step-by-step guide for :platform.', ['intro' => $guide['intro'], 'platform' => platform_name()])]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('layouts.marketing'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($guide['title']),'description' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__(':intro Step-by-step guide for :platform.', ['intro' => $guide['intro'], 'platform' => platform_name()]))]); ?>
    <div class="mx-auto max-w-6xl px-4 pb-16 pt-28 sm:px-6">
        <div class="grid gap-10 lg:grid-cols-[15rem_1fr]">
            <aside class="order-2 lg:order-1 lg:sticky lg:top-28 lg:self-start">
                <nav aria-label="<?php echo e(__(':category guides', ['category' => $cat['title']])); ?>">
                    <p class="px-3 text-xs font-semibold uppercase tracking-wider text-slate-500"><?php echo e($cat['title']); ?></p>
                    <ul class="mt-2 space-y-0.5 text-sm">
                        <?php $__currentLoopData = $cat['guides']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $g): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <li><a href="<?php echo e(route('guides.show', $key)); ?>" <?php if($key === $slug): ?> aria-current="page" <?php endif; ?>
                                   class="block rounded-lg px-3 py-2 text-slate-700 hover:bg-white hover:text-slate-900 aria-[current=page]:bg-slate-900 aria-[current=page]:text-white"><?php echo e($g['title']); ?></a></li>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </ul>
                    <a href="<?php echo e(route('guides')); ?>" class="mt-4 block px-3 text-sm font-semibold text-slate-900 hover:underline"><?php echo e(__('See all categories →')); ?></a>
                </nav>
            </aside>

            <article class="order-1 min-w-0 lg:order-2">
                <nav aria-label="<?php echo e(__('Breadcrumb')); ?>" class="text-sm text-slate-600">
                    <a href="<?php echo e(route('guides')); ?>" class="hover:text-slate-900"><?php echo e(__('Documentation')); ?></a>
                    <span aria-hidden="true" class="mx-1.5 text-slate-400">›</span>
                    <a href="<?php echo e(route('guides')); ?>#<?php echo e($guide['category']); ?>" class="hover:text-slate-900"><?php echo e($cat['title']); ?></a>
                </nav>
                <h1 class="mt-3 text-3xl font-semibold tracking-tight text-slate-900 sm:text-5xl"><?php echo e($guide['title']); ?></h1>
                <p class="mt-3 text-lg text-slate-600"><strong class="font-semibold text-slate-900"><?php echo e(__('What it’s for:')); ?></strong> <?php echo e($guide['intro']); ?></p>
                <?php if($badge): ?>
                    <p class="mt-4 inline-block rounded-full bg-white px-3 py-1 text-xs font-medium text-slate-600 ring-1 ring-slate-200"><?php echo e(__('Available on: :plans', ['plans' => $badge])); ?></p>
                <?php endif; ?>

                <ol class="mt-8 space-y-3">
                    <?php $__currentLoopData = $guide['steps']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $n => $step): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <li class="flex gap-4 rounded-2xl bg-white p-5 shadow-[0_18px_50px_-30px_rgba(15,23,42,.45)] ring-1 ring-slate-200/70">
                            <span class="grid size-8 shrink-0 place-items-center rounded-full bg-slate-900 text-sm font-semibold text-white" aria-hidden="true"><?php echo e($n + 1); ?></span>
                            <p class="self-center leading-relaxed text-slate-700"><?php echo e($step); ?></p>
                        </li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </ol>

                <?php if($guide['note'] ?? null): ?>
                    <p role="note" class="mt-6 rounded-2xl bg-amber-50 p-4 text-sm text-amber-900 ring-1 ring-amber-200"><?php echo e($guide['note']); ?></p>
                <?php endif; ?>
                <?php if(isset($guide['more'])): ?>
                    <a href="<?php echo e($guide['more'][1]); ?>" class="mt-6 inline-block font-semibold text-slate-900 underline decoration-slate-300 underline-offset-4 hover:decoration-slate-900"><?php echo e($guide['more'][0]); ?> →</a>
                <?php endif; ?>

                <?php if($related): ?>
                    <section aria-labelledby="relacionadas" class="mt-12">
                        <h2 id="relacionadas" class="text-sm font-semibold text-slate-900"><?php echo e(__('Related guides')); ?></h2>
                        <ul class="mt-3 flex flex-wrap gap-2 text-sm">
                            <?php $__currentLoopData = $related; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <li><a href="<?php echo e(route('guides.show', $r)); ?>" class="inline-block rounded-full bg-white px-3 py-1.5 font-medium text-slate-700 ring-1 ring-slate-200 hover:text-slate-900"><?php echo e($guides[$r]['title']); ?></a></li>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </ul>
                    </section>
                <?php endif; ?>

                <nav aria-label="<?php echo e(__('Previous and next guide')); ?>" class="mt-12 grid gap-3 border-t border-slate-200 pt-6 sm:grid-cols-2">
                    <?php if($prev): ?>
                        <a href="<?php echo e(route('guides.show', $prev)); ?>" class="rounded-2xl bg-white p-4 ring-1 ring-slate-200 hover:ring-slate-400">
                            <span class="block text-xs text-slate-500"><?php echo e(__('← Previous')); ?></span>
                            <span class="font-medium text-slate-900"><?php echo e($guides[$prev]['title']); ?></span>
                        </a>
                    <?php else: ?>
                        <span></span>
                    <?php endif; ?>
                    <?php if($next): ?>
                        <a href="<?php echo e(route('guides.show', $next)); ?>" class="rounded-2xl bg-white p-4 text-right ring-1 ring-slate-200 hover:ring-slate-400">
                            <span class="block text-xs text-slate-500"><?php echo e(__('Next →')); ?></span>
                            <span class="font-medium text-slate-900"><?php echo e($guides[$next]['title']); ?></span>
                        </a>
                    <?php endif; ?>
                </nav>
            </article>
        </div>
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
<?php /**PATH /var/www/fidelia/resources/views/guides/show.blade.php ENDPATH**/ ?>