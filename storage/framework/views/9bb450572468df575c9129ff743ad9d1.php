<?php
    use App\WebAnalytics\Report;

    [$deviceName, $width, $height] = Report::DEVICES[$device];
    $maxElement = max(array_column($elements, 'total') ?: [1]) ?: 1;
    $title = $pages[$path]['title'] ?? $path;
?>
<?php if (isset($component)) { $__componentOriginalc8c9fd5d7827a77a31381de67195f0c3 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalc8c9fd5d7827a77a31381de67195f0c3 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.layouts.admin','data' => ['title' => __('Heatmap')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('layouts.admin'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Heatmap'))]); ?>
    <?php if (isset($component)) { $__componentOriginal91a231a9270579fa1ae9246bd51fb785 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal91a231a9270579fa1ae9246bd51fb785 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.page-header','data' => ['title' => __('Heatmap'),'description' => __('Where visitors click on each page of the public site, shown on the page as it looks today.'),'back' => route('admin.analytics.overview', $r->params())]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.page-header'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Heatmap')),'description' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Where visitors click on each page of the public site, shown on the page as it looks today.')),'back' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route('admin.analytics.overview', $r->params()))]); ?>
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

    <?php echo $__env->make('admin.analytics.partials.filters', ['route' => 'admin.analytics.heatmap', 'keep' => ['device' => $device, 'path' => $path]], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <div class="card mb-6 flex flex-wrap items-end gap-4 p-4">
        <form method="GET" action="<?php echo e(route('admin.analytics.heatmap')); ?>" class="flex min-w-64 flex-1 items-end gap-3">
            <?php $__currentLoopData = $r->params() + ['device' => $device]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $name => $value): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><input type="hidden" name="<?php echo e($name); ?>" value="<?php echo e($value); ?>"><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            <?php if (isset($component)) { $__componentOriginal231e2c645bf8af0c5c05a5dc5a94c862 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal231e2c645bf8af0c5c05a5dc5a94c862 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.select','data' => ['name' => 'path','label' => __('Page'),'options' => collect($pages)->mapWithKeys(fn ($p, $k) => [$k => $p['title'].' — '.$k.' ('.number_format($p['clicks']).' '.($p['clicks'] === 1 ? __('click') : __('clicks')).')']),'value' => $path,'class' => 'min-w-0 flex-1','dataWaAutosubmit' => true]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.select'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'path','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Page')),'options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(collect($pages)->mapWithKeys(fn ($p, $k) => [$k => $p['title'].' — '.$k.' ('.number_format($p['clicks']).' '.($p['clicks'] === 1 ? __('click') : __('clicks')).')'])),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($path),'class' => 'min-w-0 flex-1','data-wa-autosubmit' => true]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal231e2c645bf8af0c5c05a5dc5a94c862)): ?>
