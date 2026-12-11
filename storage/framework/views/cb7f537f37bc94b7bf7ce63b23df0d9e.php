<?php if (isset($component)) { $__componentOriginal5863877a5171c196453bfa0bd807e410 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal5863877a5171c196453bfa0bd807e410 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.layouts.app','data' => ['title' => __('Plan & billing')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('layouts.app'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Plan & billing'))]); ?>
    <?php $plan = $subscription->plan; $tz = tenant()->timezone; ?>
    <?php if (isset($component)) { $__componentOriginal91a231a9270579fa1ae9246bd51fb785 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal91a231a9270579fa1ae9246bd51fb785 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.page-header','data' => ['title' => __('Plan & billing'),'description' => $paypal ? __('Pay or change your plan with PayPal: with your PayPal account or with a debit or credit card. The platform doesn’t store bank card details.') : __('To change plans or record a payment, contact support: the platform doesn’t store bank card details.')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.page-header'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Plan & billing')),'description' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($paypal ? __('Pay or change your plan with PayPal: with your PayPal account or with a debit or credit card. The platform doesn’t store bank card details.') : __('To change plans or record a payment, contact support: the platform doesn’t store bank card details.'))]); ?>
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
        <div class="card card-body">
            <p class="text-sm text-slate-500"><?php echo e(__('Current plan')); ?></p>
            <p class="mt-1 text-2xl font-bold text-slate-900"><?php echo e($plan->name); ?></p>
            <p class="text-slate-600"><?php echo e(money($plan->price, $plan->currency)); ?> / <?php echo e($plan->interval === 'year' ? __('year') : __('month')); ?></p>
            <div class="mt-4 space-y-1 text-sm">
                <p><?php echo e(__('Status:')); ?> <?php if (isset($component)) { $__componentOriginalab7baa01105b3dfe1e0cf1dfc58879b4 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalab7baa01105b3dfe1e0cf1dfc58879b4 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.badge','data' => ['color' => $subscription->isOperational() ? 'green' : 'red']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.badge'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['color' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($subscription->isOperational() ? 'green' : 'red')]); ?><?php echo e(__($subscription->statusLabel())); ?> <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalab7baa01105b3dfe1e0cf1dfc58879b4)): ?>
