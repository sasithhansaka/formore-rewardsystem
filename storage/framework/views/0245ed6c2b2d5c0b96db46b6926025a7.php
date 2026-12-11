<?php if (isset($component)) { $__componentOriginal5863877a5171c196453bfa0bd807e410 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal5863877a5171c196453bfa0bd807e410 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.layouts.app','data' => ['title' => __('Business dashboard')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('layouts.app'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Business dashboard'))]); ?>
    <?php if (isset($component)) { $__componentOriginal91a231a9270579fa1ae9246bd51fb785 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal91a231a9270579fa1ae9246bd51fb785 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.page-header','data' => ['title' => __('Hi, :name', ['name' => explode(' ', auth()->user()->name)[0]]),'description' => __('Overview from :from to :to. All figures come from recorded purchases and transactions.', ['from' => $metrics->from->format('d/m/Y'), 'to' => $metrics->to->format('d/m/Y')])]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.page-header'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Hi, :name', ['name' => explode(' ', auth()->user()->name)[0]])),'description' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Overview from :from to :to. All figures come from recorded purchases and transactions.', ['from' => $metrics->from->format('d/m/Y'), 'to' => $metrics->to->format('d/m/Y')]))]); ?>
         <?php $__env->slot('actions', null, []); ?> 
            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('cards.operate')): ?><a href="<?php echo e(route('staff.scan')); ?>" class="btn-secondary"><?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => 'qr','class' => 'size-4']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'qr','class' => 'size-4']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $attributes = $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $component = $__componentOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?> <?php echo e(__('Open scanner')); ?></a><?php endif; ?>
            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('programs.manage')): ?><a data-offcanvas="wide" href="<?php echo e(route('app.programs.create')); ?>" class="btn-primary"><?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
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
<?php endif; ?> <?php echo e(__('New program')); ?></a><?php endif; ?>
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

    <?php if (isset($component)) { $__componentOriginal0e403d7e9a3a38be65970cb2e40f5bd9 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal0e403d7e9a3a38be65970cb2e40f5bd9 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.business-app-banner','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('business-app-banner'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal0e403d7e9a3a38be65970cb2e40f5bd9)): ?>
