
<fieldset data-step="plan" hidden class="cr-step">
    <legend class="cr-legend" tabindex="-1"><?php echo e(__('Your card is ready.')); ?></legend>
    <p class="cr-sub"><?php echo e(__('All that’s left is to pick the plan for your trial and how often you’d pay afterward.')); ?></p>
    <div class="grid grid-cols-3 gap-1 rounded-xl bg-slate-100 p-1" role="radiogroup" aria-label="<?php echo e(__('Payment cycle')); ?>" data-error-for="cycle">
        <?php $__currentLoopData = $cr['cycles']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cycle => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <label class="cr-seg">
                <input type="radio" name="cr_cycle" value="<?php echo e($cycle); ?>" data-k="cycle" class="sr-only">
                <span><?php echo e(__($label)); ?></span>
            </label>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
    <p class="text-xs text-slate-500"><?php echo e(__('Quarterly: :percent % off. Yearly: pay for :months months, use 12.', ['percent' => round(\App\Support\Marketing::QUARTER_DISCOUNT * 100), 'months' => \App\Support\Marketing::YEAR_PAID_MONTHS])); ?></p>
    <div class="grid gap-3" data-error-for="plan_id">
        <?php $__empty_1 = true; $__currentLoopData = $cr['plans']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $plan): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <label class="cr-choice cr-choice--outline">
                <input type="radio" name="cr_plan" value="<?php echo e($plan['id']); ?>" data-k="plan_id" data-num class="sr-only">
                <span class="flex flex-wrap items-baseline justify-between gap-x-3">
                    <span class="flex flex-wrap items-center gap-2">
                        <span class="font-semibold"><?php echo e($plan['name']); ?></span>
                        <?php if($plan['trial_days'] > 0): ?>
                            <span class="rounded-full bg-[#15803D] px-2.5 py-0.5 text-xs font-semibold text-white"><?php echo e(__(':days days free', ['days' => $plan['trial_days']])); ?></span>
                        <?php endif; ?>
                    </span>
                    <span>
                        <?php $__currentLoopData = $plan['prices']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cycle => $price): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <span data-cycle-price="<?php echo e($cycle); ?>" <?php if (! ($loop->first)): ?> hidden <?php endif; ?>>
                                <span class="text-xl font-semibold"><?php echo e($price['amount']); ?></span>
                                <span class="cr-muted text-xs"><?php echo e(__($price['period'])); ?></span>
                            </span>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </span>
                </span>
                <span class="cr-muted mt-2 block text-xs"><?php echo e(implode(' · ', array_map('__', $plan['highlights']))); ?></span>
            </label>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <p class="rounded-xl bg-amber-50 p-3 text-sm text-amber-900"><?php echo e(__('There are no plans for sale yet. Write to us to activate your account.')); ?></p>
        <?php endif; ?>
    </div>
    <p class="rounded-xl bg-emerald-50 p-3 text-sm text-emerald-900"><?php echo e(__('No credit card required. You pay nothing during the trial; if you decide to stay, you arrange payment with our team from “Billing” in your dashboard.')); ?></p>
</fieldset>

<fieldset data-step="datos" hidden class="cr-step">
    <legend class="cr-legend" tabindex="-1"><?php echo e(__('Create your account')); ?></legend>
    <p class="cr-sub"><?php echo e(__('You’ll use these details to log in to your dashboard.')); ?></p>
    <div class="grid gap-4 sm:grid-cols-2">
        <div class="cr-field">
            <label for="cr-owner" class="field-label"><?php echo e(__('Your name')); ?></label>
            <input id="cr-owner" type="text" class="field-input" data-k="account.name" maxlength="120" autocomplete="name">
        </div>
        <div class="cr-field">
            <label for="cr-business-2" class="field-label"><?php echo e(__('Business name')); ?></label>
            <input id="cr-business-2" type="text" class="field-input" data-k="business_name" maxlength="80" autocomplete="organization">
        </div>
        <div class="cr-field sm:col-span-2">
            <label for="cr-email" class="field-label"><?php echo e(__('Your email')); ?></label>
            <input id="cr-email" type="email" class="field-input" data-k="account.email" maxlength="255" autocomplete="email" inputmode="email">
        </div>
        <div class="cr-field sm:col-span-2" data-error-for="account.phone">
            <label for="cr-phone" class="field-label"><?php echo e(__('Phone (WhatsApp)')); ?></label>
            <div class="flex gap-2">
                <select class="field-input w-28 shrink-0" data-k="account.phone_country" aria-label="<?php echo e(__('Country code')); ?>">
                    <?php $__currentLoopData = $cr['countries']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $code => $country): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($code); ?>"><?php echo e($code); ?> +<?php echo e($country['dial']); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
                <input id="cr-phone" type="tel" class="field-input min-w-0 flex-1" data-k="account.phone" maxlength="20" autocomplete="tel-national" inputmode="tel">
            </div>
        </div>
        <div class="cr-field" data-error-for="password">
            <label for="cr-password" class="field-label"><?php echo e(__('Password')); ?></label>
            <div class="relative">
                <input id="cr-password" type="password" class="field-input" data-password data-reveal-input style="padding-right: 2.75rem" autocomplete="new-password" minlength="10" maxlength="255">
                <?php if (isset($component)) { $__componentOriginaled3e1dc153aa2d9a0f1f37ff089920fc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginaled3e1dc153aa2d9a0f1f37ff089920fc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.password-toggle','data' => ['for' => 'cr-password']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.password-toggle'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['for' => 'cr-password']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginaled3e1dc153aa2d9a0f1f37ff089920fc)): ?>