<?php $attributes = $__attributesOriginalab7baa01105b3dfe1e0cf1dfc58879b4; ?>
<?php unset($__attributesOriginalab7baa01105b3dfe1e0cf1dfc58879b4); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalab7baa01105b3dfe1e0cf1dfc58879b4)): ?>
<?php $component = $__componentOriginalab7baa01105b3dfe1e0cf1dfc58879b4; ?>
<?php unset($__componentOriginalab7baa01105b3dfe1e0cf1dfc58879b4); ?>
<?php endif; ?></p>
                <?php if($subscription->trial_ends_at): ?><p class="text-slate-600"><?php echo e(__('Trial until: :date', ['date' => $subscription->trial_ends_at->timezone($tz)->format('d/m/Y')])); ?></p><?php endif; ?>
                <?php if($subscription->current_period_end): ?><p class="text-slate-600"><?php echo e(__('Paid period until: :date', ['date' => $subscription->current_period_end->timezone($tz)->format('d/m/Y')])); ?></p><?php endif; ?>
                <?php if($subscription->extra_seats): ?><p class="text-slate-600"><?php echo e(__('Additional paid sub-accounts: :count', ['count' => $subscription->extra_seats])); ?></p><?php endif; ?>
                <?php if($subscription->blockedByAgency()): ?>
                    <p class="font-medium text-red-700"><?php echo e(__('Agency sub-account: your agency’s subscription isn’t active, so this sub-account is read-only.')); ?></p>
                <?php elseif(tenant()->parent_tenant_id): ?>
                    <p class="text-slate-600"><?php echo e(__('Agency sub-account: it works while your agency’s subscription is active.')); ?></p>
                <?php endif; ?>
            </div>
            
            <?php if($subscription->cancelsAtPeriodEnd() && $subscription->current_period_end?->isFuture()): ?>
                <div class="mt-4 rounded-xl bg-amber-50 p-3 text-sm text-amber-900 ring-1 ring-amber-200">
                    <p><?php echo e(__('You canceled your plan: it won’t renew. It stays active until :date and then the account becomes read-only.', ['date' => $subscription->current_period_end->timezone($tz)->format('d/m/Y')])); ?></p>
                    <form method="POST" action="<?php echo e(route('app.billing.resume')); ?>" class="mt-2"><?php echo csrf_field(); ?><button class="btn-secondary"><?php echo e(__('Resume')); ?></button></form>
                </div>
            <?php elseif($cancelable): ?>
                <form method="POST" action="<?php echo e(route('app.billing.cancel')); ?>" class="mt-4"
                      data-confirm="<?php echo e(__('Your plan will stay active until :date and then the account will become read-only. The current period isn’t refunded. Cancel your plan?', ['date' => $subscription->current_period_end->timezone($tz)->format('d/m/Y')])); ?>">
                    <?php echo csrf_field(); ?><button class="btn-ghost text-sm text-red-600"><?php echo e(__('Cancel my plan')); ?></button>
                </form>
            <?php endif; ?>
            <p class="mt-4 text-sm text-slate-500"><?php echo e(__('Support: :email', ['email' => platform_setting('support_email', config('mail.from.address'))])); ?></p>
        </div>

        <div class="card card-body lg:col-span-2">
            <h2 class="font-semibold text-slate-900"><?php echo e(__('Plan usage')); ?></h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <?php $__currentLoopData = \App\Models\SubscriptionPlan::LIMITS + (tenant()->isAgency() ? ['subaccounts' => 'Sub-account seats'] : []); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php $limit = $key === 'subaccounts' ? tenant()->subaccountSeats() : $plan->limit($key); $used = $usage[$key]; $pct = $limit ? min(100, round($used / $limit * 100)) : 0; ?>
                    <div>
                        <div class="flex justify-between text-sm"><span class="text-slate-600"><?php echo e(__($label)); ?></span><span class="font-medium text-slate-900"><?php echo e(number_format($used)); ?> / <?php echo e($limit === null ? '∞' : number_format($limit)); ?></span></div>
                        <div class="mt-1.5 h-2 rounded-full bg-slate-100"><div class="h-2 rounded-full <?php echo e($pct >= 90 ? 'bg-red-500' : 'bg-brand-500'); ?>" style="width: <?php echo e($limit ? $pct : 3); ?>%"></div></div>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
            <h3 class="mt-6 text-sm font-semibold text-slate-900"><?php echo e(__('Included features')); ?></h3>
            <div class="mt-2 flex flex-wrap gap-2">
                <?php $__currentLoopData = \App\Models\SubscriptionPlan::FEATURES; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php if (isset($component)) { $__componentOriginalab7baa01105b3dfe1e0cf1dfc58879b4 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalab7baa01105b3dfe1e0cf1dfc58879b4 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.badge','data' => ['color' => in_array($key, $plan->features) ? 'green' : 'slate']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.badge'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['color' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(in_array($key, $plan->features) ? 'green' : 'slate')]); ?><?php echo e(in_array($key, $plan->features) ? '✓' : '✕'); ?> <?php echo e(__($label)); ?> <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalab7baa01105b3dfe1e0cf1dfc58879b4)): ?>
