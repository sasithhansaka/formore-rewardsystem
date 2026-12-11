
<?php
    $brandName = platform_name();
    $planLabel = $merchantPlanName ?? __('Merchant'); // El plan real de las subcuentas lo calcula agency/index.
    $scenes = [
        ['dash', __('Franchise dashboard'), __('On the franchise dashboard you see the numbers of all your sub-accounts together: purchases, sales amount and customers.'), 'hover:kpis click:go-subs', '', ''],
        ['subs', __('Sub-accounts'), __('Each business is a sub-account with its own plan. At the top you see how many seats your plan includes and how many you use.'), 'hover:seats click:row-cb', '', ''],
        ['subs', __('Enter a business'), __('You open a business and manage it without asking for its password. Every entry is recorded in the audit log.'), 'hover:enter click:enter', 'open:merchant', 'open:merchant'],
        ['cards', __('Assign a card'), __('You design the card once, check the sub-accounts that will use it and each one gets it in its dashboard.'), 'click:assign click:b1 click:b2 click:assign-go', '', 'open:assign check:b1 check:b2'],
    ];
    $merchants = [
        ['b0', 'CB', 'Café Brisa', '02/09/2026', 'Active', 'bg-amber-600'],
        ['b1', 'B1', 'Barbería Centro 1', '05/09/2026', 'Active', 'bg-slate-800'],
        ['b2', 'B2', 'Barbería Centro 2', '05/09/2026', 'Active', 'bg-slate-800'],
        ['b3', 'PL', 'Panadería Luna', '18/09/2026', 'Trial', 'bg-rose-600'],
        ['b4', 'AR', 'Autolavado Río', '01/10/2026', 'Active', 'bg-sky-700'],
    ];
    $nav = [
        __('Franchise') => [['dash', 'chart', __('Board')], ['subs', 'building', __('Sub-accounts')], ['', 'ledger', __('Leaderboard')], ['cards', 'card', __('Cards')]],
        'General' => [['', 'users', __('Customers (CRM)')], ['', 'cog', __('Settings')]],
    ];
    $purchases = collect(range(0, 29))->map(fn ($i) => 22 + ($i * 37) % 23 + $i); // Compras por día (ejemplo).
