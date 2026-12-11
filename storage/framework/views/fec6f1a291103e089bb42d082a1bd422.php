<?php if (isset($component)) { $__componentOriginal5863877a5171c196453bfa0bd807e410 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal5863877a5171c196453bfa0bd807e410 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.layouts.app','data' => ['title' => $campaign->name]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('layouts.app'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($campaign->name)]); ?>
    <?php $tz = tenant()->timezone; $aud = $campaign->audience ?? []; ?>
    <?php if (isset($component)) { $__componentOriginal91a231a9270579fa1ae9246bd51fb785 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal91a231a9270579fa1ae9246bd51fb785 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.page-header','data' => ['title' => $campaign->name,'description' => __(\App\Models\Campaign::CHANNELS[$campaign->channel]).' · '.__(\App\Models\Campaign::STATUSES[$campaign->status]),'back' => route('app.campaigns.index')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.page-header'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($campaign->name),'description' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__(\App\Models\Campaign::CHANNELS[$campaign->channel]).' · '.__(\App\Models\Campaign::STATUSES[$campaign->status])),'back' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route('app.campaigns.index'))]); ?>
         <?php $__env->slot('actions', null, []); ?> 
            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('campaigns.manage')): ?>
                <?php if($campaign->isEditable()): ?>
                    <a data-offcanvas="wide" href="<?php echo e(route('app.campaigns.edit', $campaign)); ?>" class="btn-secondary"><?php echo e(__('Edit')); ?></a>
                    <form method="POST" action="<?php echo e(route('app.campaigns.cancel', $campaign)); ?>" data-confirm="<?php echo e(__('Cancel this campaign?')); ?>"><?php echo csrf_field(); ?><button class="btn-ghost"><?php echo e(__('Cancel')); ?></button></form>
                    <?php if($campaign->status === 'draft'): ?>
                        <form method="POST" action="<?php echo e(route('app.campaigns.launch', $campaign)); ?>" data-confirm="<?php echo e($campaign->scheduled_at ? __('The send will be scheduled.') : __('It will be sent now to :count customer(s) (minus the control group).', ['count' => number_format($audienceCount)])); ?> <?php echo e(__('Continue?')); ?>">
                            <?php echo csrf_field(); ?><button class="btn-primary" <?php if(! $audienceCount): echo 'disabled'; endif; ?>><?php echo e($campaign->scheduled_at ? __('Schedule') : __('Send now')); ?></button>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>
            <?php endif; ?>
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

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <?php if($performance): ?>
                <?php $p = $performance; ?>
                <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                    <?php if (isset($component)) { $__componentOriginal01e87901d1d4257641ca1465090a996e = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal01e87901d1d4257641ca1465090a996e = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.stat','data' => ['label' => __('Messages sent'),'value' => number_format($p['counts']['sent']),'hint' => $p['counts']['pending'] ? __(':count queued', ['count' => $p['counts']['pending']]) : null]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.stat'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Messages sent')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(number_format($p['counts']['sent'])),'hint' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($p['counts']['pending'] ? __(':count queued', ['count' => $p['counts']['pending']]) : null)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.stat','data' => ['label' => __('Skipped / failed'),'value' => number_format($p['counts']['skipped']).' / '.number_format($p['counts']['failed']),'hint' => __('No consent, weekly cap or error')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.stat'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Skipped / failed')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(number_format($p['counts']['skipped']).' / '.number_format($p['counts']['failed'])),'hint' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('No consent, weekly cap or error'))]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.stat','data' => ['label' => __('Conversion'),'value' => $p['treatment']['rate'] === null ? '—' : round($p['treatment']['rate'] * 100, 1).' %','hint' => __(':buyers bought · :revenue', ['buyers' => $p['treatment']['buyers'], 'revenue' => money($p['treatment']['revenue'])]),'tone' => 'green']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.stat'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Conversion')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($p['treatment']['rate'] === null ? '—' : round($p['treatment']['rate'] * 100, 1).' %'),'hint' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__(':buyers bought · :revenue', ['buyers' => $p['treatment']['buyers'], 'revenue' => money($p['treatment']['revenue'])])),'tone' => 'green']); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.stat','data' => ['label' => __('Control group'),'value' => $p['control']['rate'] === null ? __('No control') : round($p['control']['rate'] * 100, 1).' %','hint' => __(':count customers', ['count' => $p['counts']['control']]),'tone' => 'slate']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.stat'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Control group')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($p['control']['rate'] === null ? __('No control') : round($p['control']['rate'] * 100, 1).' %'),'hint' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__(':count customers', ['count' => $p['counts']['control']])),'tone' => 'slate']); ?>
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
                <div class="card card-body text-sm">
                    <h2 class="font-semibold text-slate-900"><?php echo e(__('Reading the results')); ?></h2>
                    <p class="mt-2 text-slate-600"><?php echo e(__('Measurement window: :from to :to :state.', ['from' => $p['window'][0]->timezone($tz)->format('d/m/Y'), 'to' => $p['window'][1]->timezone($tz)->format('d/m/Y'), 'state' => $p['window_closed'] ? __('(closed)') : __('(in progress: results may change)')])); ?></p>
                    <?php if($p['enough_control']): ?>
                        <p class="mt-2 text-slate-800"><?php echo __('Conversion difference vs. control: <strong>:points points</strong>. Estimated incremental revenue: <strong>:revenue</strong>.', ['points' => e(($p['lift_points'] > 0 ? '+' : '').$p['lift_points']), 'revenue' => e(money($p['incremental_revenue']))]); ?></p>
                        <p class="mt-1 text-xs text-slate-500"><?php echo e(__('Simple statistical estimate with a random control group; it doesn’t prove causality with small samples.')); ?></p>
                    <?php else: ?>
                        <p class="mt-2 text-amber-800"><?php echo e(__('There isn’t a large enough control group (minimum :min), so incremental impact isn’t calculated. Only the recipients’ activity is shown.', ['min' => \App\Marketing\CampaignService::MIN_CONTROL_SIZE])); ?></p>
                    <?php endif; ?>
                    <p class="mt-3 text-slate-600"><?php echo e(__('Before sending (same length): :before_buyers recipients bought · :before_revenue. After: :after_buyers · :after_revenue.', ['before_buyers' => $p['before']['buyers'], 'before_revenue' => money($p['before']['revenue']), 'after_buyers' => $p['treatment']['buyers'], 'after_revenue' => money($p['treatment']['revenue'])])); ?></p>
                </div>
            <?php endif; ?>

            <div class="card card-body">
                <h2 class="font-semibold text-slate-900"><?php echo e(__('Message')); ?></h2>
                <?php if($campaign->subject): ?><p class="mt-3 text-sm font-medium text-slate-800"><?php echo e($campaign->subject); ?></p><?php endif; ?>
                <p class="mt-2 whitespace-pre-line rounded-xl bg-slate-50 p-4 text-sm text-slate-700"><?php echo e($campaign->message); ?></p>
            </div>
        </div>
        <div class="card card-body h-fit space-y-3 text-sm">
            <h2 class="font-semibold text-slate-900"><?php echo e(__('Audience')); ?></h2>
            <?php if($audienceCount !== null): ?><p class="text-2xl font-bold text-slate-900"><?php echo e(number_format($audienceCount)); ?> <span class="text-sm font-normal text-slate-500"><?php echo e(__('eligible customers today')); ?></span></p><?php endif; ?>
            <p><span class="text-slate-500"><?php echo e(__('Segments:')); ?></span> <?php echo e(collect($aud['segments'] ?? [])->map(fn ($s) => __(config('loyalty.rfm_segments.'.$s) ?? $s))->join(', ') ?: __('All segments')); ?></p>
            <p><span class="text-slate-500"><?php echo e(__('Tags:')); ?></span> <?php echo e(implode(', ', $aud['tags'] ?? []) ?: '—'); ?></p>
            <p><span class="text-slate-500"><?php echo e(__('Program:')); ?></span> <?php echo e($programs[$aud['loyalty_program_id'] ?? 0] ?? __('Any')); ?></p>
            <p><span class="text-slate-500"><?php echo e(__('Branch:')); ?></span> <?php echo e($branches[$aud['branch_id'] ?? 0] ?? __('All branches')); ?></p>
            <p><span class="text-slate-500"><?php echo e(__('Control group:')); ?></span> <?php echo e($campaign->holdout_percent); ?> %</p>
            <?php if($campaign->scheduled_at): ?><p><span class="text-slate-500"><?php echo e(__('Scheduled:')); ?></span> <?php echo e($campaign->scheduled_at->timezone($tz)->format('d/m/Y H:i')); ?></p><?php endif; ?>
        </div>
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
<?php /**PATH /var/www/fidelia/resources/views/app/campaigns/show.blade.php ENDPATH**/ ?>