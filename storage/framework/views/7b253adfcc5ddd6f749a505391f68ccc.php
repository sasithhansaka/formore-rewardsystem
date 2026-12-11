<?php if (isset($component)) { $__componentOriginal8c0e86a062c1c5bb6d0e151b7076f3fd = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal8c0e86a062c1c5bb6d0e151b7076f3fd = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.layouts.public','data' => ['tenant' => $tenant,'title' => $program->name,'color' => $program->designValue('background_color')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('layouts.public'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['tenant' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($tenant),'title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($program->name),'color' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($program->designValue('background_color'))]); ?>
    <?php if (! ($card->isUsable())): ?>
        <div class="mb-4 rounded-2xl bg-amber-50 px-4 py-3 text-sm text-amber-900 ring-1 ring-amber-200"><?php echo e(__('This card is :status.', ['status' => mb_strtolower(__($card->expires_at?->isPast() ? \App\Models\LoyaltyCard::STATUSES['expired'] : $card->statusLabel()))])); ?></div>
    <?php endif; ?>

    <?php if (isset($component)) { $__componentOriginal8c16a6ad368df7f574e20d1ac0ffd892 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal8c16a6ad368df7f574e20d1ac0ffd892 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.pass-preview','data' => ['program' => $program,'card' => $card]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.pass-preview'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['program' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($program),'card' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($card)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal8c16a6ad368df7f574e20d1ac0ffd892)): ?>
