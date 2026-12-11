
<?php
    $guides = \App\Support\Guides::all();
    $categories = \App\Support\Guides::grouped();
?>
<?php if (isset($component)) { $__componentOriginalf103f87f9e6975b672a2453f5462c100 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalf103f87f9e6975b672a2453f5462c100 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.layouts.marketing','data' => ['title' => __('Documentation'),'description' => __(':count step-by-step guides for using :platform: creating your card, working the register, customers, messages, account and agencies.', ['count' => count($guides), 'platform' => platform_name()])]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('layouts.marketing'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Documentation')),'description' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__(':count step-by-step guides for using :platform: creating your card, working the register, customers, messages, account and agencies.', ['count' => count($guides), 'platform' => platform_name()]))]); ?>
    <div class="mx-auto max-w-6xl px-4 pb-16 pt-28 sm:px-6">
        <h1 class="text-4xl font-semibold tracking-tight text-slate-900 sm:text-6xl"><?php echo e(__('Documentation')); ?></h1>
        <p class="mt-4 max-w-2xl text-lg text-slate-600"><?php echo e(__(':count step-by-step guides for using :platform. Pick one from the index or search for it by keyword.', ['count' => count($guides), 'platform' => platform_name()])); ?></p>
        <p class="mt-3 flex flex-wrap gap-x-5 gap-y-1 text-sm font-semibold text-slate-900">
            <a href="<?php echo e(route('tutorials')); ?>" class="underline decoration-slate-300 underline-offset-4 hover:decoration-slate-900"><?php echo e(__('Video tutorials →')); ?></a>
            <a href="<?php echo e(route('docs.api')); ?>" class="underline decoration-slate-300 underline-offset-4 hover:decoration-slate-900"><?php echo e(__('API documentation →')); ?></a>
        </p>

        <div class="mt-10 grid gap-8 lg:grid-cols-[15rem_1fr]">
            <aside class="lg:sticky lg:top-28 lg:self-start">
                <label for="docs-search" class="sr-only"><?php echo e(__('Search the documentation')); ?></label>
                <div class="relative">
                    <?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => 'search','class' => 'pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-slate-400']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'search','class' => 'pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-slate-400']); ?>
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
                    <input id="docs-search" type="search" data-docs-search autocomplete="off" placeholder="<?php echo e(__('Search: stamp, redemption, QR…')); ?>"
                           class="block h-11 w-full rounded-xl border-0 bg-white pl-9 pr-3 text-base text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:ring-2 focus:ring-slate-900 sm:text-sm">
                </div>
                <nav aria-label="<?php echo e(__('Categories')); ?>" class="mt-5 hidden lg:block">
                    <ul class="space-y-0.5 text-sm">
                        <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $cat): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <li><a href="#<?php echo e($key); ?>" class="flex items-center justify-between rounded-lg px-3 py-2 text-slate-700 hover:bg-white hover:text-slate-900">
                                <span class="flex items-center gap-2"><?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => $cat['icon'],'class' => 'size-4 text-slate-400']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($cat['icon']),'class' => 'size-4 text-slate-400']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $attributes = $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $component = $__componentOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?><?php echo e($cat['title']); ?></span>
                                <span class="text-xs text-slate-400"><?php echo e(count($cat['guides'])); ?></span>
                            </a></li>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </ul>
                </nav>
            </aside>

            <div class="space-y-6">
                <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $cat): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <section id="<?php echo e($key); ?>" data-docs-section aria-labelledby="<?php echo e($key); ?>-title"
                             class="scroll-mt-28 rounded-3xl bg-white p-5 shadow-[0_18px_50px_-30px_rgba(15,23,42,.45)] ring-1 ring-slate-200/70 sm:p-6">
                        <div class="flex items-start gap-3">
                            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-slate-900 text-white" aria-hidden="true"><?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => $cat['icon'],'class' => 'size-5']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($cat['icon']),'class' => 'size-5']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $attributes = $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $component = $__componentOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?></span>
                            <div>
                                <h2 id="<?php echo e($key); ?>-title" class="text-xl font-semibold tracking-tight text-slate-900"><?php echo e($cat['title']); ?></h2>
                                <p class="text-sm text-slate-600"><?php echo e($cat['intro']); ?> · <?php echo e(count($cat['guides'])); ?> <?php echo e(count($cat['guides']) === 1 ? __('guide') : __('guides')); ?></p>
                            </div>
                        </div>
                        <ul class="mt-4 grid gap-1 sm:grid-cols-2">
                            <?php $__currentLoopData = $cat['guides']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $slug => $g): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <li data-docs-item data-text="<?php echo e(\App\Support\Guides::searchText($g)); ?>">
                                    <a href="<?php echo e(route('guides.show', $slug)); ?>" class="group flex h-full gap-3 rounded-2xl p-3 transition hover:bg-slate-50">
                                        <span class="min-w-0">
                                            <span class="block font-medium text-slate-900 group-hover:underline"><?php echo e($g['title']); ?></span>
                                            <span class="mt-0.5 block text-sm text-slate-600"><?php echo e($g['intro']); ?></span>
                                        </span>
                                    </a>
                                </li>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </ul>
                    </section>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                <p data-docs-empty hidden class="rounded-2xl bg-white p-6 text-center text-slate-600 ring-1 ring-slate-200">
                    <?php echo __('We couldn’t find any guides with that word. Try another one or check the <a href=":url" class="font-semibold text-slate-900 underline">tutorials</a>.', ['url' => e(route('tutorials'))]); ?>

                </p>
            </div>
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
<?php /**PATH /var/www/fidelia/resources/views/guides/index.blade.php ENDPATH**/ ?>