<?php $attributes = $__attributesOriginal0e403d7e9a3a38be65970cb2e40f5bd9; ?>
<?php unset($__attributesOriginal0e403d7e9a3a38be65970cb2e40f5bd9); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal0e403d7e9a3a38be65970cb2e40f5bd9)): ?>
<?php $component = $__componentOriginal0e403d7e9a3a38be65970cb2e40f5bd9; ?>
<?php unset($__componentOriginal0e403d7e9a3a38be65970cb2e40f5bd9); ?>
<?php endif; ?>

    <?php if(! $hasPrograms): ?>
        <div class="card mb-6 overflow-hidden">
            <div class="grid gap-6 p-6 md:grid-cols-[1fr_auto] md:items-center">
                <div>
                    <h2 class="text-lg font-semibold text-slate-900"><?php echo e(__('Get started in 3 steps')); ?></h2>
                    <ol class="mt-3 space-y-2 text-sm text-slate-600">
                        <li><span class="font-semibold text-brand-600">1.</span> <?php echo e(__('Create your program (stamps, points, cashback…).')); ?></li>
                        <li><span class="font-semibold text-brand-600">2.</span> <?php echo e(__('Customize the card design.')); ?></li>
                        <li><span class="font-semibold text-brand-600">3.</span> <?php echo e(__('Print the QR or share the sign-up link.')); ?></li>
                    </ol>
                </div>
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('programs.manage')): ?><a data-offcanvas="wide" href="<?php echo e(route('app.programs.create')); ?>" class="btn-primary btn-lg"><?php echo e(__('Create my first program')); ?></a><?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <?php
        $tz = tenant()->timezone;
        $today = now($tz)->toDateString();
        $keep = array_filter(request()->only(['branch_id', 'program_id']));
        $presets = [
            'Today' => [$today, $today],
            '7 days' => [now($tz)->subDays(6)->toDateString(), $today],
            '30 days' => [now($tz)->subDays(29)->toDateString(), $today],
            '90 days' => [now($tz)->subDays(89)->toDateString(), $today],
            'This month' => [now($tz)->startOfMonth()->toDateString(), $today],
        ];
        $matched = false; // el último día de un mes de 30 días, «30 días» y «Este mes» son el mismo rango: se marca solo uno
    ?>
    <div class="mb-3 flex flex-wrap items-center gap-2" role="group" aria-label="<?php echo e(__('Period')); ?>">
        <?php $__currentLoopData = $presets; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $label => [$presetFrom, $presetTo]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <?php $active = ! $matched && $metrics->from->toDateString() === $presetFrom && $metrics->to->toDateString() === $presetTo; $matched = $matched || $active; ?>
            <a href="<?php echo e(route('app.dashboard', $keep + ['from' => $presetFrom, 'to' => $presetTo])); ?>" <?php if($active): ?> aria-current="true" <?php endif; ?>
               class="<?php echo \Illuminate\Support\Arr::toCssClasses(['rounded-full px-3.5 py-1.5 text-sm font-medium ring-1 transition', 'bg-slate-900 text-white ring-slate-900' => $active,
                   'bg-white text-slate-600 ring-slate-200 hover:text-slate-900' => ! $active]); ?>"><?php echo e(__($label)); ?></a>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
    <form method="GET" class="card mb-6 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-6 lg:items-end">
        <?php if (isset($component)) { $__componentOriginal65bd7e7dbd93cec773ad6501ce127e46 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal65bd7e7dbd93cec773ad6501ce127e46 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.input','data' => ['name' => 'from','type' => 'date','label' => __('From'),'value' => $metrics->from->toDateString()]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.input'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'from','type' => 'date','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('From')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($metrics->from->toDateString())]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal65bd7e7dbd93cec773ad6501ce127e46)): ?>
<?php $attributes = $__attributesOriginal65bd7e7dbd93cec773ad6501ce127e46; ?>
<?php unset($__attributesOriginal65bd7e7dbd93cec773ad6501ce127e46); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal65bd7e7dbd93cec773ad6501ce127e46)): ?>
<?php $component = $__componentOriginal65bd7e7dbd93cec773ad6501ce127e46; ?>
<?php unset($__componentOriginal65bd7e7dbd93cec773ad6501ce127e46); ?>
<?php endif; ?>
        <?php if (isset($component)) { $__componentOriginal65bd7e7dbd93cec773ad6501ce127e46 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal65bd7e7dbd93cec773ad6501ce127e46 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.input','data' => ['name' => 'to','type' => 'date','label' => __('To'),'value' => $metrics->to->toDateString()]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.input'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'to','type' => 'date','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('To')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($metrics->to->toDateString())]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal65bd7e7dbd93cec773ad6501ce127e46)): ?>
<?php $attributes = $__attributesOriginal65bd7e7dbd93cec773ad6501ce127e46; ?>
<?php unset($__attributesOriginal65bd7e7dbd93cec773ad6501ce127e46); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal65bd7e7dbd93cec773ad6501ce127e46)): ?>
<?php $component = $__componentOriginal65bd7e7dbd93cec773ad6501ce127e46; ?>
<?php unset($__componentOriginal65bd7e7dbd93cec773ad6501ce127e46); ?>
<?php endif; ?>
        <?php if (isset($component)) { $__componentOriginal231e2c645bf8af0c5c05a5dc5a94c862 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal231e2c645bf8af0c5c05a5dc5a94c862 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.select','data' => ['name' => 'branch_id','label' => __('Branch'),'options' => $branchOptions,'value' => $filters['branch_id'] ?? null,'placeholder' => __('All branches')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.select'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'branch_id','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Branch')),'options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($branchOptions),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($filters['branch_id'] ?? null),'placeholder' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('All branches'))]); ?>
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
        <?php if (isset($component)) { $__componentOriginal231e2c645bf8af0c5c05a5dc5a94c862 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal231e2c645bf8af0c5c05a5dc5a94c862 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.select','data' => ['name' => 'program_id','label' => __('Program'),'options' => $programOptions,'value' => $filters['program_id'] ?? null,'placeholder' => __('All programs')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.select'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'program_id','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Program')),'options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($programOptions),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($filters['program_id'] ?? null),'placeholder' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('All programs'))]); ?>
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
        <?php if (isset($component)) { $__componentOriginal231e2c645bf8af0c5c05a5dc5a94c862 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal231e2c645bf8af0c5c05a5dc5a94c862 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.select','data' => ['name' => 'campaign_id','label' => __('Campaign'),'options' => $campaignOptions,'value' => $filters['campaign_id'] ?? null,'placeholder' => __('From this period')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.select'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'campaign_id','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Campaign')),'options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($campaignOptions),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($filters['campaign_id'] ?? null),'placeholder' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('From this period'))]); ?>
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
        <button class="btn-secondary"><?php echo e(__('Apply filters')); ?></button>
    </form>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <?php if (isset($component)) { $__componentOriginal01e87901d1d4257641ca1465090a996e = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal01e87901d1d4257641ca1465090a996e = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.stat','data' => ['label' => __('Registered customers'),'value' => number_format($summary['customers_total']),'hint' => __('+:count new in the period', ['count' => number_format($summary['new_customers'])]),'icon' => 'users','trend' => $trend['new_customers']]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.stat'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Registered customers')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(number_format($summary['customers_total'])),'hint' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('+:count new in the period', ['count' => number_format($summary['new_customers'])])),'icon' => 'users','trend' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($trend['new_customers'])]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.stat','data' => ['label' => __('Cards issued'),'value' => number_format($summary['cards_issued']),'hint' => __(':count active in the period', ['count' => number_format($summary['active_cards'])]),'icon' => 'card','trend' => $trend['cards_issued']]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.stat'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Cards issued')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(number_format($summary['cards_issued'])),'hint' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__(':count active in the period', ['count' => number_format($summary['active_cards'])])),'icon' => 'card','trend' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($trend['cards_issued'])]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.stat','data' => ['label' => __('Purchases recorded'),'value' => number_format($summary['purchases']),'hint' => __(':amount in total', ['amount' => money($summary['revenue'])]),'icon' => 'ledger','tone' => 'green','trend' => $trend['purchases']]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.stat'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Purchases recorded')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(number_format($summary['purchases'])),'hint' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__(':amount in total', ['amount' => money($summary['revenue'])])),'icon' => 'ledger','tone' => 'green','trend' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($trend['purchases'])]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.stat','data' => ['label' => __('Average ticket'),'value' => money($summary['avg_ticket']),'hint' => __('Frequency: :frequency purchases per customer', ['frequency' => $summary['frequency']]),'icon' => 'chart','tone' => 'green','trend' => $trend['avg_ticket']]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.stat'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Average ticket')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(money($summary['avg_ticket'])),'hint' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Frequency: :frequency purchases per customer', ['frequency' => $summary['frequency']])),'icon' => 'chart','tone' => 'green','trend' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($trend['avg_ticket'])]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.stat','data' => ['label' => __('Returning customers'),'value' => number_format($summary['returning']),'hint' => __('of :count who bought', ['count' => number_format($summary['buyers'])]),'icon' => 'user-group','trend' => $trend['returning']]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.stat'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Returning customers')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(number_format($summary['returning'])),'hint' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('of :count who bought', ['count' => number_format($summary['buyers'])])),'icon' => 'user-group','trend' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($trend['returning'])]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.stat','data' => ['label' => __('Rewards redeemed'),'value' => number_format($summary['rewards_redeemed']),'hint' => __('Estimated cost: :cost', ['cost' => money($summary['reward_cost'])]),'icon' => 'gift','tone' => 'amber','trend' => $trend['rewards_redeemed']]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.stat'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Rewards redeemed')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(number_format($summary['rewards_redeemed'])),'hint' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Estimated cost: :cost', ['cost' => money($summary['reward_cost'])])),'icon' => 'gift','tone' => 'amber','trend' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($trend['rewards_redeemed'])]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.stat','data' => ['label' => __('At-risk customers'),'value' => number_format($summary['at_risk']),'hint' => __('At risk + lost (RFM)'),'icon' => 'alert','tone' => 'red']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.stat'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('At-risk customers')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(number_format($summary['at_risk'])),'hint' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('At risk + lost (RFM)')),'icon' => 'alert','tone' => 'red']); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.stat','data' => ['label' => __('Wallet passes'),'value' => number_format(array_sum($summary['wallet_passes'])),'hint' => 'Apple '.($summary['wallet_passes']['apple'] ?? 0).' · Google '.($summary['wallet_passes']['google'] ?? 0),'icon' => 'wallet','tone' => 'slate']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.stat'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Wallet passes')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(number_format(array_sum($summary['wallet_passes']))),'hint' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute('Apple '.($summary['wallet_passes']['apple'] ?? 0).' · Google '.($summary['wallet_passes']['google'] ?? 0)),'icon' => 'wallet','tone' => 'slate']); ?>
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

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <section class="card card-body lg:col-span-2" aria-labelledby="chart-sales">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 id="chart-sales" class="font-semibold text-slate-900"><?php echo e(__('Sales per day')); ?></h2>
                    <p class="text-xs text-slate-500"><?php echo e(__('Amount of the purchases recorded on loyalty cards.')); ?></p>
                </div>
                <p class="flex items-center gap-2 text-xl font-bold text-slate-900"><?php echo e(money($summary['revenue'])); ?><?php if (isset($component)) { $__componentOriginal5ab6cb645a9d0afcdf64827d12ed3dec = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal5ab6cb645a9d0afcdf64827d12ed3dec = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.trend','data' => ['value' => $trend['revenue']]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.trend'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($trend['revenue'])]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal5ab6cb645a9d0afcdf64827d12ed3dec)): ?>