<?php $attributes = $__attributesOriginal231e2c645bf8af0c5c05a5dc5a94c862; ?>
<?php unset($__attributesOriginal231e2c645bf8af0c5c05a5dc5a94c862); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal231e2c645bf8af0c5c05a5dc5a94c862)): ?>
<?php $component = $__componentOriginal231e2c645bf8af0c5c05a5dc5a94c862; ?>
<?php unset($__componentOriginal231e2c645bf8af0c5c05a5dc5a94c862); ?>
<?php endif; ?>
            <button class="btn-secondary"><?php echo e(__('View')); ?></button>
        </form>
        <div>
            <p class="field-label"><?php echo e(__('Device')); ?></p>
            <div class="flex flex-wrap gap-1 rounded-xl bg-slate-100 p-1">
                <?php $__currentLoopData = Report::DEVICES; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => [$name]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <a href="<?php echo e(route('admin.analytics.heatmap', $r->params() + ['device' => $key, 'path' => $path])); ?>" <?php if($key === $device): ?> aria-current="true" <?php endif; ?>
                       class="<?php echo \Illuminate\Support\Arr::toCssClasses(['rounded-lg px-3 py-1.5 text-sm font-medium transition focus-visible:outline-2 focus-visible:outline-brand-600',
                           'bg-white text-slate-900 shadow-sm' => $key === $device, 'text-slate-600 hover:text-slate-900' => $key !== $device]); ?>"><?php echo e(__($name)); ?></a>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        </div>
        <dl class="flex gap-6 text-center lg:pb-1">
            <div><dt class="text-xs text-slate-500"><?php echo e(__('Clicks')); ?></dt><dd class="text-lg font-bold tabular-nums text-slate-900"><?php echo e(number_format($clicks)); ?></dd></div>
            <div><dt class="text-xs text-slate-500"><?php echo e(__('Visits')); ?></dt><dd class="text-lg font-bold tabular-nums text-slate-900"><?php echo e(number_format($views)); ?></dd></div>
            <div><dt class="text-xs text-slate-500"><?php echo e(__('Clicks per visit')); ?></dt><dd class="text-lg font-bold tabular-nums text-slate-900"><?php echo e($views > 0 ? number_format($clicks / $views, 1) : '—'); ?></dd></div>
        </dl>
    </div>

    <div class="grid gap-6 xl:grid-cols-4">
        <section class="card overflow-hidden xl:col-span-3" aria-label="<?php echo e(__('Page with its heatmap')); ?>">
            <div class="flex flex-wrap items-center gap-3 border-b border-slate-100 px-4 py-2.5 text-xs text-slate-500">
                <span class="min-w-0 flex-1 truncate font-mono" title="<?php echo e($pageUrl); ?>"><?php echo e($pageUrl); ?></span>
                <span class="flex items-center gap-2" aria-hidden="true"><?php echo e(__('Few clicks')); ?>

                    <span class="h-2 w-24 rounded-full" style="background: linear-gradient(90deg, #0040ff, #00d5ff, #00e050, #ffe600, #ff1e00)"></span> <?php echo e(__('Many')); ?></span>
            </div>
            <?php if($clicks === 0): ?>
                <p class="border-b border-amber-100 bg-amber-50 px-4 py-2 text-sm text-amber-900"><?php echo e(__('This page has no :device clicks in this period yet. They are saved when the visitor leaves the page or switches tabs.', ['device' => mb_strtolower(__($deviceName))])); ?></p>
            <?php endif; ?>
            <div data-wa-heatmap data-width="<?php echo e($width); ?>" data-height="<?php echo e($height); ?>" class="relative overflow-hidden bg-slate-100" style="height: <?php echo e($height); ?>px">
                
                <iframe src="<?php echo e($pageUrl); ?>" title="<?php echo e(__(':title with its heatmap', ['title' => $title])); ?>" width="<?php echo e($width); ?>" height="<?php echo e($height); ?>" sandbox="allow-same-origin allow-scripts"
                        class="absolute left-0 top-0 origin-top-left border-0 bg-white"></iframe>
                <div data-wa-loading class="absolute inset-0 grid place-items-center bg-slate-100/80 text-sm text-slate-500"><?php echo e(__('Loading the page…')); ?></div>
            </div>
            <p class="border-t border-slate-100 px-4 py-2 text-xs text-slate-500">
                <?php echo e(__('Shown at :width px wide (:device); you can scroll inside the page. Each click is placed on the element where it happened or, if that element no longer exists, at its position on the page.', ['width' => $width, 'device' => mb_strtolower(__($deviceName))])); ?><?php if($clicks > count($points)): ?> <?php echo e(__('The :count most recent clicks are drawn.', ['count' => number_format(count($points))])); ?><?php endif; ?>
            </p>
        </section>

        <aside class="card overflow-hidden">
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="font-semibold text-slate-900"><?php echo e(__('Most clicked elements')); ?></h2>
                <p class="text-xs text-slate-500"><?php echo e(__('Tap one to see it on the page.')); ?></p>
            </div>
            <?php if(empty($elements)): ?>
                <p class="px-5 py-8 text-center text-sm text-slate-400"><?php echo e(__('No clicks yet.')); ?></p>
            <?php else: ?>
                <ol class="divide-y divide-slate-100">
                    <?php $__currentLoopData = $elements; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $el): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <li>
                            <button type="button" data-wa-selector="<?php echo e($el['selector']); ?>" title="<?php echo e($el['text']); ?>" class="relative block w-full px-5 py-2.5 text-left text-sm hover:bg-slate-50">
                                <span class="absolute inset-y-1 left-0 rounded-r bg-brand-50" style="width: <?php echo e(round($el['total'] / $maxElement * 100, 1)); ?>%" aria-hidden="true"></span>
                                <span class="relative flex items-center gap-3">
                                    <span class="w-5 shrink-0 text-xs text-slate-400"><?php echo e($i + 1); ?></span>
                                    <span class="min-w-0 flex-1"><span class="block truncate text-slate-800"><?php echo e($el['text']); ?></span><span class="text-xs text-slate-400"><?php echo e(__($el['type'])); ?></span></span>
                                    <span class="shrink-0 text-xs tabular-nums"><strong class="text-slate-900"><?php echo e(number_format($el['total'])); ?></strong> · <?php echo e($clicks ? round($el['total'] / $clicks * 100) : 0); ?> %</span>
                                </span>
                            </button>
                        </li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </ol>
            <?php endif; ?>
        </aside>
    </div>

    <script type="application/json" data-wa-points><?php echo json_encode($points, 15, 512) ?></script>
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
<?php /**PATH /var/www/fidelia/resources/views/admin/analytics/heatmap.blade.php ENDPATH**/ ?>