<?php $attributes = $__attributesOriginalab7baa01105b3dfe1e0cf1dfc58879b4; ?>
<?php unset($__attributesOriginalab7baa01105b3dfe1e0cf1dfc58879b4); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalab7baa01105b3dfe1e0cf1dfc58879b4)): ?>
<?php $component = $__componentOriginalab7baa01105b3dfe1e0cf1dfc58879b4; ?>
<?php unset($__componentOriginalab7baa01105b3dfe1e0cf1dfc58879b4); ?>
<?php endif; ?>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        </div>
    </div>

    
    <?php if(tenant()->parent_tenant_id): ?>
        <p class="card card-body mt-6 text-sm text-slate-600"><?php echo e(__('This sub-account isn’t paid separately: your agency’s subscription covers it.')); ?></p>
    <?php elseif($subscription->suspended_reason === 'admin'): ?>
        <p class="card card-body mt-6 text-sm text-red-700"><?php echo e(__('Support suspended this account. Write to us at :email to reactivate it.', ['email' => platform_setting('support_email', config('mail.from.address'))])); ?></p>
    <?php elseif($plans->isNotEmpty()): ?>
        <?php
            $cycles = \App\Support\Marketing::CYCLES;
            $cycleNow = array_key_exists($subscription->billing_cycle ?? '', $cycles) ? $subscription->billing_cycle : 'month';
            $planNow = $plans->first(fn ($p) => $p->id === $plan->id && ! $blocked[$p->id]) ?? $plans->first(fn ($p) => ! $blocked[$p->id]);
        ?>
        <div class="card card-body mt-6" data-paypal-checkout
             data-checkout-url="<?php echo e(route('app.billing.paypal.checkout')); ?>" data-create-url="<?php echo e(route('app.billing.paypal.create')); ?>"
             data-capture-url="<?php echo e(route('app.billing.paypal.capture', 'PAYPAL_ID')); ?>" data-seats-url="<?php echo e(route('app.billing.paypal.seats')); ?>"
             <?php if($paypal): ?> data-client-id="<?php echo e($paypal['client_id']); ?>" data-currency="<?php echo e($paypal['currency']); ?>" <?php endif; ?>>
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h2 class="font-semibold text-slate-900"><?php echo e(__('Pay my plan')); ?></h2>
                    <p class="mt-1 text-sm text-slate-500"><?php echo e(__('Prices in US dollars (USD). Choose how often you want to pay and the plan.')); ?></p>
                </div>
                <fieldset class="flex rounded-xl bg-slate-100 p-1 text-sm">
                    <legend class="sr-only"><?php echo e(__('Payment cycle')); ?></legend>
                    <?php $__currentLoopData = $cycles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <label class="cursor-pointer rounded-lg px-3 py-1.5 font-medium text-slate-600 has-[:checked]:bg-white has-[:checked]:text-slate-900 has-[:checked]:shadow-sm has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand-600">
                            <input type="radio" name="cycle" value="<?php echo e($key); ?>" class="sr-only" <?php if($key === $cycleNow): echo 'checked'; endif; ?>>
                            <?php echo e(__($label)); ?><?php if($key === 'quarter'): ?> <span class="text-emerald-700">−<?php echo e((int) (\App\Support\Marketing::QUARTER_DISCOUNT * 100)); ?> %</span><?php elseif($key === 'year'): ?> <span class="text-emerald-700"><?php echo e(__(':count months free', ['count' => 12 - \App\Support\Marketing::YEAR_PAID_MONTHS])); ?></span><?php endif; ?>
                        </label>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </fieldset>
            </div>

            
            <?php $__currentLoopData = $plans->groupBy(fn ($p) => $p->limit('subaccounts') ? 'agency' : 'merchant'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $group => $groupPlans): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php if($group === 'agency' && ! tenant()->isAgency()): ?>
                    <h3 class="mt-6 font-semibold text-slate-900"><?php echo e(__('Agency plans')); ?></h3>
                    <p class="mt-1 text-sm text-slate-500"><?php echo e(__('To manage several businesses from your account, each with its own dashboard. When you pay for one, your account becomes your agency’s main account and the “Franchise” section appears in the menu.')); ?></p>
                <?php endif; ?>
            <div class="mt-5 grid gap-4 lg:grid-cols-3">
                <?php $__currentLoopData = $groupPlans; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div class="<?php echo \Illuminate\Support\Arr::toCssClasses(['group relative flex flex-col rounded-2xl p-5 ring-1 ring-slate-200 transition has-[:checked]:ring-2 has-[:checked]:ring-brand-600', 'opacity-70' => $blocked[$p->id]]); ?>">
                        <label class="flex-1 cursor-pointer has-[:disabled]:cursor-not-allowed">
                            <input type="radio" name="plan_id" value="<?php echo e($p->id); ?>" class="peer sr-only" <?php if($planNow && $p->id === $planNow->id): echo 'checked'; endif; ?> <?php if($blocked[$p->id]): echo 'disabled'; endif; ?>
                                   data-name="<?php echo e($p->name); ?>" <?php $__currentLoopData = $cycles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?> data-<?php echo e($key); ?>="<?php echo e(money(\App\Support\Marketing::cyclePrice($p, $key), $p->currency)); ?>" <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>>
                            <p class="font-semibold text-slate-900 peer-focus-visible:underline"><?php echo e($p->name); ?> <?php if($p->id === $plan->id): ?><?php if (isset($component)) { $__componentOriginalab7baa01105b3dfe1e0cf1dfc58879b4 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalab7baa01105b3dfe1e0cf1dfc58879b4 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.badge','data' => ['color' => 'brand']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.badge'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['color' => 'brand']); ?><?php echo e(__('Current')); ?> <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalab7baa01105b3dfe1e0cf1dfc58879b4)): ?>
