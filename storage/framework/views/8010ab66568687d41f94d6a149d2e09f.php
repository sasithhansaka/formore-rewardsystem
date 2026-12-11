<?php
    $frequencies = ['always' => __('Always'), 'hourly' => __('Hourly'), 'daily' => __('Daily'), 'weekly' => __('Weekly'), 'monthly' => __('Monthly'), 'yearly' => __('Yearly'), 'never' => __('Never')];
    $sitemapUrl = url('sitemap.xml');
?>
<?php if (isset($component)) { $__componentOriginalc8c9fd5d7827a77a31381de67195f0c3 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalc8c9fd5d7827a77a31381de67195f0c3 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.layouts.admin','data' => ['title' => __('Sitemap & llms.txt')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('layouts.admin'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Sitemap & llms.txt'))]); ?>
    <?php if (isset($component)) { $__componentOriginal91a231a9270579fa1ae9246bd51fb785 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal91a231a9270579fa1ae9246bd51fb785 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.page-header','data' => ['title' => __('Sitemap & llms.txt'),'description' => __('The sitemap lists the indexable public pages for search engines; llms.txt and llms-full.txt summarize the product for AI search engines and assistants. All three are regenerated together every day at 05:00 (:timezone), when branding, plans or settings are saved, and here when you publish changes.', ['timezone' => config('app.schedule_timezone', config('app.timezone'))])]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.page-header'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Sitemap & llms.txt')),'description' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('The sitemap lists the indexable public pages for search engines; llms.txt and llms-full.txt summarize the product for AI search engines and assistants. All three are regenerated together every day at 05:00 (:timezone), when branding, plans or settings are saved, and here when you publish changes.', ['timezone' => config('app.schedule_timezone', config('app.timezone'))]))]); ?>
         <?php $__env->slot('actions', null, []); ?> 
            <a href="<?php echo e($sitemapUrl); ?>" target="_blank" rel="noopener" class="btn-secondary"><?php echo e(__('Open sitemap')); ?></a>
            <form method="POST" action="<?php echo e(route('admin.sitemap.regenerate')); ?>"><?php echo csrf_field(); ?><button class="btn-primary"><?php echo e(__('Regenerate sitemap & llms.txt')); ?></button></form>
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

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <?php if (isset($component)) { $__componentOriginal01e87901d1d4257641ca1465090a996e = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal01e87901d1d4257641ca1465090a996e = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.stat','data' => ['label' => __('Status'),'value' => ! $exists ? __('Not generated') : ($valid ? __('Published') : __('Invalid file')),'icon' => 'search','tone' => ! $exists ? 'amber' : ($valid ? 'green' : 'red'),'hint' => $exists ? null : __('It is generated the first time it is opened, or with the button.')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.stat'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Status')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(! $exists ? __('Not generated') : ($valid ? __('Published') : __('Invalid file'))),'icon' => 'search','tone' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(! $exists ? 'amber' : ($valid ? 'green' : 'red')),'hint' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($exists ? null : __('It is generated the first time it is opened, or with the button.'))]); ?>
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
        <?php if (isset($component)) { $__componentOriginal01e87901d1d4257641ca1465090a996e = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal01e87901d1d4257641ca1465090a996e = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.stat','data' => ['label' => __('Generated'),'value' => $generatedAt ? \Illuminate\Support\Carbon::parse($generatedAt)->timezone('America/Tegucigalpa')->format('d/m/Y H:i') : '—','icon' => 'clock','tone' => 'slate']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.stat'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Generated')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($generatedAt ? \Illuminate\Support\Carbon::parse($generatedAt)->timezone('America/Tegucigalpa')->format('d/m/Y H:i') : '—'),'icon' => 'clock','tone' => 'slate']); ?>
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
        <?php if (isset($component)) { $__componentOriginal01e87901d1d4257641ca1465090a996e = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal01e87901d1d4257641ca1465090a996e = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.stat','data' => ['label' => 'URLs','value' => number_format(count($urls)),'icon' => 'ledger','tone' => 'slate']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.stat'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'URLs','value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(number_format(count($urls))),'icon' => 'ledger','tone' => 'slate']); ?>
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
        <?php if (isset($component)) { $__componentOriginal01e87901d1d4257641ca1465090a996e = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal01e87901d1d4257641ca1465090a996e = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.stat','data' => ['label' => __('Size'),'value' => $bytes !== null ? number_format($bytes / 1024, 1).' KB' : '—','icon' => 'server','tone' => 'slate','hint' => __('Limit: 50,000 URLs or 50 MB')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.stat'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Size')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($bytes !== null ? number_format($bytes / 1024, 1).' KB' : '—'),'icon' => 'server','tone' => 'slate','hint' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Limit: 50,000 URLs or 50 MB'))]); ?>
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

    <div class="card mt-6 overflow-hidden">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="font-semibold text-slate-900"><?php echo e($exists && $valid ? __('Published URLs') : __('URLs to be included')); ?></h2>
        </div>
        <div class="overflow-x-auto"><table class="table-base">
            <thead><tr><th>URL</th><th><?php echo e(__('Last modified')); ?></th><th><?php echo e(__('Frequency')); ?></th><th class="text-right"><?php echo e(__('Priority')); ?></th></tr></thead>
            <tbody><?php $__currentLoopData = $urls; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $url): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr>
                    <td class="font-mono text-xs"><a href="<?php echo e($url['loc']); ?>" target="_blank" rel="noopener" class="break-all text-brand-700 hover:underline"><?php echo e($url['loc']); ?></a></td>
                    <td class="text-xs text-slate-500"><?php echo e($url['lastmod'] ? \Illuminate\Support\Carbon::parse($url['lastmod'])->timezone('America/Tegucigalpa')->format('d/m/Y H:i') : '—'); ?></td>
                    <td class="text-xs"><?php echo e($frequencies[$url['changefreq']] ?? $url['changefreq']); ?></td>
                    <td class="text-right"><?php echo e($url['priority']); ?></td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></tbody>
        </table></div>
    </div>

    <div class="card mt-6 overflow-hidden">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="font-semibold text-slate-900"><?php echo e(__('Files for AI search engines')); ?></h2>
            <p class="mt-1 text-sm text-slate-500"><?php echo __('ChatGPT, Claude, Perplexity and others read <code>llms.txt</code> (summary with links) and <code>llms-full.txt</code> (full description). Their content comes from the name, the description, the plans and the guides.'); ?><?php if($llmsGeneratedAt): ?> <?php echo e(__('Last generated: :date.', ['date' => \Illuminate\Support\Carbon::parse($llmsGeneratedAt)->timezone('America/Tegucigalpa')->format('d/m/Y H:i')])); ?><?php endif; ?></p>
        </div>
        <div class="overflow-x-auto"><table class="table-base">
            <thead><tr><th><?php echo e(__('File')); ?></th><th><?php echo e(__('Status')); ?></th><th><?php echo e(__('Modified')); ?></th><th class="text-right"><?php echo e(__('Size')); ?></th></tr></thead>
            <tbody><?php $__currentLoopData = $llms; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $file => $info): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr>
                    <td class="font-mono text-xs"><a href="<?php echo e(url($file)); ?>" target="_blank" rel="noopener" class="text-brand-700 hover:underline"><?php echo e(url($file)); ?></a></td>
                    <td><?php if (isset($component)) { $__componentOriginalab7baa01105b3dfe1e0cf1dfc58879b4 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalab7baa01105b3dfe1e0cf1dfc58879b4 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.badge','data' => ['color' => $info['exists'] ? 'green' : 'amber']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.badge'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['color' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($info['exists'] ? 'green' : 'amber')]); ?><?php echo e($info['exists'] ? __('Published') : __('Not generated')); ?> <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalab7baa01105b3dfe1e0cf1dfc58879b4)): ?>
