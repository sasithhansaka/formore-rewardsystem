<?php if (isset($component)) { $__componentOriginal3c424b049c0584ae5047a97bf2566b37 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3c424b049c0584ae5047a97bf2566b37 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.layouts.staff','data' => ['title' => __('Card'),'branch' => $branch]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('layouts.staff'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Card')),'branch' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($branch)]); ?>
    <?php
        $ops = $engine->operations();
        $currency = tenant()->currency;
        $action = fn ($op) => route('staff.operate', [$card->serial, $op]);
        $fields = $engine->walletFields($card);
    ?>

    <?php if(session('last_redemption_code')): ?>
        <div class="mb-4 rounded-2xl bg-emerald-600 p-5 text-center text-white">
            <p class="text-sm opacity-90"><?php echo e(__('Redemption code')); ?></p>
            <p class="font-mono text-3xl font-bold tracking-widest"><?php echo e(session('last_redemption_code')); ?></p>
        </div>
    <?php endif; ?>

    <div class="card overflow-hidden">
        <div class="flex items-start justify-between gap-4 p-5" style="background: <?php echo e($card->program->designValue('background_color')); ?>; color: <?php echo e($card->program->designValue('foreground_color')); ?>">
            <div>
                <p class="text-xs opacity-80"><?php echo e($card->program->name); ?> · <?php echo e(__($engine->label())); ?></p>
                <p class="mt-1 text-xl font-semibold"><?php echo e($card->customer->maskedName()); ?></p>
                <p class="font-mono text-xs opacity-70"><?php echo e($card->serial); ?></p>
            </div>
            <div class="text-right">
                <?php $__currentLoopData = $fields['primary']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $f): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><p class="text-[10px] uppercase opacity-80"><?php echo e($f['label']); ?></p><p class="text-3xl font-light"><?php echo e($f['value']); ?></p><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        </div>
        <div class="grid grid-cols-2 gap-3 p-4 text-sm sm:grid-cols-4">
            <?php $__currentLoopData = array_merge($fields['secondary'] ?? [], $fields['auxiliary'] ?? []); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $f): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div><p class="text-xs text-slate-500"><?php echo e($f['label']); ?></p><p class="font-medium text-slate-900"><?php echo e($f['value']); ?></p></div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            <div><p class="text-xs text-slate-500"><?php echo e(__('Status')); ?></p><?php if (isset($component)) { $__componentOriginalab7baa01105b3dfe1e0cf1dfc58879b4 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalab7baa01105b3dfe1e0cf1dfc58879b4 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.badge','data' => ['color' => $card->isUsable() ? 'green' : 'red']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.badge'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['color' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($card->isUsable() ? 'green' : 'red')]); ?><?php echo e(__($card->isUsable() ? \App\Models\LoyaltyCard::STATUSES['active'] : ($card->expires_at?->isPast() ? \App\Models\LoyaltyCard::STATUSES['expired'] : $card->statusLabel()))); ?> <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalab7baa01105b3dfe1e0cf1dfc58879b4)): ?>
