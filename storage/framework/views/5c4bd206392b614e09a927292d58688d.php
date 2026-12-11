<?php if (isset($component)) { $__componentOriginal5863877a5171c196453bfa0bd807e410 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal5863877a5171c196453bfa0bd807e410 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.layouts.app','data' => ['title' => __('Leaderboard')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('layouts.app'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Leaderboard'))]); ?>
    <?php
        $sorts = ['purchases' => __('Purchases'), 'revenue' => __('Revenue'), 'new_customers' => __('New customers')];
        $range = ['from' => $metrics->from->toDateString(), 'to' => $metrics->to->toDateString()];
        // La barra del importe se mide contra la subcuenta mayor de la misma moneda.
        $group = fn (array $row) => $sort === 'revenue' ? $row['tenant']->currency : '';
        $max = $rows->groupBy($group)->map(fn ($g) => max(1, (int) $g->max($sort)));
        $mixed = $sort === 'revenue' && $max->count() > 1;
        $ranks = []; // posición dentro de cada moneda (por importe) o global
    ?>
    <?php if (isset($component)) { $__componentOriginal91a231a9270579fa1ae9246bd51fb785 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal91a231a9270579fa1ae9246bd51fb785 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.page-header','data' => ['title' => __('Leaderboard'),'description' => __('Your sub-accounts ranked by results from :from to :to.', ['from' => $metrics->from->format('d/m/Y'), 'to' => $metrics->to->format('d/m/Y')]),'back' => route('app.agency.dashboard')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.page-header'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Leaderboard')),'description' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Your sub-accounts ranked by results from :from to :to.', ['from' => $metrics->from->format('d/m/Y'), 'to' => $metrics->to->format('d/m/Y')])),'back' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route('app.agency.dashboard'))]); ?>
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

    <?php echo $__env->make('app.agency._period', ['route' => 'app.agency.leaderboard', 'keep' => ['orden' => $sort]], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <div class="card overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
            <h2 class="font-semibold text-slate-900"><?php echo e(__('Sort by')); ?></h2>
            <nav class="flex flex-wrap gap-1 rounded-xl bg-slate-100 p-1" aria-label="<?php echo e(__('Sort the leaderboard')); ?>">
                <?php $__currentLoopData = $sorts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <a href="<?php echo e(route('app.agency.leaderboard', $range + ['orden' => $key])); ?>" <?php if($sort === $key): ?> aria-current="true" <?php endif; ?>
                       class="<?php echo \Illuminate\Support\Arr::toCssClasses(['rounded-lg px-3 py-1.5 text-sm font-medium transition focus-visible:outline-2 focus-visible:outline-brand-600',
                           'bg-white text-slate-900 shadow-sm' => $sort === $key, 'text-slate-600 hover:text-slate-900' => $sort !== $key]); ?>"><?php echo e($label); ?></a>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </nav>
            <?php if($mixed): ?><p class="w-full text-xs text-slate-500"><?php echo e(__('Your sub-accounts use different currencies: revenue is ranked within each currency.')); ?></p><?php endif; ?>
        </div>
        <?php if($rows->isEmpty()): ?>
            <?php if (isset($component)) { $__componentOriginal0d34c8741b1a71c3623a1c9c1f10e756 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal0d34c8741b1a71c3623a1c9c1f10e756 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.empty','data' => ['icon' => 'ledger','title' => __('No sub-accounts to compare'),'description' => __('Once you create sub-accounts, you’ll see here which one sells the most.')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.empty'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['icon' => 'ledger','title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('No sub-accounts to compare')),'description' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Once you create sub-accounts, you’ll see here which one sells the most.'))]); ?>
                <a href="<?php echo e(route('app.agency.subaccounts')); ?>" class="btn-primary"><?php echo e(__('Create sub-account')); ?></a>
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
                <thead><tr>
                    <th class="w-12">#</th><th><?php echo e(__('Business')); ?></th>
                    <th class="text-right"><?php echo e(__('Purchases')); ?></th><th class="text-right"><?php echo e(__('Revenue')); ?></th><th class="text-right"><?php echo e(__('New customers')); ?></th>
                    <th class="text-right"><?php echo e(__('Returning')); ?></th><th class="text-right"><?php echo e(__('Referrals')); ?></th>
                </tr></thead>
                <tbody><?php $__currentLoopData = $rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php $g = $group($row); $rank = $ranks[$g] = ($ranks[$g] ?? 0) + 1; ?>
                    <tr>
                        <td class="whitespace-nowrap"><span class="<?php echo \Illuminate\Support\Arr::toCssClasses(['inline-grid size-7 place-items-center rounded-full align-middle text-xs font-semibold',
                            'bg-amber-100 text-amber-800' => $rank === 1, 'bg-slate-200 text-slate-700' => $rank === 2, 'bg-orange-100 text-orange-800' => $rank === 3,
                            'text-slate-500' => $rank > 3]); ?>"><?php echo e($rank); ?></span><?php if($mixed): ?> <span class="text-xs text-slate-500"><?php echo e($g); ?></span><?php endif; ?></td>
                        <td class="min-w-48">
                            <p class="font-medium text-slate-900"><?php echo e($row['tenant']->name); ?></p>
                            <div class="mt-1.5 h-1.5 w-full max-w-56 rounded-full bg-slate-100" aria-hidden="true"><div class="h-1.5 rounded-full bg-brand-500" style="width: <?php echo e(round($row[$sort] / $max[$group($row)] * 100, 1)); ?>%"></div></div>
                        </td>
                        <td class="<?php echo \Illuminate\Support\Arr::toCssClasses(['text-right', 'font-semibold text-slate-900' => $sort === 'purchases']); ?>"><?php echo e(number_format($row['purchases'])); ?></td>
                        <td class="<?php echo \Illuminate\Support\Arr::toCssClasses(['text-right whitespace-nowrap', 'font-semibold text-slate-900' => $sort === 'revenue']); ?>"><?php echo e(money($row['revenue'], $row['tenant']->currency)); ?></td>
                        <td class="<?php echo \Illuminate\Support\Arr::toCssClasses(['text-right', 'font-semibold text-slate-900' => $sort === 'new_customers']); ?>"><?php echo e(number_format($row['new_customers'])); ?></td>
                        <td class="text-right"><?php echo e(number_format($row['returning'])); ?></td>
                        <td class="text-right"><?php echo e(number_format($row['referrals'])); ?></td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></tbody>
            </table></div>
        <?php endif; ?>
    </div>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal5863877a5171c196453bfa0bd807e410)): ?>
<?php $attributes = $__attributesOriginal5863877a5171c196453bfa0bd807e410; ?>
<?php unset($__attributesOriginal5863877a5171c196453bfa0bd807e410); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal5863877a5171c196453bfa0bd807e410)): ?>
<?php $component = $__componentOriginal5863877a5171c196453bfa0bd807e410; ?>
<?php unset($__componentOriginal5863877a5171c196453bfa0bd807e410); ?>
<?php endif; ?>
<?php /**PATH /var/www/fidelia/resources/views/app/agency/leaderboard.blade.php ENDPATH**/ ?>