<?php $attributes = $__attributesOriginal5ab6cb645a9d0afcdf64827d12ed3dec; ?>
<?php unset($__attributesOriginal5ab6cb645a9d0afcdf64827d12ed3dec); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal5ab6cb645a9d0afcdf64827d12ed3dec)): ?>
<?php $component = $__componentOriginal5ab6cb645a9d0afcdf64827d12ed3dec; ?>
<?php unset($__componentOriginal5ab6cb645a9d0afcdf64827d12ed3dec); ?>
<?php endif; ?></p>
            </div>
            <div class="mt-5"><?php if (isset($component)) { $__componentOriginal4fcfdff49f92640fbaefa001fec3a9e7 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal4fcfdff49f92640fbaefa001fec3a9e7 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.area-chart','data' => ['data' => $dailyRevenue,'color' => '#6366f1','format' => fn ($v) => money($v)]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.area-chart'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['data' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($dailyRevenue),'color' => '#6366f1','format' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(fn ($v) => money($v))]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal4fcfdff49f92640fbaefa001fec3a9e7)): ?>
<?php $attributes = $__attributesOriginal4fcfdff49f92640fbaefa001fec3a9e7; ?>
<?php unset($__attributesOriginal4fcfdff49f92640fbaefa001fec3a9e7); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal4fcfdff49f92640fbaefa001fec3a9e7)): ?>
<?php $component = $__componentOriginal4fcfdff49f92640fbaefa001fec3a9e7; ?>
<?php unset($__componentOriginal4fcfdff49f92640fbaefa001fec3a9e7); ?>
<?php endif; ?></div>
        </section>
        <section class="card card-body" aria-labelledby="chart-programs">
            <h2 id="chart-programs" class="font-semibold text-slate-900"><?php echo e(__('Activity by program')); ?></h2>
            <p class="text-xs text-slate-500"><?php echo e(__('Units credited in the period.')); ?></p>
            <?php $palette = ['#6366f1', '#d946ef', '#10b981', '#f59e0b', '#0ea5e9', '#ef4444']; ?>
            <div class="mt-5">
                <?php if(collect($units)->sum('issued') > 0): ?>
                    <?php if (isset($component)) { $__componentOriginal04e96980e01d725e0e42548e66ab1566 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal04e96980e01d725e0e42548e66ab1566 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.donut','data' => ['segments' => collect($units)->values()->map(fn ($u, $i) => ['label' => $u['name'], 'value' => $u['issued'], 'color' => $palette[$i % 6]])->all(),'caption' => __('credited')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.donut'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['segments' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(collect($units)->values()->map(fn ($u, $i) => ['label' => $u['name'], 'value' => $u['issued'], 'color' => $palette[$i % 6]])->all()),'caption' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('credited'))]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal04e96980e01d725e0e42548e66ab1566)): ?>
