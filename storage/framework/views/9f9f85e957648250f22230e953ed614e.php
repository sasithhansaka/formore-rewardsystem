<?php $__env->startSection('content'); ?>
    <p>
        <?php echo e(__('Cookies are small files that a website stores in your browser. :platform uses only the cookies it needs to work: there is no advertising, no social media pixels and no third-party analytics tools.', ['platform' => platform_name()])); ?>

    </p>

    <h2><?php echo e(__('1. Cookies we use')); ?></h2>
    <div class="mt-4 overflow-x-auto rounded-xl ring-1 ring-slate-200">
        <table class="min-w-full divide-y divide-slate-200 bg-white text-left text-sm">
            <thead class="bg-slate-50 text-slate-900">
                <tr><th scope="col" class="px-4 py-2 font-semibold"><?php echo e(__('Name')); ?></th><th scope="col" class="px-4 py-2 font-semibold"><?php echo e(__('What it’s for')); ?></th><th scope="col" class="px-4 py-2 font-semibold"><?php echo e(__('Duration')); ?></th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <tr><td class="px-4 py-2 font-mono text-xs"><?php echo e(config('session.cookie')); ?></td><td class="px-4 py-2"><?php echo e(__('Keeps your session and preferences while you browse.')); ?></td><td class="px-4 py-2"><?php echo e(__(':minutes minutes of inactivity', ['minutes' => (int) config('session.lifetime')])); ?></td></tr>
                <tr><td class="px-4 py-2 font-mono text-xs">XSRF-TOKEN</td><td class="px-4 py-2"><?php echo e(__('Protects forms against forged submissions (CSRF).')); ?></td><td class="px-4 py-2"><?php echo e(__('Same as the session')); ?></td></tr>
                <tr><td class="px-4 py-2 font-mono text-xs">remember_web_*</td><td class="px-4 py-2"><?php echo e(__('Only if you check "Remember me" when logging in to the dashboard.')); ?></td><td class="px-4 py-2"><?php echo e(__('Until you log out (approx. 400 days)')); ?></td></tr>
            </tbody>
        </table>
    </div>
    <p><?php echo e(__('These are first-party technical cookies: without them you can’t log in or submit forms securely.')); ?></p>

    <h2><?php echo e(__('2. Browser local storage')); ?></h2>
    <p><?php echo e(__('Besides cookies, we store the following in your browser’s local storage, without sending it to our servers:')); ?></p>
    <ul>
        <li><?php echo e(__('Whether you already closed the cookie notice, so it isn’t shown again.')); ?></li>
        <li><?php echo e(__('The draft of the card you’re designing in the builder, so you don’t lose it if you close the page.')); ?></li>
    </ul>

    <h2><?php echo e(__('3. Pseudonymous visit measurement (no cookies)')); ?></h2>
    <p>
        <?php echo __('To know which pages of the public site are visited, the Platform itself counts visits without cookies, without storage in your browser and without third-party services. We don’t store your IP address: each visitor is identified by a pseudonymous code that changes every day (it can’t be used to follow you from one day to the next). If your browser has Do Not Track or Global Privacy Control turned on, nothing is measured. The details are in the <a href=":url">privacy policy</a>.', ['url' => e(route('legal', 'privacidad'))]); ?>

    </p>

    <h2><?php echo e(__('4. Third-party services')); ?></h2>
    <ul>
        <li><?php echo __('<strong>fonts.bunny.net</strong> delivers the site’s fonts. It doesn’t use cookies, but it receives your IP address to send you the files.'); ?></li>
        <li><?php echo __('When you add a card to <strong>Apple Wallet</strong> or <strong>Google Wallet</strong>, or open external links (for example, WhatsApp), those services’ policies apply.'); ?></li>
    </ul>

    <h2><?php echo e(__('5. How to manage them')); ?></h2>
    <p>
        <?php echo e(__('You can delete or block cookies from your browser settings. If you block the necessary cookies, you won’t be able to log in or complete forms on the Platform.')); ?>

    </p>

    <h2><?php echo e(__('6. Contact')); ?></h2>
    <p><?php echo __('If you have questions, write to us at [Legal email]. More information in the <a href=":url">privacy policy</a>.', ['url' => e(route('legal', 'privacidad'))]); ?></p>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('legal.layout', ['title' => __('Cookie policy')], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/fidelia/resources/views/legal/cookies.blade.php ENDPATH**/ ?>