<?php $attributes = $__attributesOriginalab7baa01105b3dfe1e0cf1dfc58879b4; ?>
<?php unset($__attributesOriginalab7baa01105b3dfe1e0cf1dfc58879b4); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalab7baa01105b3dfe1e0cf1dfc58879b4)): ?>
<?php $component = $__componentOriginalab7baa01105b3dfe1e0cf1dfc58879b4; ?>
<?php unset($__componentOriginalab7baa01105b3dfe1e0cf1dfc58879b4); ?>
<?php endif; ?></div>
        </div>
    </div>

    <div class="mt-4 grid gap-4">
        <?php if(in_array('purchase', $ops)): ?>
            <form method="POST" action="<?php echo e($action('purchase')); ?>" class="card p-4">
                <?php echo csrf_field(); ?> <input type="hidden" name="reference" value="<?php echo e($reference); ?>">
                <label for="amount" class="field-label"><?php echo e(__('Record purchase (:currency)', ['currency' => $currency])); ?></label>
                <div class="flex gap-2">
                    <input id="amount" name="amount" type="number" step="0.01" min="0.01" inputmode="decimal" required class="field-input text-lg" placeholder="0.00">
                    <button class="btn-primary btn-lg"><?php echo e(__('Credit')); ?></button>
                </div>
                <p class="field-help"><?php echo e(match ($engine->unit()) { 'none' => __('The system calculates the discount to apply using the program rules.'), 'stamps' => __('The system calculates the stamps using the program rules.'), 'points' => __('The system calculates the points using the program rules.'), default => __('The system calculates the benefits using the program rules.') }); ?></p>
            </form>
        <?php endif; ?>

        <?php if(in_array('add_units', $ops)): ?>
            <form method="POST" action="<?php echo e($action('add_units')); ?>" class="card flex items-end gap-2 p-4">
                <?php echo csrf_field(); ?> <input type="hidden" name="reference" value="<?php echo e($reference); ?>">
                
                <?php if (isset($component)) { $__componentOriginal65bd7e7dbd93cec773ad6501ce127e46 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal65bd7e7dbd93cec773ad6501ce127e46 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.input','data' => ['name' => 'units','type' => 'number','min' => '1','max' => (int) $card->program->cfg('max_stamps_per_purchase', 5),'value' => '1','label' => __('Stamp without amount (visit)'),'class' => 'flex-1']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.input'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'units','type' => 'number','min' => '1','max' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute((int) $card->program->cfg('max_stamps_per_purchase', 5)),'value' => '1','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Stamp without amount (visit)')),'class' => 'flex-1']); ?>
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
                <button class="btn-secondary btn-lg"><?php echo e(__('+ Stamp')); ?></button>
            </form>
        <?php endif; ?>

        <?php if(in_array('redeem', $ops)): ?>
            <div class="card p-4">
                <p class="field-label"><?php echo e(__('Redeem reward')); ?></p>
                <div class="grid gap-2">
                    <?php $__empty_1 = true; $__currentLoopData = $rewards; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $reward): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <?php $can = $card->balance >= $reward->cost && $card->isUsable(); ?>
                        <form method="POST" action="<?php echo e($action('redeem')); ?>" data-confirm="<?php echo e(__('Redeem “:reward” for :cost?', ['reward' => $reward->name, 'cost' => $engine->formatUnits($reward->cost)])); ?>">
                            <?php echo csrf_field(); ?> <input type="hidden" name="reference" value="<?php echo e($reference); ?>"><input type="hidden" name="reward_id" value="<?php echo e($reward->id); ?>">
                            <button <?php if(! $can): echo 'disabled'; endif; ?> class="flex w-full items-center justify-between rounded-xl border px-4 py-3 text-left text-sm <?php echo e($can ? 'border-emerald-300 bg-emerald-50 hover:bg-emerald-100' : 'border-slate-200 text-slate-400'); ?>">
                                <span class="font-medium"><?php echo e($reward->name); ?></span><span><?php echo e($engine->formatUnits($reward->cost)); ?></span>
                            </button>
                        </form>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <p class="text-sm text-slate-500"><?php echo e(__('The program has no rewards set up.')); ?></p>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if(in_array('use_coupon', $ops)): ?>
            <form method="POST" action="<?php echo e($action('use_coupon')); ?>" class="card p-4" data-confirm="<?php echo e(__('The coupon will be marked as used. Continue?')); ?>">
                <?php echo csrf_field(); ?> <input type="hidden" name="reference" value="<?php echo e($reference); ?>">
                <p class="text-sm font-medium text-slate-900"><?php echo e($card->program->cfg('offer_title')); ?></p>
                <div class="mt-2 flex gap-2">
                    <input name="amount" type="number" step="0.01" min="0.01" inputmode="decimal" required class="field-input" placeholder="<?php echo e(__('Purchase amount')); ?>">
                    <button class="btn-primary" <?php if($card->balance < 1): echo 'disabled'; endif; ?>><?php echo e(__('Use coupon')); ?></button>
                </div>
            </form>
        <?php endif; ?>

        <?php if(in_array('credit', $ops)): ?>
            <form method="POST" action="<?php echo e($action('credit')); ?>" class="card flex items-end gap-2 p-4" data-confirm="<?php echo e(__('Confirm that the customer paid for the balance top-up.')); ?>">
                <?php echo csrf_field(); ?> <input type="hidden" name="reference" value="<?php echo e($reference); ?>">
                <?php if (isset($component)) { $__componentOriginal65bd7e7dbd93cec773ad6501ce127e46 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal65bd7e7dbd93cec773ad6501ce127e46 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.input','data' => ['name' => 'amount','type' => 'number','step' => '0.01','min' => '0.01','label' => __('Load gift balance (:currency)', ['currency' => $currency]),'class' => 'flex-1']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.input'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'amount','type' => 'number','step' => '0.01','min' => '0.01','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Load gift balance (:currency)', ['currency' => $currency])),'class' => 'flex-1']); ?>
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
                <button class="btn-secondary"><?php echo e(__('Load')); ?></button>
            </form>
        <?php endif; ?>

        <?php if(in_array('debit', $ops)): ?>
            <form method="POST" action="<?php echo e($action('debit')); ?>" class="card grid gap-2 p-4 sm:grid-cols-[1fr_1fr_auto] sm:items-end" data-confirm="<?php echo e(__('Deduct from the customer balance?')); ?>">
                <?php echo csrf_field(); ?> <input type="hidden" name="reference" value="<?php echo e($reference); ?>">
                <?php if($engine->unit() === 'money'): ?>
                    <?php if (isset($component)) { $__componentOriginal65bd7e7dbd93cec773ad6501ce127e46 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal65bd7e7dbd93cec773ad6501ce127e46 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.input','data' => ['name' => 'amount','type' => 'number','step' => '0.01','min' => '0.01','label' => $card->program->type === 'cashback' ? __('Balance to apply (:currency)', ['currency' => $currency]) : __('Spend (:currency)', ['currency' => $currency])]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.input'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'amount','type' => 'number','step' => '0.01','min' => '0.01','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($card->program->type === 'cashback' ? __('Balance to apply (:currency)', ['currency' => $currency]) : __('Spend (:currency)', ['currency' => $currency]))]); ?>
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
                    <?php if($card->program->type === 'cashback'): ?><?php if (isset($component)) { $__componentOriginal65bd7e7dbd93cec773ad6501ce127e46 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal65bd7e7dbd93cec773ad6501ce127e46 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.input','data' => ['name' => 'purchase_amount','type' => 'number','step' => '0.01','min' => '0.01','label' => __('Purchase total (:currency)', ['currency' => $currency]),'required' => true]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.input'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'purchase_amount','type' => 'number','step' => '0.01','min' => '0.01','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Purchase total (:currency)', ['currency' => $currency])),'required' => true]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal65bd7e7dbd93cec773ad6501ce127e46)): ?>