<?php $attributes = $__attributesOriginaled3e1dc153aa2d9a0f1f37ff089920fc; ?>
<?php unset($__attributesOriginaled3e1dc153aa2d9a0f1f37ff089920fc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginaled3e1dc153aa2d9a0f1f37ff089920fc)): ?>
<?php $component = $__componentOriginaled3e1dc153aa2d9a0f1f37ff089920fc; ?>
<?php unset($__componentOriginaled3e1dc153aa2d9a0f1f37ff089920fc); ?>
<?php endif; ?>
            </div>
            <p class="field-help"><?php echo e(__('At least 10 characters, with letters and numbers.')); ?></p>
        </div>
        <div class="cr-field" data-error-for="password_confirmation">
            <label for="cr-password-2" class="field-label"><?php echo e(__('Repeat the password')); ?></label>
            <div class="relative">
                <input id="cr-password-2" type="password" class="field-input" data-password-confirm data-reveal-input style="padding-right: 2.75rem" autocomplete="new-password" maxlength="255">
                <?php if (isset($component)) { $__componentOriginaled3e1dc153aa2d9a0f1f37ff089920fc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginaled3e1dc153aa2d9a0f1f37ff089920fc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.password-toggle','data' => ['for' => 'cr-password-2']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.password-toggle'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['for' => 'cr-password-2']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginaled3e1dc153aa2d9a0f1f37ff089920fc)): ?>
<?php $attributes = $__attributesOriginaled3e1dc153aa2d9a0f1f37ff089920fc; ?>
<?php unset($__attributesOriginaled3e1dc153aa2d9a0f1f37ff089920fc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginaled3e1dc153aa2d9a0f1f37ff089920fc)): ?>
<?php $component = $__componentOriginaled3e1dc153aa2d9a0f1f37ff089920fc; ?>
<?php unset($__componentOriginaled3e1dc153aa2d9a0f1f37ff089920fc); ?>
<?php endif; ?>
            </div>
        </div>
    </div>
    <div class="cr-field" data-error-for="account.accept_terms">
        <label class="flex items-start gap-3 text-sm text-slate-700">
            <input type="checkbox" class="mt-0.5 size-4 shrink-0 rounded border-slate-300" data-k="account.accept_terms">
            <span><?php echo __('I accept the <a href=":terms" target="_blank" rel="noopener" class="font-medium underline underline-offset-2">terms of service</a> and the <a href=":privacy" target="_blank" rel="noopener" class="font-medium underline underline-offset-2">privacy policy</a>.', ['terms' => e(route('legal', 'terminos')), 'privacy' => e(route('legal', 'privacidad'))]); ?></span>
        </label>
    </div>
    <p class="text-xs text-slate-500"><?php echo __('Already have an account? <a href=":url" class="font-medium underline underline-offset-2">Log in</a>.', ['url' => e(route('login'))]); ?></p>
</fieldset>

<fieldset data-step="listo" hidden class="cr-step">
    <legend class="cr-legend" tabindex="-1"><?php echo e(__('All set! Your account and your card are ready.')); ?></legend>
    <p class="text-slate-600"><?php echo e(__('You’re already logged in. From your dashboard you can fine-tune the design, share your sign-up link and start recording purchases.')); ?></p>
    <div class="flex flex-col gap-3 sm:flex-row">
        <a href="<?php echo e(route('home')); ?>" data-done="redirect" class="flex-1 rounded-xl bg-[#0F172A] px-5 py-3 text-center text-sm font-semibold text-white hover:bg-slate-800"><?php echo e(__('Go to my dashboard')); ?></a>
        <a href="<?php echo e(route('home')); ?>" data-done="card_url" class="flex-1 rounded-xl bg-white px-5 py-3 text-center text-sm font-semibold text-slate-800 ring-1 ring-slate-300 hover:bg-slate-50"><?php echo e(__('Share my card')); ?></a>
    </div>
</fieldset>
<?php /**PATH /var/www/fidelia/resources/views/landing/partials/creator-steps-account.blade.php ENDPATH**/ ?>