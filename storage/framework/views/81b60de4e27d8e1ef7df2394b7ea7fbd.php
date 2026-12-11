
<?php
    $marketing = \App\Support\Marketing::class;
    $plans = $marketing::plans()->values();
    $popular = $plans->firstWhere('code', 'pro') ?? ($plans->count() >= 3 ? $plans[1] : null);
    $trial = $marketing::trialDays();
    $currency = $plans->first()?->currency ?? 'USD';
    $notes = ['month' => null, 'quarter' => '−'.round($marketing::QUARTER_DISCOUNT * 100).' %', 'year' => __(':count months free', ['count' => 12 - $marketing::YEAR_PAID_MONTHS])];
    $perMonth = fn ($plan, string $cycle) => match ($cycle) {
        'quarter' => __('Works out to :amount a month', ['amount' => money((int) round($marketing::cyclePrice($plan, 'quarter') / 3), $plan->currency)]),
        'year' => __('Works out to :amount a month', ['amount' => money((int) round($marketing::cyclePrice($plan, 'year') / 12), $plan->currency)]),
        default => '',
    };
    $limitsFaq = [
        __('What is an active card?') => __('It’s a published loyalty program: a card type with its own design and rules, like your coffee stamp card. Paused cards count too; archived ones don’t. Customers who save it to their Wallet don’t count as cards.'),
        __('What counts as a branch?') => __('Each store or service point where your team adds and redeems. Every branch has its own address, which travels inside the pass, and its own reports.'),
        __('Who counts as a team user?') => __('Anyone with active access to the dashboard or the scanner: owner, admins, managers and cashiers. Deactivated users don’t count.'),
    ];
?>