<?php $attributes = $__attributesOriginal65bd7e7dbd93cec773ad6501ce127e46; ?>
<?php unset($__attributesOriginal65bd7e7dbd93cec773ad6501ce127e46); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal65bd7e7dbd93cec773ad6501ce127e46)): ?>
<?php $component = $__componentOriginal65bd7e7dbd93cec773ad6501ce127e46; ?>
<?php unset($__componentOriginal65bd7e7dbd93cec773ad6501ce127e46); ?>
<?php endif; ?><?php endif; ?>
                <?php else: ?>
                    <?php if (isset($component)) { $__componentOriginal65bd7e7dbd93cec773ad6501ce127e46 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal65bd7e7dbd93cec773ad6501ce127e46 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.input','data' => ['name' => 'units','type' => 'number','min' => '1','value' => '1','label' => __('Use :units', ['units' => mb_strtolower($card->program->cfg('uses_label') ?? $card->program->cfg('service_label') ?? __('uses'))])]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.input'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'units','type' => 'number','min' => '1','value' => '1','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Use :units', ['units' => mb_strtolower($card->program->cfg('uses_label') ?? $card->program->cfg('service_label') ?? __('uses'))]))]); ?>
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
                <?php endif; ?>
                <button class="btn-secondary"><?php echo e(__('Deduct')); ?></button>
            </form>
        <?php endif; ?>

        <?php if(in_array('renew', $ops)): ?>
            <form method="POST" action="<?php echo e($action('renew')); ?>" class="card flex items-center justify-between gap-2 p-4" data-confirm="<?php echo e(__('Confirm that the customer paid for the renewal / new pack.')); ?>">
                <?php echo csrf_field(); ?> <input type="hidden" name="reference" value="<?php echo e($reference); ?>">
                <p class="text-sm text-slate-700"><?php echo e($card->program->type === 'visits' ? __('New pack of :count :service', ['count' => $card->program->cfg('package_size'), 'service' => mb_strtolower($card->program->cfg('service_label'))]) : __('Renew membership for :days days', ['days' => $card->program->cfg('period_days')])); ?></p>
                <button class="btn-secondary"><?php echo e($card->program->type === 'visits' ? __('Load pack') : __('Renew')); ?></button>
            </form>
        <?php endif; ?>

        <details class="card p-4">
            <summary class="cursor-pointer text-sm font-semibold text-slate-900"><?php echo e(__('Apply promo coupon')); ?></summary>
            <form method="POST" action="<?php echo e($action('coupon_code')); ?>" class="mt-3 grid gap-2 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                <?php echo csrf_field(); ?> <input type="hidden" name="reference" value="<?php echo e($reference); ?>">
                <?php if (isset($component)) { $__componentOriginal65bd7e7dbd93cec773ad6501ce127e46 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal65bd7e7dbd93cec773ad6501ce127e46 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.input','data' => ['name' => 'code','label' => __('Code'),'autocapitalize' => 'characters']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.input'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'code','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Code')),'autocapitalize' => 'characters']); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.input','data' => ['name' => 'amount','type' => 'number','step' => '0.01','min' => '0.01','label' => __('Amount (:currency)', ['currency' => $currency])]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.input'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'amount','type' => 'number','step' => '0.01','min' => '0.01','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Amount (:currency)', ['currency' => $currency]))]); ?>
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
                <button class="btn-secondary"><?php echo e(__('Validate and apply')); ?></button>
                <?php if(in_array('purchase', $ops)): ?>
                    <?php if (isset($component)) { $__componentOriginala40cc9faf0a70b4042aba6747c772818 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginala40cc9faf0a70b4042aba6747c772818 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.checkbox','data' => ['name' => 'record_purchase','label' => __('Also record the purchase'),'checked' => true,'help' => __('Credits the purchase to the card for the amount after the discount.'),'class' => 'sm:col-span-3']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.checkbox'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'record_purchase','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Also record the purchase')),'checked' => true,'help' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Credits the purchase to the card for the amount after the discount.')),'class' => 'sm:col-span-3']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginala40cc9faf0a70b4042aba6747c772818)): ?>
