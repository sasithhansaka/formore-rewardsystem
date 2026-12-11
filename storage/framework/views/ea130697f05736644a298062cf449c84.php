
<?php if (! $__env->hasRenderedOnce('6ec9e32d-9ea0-4f92-a91c-a6708b01563c')): $__env->markAsRenderedOnce('6ec9e32d-9ea0-4f92-a91c-a6708b01563c'); ?>
    <div data-cookie-banner hidden role="region" aria-label="<?php echo e(__('Cookie notice')); ?>"
         class="fixed inset-x-4 bottom-20 z-40 sm:bottom-4 rounded-2xl bg-white p-4 text-sm text-slate-600 shadow-xl ring-1 ring-slate-200 sm:right-auto sm:max-w-md">
        <p>
            <?php echo e(__('We only use cookies needed for your session and form security. No ads, no third-party services: we measure visits with a pseudonymous code that changes every day, with no tracking cookies and without storing your IP in analytics.')); ?>

            <a href="<?php echo e(route('legal', 'cookies')); ?>" class="font-medium text-slate-900 underline underline-offset-2"><?php echo e(__('Learn more')); ?></a>
        </p>
        <button type="button" data-cookie-ok class="mt-3 rounded-full bg-slate-900 px-4 py-1.5 text-sm font-semibold text-white hover:bg-slate-800"><?php echo e(__('Got it')); ?></button>
    </div>
<?php endif; ?>
<?php /**PATH /var/www/fidelia/resources/views/landing/partials/cookie-banner.blade.php ENDPATH**/ ?>