<?php $attributes = $__attributesOriginal04e96980e01d725e0e42548e66ab1566; ?>
<?php unset($__attributesOriginal04e96980e01d725e0e42548e66ab1566); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal04e96980e01d725e0e42548e66ab1566)): ?>
<?php $component = $__componentOriginal04e96980e01d725e0e42548e66ab1566; ?>
<?php unset($__componentOriginal04e96980e01d725e0e42548e66ab1566); ?>
<?php endif; ?>
                <?php else: ?>
                    <?php if (isset($component)) { $__componentOriginal0d34c8741b1a71c3623a1c9c1f10e756 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal0d34c8741b1a71c3623a1c9c1f10e756 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.empty','data' => ['icon' => 'card','title' => __('No transactions in the period')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.empty'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['icon' => 'card','title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('No transactions in the period'))]); ?>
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
                <?php endif; ?>
            </div>
        </section>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <div class="card card-body">
            <h2 class="font-semibold text-slate-900"><?php echo e(__('Purchases per day')); ?></h2>
            <div class="mt-6"><?php if (isset($component)) { $__componentOriginal0887aaf1e7d012c53ac63c8991a6980b = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal0887aaf1e7d012c53ac63c8991a6980b = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.bar-chart','data' => ['data' => $dailyPurchases]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.bar-chart'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['data' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($dailyPurchases)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal0887aaf1e7d012c53ac63c8991a6980b)): ?>
<?php $attributes = $__attributesOriginal0887aaf1e7d012c53ac63c8991a6980b; ?>
<?php unset($__attributesOriginal0887aaf1e7d012c53ac63c8991a6980b); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal0887aaf1e7d012c53ac63c8991a6980b)): ?>
<?php $component = $__componentOriginal0887aaf1e7d012c53ac63c8991a6980b; ?>
<?php unset($__componentOriginal0887aaf1e7d012c53ac63c8991a6980b); ?>
<?php endif; ?></div>
        </div>
        <div class="card card-body">
            <h2 class="font-semibold text-slate-900"><?php echo e(__('New customers per day')); ?></h2>
            <div class="mt-6"><?php if (isset($component)) { $__componentOriginal0887aaf1e7d012c53ac63c8991a6980b = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal0887aaf1e7d012c53ac63c8991a6980b = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.bar-chart','data' => ['data' => $dailyCustomers,'color' => 'bg-fuchsia-500']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.bar-chart'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['data' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($dailyCustomers),'color' => 'bg-fuchsia-500']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal0887aaf1e7d012c53ac63c8991a6980b)): ?>
