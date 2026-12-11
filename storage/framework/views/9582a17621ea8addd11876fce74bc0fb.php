
<?php
    $switch = fn (bool $on) => 'relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 '.($on ? 'bg-brand-600' : 'bg-slate-300');
    $knob = fn (bool $on) => 'inline-block size-5 rounded-full bg-white shadow transition '.($on ? 'translate-x-5' : 'translate-x-0.5');
    $rows = collect(\App\Localization\Languages::BUILT_IN)->map(fn ($name, $code) => [
        'code' => $code, 'name' => $name, 'builtIn' => true, 'active' => true, 'default' => default_locale() === $code, 'progress' => null,
    ])->values()->concat($languages);
?>
<?php if (isset($component)) { $__componentOriginalc8c9fd5d7827a77a31381de67195f0c3 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalc8c9fd5d7827a77a31381de67195f0c3 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.layouts.admin','data' => ['title' => __('Languages')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('layouts.admin'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Languages'))]); ?>
    <?php if (isset($component)) { $__componentOriginal91a231a9270579fa1ae9246bd51fb785 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal91a231a9270579fa1ae9246bd51fb785 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.page-header','data' => ['title' => __('Languages'),'description' => __('Add languages to the platform and translate them from the panel, automatically or by hand. English is the source and the fallback: any text not yet translated is shown in English.')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.page-header'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Languages')),'description' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Add languages to the platform and translate them from the panel, automatically or by hand. English is the source and the fallback: any text not yet translated is shown in English.'))]); ?>
         <?php $__env->slot('actions', null, []); ?> <a data-offcanvas href="<?php echo e(route('admin.languages.create')); ?>" class="btn-primary"><?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => 'plus','class' => 'size-4']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'plus','class' => 'size-4']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $attributes = $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $component = $__componentOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?> <?php echo e(__('Add language')); ?></a> <?php $__env->endSlot(); ?>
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

    <div class="card overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
            <h2 class="font-semibold text-slate-900"><?php echo e(__('Language list')); ?></h2>
            <p class="text-xs text-slate-500"><?php echo e(__(':count texts per language: panels, website, customer pages, Wallet passes and the mobile app.', ['count' => number_format($total)])); ?></p>
        </div>
        <div class="overflow-x-auto">
            <table class="table-base w-full min-w-[760px]">
                <thead>
                    <tr>
                        <th class="w-12">#</th>
                        <th><?php echo e(__('Language')); ?></th>
                        <th><?php echo e(__('Code')); ?></th>
                        <th class="w-56"><?php echo e(__('Translated')); ?></th>
                        <th class="text-center"><?php echo e(__('Visible')); ?></th>
                        <th class="text-center"><?php echo e(__('Default')); ?></th>
                        <th class="text-right"><?php echo e(__('Actions')); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__currentLoopData = $rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <tr data-language="<?php echo e($row['code']); ?>">
                            <td class="text-xs text-slate-400"><?php echo e($i + 1); ?></td>
                            <td>
                                <p class="font-medium text-slate-900"><?php echo e($row['name']); ?></p>
                                <?php if($row['builtIn']): ?><p class="text-xs text-slate-500"><?php echo e($row['code'] === 'en' ? __('Source language') : __('Included with Fidelia')); ?></p><?php endif; ?>
                            </td>
                            <td class="font-mono text-xs text-slate-600"><?php echo e($row['code']); ?></td>
                            <td>
                                <?php if($row['progress']): ?>
                                    <?php ([$done, $all, $percent] = $row['progress']); ?>
                                    <div class="flex items-center gap-3">
                                        <div class="h-2 flex-1 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-valuenow="<?php echo e($percent); ?>" aria-valuemin="0" aria-valuemax="100" aria-label="<?php echo e(__('Translated')); ?>">
                                            <div class="h-full rounded-full <?php echo e($percent === 100 ? 'bg-emerald-500' : 'bg-brand-600'); ?>" style="width: <?php echo e($percent); ?>%"></div>
                                        </div>
                                        <span class="w-10 text-right text-xs font-medium text-slate-700"><?php echo e($percent); ?>%</span>
                                    </div>
                                    <p class="mt-1 text-xs text-slate-500"><?php echo e(__(':done of :total', ['done' => number_format($done), 'total' => number_format($all)])); ?></p>
                                <?php else: ?>
                                    <span class="text-xs text-slate-500"><?php echo e($row['code'] === 'en' ? '—' : '100%'); ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <?php if($row['builtIn']): ?>
                                    <button type="button" class="<?php echo e($switch(true)); ?>" role="switch" aria-checked="true" aria-label="<?php echo e(__('Visible')); ?>: <?php echo e($row['name']); ?>" disabled title="<?php echo e(__('Built-in languages are always visible.')); ?>"><span class="<?php echo e($knob(true)); ?>"></span></button>
                                <?php else: ?>
                                    <form method="POST" action="<?php echo e(route('admin.languages.status', $row['code'])); ?>" class="inline">
                                        <?php echo csrf_field(); ?>
                                        <button class="<?php echo e($switch($row['active'])); ?>" role="switch" aria-checked="<?php echo e($row['active'] ? 'true' : 'false'); ?>" aria-label="<?php echo e(__('Visible')); ?>: <?php echo e($row['name']); ?>"
                                                title="<?php echo e($row['active'] ? __('Visible in the language selectors and the app. Click to hide it.') : __('Hidden while you translate it. Click to show it.')); ?>"><span class="<?php echo e($knob($row['active'])); ?>"></span></button>
                                    </form>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <form method="POST" action="<?php echo e(route('admin.languages.default', $row['code'])); ?>" class="inline">
                                    <?php echo csrf_field(); ?>
                                    <button class="<?php echo e($switch($row['default'])); ?>" role="switch" aria-checked="<?php echo e($row['default'] ? 'true' : 'false'); ?>" aria-label="<?php echo e(__('Default')); ?>: <?php echo e($row['name']); ?>"
                                            <?php if($row['default'] || ! $row['active']): echo 'disabled'; endif; ?> title="<?php echo e($row['default'] ? __('Default language of the platform') : __('Use as the platform’s default language')); ?>"><span class="<?php echo e($knob($row['default'])); ?>"></span></button>
                                </form>
                            </td>
                            <td>
                                <div class="flex items-center justify-end gap-2">
                                    <?php if (! ($row['builtIn'])): ?>
                                        <a href="<?php echo e(route('admin.languages.edit', $row['code'])); ?>" class="inline-flex size-9 items-center justify-center rounded-lg text-amber-600 ring-1 ring-amber-300 hover:bg-amber-50" title="<?php echo e(__('Translate')); ?>" aria-label="<?php echo e(__('Translate')); ?>: <?php echo e($row['name']); ?>"><?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => 'globe','class' => 'size-4']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'globe','class' => 'size-4']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $attributes = $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $component = $__componentOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?></a>
                                        <a data-offcanvas href="<?php echo e(route('admin.languages.rename', $row['code'])); ?>" class="inline-flex size-9 items-center justify-center rounded-lg text-brand-700 ring-1 ring-brand-300 hover:bg-brand-50" title="<?php echo e(__('Edit')); ?>" aria-label="<?php echo e(__('Edit')); ?>: <?php echo e($row['name']); ?>"><svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125"/></svg></a>
                                        <?php if (! ($row['default'])): ?>
                                            <form method="POST" action="<?php echo e(route('admin.languages.destroy', $row['code'])); ?>" class="inline"
                                                  data-confirm="<?php echo e(__('Delete :name and its translations? People and businesses using it go back to the default language. This cannot be undone.', ['name' => $row['name']])); ?>">
                                                <?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?>
                                                <button class="inline-flex size-9 items-center justify-center rounded-lg text-red-600 ring-1 ring-red-300 hover:bg-red-50" title="<?php echo e(__('Delete')); ?>" aria-label="<?php echo e(__('Delete')); ?>: <?php echo e($row['name']); ?>"><?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => 'trash','class' => 'size-4']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'trash','class' => 'size-4']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $attributes = $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $component = $__componentOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?></button>
                                            </form>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-xs text-slate-400"><?php echo e(__('Built-in')); ?></span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tbody>
            </table>
        </div>
        <?php if($languages->isEmpty()): ?>
            <p class="border-t border-slate-100 px-5 py-4 text-sm text-slate-600"><?php echo e(__('Add one to translate the :count texts of the panels, the website, the customer pages and the Wallet passes.', ['count' => number_format($total)])); ?></p>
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
<?php /**PATH /var/www/fidelia/resources/views/admin/languages/index.blade.php ENDPATH**/ ?>