
<?php
    $stampIcon = \App\Support\StampIcons::has('coffee') ? 'coffee' : 'star';
    $plans = \App\Support\Marketing::plans();
    $badge = fn (string $feature) => $plans->isEmpty() ? null : \App\Support\Marketing::featurePlans($plans, $feature);
    $features = [
        ['pin', __('A nudge near your store'), __('On iPhone, your card can pop up on the lock screen when your customer walks by your branch. Apple’s system decides when; it doesn’t apply on Android.'), null],
        ['bell', __('Messages on their card'), __('Tell them about your promotions and news with an update that lands in their Wallet. Google Wallet allows up to 3 updates per card every 24 hours.'), $badge('campaigns')],
        ['bolt', __('Updates that send themselves'), __('Congratulate, reward and win customers back without lifting a finger: a new stamp, a reward ready to claim, a birthday or a visit that’s overdue triggers an automatic message.'), $badge('automations')],
    ];
    $icons = [
        'pin' => 'M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z',
        'bell' => 'M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0',
        'bolt' => 'm3.75 13.5 10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75Z',
    ];
?>
<section id="wallet" class="py-20 sm:py-28" aria-labelledby="wallet-title">
    <div class="mx-auto grid max-w-6xl items-center gap-14 px-4 sm:px-6 md:grid-cols-2 lg:gap-20 lg:px-8">
        <div>
            <h2 id="wallet-title" class="text-5xl leading-[1.04] font-semibold tracking-tight text-slate-900 sm:text-6xl"><?php echo __('Your card, now <span class="md:block">on their phone.</span>'); ?></h2>
            <p class="mt-5 max-w-md text-base text-slate-600 sm:text-lg"><?php echo e(__('One scan is all it takes to save it, and from then on every stamp, reward or change you make shows up on their phone. It’s the shortest path from your counter to your customer.')); ?></p>
            <ul class="mt-5 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm font-medium text-slate-700" aria-label="<?php echo e(__('Works with')); ?>">
                <li class="flex items-center gap-2"><svg class="size-6" aria-hidden="true"><use href="#mk-i-apple-wallet"/></svg>Apple Wallet</li>
                <li class="flex items-center gap-2"><svg class="size-6" aria-hidden="true"><use href="#mk-i-google-wallet"/></svg>Google Wallet</li>
            </ul>

            <ul class="mt-9 space-y-3">
                <?php $__currentLoopData = $features; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$icon, $title, $text, $plan]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <li class="flex gap-4 rounded-3xl bg-white p-5 shadow-[0_10px_30px_-18px_rgba(15,23,42,.3)] ring-1 ring-slate-900/5">
                        <span class="grid size-10 shrink-0 place-items-center rounded-2xl bg-brand-50 text-brand-600">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="<?php echo e($icons[$icon]); ?>"/></svg>
                        </span>
                        <div>
                            <h3 class="text-base font-semibold text-slate-900">
                                <?php echo e($title); ?>

                                <?php if($plan): ?>
                                    <span class="ml-1 inline-block rounded-full bg-slate-100 px-2 py-0.5 align-middle text-[11px] font-medium text-slate-600 ring-1 ring-slate-200"><?php echo e($plan); ?></span>
                                <?php endif; ?>
                            </h3>
                            <p class="mt-1 text-sm leading-relaxed text-slate-600"><?php echo e($text); ?></p>
                        </div>
                    </li>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </ul>
        </div>

        <div class="flex justify-center" aria-hidden="true">
            <div class="mk-phone mk-phone--lit">
                <div class="mk-phone__screen">
                    <div class="mk-phone__status"><span>9:41</span><span class="mk-phone__island"></span><span>●●●</span></div>
                    <div class="mk-phone__bar"><span><?php echo e(__('Done')); ?></span><span>•••</span></div>
                    <div class="mk-wpass">
                        <div class="mk-wpass__head"><span class="mk-wpass__logo">☕</span><span class="mk-wpass__name">Tostadero Luna</span></div>
                        <div class="mk-wpass__stamps">
                            <?php for($s = 0; $s < 10; $s++): ?>
                                <span class="<?php echo \Illuminate\Support\Arr::toCssClasses(['is-on' => $s < 8]); ?>"><?php echo \App\Support\StampIcons::svg($stampIcon, '#2b1a12', 18); ?></span>
                            <?php endfor; ?>
                        </div>
                        <div class="mk-wpass__fields"><span><small><?php echo e(__('Until your reward')); ?></small>2</span><span><small><?php echo e(__('Rewards earned')); ?></small>1</span></div>
                        <div class="mk-qr mk-wpass__qr"><?php echo \App\Support\Qr::svg('DEMO', 64); ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<?php /**PATH /var/www/fidelia/resources/views/landing/sections/wallet.blade.php ENDPATH**/ ?>