<?php $attributes = $__attributesOriginalab7baa01105b3dfe1e0cf1dfc58879b4; ?>
<?php unset($__attributesOriginalab7baa01105b3dfe1e0cf1dfc58879b4); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalab7baa01105b3dfe1e0cf1dfc58879b4)): ?>
<?php $component = $__componentOriginalab7baa01105b3dfe1e0cf1dfc58879b4; ?>
<?php unset($__componentOriginalab7baa01105b3dfe1e0cf1dfc58879b4); ?>
<?php endif; ?></td>
                    <td class="text-xs text-slate-500"><?php echo e($info['modified'] ? \Illuminate\Support\Carbon::createFromTimestamp($info['modified'])->timezone('America/Tegucigalpa')->format('d/m/Y H:i') : '—'); ?></td>
                    <td class="text-right text-xs"><?php echo e($info['bytes'] !== null ? number_format($info['bytes'] / 1024, 1).' KB' : '—'); ?></td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></tbody>
        </table></div>
    </div>

    <div class="card card-body mt-6 max-w-3xl">
        <h2 class="font-semibold text-slate-900"><?php echo e(__('Submit it to search engines')); ?></h2>
        <p class="mt-2 text-sm text-slate-600"><?php echo __('Add this address once in <strong>Google Search Console</strong> (Indexing › Sitemaps) and in <strong>Bing Webmaster Tools</strong> (Sitemaps):'); ?></p>
        <p class="mt-3 rounded-lg bg-slate-50 px-3 py-2 font-mono text-sm break-all"><?php echo e($sitemapUrl); ?></p>
        <p class="mt-3 text-xs text-slate-500"><?php echo e(__('There is no automatic notification: Google retired the sitemap “ping”. Search engines re-read the file on their own and robots.txt announces it. The dashboard, superadmin, cashier, login, sign-up, cards and API are left out.')); ?></p>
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
<?php /**PATH /var/www/fidelia/resources/views/admin/sitemap.blade.php ENDPATH**/ ?>