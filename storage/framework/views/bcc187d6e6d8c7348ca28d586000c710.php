
<?php if(config('app.business_app_url')): ?>
    <a href="<?php echo e(config('app.business_app_url')); ?>" target="_blank" rel="noopener" data-business-app-banner
       class="mb-6 flex flex-wrap items-center gap-5 overflow-hidden rounded-2xl bg-slate-900 p-5 text-white shadow-sm transition hover:shadow-lg sm:flex-nowrap sm:p-6"
       style="background-image: radial-gradient(520px 260px at 92% 0%, rgba(79, 70, 229, .65), transparent 70%), radial-gradient(460px 240px at 70% 130%, rgba(162, 28, 175, .55), transparent 70%)">
        <img src="<?php echo e(asset('images/brand/business-app.webp')); ?>" alt="" width="96" height="110" loading="lazy"
             class="hidden shrink-0 rounded-xl border-4 border-slate-950 shadow-lg sm:block">
        <div class="min-w-0 flex-1">
            <p class="text-xs font-semibold uppercase tracking-wider text-indigo-200"><?php echo e(__('Android and iOS app')); ?></p>
            <p class="mt-1 text-lg font-bold"><?php echo e(__('Fidelia Business: your team works from the phone')); ?></p>
            <p class="mt-1 text-sm text-slate-300"><?php echo e(__('Scan Wallet passes, add stamps and points, redeem rewards and manage the business. Sold separately.')); ?></p>
        </div>
        <span class="btn-primary shrink-0"><?php echo e(__('Get the app')); ?></span>
    </a>
<?php endif; ?>
<?php /**PATH /var/www/fidelia/resources/views/components/business-app-banner.blade.php ENDPATH**/ ?>