<?php $attributes = $__attributesOriginal8c16a6ad368df7f574e20d1ac0ffd892; ?>
<?php unset($__attributesOriginal8c16a6ad368df7f574e20d1ac0ffd892); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal8c16a6ad368df7f574e20d1ac0ffd892)): ?>
<?php $component = $__componentOriginal8c16a6ad368df7f574e20d1ac0ffd892; ?>
<?php unset($__componentOriginal8c16a6ad368df7f574e20d1ac0ffd892); ?>
<?php endif; ?>

    <?php if($card->isUsable()): ?>
        <div class="mt-5 grid gap-3">
            <?php if($appleReady): ?>
                <a href="<?php echo e(route('public.card.apple', $card->public_token)); ?>" class="flex items-center justify-center gap-2 rounded-xl bg-black px-4 py-3 text-sm font-semibold text-white shadow-sm hover:bg-slate-800">
                    <?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => 'wallet']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'wallet']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $attributes = $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $component = $__componentOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?> <?php echo e(__('Add to Apple Wallet')); ?>

                </a>
            <?php endif; ?>
            <?php if($googleReady): ?>
                <a href="<?php echo e(route('public.card.google', $card->public_token)); ?>" class="flex items-center justify-center gap-2 rounded-xl bg-white px-4 py-3 text-sm font-semibold text-slate-900 shadow-sm ring-1 ring-slate-300 hover:bg-slate-50">
                    <?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => 'wallet']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'wallet']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $attributes = $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $component = $__componentOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?> <?php echo e(__('Save to Google Wallet')); ?>

                </a>
            <?php endif; ?>
            <?php if(! $appleReady && ! $googleReady): ?>
                <p class="rounded-xl bg-white px-4 py-3 text-center text-sm text-slate-600 ring-1 ring-slate-200"><?php echo e(__('Show this QR code at checkout. Bookmark this page or add it to your home screen.')); ?></p>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if($rewards->isNotEmpty()): ?>
        <section class="mt-6 rounded-3xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <h2 class="font-semibold text-slate-900"><?php echo e(__('Rewards')); ?></h2>
            <ul class="mt-3 space-y-3">
                <?php $__currentLoopData = $rewards; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $reward): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php $pct = min(100, round($card->balance / max(1, $reward->cost) * 100)); ?>
                    <li>
                        <div class="flex justify-between text-sm"><span class="font-medium text-slate-800"><?php echo e($reward->name); ?></span><span class="text-slate-500"><?php echo e($engine->formatUnits($reward->cost)); ?></span></div>
                        <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full" style="width: <?php echo e($pct); ?>%; background: var(--tenant)"></div></div>
                        <p class="mt-1 text-xs <?php echo e($pct >= 100 ? 'font-semibold text-emerald-700' : 'text-slate-500'); ?>"><?php echo e($pct >= 100 ? __('Available! Ask for it at checkout.') : __(':units to go', ['units' => $engine->formatUnits($reward->cost - $card->balance)])); ?></p>
                    </li>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </ul>
        </section>
    <?php endif; ?>

    <?php if($reviewUrl): ?>
        
        <section class="mt-6 rounded-3xl bg-white p-5 text-center shadow-sm ring-1 ring-slate-200" data-review>
            <p class="text-2xl tracking-widest text-amber-400" aria-hidden="true">★★★★★</p>
            <h2 class="mt-1 font-semibold text-slate-900"><?php echo e(__('How was your visit?')); ?></h2>
            <p class="mt-1 text-sm text-slate-600"><?php echo e(__('Your review on Google helps :business a lot. It only takes a minute.', ['business' => $tenant->name])); ?></p>
            <a href="<?php echo e($reviewUrl); ?>" target="_blank" rel="noopener" class="btn mt-4 w-full bg-slate-900 text-white hover:bg-slate-700"><?php echo e(__('Review us on Google')); ?></a>
        </section>
    <?php endif; ?>

    <?php if($referralUrl): ?>
        <section class="mt-6 rounded-3xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <h2 class="font-semibold text-slate-900"><?php echo e(__('Invite a friend')); ?></h2>
            <p class="mt-1 text-sm text-slate-600"><?php echo e(__('When your friend makes their first purchase, you both get a reward.')); ?></p>
            <div class="mt-3 flex gap-2">
                <a href="https://wa.me/?text=<?php echo e(urlencode(__('Join me at :program from :business: :url', ['program' => $program->name, 'business' => $tenant->name, 'url' => $referralUrl]))); ?>" target="_blank" rel="noopener" class="btn flex-1 bg-emerald-600 text-white hover:bg-emerald-700">WhatsApp</a>
                <button type="button" class="btn-secondary flex-1" data-copy="<?php echo e($referralUrl); ?>"><?php echo e(__('Copy link')); ?></button>
            </div>
        </section>
    <?php endif; ?>

    <section class="mt-6 rounded-3xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
        <h2 class="font-semibold text-slate-900"><?php echo e(__('Latest transactions')); ?></h2>
        <?php $__empty_1 = true; $__currentLoopData = $transactions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tx): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <div class="flex items-center justify-between border-b border-slate-100 py-2.5 text-sm last:border-0">
                <div><p class="text-slate-800"><?php echo e($tx->description ?? __($tx->typeLabel())); ?></p><p class="text-xs text-slate-400"><?php echo e($tx->created_at->timezone($tenant->timezone)->format('d/m/Y H:i')); ?></p></div>
                <?php if($engine->unit() !== 'none'): ?><span class="font-medium <?php echo e($tx->amount >= 0 ? 'text-emerald-700' : 'text-slate-600'); ?>"><?php echo e($tx->amount > 0 ? '+' : ''); ?><?php echo e($engine->formatUnits((int) $tx->amount, $tenant->currency)); ?></span><?php endif; ?>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <p class="mt-2 text-sm text-slate-500"><?php echo e(__('No transactions yet.')); ?></p>
        <?php endif; ?>
    </section>

    <details class="mt-6 rounded-3xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
        <summary class="cursor-pointer font-semibold text-slate-900"><?php echo e(__('Communications and privacy')); ?></summary>
        <form method="POST" action="<?php echo e(route('public.card.preferences', $card->public_token)); ?>" class="mt-4 space-y-3">
            <?php echo csrf_field(); ?>
            <?php if (isset($component)) { $__componentOriginala40cc9faf0a70b4042aba6747c772818 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginala40cc9faf0a70b4042aba6747c772818 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.checkbox','data' => ['name' => 'marketing_whatsapp','label' => __('Receive promotions by WhatsApp'),'checked' => $card->customer->marketing_whatsapp]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.checkbox'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'marketing_whatsapp','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Receive promotions by WhatsApp')),'checked' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($card->customer->marketing_whatsapp)]); ?>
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
            <?php if (isset($component)) { $__componentOriginala40cc9faf0a70b4042aba6747c772818 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginala40cc9faf0a70b4042aba6747c772818 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.checkbox','data' => ['name' => 'marketing_email','label' => __('Receive promotions by email'),'checked' => $card->customer->marketing_email]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.checkbox'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'marketing_email','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Receive promotions by email')),'checked' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($card->customer->marketing_email)]); ?>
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
            <button class="btn-secondary w-full"><?php echo e(__('Save preferences')); ?></button>
        </form>
        <p class="mt-4 text-xs text-slate-500"><?php echo e(__('To get a copy of your data or ask for it to be deleted, contact :business. Do not share the link to this page: it works as your access key.', ['business' => $tenant->name.($tenant->email ? ' ('.$tenant->email.')' : '')])); ?></p>
    </details>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal8c0e86a062c1c5bb6d0e151b7076f3fd)): ?>
<?php $attributes = $__attributesOriginal8c0e86a062c1c5bb6d0e151b7076f3fd; ?>
<?php unset($__attributesOriginal8c0e86a062c1c5bb6d0e151b7076f3fd); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal8c0e86a062c1c5bb6d0e151b7076f3fd)): ?>
<?php $component = $__componentOriginal8c0e86a062c1c5bb6d0e151b7076f3fd; ?>
<?php unset($__componentOriginal8c0e86a062c1c5bb6d0e151b7076f3fd); ?>
<?php endif; ?>
<?php /**PATH /var/www/fidelia/resources/views/public/card.blade.php ENDPATH**/ ?>