<?php $attributes = $__attributesOriginala40cc9faf0a70b4042aba6747c772818; ?>
<?php unset($__attributesOriginala40cc9faf0a70b4042aba6747c772818); ?>
<?php endif; ?>
<?php if (isset($__componentOriginala40cc9faf0a70b4042aba6747c772818)): ?>
<?php $component = $__componentOriginala40cc9faf0a70b4042aba6747c772818; ?>
<?php unset($__componentOriginala40cc9faf0a70b4042aba6747c772818); ?>
<?php endif; ?>
                <?php endif; ?>
            </form>
        </details>

        <details class="card p-4">
            <summary class="cursor-pointer text-sm font-semibold text-slate-900"><?php echo e(__('Give the card to the customer')); ?></summary>
            <p class="mt-2 text-sm text-slate-600"><?php echo e(__('The customer scans this code with their phone to open their card and save it in Apple Wallet or Google Wallet.')); ?></p>
            <div class="mx-auto mt-3 w-48 [&_svg]:h-auto [&_svg]:w-full"><?php echo \App\Support\Qr::svg($card->publicUrl(), 200); ?></div>
        </details>
    </div>

    <div class="card mt-4 overflow-hidden">
        <p class="border-b border-slate-100 px-4 py-3 text-sm font-semibold text-slate-900"><?php echo e(__('Recent transactions')); ?></p>
        <?php $__empty_1 = true; $__currentLoopData = $transactions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tx): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-4 py-3 text-sm last:border-0">
                <div class="min-w-0">
                    <p class="truncate text-slate-800"><?php echo e($tx->description ?? __($tx->typeLabel())); ?></p>
                    <p class="text-xs text-slate-400"><?php echo e($tx->created_at->timezone(tenant()->timezone)->format('d/m H:i')); ?> · <?php echo e($tx->user?->name ?? __('System')); ?> · <?php echo e($tx->branch?->name ?? '—'); ?></p>
                </div>
                <div class="flex shrink-0 items-center gap-3">
                    <span class="font-medium <?php echo e($tx->amount >= 0 ? 'text-emerald-700' : 'text-slate-600'); ?>"><?php echo e($tx->amount > 0 ? '+' : ''); ?><?php echo e($engine->unit() === 'none' ? '—' : $engine->formatUnits((int) $tx->amount, $currency)); ?></span>
                    <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('cards.reverse')): ?>
                        <?php if($tx->isReversible() && ! $tx->reversal): ?>
                            <form method="POST" action="<?php echo e(route('staff.reverse', $tx)); ?>" class="flex items-center gap-1" data-confirm="<?php echo e(__('An audited offsetting transaction will be recorded. Reverse?')); ?>">
                                <?php echo csrf_field(); ?>
                                <input name="reason" required minlength="5" maxlength="200" placeholder="<?php echo e(__('Reason')); ?>" class="field-input w-28 py-1 text-xs">
                                <button class="text-xs font-medium text-red-600 hover:underline"><?php echo e(__('Reverse')); ?></button>
                            </form>
                        <?php elseif($tx->reversal): ?>
                            <?php if (isset($component)) { $__componentOriginalab7baa01105b3dfe1e0cf1dfc58879b4 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalab7baa01105b3dfe1e0cf1dfc58879b4 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.badge','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.badge'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?><?php echo e(__('Reversed')); ?> <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalab7baa01105b3dfe1e0cf1dfc58879b4)): ?>
<?php $attributes = $__attributesOriginalab7baa01105b3dfe1e0cf1dfc58879b4; ?>
<?php unset($__attributesOriginalab7baa01105b3dfe1e0cf1dfc58879b4); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalab7baa01105b3dfe1e0cf1dfc58879b4)): ?>
<?php $component = $__componentOriginalab7baa01105b3dfe1e0cf1dfc58879b4; ?>
<?php unset($__componentOriginalab7baa01105b3dfe1e0cf1dfc58879b4); ?>
<?php endif; ?>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <p class="px-4 py-6 text-center text-sm text-slate-500"><?php echo e(__('No transactions.')); ?></p>
        <?php endif; ?>
    </div>

    <a href="<?php echo e(route('staff.scan')); ?>" class="btn-secondary btn-lg mt-6 w-full"><?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => 'qr']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'qr']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $attributes = $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $component = $__componentOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?> <?php echo e(__('Scan another card')); ?></a>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal3c424b049c0584ae5047a97bf2566b37)): ?>
<?php $attributes = $__attributesOriginal3c424b049c0584ae5047a97bf2566b37; ?>
<?php unset($__attributesOriginal3c424b049c0584ae5047a97bf2566b37); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal3c424b049c0584ae5047a97bf2566b37)): ?>
<?php $component = $__componentOriginal3c424b049c0584ae5047a97bf2566b37; ?>
<?php unset($__componentOriginal3c424b049c0584ae5047a97bf2566b37); ?>
<?php endif; ?>
<?php /**PATH /var/www/fidelia/resources/views/staff/card.blade.php ENDPATH**/ ?>