?>
<figure class="agency-demo" data-agency-demo aria-label="<?php echo e(__('Agency dashboard demo')); ?>">
    <div class="rounded-[1.75rem] bg-white p-2 shadow-[0_30px_80px_-30px_rgba(15,23,42,0.35)] ring-1 ring-slate-200 sm:p-3">
        <div class="agency-demo__viewport rounded-2xl" data-demo-viewport>
            <div class="agency-demo__stage flex flex-col overflow-hidden rounded-2xl bg-slate-50 text-left text-slate-800" data-demo-stage aria-hidden="true">
                
                <div class="flex h-9 shrink-0 items-center gap-2 border-b border-slate-200 bg-white px-4">
                    <span class="size-3 rounded-full bg-red-400"></span><span class="size-3 rounded-full bg-amber-400"></span><span class="size-3 rounded-full bg-emerald-400"></span>
                    <span class="mx-auto rounded-md bg-slate-100 px-24 py-1 text-[11px] text-slate-500"><?php echo e(__('Agency dashboard · :brand', ['brand' => $brandName])); ?></span>
                </div>

                <div class="flex min-h-0 flex-1">
                    
                    <div class="flex w-[188px] shrink-0 flex-col bg-slate-950 px-3 py-4">
                        <div class="flex items-center gap-2.5 px-1">
                            <?php if (isset($component)) { $__componentOriginal282477a66be4db050d8fe3eab27ef4c6 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal282477a66be4db050d8fe3eab27ef4c6 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.brand-mark','data' => ['name' => false,'size' => 'size-8','dark' => true,'class' => 'shrink-0 text-sm','ariaHidden' => 'true']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('brand-mark'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(false),'size' => 'size-8','dark' => true,'class' => 'shrink-0 text-sm','aria-hidden' => 'true']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal282477a66be4db050d8fe3eab27ef4c6)): ?>
<?php $attributes = $__attributesOriginal282477a66be4db050d8fe3eab27ef4c6; ?>
<?php unset($__attributesOriginal282477a66be4db050d8fe3eab27ef4c6); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal282477a66be4db050d8fe3eab27ef4c6)): ?>
<?php $component = $__componentOriginal282477a66be4db050d8fe3eab27ef4c6; ?>
<?php unset($__componentOriginal282477a66be4db050d8fe3eab27ef4c6); ?>
<?php endif; ?>
                            <span class="min-w-0"><span class="block truncate text-[13px] font-semibold text-white"><?php echo e($brandName); ?></span><span class="block text-[11px] text-slate-400">Agencia Faro</span></span>
                        </div>
                        <?php $__currentLoopData = $nav; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $section => $items): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <p class="mt-5 px-2 text-[10px] font-semibold uppercase tracking-wider text-slate-500"><?php echo e($section); ?></p>
                            <ul class="mt-1.5 space-y-0.5">
                                <?php $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$screen, $icon, $label]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <li class="agency-demo__nav <?php if($screen === 'dash'): ?> is-active <?php endif; ?> flex items-center gap-2.5 rounded-lg px-2.5 py-2 text-[13px] font-medium text-slate-400" <?php if($screen): ?> data-demo-nav="<?php echo e($screen); ?>" <?php endif; ?>>
                                        <?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => $icon,'class' => 'size-4 shrink-0']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($icon),'class' => 'size-4 shrink-0']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $attributes = $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $component = $__componentOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?> <?php echo e($label); ?>

                                    </li>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </ul>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        <div class="mt-auto flex items-center gap-2.5 border-t border-white/10 px-1 pt-3">
                            <span class="grid size-8 place-items-center rounded-full bg-white/10 text-[11px] font-semibold text-white">LM</span>
                            <span><span class="block text-[12px] font-medium text-white">Lucía Méndez</span><span class="block text-[11px] text-slate-400"><?php echo e(__('Account owner')); ?></span></span>
                        </div>
                    </div>

                    <div class="flex min-w-0 flex-1 flex-col">
                        <div class="flex h-12 shrink-0 items-center justify-between border-b border-slate-200 bg-white px-5">
                            <span class="text-[12px] text-slate-500"><?php echo __('Current account: :name', ['name' => '<span class="font-semibold text-slate-900">Agencia Faro</span>']); ?> ▾</span>
                            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-medium text-slate-700"><?php echo e(__('Agency plan')); ?></span>
                        </div>

                        <div class="relative min-h-0 flex-1">
                            
                            <div class="agency-demo__screen is-active" data-demo-screen="dash">
                                <div class="flex items-center justify-between">
                                    <p class="text-[18px] font-semibold text-slate-900"><?php echo e(__('Franchise dashboard')); ?></p>
                                    <span class="flex rounded-lg bg-white p-0.5 text-[11px] ring-1 ring-slate-200">
                                        <span class="px-2.5 py-1 text-slate-500"><?php echo e(__(':days days', ['days' => 7])); ?></span><span class="rounded-md bg-slate-900 px-2.5 py-1 font-medium text-white"><?php echo e(__(':days days', ['days' => 30])); ?></span><span class="px-2.5 py-1 text-slate-500"><?php echo e(__(':count months', ['count' => 12])); ?></span>
                                    </span>
                                </div>
                                <div class="mt-3 rounded-xl bg-white p-4 ring-1 ring-slate-200" data-demo="kpis">
                                    <p class="text-[11px] font-medium text-slate-500"><?php echo e(__('Last 30 days · all your sub-accounts')); ?></p>
                                    <div class="mt-2 grid grid-cols-4 gap-4">
                                        <?php $__currentLoopData = [[__('Purchases'), '1,284'], [__('Sales amount'), 'L 186,450.00'], [__('Registered customers'), '538'], [__('Returning customers'), '212']]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$label, $value]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <div><p class="text-[11px] text-slate-500"><?php echo e($label); ?></p><p class="text-[22px] font-semibold tracking-tight text-slate-900"><?php echo e($value); ?></p></div>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </div>
                                    <svg viewBox="0 0 720 132" class="mt-2 h-[132px] w-full">
                                        <?php $__currentLoopData = [32, 64, 96, 128]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $y): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><line x1="0" x2="720" y1="<?php echo e($y); ?>" y2="<?php echo e($y); ?>" stroke="#f1f5f9" /><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                        <?php $__currentLoopData = $purchases; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $n): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <rect class="agency-demo__bar" style="--i: <?php echo e($i); ?>" x="<?php echo e(4 + $i * 24); ?>" y="<?php echo e(128 - $n * 1.6); ?>" width="16" height="<?php echo e($n * 1.6); ?>" rx="3" fill="#6366f1" />
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </svg>
                                    <p class="mt-1 flex items-center gap-1.5 text-[11px] text-slate-500"><span class="size-2 rounded-full bg-brand-500"></span><?php echo e(__('Purchases per day across all your sub-accounts')); ?></p>
                                </div>
                                <div class="mt-3 grid grid-cols-3 gap-3">
                                    <?php $__currentLoopData = [['building', __('Sub-accounts'), __('Create businesses and manage them.'), 'go-subs'], ['card', __('Cards'), __('Assign your templates to several businesses.'), ''], ['ledger', __('Leaderboard'), __('Compare which business sells the most.'), '']]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$icon, $title, $text, $target]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <div class="agency-demo__target rounded-xl bg-white p-3.5 ring-1 ring-slate-200" <?php if($target): ?> data-demo="<?php echo e($target); ?>" <?php endif; ?>>
                                            <span class="grid size-7 place-items-center rounded-lg bg-slate-100 text-slate-600"><?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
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
<?php endif; ?></span>
                                            <p class="mt-2 text-[13px] font-semibold text-slate-900"><?php echo e($title); ?></p>
                                            <p class="text-[11px] leading-snug text-slate-500"><?php echo e($text); ?></p>
                                        </div>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </div>
                            </div>

                            
                            <div class="agency-demo__screen" data-demo-screen="subs">
                                <div class="flex items-center justify-between">
                                    <p class="text-[18px] font-semibold text-slate-900"><?php echo e(__('Sub-accounts')); ?></p>
                                    <span class="rounded-lg bg-slate-900 px-3 py-1.5 text-[12px] font-semibold text-white">+ <?php echo e(__('Create sub-account')); ?></span>
                                </div>
                                <div class="mt-3 flex items-center gap-6 rounded-xl bg-white px-4 py-3.5 text-[13px] ring-1 ring-slate-200">
                                    <span class="font-semibold text-slate-900"><?php echo e(__('Your plan usage')); ?></span>
                                    <span class="text-slate-500" data-demo="seats"><?php echo e(__('Included seats')); ?> <strong class="ml-1 text-slate-900">10</strong></span>
                                    <span class="text-slate-500"><?php echo e(__('In use')); ?> <strong class="ml-1 text-slate-900">5</strong></span>
                                    <span class="h-2 flex-1 overflow-hidden rounded-full bg-slate-100"><span class="agency-demo__fill block h-full rounded-full bg-emerald-500" style="--w: 50%"></span></span>
                                </div>
                                <div class="mt-3 overflow-hidden rounded-xl bg-white ring-1 ring-slate-200">
                                    <div class="grid grid-cols-[1.6fr_1fr_1fr_0.8fr] border-b border-slate-200 px-4 py-2.5 text-[10px] font-semibold uppercase tracking-wide text-slate-500">
                                        <span><?php echo e(__('Merchant')); ?></span><span><?php echo e(__('Signed up')); ?></span><span>Plan</span><span><?php echo e(__('Status')); ?></span>
                                    </div>
                                    <?php $__currentLoopData = $merchants; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$key, $initials, $name, $date, $status, $color]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <div class="agency-demo__target grid grid-cols-[1.6fr_1fr_1fr_0.8fr] items-center border-b border-slate-100 px-4 py-2.5 text-[13px] last:border-0" <?php if($loop->first): ?> data-demo="row-cb" data-demo-effect="open:merchant" <?php endif; ?>>
                                            <span class="flex items-center gap-2.5 font-medium text-slate-900"><span class="grid size-7 place-items-center rounded-full <?php echo e($color); ?> text-[10px] font-semibold text-white"><?php echo e($initials); ?></span><?php echo e($name); ?></span>
                                            <span class="text-slate-500"><?php echo e($date); ?></span>
                                            <span class="text-slate-700"><?php echo e($planLabel); ?></span>
                                            <span><span class="<?php echo \Illuminate\Support\Arr::toCssClasses(['rounded-md px-2 py-0.5 text-[11px] font-medium', 'bg-emerald-50 text-emerald-700' => $status === 'Active', 'bg-brand-50 text-brand-700' => $status !== 'Active']); ?>"><?php echo e(__($status)); ?></span></span>
                                        </div>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </div>

                                <div class="agency-demo__panel absolute inset-0 grid place-items-center bg-slate-900/40" data-demo-panel="merchant">
                                    <div class="agency-demo__modal w-[400px] rounded-2xl bg-white p-5 shadow-2xl">
                                        <div class="flex items-center gap-3">
                                            <span class="grid size-11 place-items-center rounded-full bg-amber-600 text-[13px] font-semibold text-white">CB</span>
                                            <span><span class="block text-[17px] font-semibold text-slate-900">Café Brisa</span><span class="block text-[12px] text-slate-500"><?php echo e(__(':plan plan · Active', ['plan' => $planLabel])); ?></span></span>
                                        </div>
                                        <div class="mt-4 grid grid-cols-2 gap-3 rounded-xl bg-slate-50 p-3 text-[12px]">
                                            <span><span class="block text-slate-500"><?php echo e(__('Sign-up date')); ?></span><span class="font-medium text-slate-900">02/09/2026</span></span>
                                            <span><span class="block text-slate-500"><?php echo e(__('Next renewal')); ?></span><span class="font-medium text-slate-900">02/11/2026</span></span>
                                        </div>
                                        <span class="agency-demo__target mt-4 block rounded-xl bg-brand-600 py-2.5 text-center text-[13px] font-semibold text-white" data-demo="enter"><?php echo e(__('Enter as sub-account')); ?></span>
                                        <span class="mt-2 block rounded-xl bg-slate-100 py-2.5 text-center text-[13px] font-semibold text-slate-700"><?php echo e(__('Cancel')); ?></span>
                                    </div>
                                </div>
                            </div>

                            
                            <div class="agency-demo__screen" data-demo-screen="cards">
                                <div class="flex items-center justify-between">
                                    <p class="text-[18px] font-semibold text-slate-900"><?php echo e(__('Cards')); ?></p>
                                    <span class="rounded-lg bg-slate-900 px-3 py-1.5 text-[12px] font-semibold text-white">+ <?php echo e(__('New template')); ?></span>
                                </div>
                                <div class="mt-4 grid grid-cols-3 gap-4">
                                    <?php $__currentLoopData = [[__('Free haircut'), __('Stamps · Barbershop'), 'bg-slate-900', 8, 'assign'], [__('House coffee'), __('Stamps · Coffee shop'), 'bg-amber-700', 10, ''], [__('10% off'), __('Discount · Store'), 'bg-emerald-700', 0, '']]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$title, $type, $bg, $stamps, $target]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <div class="rounded-xl bg-white p-3 ring-1 ring-slate-200">
                                            <div class="rounded-lg <?php echo e($bg); ?> p-3 text-white">
                                                <p class="text-[11px] opacity-80"><?php echo e(__('Template')); ?></p>
                                                <p class="text-[15px] font-semibold"><?php echo e($title); ?></p>
                                                <div class="mt-3 flex min-h-5 flex-wrap gap-1.5">
                                                    <?php for($s = 0; $s < $stamps; $s++): ?><span class="<?php echo \Illuminate\Support\Arr::toCssClasses(['size-4 rounded-full', 'bg-white' => $s < 3, 'bg-white/25' => $s >= 3]); ?>"></span><?php endfor; ?>
                                                    <?php if(! $stamps): ?><span class="text-[22px] font-semibold leading-none">−10 %</span><?php endif; ?>
                                                </div>
                                            </div>
                                            <p class="mt-2.5 text-[12px] text-slate-500"><?php echo e($type); ?></p>
                                            <span class="agency-demo__target mt-2 block rounded-lg bg-slate-100 py-2 text-center text-[12px] font-semibold text-slate-800" <?php if($target): ?> data-demo="<?php echo e($target); ?>" data-demo-effect="open:<?php echo e($target); ?>" <?php endif; ?>><?php echo e(__('Assign to sub-accounts')); ?></span>
                                        </div>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </div>

                                <div class="agency-demo__panel absolute inset-0 grid place-items-center bg-slate-900/40" data-demo-panel="assign">
                                    <div class="agency-demo__modal w-[440px] rounded-2xl bg-white p-5 shadow-2xl">
                                        <p class="text-[16px] font-semibold text-slate-900"><?php echo e(__('Assign “:card” to your sub-accounts', ['card' => __('Free haircut')])); ?></p>
                                        <p class="mt-1 text-[12px] text-slate-500"><?php echo e(__('Each business you check gets the card in its own dashboard.')); ?></p>
                                        <div class="mt-3 space-y-2">
                                            <?php $__currentLoopData = $merchants; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$key, $initials, $name, , , $color]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                <div class="agency-demo__check agency-demo__target flex items-center gap-3 rounded-xl px-3 py-2 text-[13px] font-medium text-slate-900 ring-1 ring-slate-200" data-demo="<?php echo e($key); ?>" data-demo-effect="check:<?php echo e($key); ?>">
                                                    <span class="agency-demo__box grid size-5 place-items-center rounded-md ring-1 ring-slate-300"><?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => 'check','class' => 'size-3.5']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'check','class' => 'size-3.5']); ?>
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
                                                    <span class="grid size-6 place-items-center rounded-full <?php echo e($color); ?> text-[9px] font-semibold text-white"><?php echo e($initials); ?></span><?php echo e($name); ?>

                                                </div>
                                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                        </div>
                                        <span class="agency-demo__target mt-4 block rounded-xl bg-brand-600 py-2.5 text-center text-[13px] font-semibold text-white" data-demo="assign-go" data-demo-effect="open:toast" data-demo-count><?php echo e(__('Assign to :count sub-accounts', ['count' => 2])); ?></span>
                                    </div>
                                    <div class="agency-demo__panel absolute bottom-4 right-4 flex items-center gap-2 rounded-xl bg-slate-900 px-4 py-3 text-[13px] font-medium text-white shadow-xl" data-demo-panel="toast">
                                        <?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => 'check','class' => 'size-4 text-emerald-400']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'check','class' => 'size-4 text-emerald-400']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $attributes = $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $component = $__componentOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?> <?php echo e(__('Done: the card is now in the selected sub-accounts')); ?>

                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                
                <div class="agency-demo__cursor" data-demo-cursor hidden>
                    <svg width="26" height="26" viewBox="0 0 24 24"><path d="M4 2.5 19 13.2l-6.4 1.1 3.7 6.7-2.9 1.5-3.6-6.8L4 20Z" fill="#0f172a" stroke="#fff" stroke-width="1.4" stroke-linejoin="round" /></svg>
                </div>
            </div>
        </div>
    </div>

    <figcaption class="mt-5 flex flex-col items-center gap-4">
        <p class="min-h-12 max-w-2xl text-center text-base text-slate-600" data-demo-caption aria-live="off"><?php echo e($scenes[0][2]); ?></p>
        <div class="flex items-center gap-1" role="group" aria-label="<?php echo e(__('Demo controls')); ?>">
            <button type="button" class="grid size-10 place-items-center rounded-full text-slate-600 hover:bg-white hover:text-ink" data-demo-prev aria-label="<?php echo e(__('Previous scene')); ?>"><?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => 'arrow-left','class' => 'size-5']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'arrow-left','class' => 'size-5']); ?>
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
            <?php $__currentLoopData = $scenes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => [$screen, $title, $caption, $steps, $start, $final]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <button type="button" class="group grid h-10 min-w-6 place-items-center px-1" data-demo-dot data-screen="<?php echo e($screen); ?>" data-caption="<?php echo e($caption); ?>" data-steps="<?php echo e($steps); ?>" data-start="<?php echo e($start); ?>" data-final="<?php echo e($final); ?>"
                        aria-label="<?php echo e(__('Scene :number of :total: :title', ['number' => $i + 1, 'total' => count($scenes), 'title' => $title])); ?>" aria-current="<?php echo e($i === 0 ? 'step' : 'false'); ?>">
                    <span class="block h-2 w-2 rounded-full bg-slate-300 transition-all group-hover:bg-slate-400 group-aria-[current=step]:w-6 group-aria-[current=step]:bg-ink motion-reduce:transition-none"></span>
                </button>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            <button type="button" class="grid size-10 rotate-180 place-items-center rounded-full text-slate-600 hover:bg-white hover:text-ink" data-demo-next aria-label="<?php echo e(__('Next scene')); ?>"><?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => 'arrow-left','class' => 'size-5']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'arrow-left','class' => 'size-5']); ?>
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
            <button type="button" class="ml-2 grid size-10 place-items-center rounded-full bg-white text-ink shadow-sm ring-1 ring-slate-200 hover:bg-slate-50" data-demo-toggle aria-label="<?php echo e(__('Pause the demo')); ?>">
                <svg class="size-4" data-icon="pause" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><rect x="3" y="2" width="3.5" height="12" rx="1" /><rect x="9.5" y="2" width="3.5" height="12" rx="1" /></svg>
                <svg class="hidden size-4" data-icon="play" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M4 2.5v11a.5.5 0 0 0 .76.43l9-5.5a.5.5 0 0 0 0-.86l-9-5.5A.5.5 0 0 0 4 2.5Z" /></svg>
            </button>
        </div>
    </figcaption>
</figure>
<?php /**PATH /var/www/fidelia/resources/views/agency/partials/demo.blade.php ENDPATH**/ ?>