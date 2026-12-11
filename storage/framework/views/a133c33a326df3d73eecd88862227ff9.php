
<?php
    $stampIcon = \App\Support\StampIcons::has('coffee') ? 'coffee' : 'star';
    $qr = \App\Support\Qr::svg('DEMO', 64);
    $trialDays = \App\Support\Marketing::trialDays();
    $benefits = array_filter([
        [__('No apps to download'), __('Your customer saves the card with one scan.')],
        [__('Updates itself'), __('Every stamp or reward shows up in their Wallet.')],
        [__(':count card types', ['count' => count(config('loyalty.types'))]), __('Stamps, points, cashback, memberships and more.')],
        $trialDays > 0 ? [__(':days-day free trial', ['days' => $trialDays]), __('No credit card required.')] : null,
    ]);
    // Pases apilados detrás del de sellos: [negocio, emoji, fondo, texto, etiqueta, valor]
    $stack = [
        ['Gimnasio Cumbre', '🏋️', '#0f172a', '#d9f99d', __('Membership'), __('Gold')],
        ['Spa Lavanda', '🪷', '#ede9fe', '#4c1d95', __('Sessions'), '6/10'],
        ['Floristería Pétalo', '💐', '#fdf2f8', '#9d174d', __('Balance'), 'L 500'],
    ];
    $wallet = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a2.25 2.25 0 0 0-2.25-2.25H15a3 3 0 1 1-6 0H5.25A2.25 2.25 0 0 0 3 12m18 0v6a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 18v-6m18 0V9M3 12V9m18 0a2.25 2.25 0 0 0-2.25-2.25H5.25A2.25 2.25 0 0 0 3 9m18 0V6a2.25 2.25 0 0 0-2.25-2.25H5.25A2.25 2.25 0 0 0 3 6v3"/></svg>';
?>
<aside class="relative isolate overflow-hidden bg-slate-950 text-white lg:sticky lg:top-0 lg:h-screen" aria-label="<?php echo e(__('Why :name', ['name' => platform_name()])); ?>">
    <div class="absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_top_left,_rgba(99,102,241,.45),_transparent_55%),radial-gradient(ellipse_at_bottom_right,_rgba(217,70,239,.35),_transparent_50%)]" aria-hidden="true"></div>

    <div class="mx-auto flex h-full max-w-xl flex-col gap-6 px-4 py-10 sm:px-8 lg:justify-center lg:gap-5 lg:px-12 lg:py-8 xl:px-16">
        <div>
            <ul class="flex flex-wrap gap-2 text-xs font-medium text-slate-200" aria-label="<?php echo e(__('Works with')); ?>">
                <li class="inline-flex items-center gap-1.5 rounded-full bg-white/10 py-1 pr-3 pl-1 ring-1 ring-white/15">
                    <span class="grid size-5 place-items-center rounded-md bg-slate-900 text-white ring-1 ring-white/20"><?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => 'wallet','class' => 'size-3.5']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'wallet','class' => 'size-3.5']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $attributes = $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $component = $__componentOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?></span>Apple Wallet
                </li>
                <li class="inline-flex items-center gap-1.5 rounded-full bg-white/10 py-1 pr-3 pl-1 ring-1 ring-white/15">
                    <span class="grid size-5 place-items-center rounded-md bg-white text-brand-600"><?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => 'wallet','class' => 'size-3.5']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'wallet','class' => 'size-3.5']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $attributes = $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $component = $__componentOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?></span>Google Wallet
                </li>
            </ul>
            <p class="mt-4 max-w-md text-2xl leading-tight font-semibold tracking-tight text-balance sm:text-3xl xl:text-4xl"><?php echo e(\App\Support\Brand::tagline()); ?></p>
        </div>

        <div class="au-stage" aria-hidden="true">
            <div class="au-phone">
                <div class="au-phone__screen">
                    <div class="au-phone__status"><span>9:41</span><span class="au-phone__island"></span><span>●●●</span></div>
                    <div class="au-phone__title"><span>Wallet</span><span class="au-phone__add">+</span></div>
                    <div>
                        <?php $__currentLoopData = $stack; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$name, $emoji, $bg, $fg, $label, $value]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <div class="au-peek" style="--bg: <?php echo e($bg); ?>; --fg: <?php echo e($fg); ?>">
                                <span class="au-logo"><?php echo e($emoji); ?></span>
                                <span class="au-peek__name"><?php echo e($name); ?></span>
                                <span class="au-kv"><small><?php echo e($label); ?></small><?php echo e($value); ?></span>
                            </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        <div class="au-pass">
                            <div class="au-pass__head"><span class="au-logo">☕</span><span class="au-pass__name">Tostadero Luna</span></div>
                            <div class="au-stamps">
                                <?php for($s = 0; $s < 10; $s++): ?>
                                    <span class="<?php echo \Illuminate\Support\Arr::toCssClasses(['au-stamp', 'is-on' => $s < 6, 'is-new' => $s === 5]); ?>"><?php echo \App\Support\StampIcons::svg($stampIcon, '#2b1a12', 18); ?></span>
                                <?php endfor; ?>
                            </div>
                            <div class="au-pass__fields">
                                <span><small><?php echo e(__('To your reward')); ?></small><span class="au-count"><span class="au-count__old">5</span><span class="au-count__new">4</span></span></span>
                                <span><small><?php echo e(__('Rewards earned')); ?></small>0</span>
                            </div>
                            <div class="au-qr"><?php echo $qr; ?></div>
                        </div>
                    </div>
                </div>
            </div>
            <span class="au-label au-label--apple"><span class="au-label__icon"><?php echo $wallet; ?></span>Apple Wallet</span>

            <div class="au-gcard">
                <span class="au-label au-label--google"><span class="au-label__icon"><?php echo $wallet; ?></span>Google Wallet</span>
                <div class="au-gcard__issuer"><span class="au-logo">🔥</span>Parrilla El Comal</div>
                <p class="au-gcard__title"><?php echo e(__('Points club')); ?></p>
                <div class="au-gcard__fields"><span><small><?php echo e(__('Points')); ?></small>340</span><span><small><?php echo e(__('Next reward')); ?></small>500</span></div>
                <div class="au-gcard__bar"><span></span></div>
                <div class="au-qr"><?php echo $qr; ?></div>
            </div>

            <div class="au-notice">
                <span class="au-notice__icon"><?php echo $wallet; ?></span>
                <span class="au-notice__text"><b>Tostadero Luna</b><?php echo e(__('You earned a stamp! To your reward: :count', ['count' => 4])); ?></span>
                <span class="au-notice__time"><?php echo e(__('now')); ?></span>
            </div>
            <span class="au-plus"><span class="au-plus__dot"><?php echo \App\Support\StampIcons::svg($stampIcon, '#15803d', 18); ?></span><?php echo e(__('+1 stamp')); ?></span>
        </div>

        <ul class="grid grid-cols-2 gap-x-5 gap-y-3 text-sm">
            <?php $__currentLoopData = $benefits; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$title, $text]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <li class="flex gap-2.5">
                    <span class="mt-0.5 grid size-5 shrink-0 place-items-center rounded-full bg-emerald-400/15 text-emerald-300"><?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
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
                    <span><span class="block font-semibold text-white"><?php echo e($title); ?></span><span class="hidden text-slate-400 sm:block"><?php echo e($text); ?></span></span>
                </li>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </ul>
    </div>
</aside>
<?php /**PATH /var/www/fidelia/resources/views/auth/partials/wallet-promo.blade.php ENDPATH**/ ?>