<?php $attributes = $__attributesOriginalab7baa01105b3dfe1e0cf1dfc58879b4; ?>
<?php unset($__attributesOriginalab7baa01105b3dfe1e0cf1dfc58879b4); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalab7baa01105b3dfe1e0cf1dfc58879b4)): ?>
<?php $component = $__componentOriginalab7baa01105b3dfe1e0cf1dfc58879b4; ?>
<?php unset($__componentOriginalab7baa01105b3dfe1e0cf1dfc58879b4); ?>
<?php endif; ?><?php elseif($p->price < $plan->price): ?><?php if (isset($component)) { $__componentOriginalab7baa01105b3dfe1e0cf1dfc58879b4 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalab7baa01105b3dfe1e0cf1dfc58879b4 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.badge','data' => ['color' => 'green']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.badge'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['color' => 'green']); ?><?php echo e(__('Cheaper')); ?> <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalab7baa01105b3dfe1e0cf1dfc58879b4)): ?>
<?php $attributes = $__attributesOriginalab7baa01105b3dfe1e0cf1dfc58879b4; ?>
<?php unset($__attributesOriginalab7baa01105b3dfe1e0cf1dfc58879b4); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalab7baa01105b3dfe1e0cf1dfc58879b4)): ?>
<?php $component = $__componentOriginalab7baa01105b3dfe1e0cf1dfc58879b4; ?>
<?php unset($__componentOriginalab7baa01105b3dfe1e0cf1dfc58879b4); ?>
<?php endif; ?><?php endif; ?></p>
                            <p class="mt-1 text-2xl font-bold text-slate-900"><span data-plan-price><?php echo e(money(\App\Support\Marketing::cyclePrice($p, $cycleNow), $p->currency)); ?></span><span class="text-sm font-normal text-slate-500" data-cycle-label> <?php echo e(\App\Support\Marketing::cycleLabel($cycleNow)); ?></span></p>
                            <ul class="mt-3 space-y-1 text-sm text-slate-600">
                                <?php $__currentLoopData = \App\Models\SubscriptionPlan::LIMITS; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><?php echo e(__($label)); ?>: <?php echo e($p->limit($key) ?? __('Unlimited')); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                <?php if($p->limit('subaccounts')): ?>
                                    <li><?php echo e(__('Sub-accounts included: :count', ['count' => $p->limit('subaccounts')])); ?></li>
                                    <?php if($p->limit('extra_subaccount_price')): ?><li><?php echo e(__('Additional sub-account: :price per month', ['price' => money($p->limit('extra_subaccount_price'), $p->currency)])); ?></li><?php endif; ?>
                                <?php endif; ?>
                                <?php $__currentLoopData = $p->features; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $f): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li>✓ <?php echo e(__(\App\Models\SubscriptionPlan::FEATURES[$f] ?? $f)); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </ul>
                        </label>
                        <?php if($blocked[$p->id]): ?>
                            <p class="mt-4 rounded-lg bg-slate-50 p-2.5 text-xs text-slate-600"><?php echo e($blocked[$p->id]); ?></p>
                        <?php elseif($paypal): ?>
                            
                            <button type="button" data-pay class="btn-primary mt-4 hidden w-full justify-center group-has-[:checked]:inline-flex"><?php echo e($p->id === $plan->id ? __('Pay') : __('Change and pay')); ?> <span data-pay-amount><?php echo e(money(\App\Support\Marketing::cyclePrice($p, $cycleNow), $p->currency)); ?></span></button>
                        <?php endif; ?>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

            <p data-checkout-error role="alert" hidden class="mt-4 rounded-xl bg-red-50 p-3 text-sm text-red-800 ring-1 ring-red-200"></p>

            <ul class="mt-5 list-disc space-y-1 pl-5 text-sm text-slate-600">
                <li><?php echo e(__('Same plan: the new period is added to the one you’ve already paid. If you’re on the free trial, it starts when the trial ends.')); ?></li>
                <li><?php echo e(__('Plan change: the new plan and its period start today (what was left of the previous one isn’t prorated; the summary warns you).')); ?></li>
                <li><?php echo e(__('Cheaper plan: you can switch when your usage fits in it (if it doesn’t, its card tells you why). As with any change, what was left of your current plan isn’t refunded: to make the most of it, switch when your period is about to end.')); ?></li>
                <?php if(tenant()->isAgency()): ?>
                    <li><?php echo e(__('Agency: if you have more sub-accounts than the plan includes, the payment adds each additional sub-account at its monthly price for every month of the cycle.')); ?></li>
                <?php endif; ?>
                <li><?php echo e(__('You pay with your PayPal account or with a debit or credit card without creating an account. PayPal processes the payment: your card details aren’t stored here.')); ?></li>
            </ul>

            
            <?php if($seatPrice !== null): ?>
                <div class="mt-6 rounded-2xl p-5 ring-1 ring-slate-200">
                    <h3 class="font-semibold text-slate-900"><?php echo e(__('Additional sub-accounts')); ?></h3>
                    <p class="mt-1 text-sm text-slate-600">
                        <?php echo e($subscription->extra_seats ? __('Your plan includes :count sub-accounts and you have :extra additional paid ones.', ['count' => (int) $plan->limit('subaccounts'), 'extra' => $subscription->extra_seats]) : __('Your plan includes :count sub-accounts.', ['count' => (int) $plan->limit('subaccounts')])); ?>

                        <?php echo e(__('Each additional sub-account costs :price per month; for the rest of your period (until :date) you pay :amount for each one.', ['price' => money($plan->limit('extra_subaccount_price'), $plan->currency), 'date' => $subscription->current_period_end->timezone($tz)->format('d/m/Y'), 'amount' => money($seatPrice, $plan->currency)])); ?>

                    </p>
                    <?php if($paypal): ?>
                        <div class="mt-4 flex flex-wrap items-end gap-3">
                            <?php if (isset($component)) { $__componentOriginal65bd7e7dbd93cec773ad6501ce127e46 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal65bd7e7dbd93cec773ad6501ce127e46 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.input','data' => ['name' => 'seats','type' => 'number','label' => __('How many sub-accounts'),'value' => '1','min' => '1','max' => \App\Http\Controllers\App\PayPalController::MAX_SEATS_PER_PURCHASE,'class' => 'w-24']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.input'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'seats','type' => 'number','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('How many sub-accounts')),'value' => '1','min' => '1','max' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(\App\Http\Controllers\App\PayPalController::MAX_SEATS_PER_PURCHASE),'class' => 'w-24']); ?>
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
                            <button type="button" data-pay data-pay-seats class="btn-primary"><?php echo e(__('Buy sub-accounts')); ?></button>
                        </div>
                    <?php endif; ?>
                    <p class="mt-3 text-xs text-slate-500"><?php echo e(__('Each plan payment charges for the sub-accounts you use above the included ones; additional ones you don’t use don’t carry over to the next period.')); ?></p>
                </div>
            <?php endif; ?>
            <?php if (! ($paypal)): ?>
                <p class="mt-4 rounded-xl bg-amber-50 p-4 text-sm text-amber-900 ring-1 ring-amber-200">
                    <?php echo e(__('Online payments aren’t active yet. Write to us at :email and we’ll record your payment.', ['email' => platform_setting('support_email', config('mail.from.address'))])); ?>

                </p>
            <?php endif; ?>

            <?php if($paypal): ?>
                
                <dialog data-pay-dialog closedby="none" aria-labelledby="pay-dialog-title"
                        class="m-auto w-[min(32rem,calc(100vw-2rem))] rounded-3xl p-0 shadow-2xl backdrop:bg-slate-900/60">
                    <div class="max-h-[calc(100dvh-2rem)] overflow-y-auto p-6">
                        <h2 id="pay-dialog-title" class="text-xl font-semibold text-slate-900"><?php echo e(__('Payment summary')); ?></h2>
                        <dl class="mt-4 divide-y divide-slate-100 rounded-2xl bg-slate-50 px-4 text-sm">
                            <div class="flex justify-between gap-4 py-2.5"><dt class="text-slate-500"><?php echo e(__('Plan')); ?></dt><dd class="font-medium text-slate-900" data-sum="plan"></dd></div>
                            <div class="flex justify-between gap-4 py-2.5"><dt class="text-slate-500"><?php echo e(__('Cycle')); ?></dt><dd class="font-medium text-slate-900" data-sum="cycle"></dd></div>
                            <div class="flex justify-between gap-4 py-2.5"><dt class="text-slate-500"><?php echo e(__('Period')); ?></dt><dd class="font-medium text-slate-900" data-sum="period"></dd></div>
                            <div class="flex justify-between gap-4 py-3"><dt class="text-slate-900"><?php echo e(__('Total')); ?></dt><dd class="text-lg font-bold text-slate-900"><span data-sum="amount"></span> <span class="text-xs font-medium text-slate-500" data-sum="currency"></span></dd></div>
                        </dl>
                        <div data-change hidden class="mt-4 rounded-xl bg-amber-50 p-3 text-sm text-amber-900 ring-1 ring-amber-200">
                            <p data-sum="change_warning"></p>
                            <label class="mt-2 flex items-start gap-2 font-medium"><input type="checkbox" data-accept-change class="mt-0.5 size-4 rounded border-amber-400 text-brand-600"> <?php echo e(__('I understand and want to change plans')); ?></label>
                        </div>
                        <div data-pay-buttons class="mt-5 min-h-[120px]"></div>
                        <div data-pay-done hidden class="mt-5 rounded-xl bg-emerald-50 p-4 text-sm text-emerald-900 ring-1 ring-emerald-200"></div>
                        <p data-pay-status role="status" aria-live="polite" class="mt-3 text-sm text-slate-600"></p>
                        <p class="mt-3 text-xs text-slate-500"><?php echo e(__('Secure payment processed by PayPal. The server sets the amount and this summary expires in 15 minutes.')); ?></p>
                        <div class="mt-5 flex justify-end"><button type="button" data-pay-close class="btn-secondary"><?php echo e(__('Close')); ?></button></div>
                    </div>
                </dialog>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="card mt-6 overflow-hidden">
        <h2 class="border-b border-slate-100 px-5 py-4 font-semibold text-slate-900"><?php echo e(__('Payment history')); ?></h2>
        <?php if($payments->isEmpty()): ?>
            <p class="px-5 py-6 text-sm text-slate-500"><?php echo e(__('No payments recorded.')); ?></p>
        <?php else: ?>
            <div class="overflow-x-auto"><table class="table-base">
                <thead><tr><th><?php echo e(__('Date')); ?></th><th><?php echo e(__('Period')); ?></th><th class="text-right"><?php echo e(__('Amount')); ?></th><th><?php echo e(__('Method')); ?></th><th><?php echo e(__('Reference')); ?></th><th><?php echo e(__('Status')); ?></th><th><span class="sr-only"><?php echo e(__('Receipt')); ?></span></th></tr></thead>
                <tbody><?php $__currentLoopData = $payments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $pay): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr>
                        <td><?php echo e($pay->paid_at?->timezone($tz)->format('d/m/Y') ?? '—'); ?></td>
                        <td class="text-xs text-slate-500"><?php echo e($pay->period_start?->format('d/m/Y')); ?> — <?php echo e($pay->period_end?->format('d/m/Y')); ?></td>
                        <td class="text-right"><?php echo e(money($pay->amount, $pay->currency)); ?></td>
                        <td><?php echo e($pay->method === 'paypal' ? 'PayPal' : $pay->method); ?><?php if($pay->plan): ?><span class="block text-xs text-slate-500"><?php echo e($pay->concept()); ?></span><?php endif; ?></td>
                        <td class="font-mono text-xs"><?php echo e($pay->reference); ?></td>
                        <td><?php if (isset($component)) { $__componentOriginalab7baa01105b3dfe1e0cf1dfc58879b4 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalab7baa01105b3dfe1e0cf1dfc58879b4 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.badge','data' => ['color' => $pay->status === 'paid' ? 'green' : 'amber']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.badge'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['color' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($pay->status === 'paid' ? 'green' : 'amber')]); ?><?php echo e($pay->status === 'pending' && $pay->provider_capture_id ? __('Awaiting confirmation') : __(\App\Models\SubscriptionPayment::STATUSES[$pay->status] ?? $pay->status)); ?> <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalab7baa01105b3dfe1e0cf1dfc58879b4)): ?>
<?php $attributes = $__attributesOriginalab7baa01105b3dfe1e0cf1dfc58879b4; ?>
<?php unset($__attributesOriginalab7baa01105b3dfe1e0cf1dfc58879b4); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalab7baa01105b3dfe1e0cf1dfc58879b4)): ?>
<?php $component = $__componentOriginalab7baa01105b3dfe1e0cf1dfc58879b4; ?>
<?php unset($__componentOriginalab7baa01105b3dfe1e0cf1dfc58879b4); ?>
<?php endif; ?></td>
                        <td class="text-right"><?php if($pay->status === 'paid'): ?><a href="<?php echo e(route('app.billing.receipt', $pay)); ?>" target="_blank" class="text-sm font-medium text-brand-700 underline underline-offset-2"><?php echo e(__('Receipt')); ?></a><?php endif; ?></td>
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
<?php /**PATH /var/www/fidelia/resources/views/app/billing.blade.php ENDPATH**/ ?>