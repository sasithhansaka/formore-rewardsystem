<?php
    use App\WebAnalytics\Report;

    $s = $cards['summary'];
    $deviceNames = array_map(fn ($d) => $d[0], Report::DEVICES);
    $chart = [];
    foreach ($daily as $date => $d) {
        $chart[\Carbon\CarbonImmutable::parse($date)->format('d/m')] = $d['visits'];
    }
    $hourChart = [];
    foreach ($hours as $h => $v) {
        $hourChart[sprintf('%02d:00', $h)] = $v;
    }
    $peak = array_sum($hours) > 0 ? array_search(max($hours), $hours, true) : null;
?>
<?php if (isset($component)) { $__componentOriginalc8c9fd5d7827a77a31381de67195f0c3 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalc8c9fd5d7827a77a31381de67195f0c3 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.layouts.admin','data' => ['title' => __('Web analytics')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('layouts.admin'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Web analytics'))]); ?>
    <?php if (isset($component)) { $__componentOriginal91a231a9270579fa1ae9246bd51fb785 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal91a231a9270579fa1ae9246bd51fb785 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.page-header','data' => ['title' => __('Web analytics'),'description' => __('Public site visits measured by the platform itself: no cookies, no third-party services and no stored IP addresses.')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.page-header'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Web analytics')),'description' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Public site visits measured by the platform itself: no cookies, no third-party services and no stored IP addresses.'))]); ?>
         <?php $__env->slot('actions', null, []); ?> 
            <a href="<?php echo e(route('admin.analytics.heatmap', $r->params())); ?>" class="btn-secondary"><?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => 'eye','class' => 'size-4']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'eye','class' => 'size-4']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $attributes = $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $component = $__componentOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?> <?php echo e(__('Heatmap')); ?></a>
            <a href="<?php echo e(route('admin.analytics.export', $r->params())); ?>" class="btn-secondary"><?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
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
<?php endif; ?> <?php echo e(__('Export to Excel')); ?></a>
            <a href="<?php echo e(route('admin.analytics.settings')); ?>" class="btn-ghost"><?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => 'cog','class' => 'size-4']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'cog','class' => 'size-4']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $attributes = $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $component = $__componentOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?> <?php echo e(__('Tracking settings')); ?></a>
         <?php $__env->endSlot(); ?>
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

    <?php echo $__env->make('admin.analytics.partials.filters', ['route' => 'admin.analytics.overview'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-3 xl:grid-cols-6">
        <?php echo $__env->make('admin.analytics.partials.kpi', ['label' => __('Page views'), 'card' => $cards['visits'], 'value' => number_format($s['visits'])], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php echo $__env->make('admin.analytics.partials.kpi', ['label' => __('Unique visitors'), 'card' => $cards['visitors'], 'value' => number_format($s['visitors']), 'hint' => __('Per day: no one is tracked across days.')], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php echo $__env->make('admin.analytics.partials.kpi', ['label' => __('Pages per visitor'), 'card' => $cards['pages_per_visitor'], 'value' => $s['pages_per_visitor'] !== null ? number_format($s['pages_per_visitor'], 1) : '—'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php echo $__env->make('admin.analytics.partials.kpi', ['label' => __('Average time'), 'card' => $cards['seconds'], 'value' => Report::duration($s['seconds']), 'hint' => __('Minutes per page view.')], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php echo $__env->make('admin.analytics.partials.kpi', ['label' => __('Bounce rate'), 'card' => $cards['bounce'], 'value' => $s['bounce'] !== null ? number_format($s['bounce'], 1).' %' : '—', 'lowerIsBetter' => true, 'hint' => __('Viewed a single page.')], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php echo $__env->make('admin.analytics.partials.kpi', ['label' => __('Average read depth'), 'card' => $cards['scroll'], 'value' => $s['scroll'] !== null ? round($s['scroll']).' %' : '—', 'hint' => __('How far down the page they scroll.')], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <section class="card card-body lg:col-span-2">
            <h2 class="font-semibold text-slate-900"><?php echo e(__('Page views per day')); ?></h2>
            <p class="mb-4 text-sm text-slate-500"><?php echo e($r->rangeText()); ?></p>
            <?php if (isset($component)) { $__componentOriginal0887aaf1e7d012c53ac63c8991a6980b = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal0887aaf1e7d012c53ac63c8991a6980b = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.bar-chart','data' => ['data' => $chart]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.bar-chart'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['data' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($chart)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal0887aaf1e7d012c53ac63c8991a6980b)): ?>
<?php $attributes = $__attributesOriginal0887aaf1e7d012c53ac63c8991a6980b; ?>
<?php unset($__attributesOriginal0887aaf1e7d012c53ac63c8991a6980b); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal0887aaf1e7d012c53ac63c8991a6980b)): ?>
<?php $component = $__componentOriginal0887aaf1e7d012c53ac63c8991a6980b; ?>
<?php unset($__componentOriginal0887aaf1e7d012c53ac63c8991a6980b); ?>
<?php endif; ?>
        </section>
        <?php echo $__env->make('admin.analytics.partials.list', ['title' => __('Devices (visitors)'), 'rows' => array_map(fn ($k, $n) => ['label' => $deviceNames[$k] ?? $k, 'visitors' => $n], array_keys($devices), $devices)], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </div>

    <section class="card mt-6 overflow-hidden">
        <h2 class="border-b border-slate-100 px-5 py-4 font-semibold text-slate-900"><?php echo e(__('Most viewed pages')); ?></h2>
        <?php if(empty($pages)): ?>
            <?php if (isset($component)) { $__componentOriginal0d34c8741b1a71c3623a1c9c1f10e756 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal0d34c8741b1a71c3623a1c9c1f10e756 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.empty','data' => ['icon' => 'chart','title' => __('No visits in this period yet'),'description' => __('They are recorded when someone opens a page of the public site with tracking turned on.')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.empty'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['icon' => 'chart','title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('No visits in this period yet')),'description' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('They are recorded when someone opens a page of the public site with tracking turned on.'))]); ?>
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
                <thead><tr><th><?php echo e(__('Page')); ?></th><th class="text-right"><?php echo e(__('Views')); ?></th><th class="text-right"><?php echo e(__('Visitors')); ?></th><th class="text-right"><?php echo e(__('Average time')); ?></th><th class="text-right"><?php echo e(__('Read depth')); ?></th></tr></thead>
                <tbody><?php $__currentLoopData = array_slice($pages, 0, 10); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr>
                        <td class="max-w-md"><p class="truncate font-medium text-slate-900"><?php echo e($p['title']); ?></p><p class="truncate font-mono text-xs text-slate-400"><?php echo e($p['path']); ?></p></td>
                        <td class="text-right font-semibold tabular-nums"><?php echo e(number_format($p['visits'])); ?></td>
                        <td class="text-right tabular-nums"><?php echo e(number_format($p['visitors'])); ?></td>
                        <td class="text-right tabular-nums text-slate-500"><?php echo e(Report::duration($p['seconds'])); ?></td>
                        <td class="text-right tabular-nums text-slate-500"><?php echo e($p['scroll'] !== null ? round($p['scroll']).' %' : '—'); ?></td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></tbody>
            </table></div>
            <?php if(count($pages) > 10): ?><p class="border-t border-slate-100 px-5 py-2 text-xs text-slate-400"><?php echo e(__('Showing 10 of :total; the rest is in the Excel file.', ['total' => count($pages)])); ?></p><?php endif; ?>
        <?php endif; ?>
    </section>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <?php echo $__env->make('admin.analytics.partials.list', ['title' => __('Where they come from'), 'rows' => $sources, 'note' => __('Only the referring domain; "Direct" includes links with no referrer (apps, bookmarks, typed by hand).')], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <section class="card overflow-hidden">
            <h2 class="border-b border-slate-100 px-5 py-4 font-semibold text-slate-900"><?php echo e(__('Campaigns (UTM)')); ?></h2>
            <?php if(empty($campaigns)): ?>
                <p class="px-5 py-8 text-center text-sm text-slate-500"><?php echo __('No campaign visits yet. Add :code to the links you publish to see which campaign brings each visit.', ['code' => '<code class="rounded bg-slate-100 px-1 text-xs">?utm_source=facebook&amp;utm_medium=post&amp;utm_campaign=lanzamiento</code>']); ?></p>
            <?php else: ?>
                <div class="overflow-x-auto"><table class="table-base">
                    <thead><tr><th><?php echo e(__('Campaign')); ?></th><th class="text-right"><?php echo e(__('Visitors')); ?></th><th class="text-right"><?php echo e(__('Views')); ?></th></tr></thead>
                    <tbody><?php $__currentLoopData = array_slice($campaigns, 0, 10); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <tr>
                            <td><p class="font-medium text-slate-900"><?php echo e($c['campaign']); ?></p><p class="text-xs text-slate-400"><?php echo e($c['source']); ?> · <?php echo e($c['medium']); ?></p></td>
                            <td class="text-right font-semibold tabular-nums"><?php echo e(number_format($c['visitors'])); ?></td>
                            <td class="text-right tabular-nums"><?php echo e(number_format($c['visits'])); ?></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></tbody>
                </table></div>
            <?php endif; ?>
        </section>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <?php echo $__env->make('admin.analytics.partials.list', ['title' => __('Browsers'), 'rows' => $browsers], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php echo $__env->make('admin.analytics.partials.list', ['title' => __('Operating systems'), 'rows' => $systems], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php echo $__env->make('admin.analytics.partials.list', ['title' => __('Countries'), 'rows' => array_map(fn ($c) => ['label' => $c['name'], 'visitors' => $c['visitors']], $countries), 'note' => __('Reported by Cloudflare on the live site; the IP is not stored. Without Cloudflare it shows "Unknown".')], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="card card-body">
            <h2 class="font-semibold text-slate-900"><?php echo e(__('Page views per hour')); ?></h2>
            <p class="mb-4 text-sm text-slate-500">
                <?php echo e(__('Honduras time.')); ?><?php if($peak !== null): ?> <?php echo __('Busiest hour: :hour (:visits).', ['hour' => '<strong class="text-slate-700">'.e(sprintf('%02d:00 – %02d:59', $peak, $peak)).'</strong>', 'visits' => e(number_format($hours[$peak]))]); ?><?php endif; ?>
            </p>
            <?php if (isset($component)) { $__componentOriginal0887aaf1e7d012c53ac63c8991a6980b = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal0887aaf1e7d012c53ac63c8991a6980b = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.bar-chart','data' => ['data' => $hourChart]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.bar-chart'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['data' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($hourChart)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal0887aaf1e7d012c53ac63c8991a6980b)): ?>
<?php $attributes = $__attributesOriginal0887aaf1e7d012c53ac63c8991a6980b; ?>
<?php unset($__attributesOriginal0887aaf1e7d012c53ac63c8991a6980b); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal0887aaf1e7d012c53ac63c8991a6980b)): ?>
<?php $component = $__componentOriginal0887aaf1e7d012c53ac63c8991a6980b; ?>
<?php unset($__componentOriginal0887aaf1e7d012c53ac63c8991a6980b); ?>
<?php endif; ?>
        </section>
        <section class="card overflow-hidden">
            <h2 class="border-b border-slate-100 px-5 py-4 font-semibold text-slate-900"><?php echo e(__('Contact clicks and outbound links')); ?></h2>
            <?php if(empty($events)): ?>
                <p class="px-5 py-8 text-center text-sm text-slate-500"><?php echo e(__('No clicks recorded yet. They appear when someone taps WhatsApp, a phone number, an email address or a link to another site.')); ?></p>
            <?php else: ?>
                <div class="overflow-x-auto"><table class="table-base">
                    <thead><tr><th><?php echo e(__('Action')); ?></th><th><?php echo e(__('Destination')); ?></th><th class="text-right"><?php echo e(__('Times')); ?></th><th class="text-right"><?php echo e(__('Visitors')); ?></th></tr></thead>
                    <tbody><?php $__currentLoopData = array_slice($events, 0, 10); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <tr>
                            <td><?php if (isset($component)) { $__componentOriginalab7baa01105b3dfe1e0cf1dfc58879b4 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalab7baa01105b3dfe1e0cf1dfc58879b4 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.badge','data' => ['color' => $e['name'] === 'outbound' ? 'slate' : 'green']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.badge'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['color' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($e['name'] === 'outbound' ? 'slate' : 'green')]); ?><?php echo e(__($e['action'])); ?> <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalab7baa01105b3dfe1e0cf1dfc58879b4)): ?>
<?php $attributes = $__attributesOriginalab7baa01105b3dfe1e0cf1dfc58879b4; ?>
<?php unset($__attributesOriginalab7baa01105b3dfe1e0cf1dfc58879b4); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalab7baa01105b3dfe1e0cf1dfc58879b4)): ?>
<?php $component = $__componentOriginalab7baa01105b3dfe1e0cf1dfc58879b4; ?>
<?php unset($__componentOriginalab7baa01105b3dfe1e0cf1dfc58879b4); ?>
<?php endif; ?></td>
                            <td class="max-w-xs truncate text-xs"><?php echo e($e['label']); ?></td>
                            <td class="text-right font-semibold tabular-nums"><?php echo e(number_format($e['total'])); ?></td>
                            <td class="text-right tabular-nums"><?php echo e(number_format($e['visitors'])); ?></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></tbody>
                </table></div>
            <?php endif; ?>
        </section>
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
<?php /**PATH /var/www/fidelia/resources/views/admin/analytics/overview.blade.php ENDPATH**/ ?>