<?php $attributes = $__attributesOriginal0887aaf1e7d012c53ac63c8991a6980b; ?>
<?php unset($__attributesOriginal0887aaf1e7d012c53ac63c8991a6980b); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal0887aaf1e7d012c53ac63c8991a6980b)): ?>
<?php $component = $__componentOriginal0887aaf1e7d012c53ac63c8991a6980b; ?>
<?php unset($__componentOriginal0887aaf1e7d012c53ac63c8991a6980b); ?>
<?php endif; ?></div>
        </div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <div class="card overflow-hidden">
            <div class="border-b border-slate-100 px-5 py-4"><h2 class="font-semibold text-slate-900"><?php echo e(__('Issuance and redemption by program')); ?></h2></div>
            <?php if(empty($units)): ?>
                <?php if (isset($component)) { $__componentOriginal0d34c8741b1a71c3623a1c9c1f10e756 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal0d34c8741b1a71c3623a1c9c1f10e756 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.empty','data' => ['icon' => 'card','title' => __('No transactions in the period')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.empty'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['icon' => 'card','title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('No transactions in the period'))]); ?>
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
                    <thead><tr><th><?php echo e(__('Program')); ?></th><th class="text-right"><?php echo e(__('Credited')); ?></th><th class="text-right"><?php echo e(__('Redeemed')); ?></th><th class="text-right"><?php echo e(__('Redemption rate')); ?></th></tr></thead>
                    <tbody><?php $__currentLoopData = $units; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $u): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php $engine = app(config('loyalty.types.'.$u['type'])); ?>
                        <tr><td class="font-medium"><?php echo e($u['name']); ?></td><td class="text-right"><?php echo e($engine->formatUnits($u['issued'])); ?></td><td class="text-right"><?php echo e($engine->formatUnits($u['redeemed'])); ?></td><td class="text-right"><?php echo e($u['rate'] === null ? '—' : $u['rate'].' %'); ?></td></tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></tbody>
                </table></div>
            <?php endif; ?>
        </div>
        <div class="card overflow-hidden">
            <div class="border-b border-slate-100 px-5 py-4"><h2 class="font-semibold text-slate-900"><?php echo e(__('Performance by branch')); ?></h2></div>
            <?php if(empty($branches)): ?>
                <?php if (isset($component)) { $__componentOriginal0d34c8741b1a71c3623a1c9c1f10e756 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal0d34c8741b1a71c3623a1c9c1f10e756 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.empty','data' => ['icon' => 'building','title' => __('No purchases in the period')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.empty'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['icon' => 'building','title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('No purchases in the period'))]); ?>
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
                    <thead><tr><th><?php echo e(__('Branch')); ?></th><th class="text-right"><?php echo e(__('Purchases')); ?></th><th class="text-right"><?php echo e(__('Revenue')); ?></th></tr></thead>
                    <tbody><?php $__currentLoopData = $branches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><tr><td class="font-medium"><?php echo e($b['name']); ?></td><td class="text-right"><?php echo e(number_format($b['purchases'])); ?></td><td class="text-right"><?php echo e(money($b['revenue'])); ?></td></tr><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></tbody>
                </table></div>
            <?php endif; ?>
        </div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <section class="card card-body">
            <h2 class="font-semibold text-slate-900"><?php echo e(__('Team activity')); ?></h2>
            <p class="text-xs text-slate-500"><?php echo e(__('Operations recorded by each person in the period.')); ?></p>
            <?php if(empty($staff)): ?>
                <?php if (isset($component)) { $__componentOriginal0d34c8741b1a71c3623a1c9c1f10e756 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal0d34c8741b1a71c3623a1c9c1f10e756 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.empty','data' => ['icon' => 'user-group','title' => __('No operations in the period')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.empty'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['icon' => 'user-group','title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('No operations in the period'))]); ?>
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
                <?php $staffMax = max(1, ...array_column($staff, 'operations')); ?>
                <ul class="mt-4 space-y-3">
                    <?php $__currentLoopData = $staff; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $person): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <li>
                            <p class="flex justify-between text-sm"><span class="font-medium text-slate-700"><?php echo e($person['name']); ?></span><span class="font-semibold text-slate-900"><?php echo e(number_format($person['operations'])); ?></span></p>
                            <div class="mt-1 h-2 rounded-full bg-slate-100"><div class="h-2 rounded-full bg-gradient-to-r from-brand-500 to-fuchsia-500" style="width: <?php echo e(round($person['operations'] / $staffMax * 100)); ?>%"></div></div>
                        </li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </ul>
            <?php endif; ?>
        </section>
        <section class="card overflow-hidden">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="font-semibold text-slate-900"><?php echo e(__('Recent activity')); ?></h2>
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('reports.view')): ?><a href="<?php echo e(route('app.transactions.index')); ?>" class="text-xs font-medium text-brand-700 hover:underline"><?php echo e(__('View all')); ?></a><?php endif; ?>
            </div>
            <ul class="divide-y divide-slate-100">
                <?php $__empty_1 = true; $__currentLoopData = $activity; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tx): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <li class="flex items-center gap-3 px-5 py-2.5 text-sm">
                        <span class="grid size-8 shrink-0 place-items-center rounded-lg <?php echo e($tx->amount >= 0 ? 'bg-emerald-50 text-emerald-600' : 'bg-amber-50 text-amber-600'); ?>"><?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => $tx->amount >= 0 ? 'plus' : 'gift','class' => 'size-4']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($tx->amount >= 0 ? 'plus' : 'gift'),'class' => 'size-4']); ?>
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
                        <span class="min-w-0 flex-1">
                            <span class="block truncate font-medium text-slate-900"><?php echo e($tx->card->customer?->name ?? __('Customer')); ?> · <?php echo e($tx->description ?? $tx->typeLabel()); ?></span>
                            <span class="block truncate text-xs text-slate-500"><?php echo e($tx->card->program->name); ?> · <?php echo e($tx->user?->name ?? __('System')); ?> · <?php echo e($tx->created_at->diffForHumans()); ?></span>
                        </span>
                        <?php if($tx->card->engine()->unit() !== 'none'): ?><span class="shrink-0 text-xs font-semibold text-slate-700"><?php echo e(($tx->amount > 0 ? '+' : '').$tx->card->engine()->formatUnits((int) $tx->amount)); ?></span><?php endif; ?>
                    </li>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <li class="px-5 py-6 text-center text-sm text-slate-400"><?php echo e(__('No activity yet.')); ?></li>
                <?php endif; ?>
            </ul>
        </section>
        <section class="card card-body">
            <h2 class="font-semibold text-slate-900"><?php echo e(__('Quick actions')); ?></h2>
            <div class="mt-3 rounded-xl bg-gradient-to-br from-brand-50 to-fuchsia-50 p-4 ring-1 ring-brand-100">
                <p class="text-xs font-medium text-brand-700"><?php echo e(__('Rewards ready to redeem')); ?></p>
                <p class="mt-1 text-2xl font-bold text-slate-900"><?php echo e(number_format($rewardsReady)); ?></p>
                <p class="text-xs text-slate-600"><?php echo e(__('Customers who already have enough for a reward: invite them back.')); ?></p>
            </div>
            <div class="mt-4 space-y-2">
                <?php $__currentLoopData = [
                    ['Open scanner', 'staff.scan', 'qr', 'cards.operate'], ['New program', 'app.programs.create', 'plus', 'programs.manage'],
                    ['New campaign', 'app.campaigns.create', 'megaphone', 'campaigns.manage'], ['New coupon', 'app.coupons.create', 'ticket', 'coupons.manage'],
                    ['Invite a team member', 'app.staff.create', 'user-group', 'staff.manage'],
                ]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$label, $route, $icon, $ability]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php if(! Route::has($route) || ! auth()->user()->can($ability)) continue; ?>
                    <a href="<?php echo e(route($route)); ?>" class="flex items-center gap-3 rounded-xl border border-slate-200 px-3 py-2 text-sm font-medium text-slate-800 transition hover:border-brand-300 hover:bg-brand-50/40">
                        <span class="grid size-8 place-items-center rounded-lg bg-slate-100 text-slate-600"><?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => $icon,'class' => 'size-4']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($icon),'class' => 'size-4']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $attributes = $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $component = $__componentOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?></span><?php echo e(__($label)); ?>

                    </a>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        </section>
    </div>

    <div class="card mt-6 overflow-hidden">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="font-semibold text-slate-900"><?php echo e(__('Campaign performance')); ?></h2>
            <p class="text-xs text-slate-500"><?php echo e(__('Incremental impact is only calculated with a control group of at least :min customers.', ['min' => \App\Marketing\CampaignService::MIN_CONTROL_SIZE])); ?></p>
        </div>
        <?php if($campaignStats->isEmpty()): ?>
            <?php if (isset($component)) { $__componentOriginal0d34c8741b1a71c3623a1c9c1f10e756 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal0d34c8741b1a71c3623a1c9c1f10e756 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.empty','data' => ['icon' => 'megaphone','title' => __('No campaigns sent in the period')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.empty'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['icon' => 'megaphone','title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('No campaigns sent in the period'))]); ?>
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
                <thead><tr><th><?php echo e(__('Campaign')); ?></th><th class="text-right"><?php echo e(__('Messages sent')); ?></th><th class="text-right"><?php echo e(__('Conversion')); ?></th><th class="text-right"><?php echo e(__('Control')); ?></th><th class="text-right"><?php echo e(__('Difference')); ?></th><th class="text-right"><?php echo e(__('Est. incremental revenue')); ?></th></tr></thead>
                <tbody><?php $__currentLoopData = $campaignStats; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr>
                        <td><a href="<?php echo e(route('app.campaigns.show', $s['campaign'])); ?>" class="font-medium text-brand-700 hover:underline"><?php echo e($s['campaign']->name); ?></a></td>
                        <td class="text-right"><?php echo e(number_format($s['counts']['sent'])); ?></td>
                        <td class="text-right"><?php echo e($s['treatment']['rate'] === null ? '—' : round($s['treatment']['rate'] * 100, 1).' %'); ?></td>
                        <td class="text-right"><?php echo e($s['control']['rate'] === null ? __('No control') : round($s['control']['rate'] * 100, 1).' %'); ?></td>
                        <td class="text-right"><?php echo e($s['lift_points'] === null ? __('Not enough data') : ($s['lift_points'] > 0 ? '+' : '').$s['lift_points'].' pp'); ?></td>
                        <td class="text-right"><?php echo e($s['incremental_revenue'] === null ? '—' : money($s['incremental_revenue'])); ?></td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></tbody>
            </table></div>
        <?php endif; ?>
    </div>

    <details class="card mt-6 p-5 text-sm">
        <summary class="cursor-pointer font-semibold text-slate-900"><?php echo e(__('Metric definitions')); ?></summary>
        <dl class="mt-4 grid gap-3 sm:grid-cols-2">
            <?php $__currentLoopData = \App\Analytics\DashboardMetrics::DEFINITIONS; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $def): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div><dt class="font-mono text-xs text-slate-400"><?php echo e($key); ?></dt><dd class="text-slate-600"><?php echo e(__($def)); ?></dd></div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </dl>
    </details>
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
<?php /**PATH /var/www/fidelia/resources/views/app/dashboard.blade.php ENDPATH**/ ?>