<section id="precios" class="scroll-mt-24 py-20 sm:py-28" aria-labelledby="precios-title" data-pricing>
    <div class="mx-auto max-w-6xl px-4 sm:px-6">
        <h2 id="precios-title" class="text-4xl font-semibold tracking-tight text-slate-900 sm:text-6xl"><?php echo e(__('Simple, transparent pricing.')); ?></h2>
        <a href="#crear" class="mt-6 inline-flex rounded-full bg-[#15803D] px-7 py-3.5 text-lg font-semibold text-white shadow-lg shadow-green-900/20 hover:bg-green-800"><?php echo e(__('Start your :days-day free trial', ['days' => $trial])); ?></a>
        <p class="mt-4 max-w-md text-slate-600"><?php echo e(__('The trial lasts :days days and no credit card is required. Pick your plan once you’ve seen the card working at your register.', ['days' => $trial])); ?></p>

        <?php if($plans->isEmpty()): ?>
            <div class="mt-10 rounded-3xl bg-white p-8 text-center ring-1 ring-slate-200">
                <p class="font-semibold text-slate-900"><?php echo e(__('We’re updating our plans.')); ?></p>
                <p class="mt-1 text-sm text-slate-600"><?php echo e(__('You can create your card and try it for free; we’ll show you the available plans before your trial ends.')); ?></p>
            </div>
        <?php else: ?>
            <div role="group" aria-label="<?php echo e(__('Billing cycle')); ?>" class="mt-10 grid grid-cols-3 gap-1 rounded-2xl bg-slate-200/70 p-1">
                <?php $__currentLoopData = $marketing::CYCLES; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cycle => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <button type="button" data-cycle-option="<?php echo e($cycle); ?>" aria-pressed="<?php echo e($cycle === 'month' ? 'true' : 'false'); ?>"
                            class="rounded-xl px-2 py-2.5 text-sm font-medium text-slate-600 transition hover:text-slate-900 aria-pressed:bg-white aria-pressed:text-slate-900 aria-pressed:shadow-sm motion-reduce:transition-none">
                        <?php echo e(__($label)); ?>

                        <?php if($notes[$cycle]): ?>
                            <span class="block text-[11px] font-semibold text-emerald-700 sm:ml-1 sm:inline"><?php echo e($notes[$cycle]); ?></span>
                        <?php endif; ?>
                    </button>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
            <p class="sr-only" aria-live="polite" data-cycle-status></p>

            <div class="mt-4 grid gap-4 lg:grid-cols-3">
                <?php $__currentLoopData = $plans; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $plan): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php ($isPopular = $popular && $popular->is($plan)); ?>
                    <article class="<?php echo \Illuminate\Support\Arr::toCssClasses([
                        'flex flex-col rounded-3xl bg-white p-6',
                        'ring-2 ring-slate-900 shadow-xl' => $isPopular,
                        'ring-1 ring-slate-200 shadow-sm' => ! $isPopular,
                    ]); ?>">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-xl font-semibold text-slate-900"><?php echo e($plan->name); ?></h3>
                            <?php if($isPopular): ?>
                                <span class="rounded-full bg-slate-900 px-2.5 py-0.5 text-xs font-semibold text-white"><?php echo e(__('Most popular')); ?></span>
                            <?php endif; ?>
                        </div>
                        <p class="mt-3 flex flex-wrap items-baseline gap-x-2">
                            <span class="text-4xl font-semibold tracking-tight text-slate-900" data-by-cycle
                                  <?php $__currentLoopData = $marketing::CYCLES; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cycle => $_): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?> data-<?php echo e($cycle); ?>="<?php echo e(money($marketing::cyclePrice($plan, $cycle), $plan->currency)); ?>" <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            ><?php echo e(money($marketing::cyclePrice($plan, 'month'), $plan->currency)); ?></span>
                            <span class="text-sm text-slate-500" data-by-cycle
                                  <?php $__currentLoopData = $marketing::CYCLES; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cycle => $_): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?> data-<?php echo e($cycle); ?>="<?php echo e($marketing::cycleLabel($cycle)); ?>" <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            ><?php echo e($marketing::cycleLabel('month')); ?></span>
                        </p>
                        <p class="min-h-5 text-xs text-emerald-700" data-by-cycle
                           <?php $__currentLoopData = $marketing::CYCLES; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cycle => $_): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?> data-<?php echo e($cycle); ?>="<?php echo e($perMonth($plan, $cycle)); ?>" <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        ></p>
                        <p class="mt-2 text-sm text-slate-600"><?php echo e($marketing::planTagline($plan)); ?></p>

                        <?php ($previous = $i > 0 ? $plans[$i - 1] : null); ?>
                        <p class="mt-6 text-sm font-semibold text-slate-900"><?php echo e($previous ? __('Everything in :plan, plus:', ['plan' => $previous->name]) : __('Includes:')); ?></p>
                        <ul class="mt-3 space-y-2 text-sm text-slate-700">
                            <?php $__currentLoopData = $marketing::planHighlights($plan, $previous); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <li class="flex gap-2"><?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => 'check','class' => 'mt-0.5 size-4 shrink-0 text-emerald-600']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'check','class' => 'mt-0.5 size-4 shrink-0 text-emerald-600']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $attributes = $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $component = $__componentOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?><?php echo e($item); ?></li>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            <?php if(! $previous): ?>
                                <li class="flex gap-2"><?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => 'check','class' => 'mt-0.5 size-4 shrink-0 text-emerald-600']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'check','class' => 'mt-0.5 size-4 shrink-0 text-emerald-600']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $attributes = $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $component = $__componentOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?><?php echo e(__('Apple Wallet and Google Wallet')); ?></li>
                                <li class="flex gap-2"><?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => 'check','class' => 'mt-0.5 size-4 shrink-0 text-emerald-600']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'check','class' => 'mt-0.5 size-4 shrink-0 text-emerald-600']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $attributes = $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $component = $__componentOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?><?php echo e(__('Web scanner for your team')); ?></li>
                                <li class="flex gap-2"><?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => 'check','class' => 'mt-0.5 size-4 shrink-0 text-emerald-600']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'check','class' => 'mt-0.5 size-4 shrink-0 text-emerald-600']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $attributes = $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $component = $__componentOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?><?php echo e(__('Welcome and birthday gifts')); ?></li>
                            <?php endif; ?>
                        </ul>
                    </article>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        <?php endif; ?>

        <div class="mt-10 divide-y divide-slate-200 border-y border-slate-200">
            <?php $__currentLoopData = $limitsFaq; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $question => $answer): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <details class="group">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 py-4 font-medium text-slate-900 [&::-webkit-details-marker]:hidden">
                        <?php echo e($question); ?>

                        <span aria-hidden="true" class="text-xl leading-none text-slate-500 transition-transform group-open:rotate-45 motion-reduce:transition-none">+</span>
                    </summary>
                    <p class="pb-4 text-sm text-slate-600"><?php echo e($answer); ?></p>
                </details>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>

        <p class="mt-4 text-xs text-slate-500">
            <?php echo e(__('Prices in :currency. Quarterly comes with :percent % off; yearly, you pay for :months months.', ['currency' => $currency, 'percent' => round($marketing::QUARTER_DISCOUNT * 100), 'months' => $marketing::YEAR_PAID_MONTHS])); ?>

            <?php echo e(__('Payment is arranged with our team: we don’t store card details.')); ?>

            <a href="<?php echo e(route('agency')); ?>" class="font-medium text-slate-700 underline underline-offset-2 hover:text-slate-900"><?php echo e(__('Agency or chain? See agency plans')); ?></a>
        </p>

        <a href="#crear" class="mt-8 block rounded-2xl bg-slate-900 px-6 py-4 text-center text-lg font-semibold text-white shadow-lg hover:bg-slate-800"><?php echo e(__('Create my card')); ?></a>
    </div>
</section>
<?php /**PATH /var/www/fidelia/resources/views/landing/sections/pricing.blade.php ENDPATH**/ ?>