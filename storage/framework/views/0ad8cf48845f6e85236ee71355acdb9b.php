<?php $__env->startSection('content'); ?>
    <p>
        <?php echo e(__('This policy explains what personal data we process in :platform, for what purpose, who we share it with and how you can exercise your rights. It applies to the website, the businesses’ dashboard, the team scanner, the digital cards and the API.', ['platform' => platform_name()])); ?>

    </p>

    <h2><?php echo e(__('1. Controller')); ?></h2>
    <p><?php echo e(__('[Legal name], domiciled at [Address], Honduras. Privacy contact: [Legal email].')); ?></p>

    <h2><?php echo e(__('2. Our role depending on the type of data')); ?></h2>
    <ul>
        <li><?php echo __('<strong>As controller:</strong> data of the businesses that subscribe to the Platform, of their team and of visitors to this site.'); ?></li>
        <li><?php echo __('<strong>As processor:</strong> data of each business’s end customers. The business decides what data it requests and what it uses it for; we process it only according to its instructions and to provide the service.'); ?></li>
    </ul>

    <h2><?php echo e(__('3. What data we process')); ?></h2>
    <h3><?php echo e(__('Businesses and their team')); ?></h3>
    <ul>
        <li><?php echo e(__('Name, email, phone, business name and details, branches.')); ?></li>
        <li><?php echo e(__('Password (stored only as an encrypted hash) and, if you turn it on, two-step verification.')); ?></li>
        <li><?php echo e(__('Activity and security logs: IP address, browser, date and action performed.')); ?></li>
        <li><?php echo e(__('Plan billing details. We don’t store bank card details.')); ?></li>
    </ul>
    <h3><?php echo e(__('Each business’s end customers')); ?></h3>
    <ul>
        <li><?php echo e(__('Sign-up form details: usually name and phone; email, birthday or other fields only if the business asks for them.')); ?></li>
        <li><?php echo e(__('Card activity: stamps, points, balances, redemptions, recorded purchase amounts and branch.')); ?></li>
        <li><?php echo e(__('Consents given or withdrawn (terms, promotions by email, by WhatsApp), with date, version and IP.')); ?></li>
        <li><?php echo e(__('Technical identifiers of the pass in Apple Wallet or Google Wallet needed to update it.')); ?></li>
        <li><?php echo e(__('Segments calculated from activity (for example, "at risk"), depending on the business’s plan.')); ?></li>
    </ul>

    <h3><?php echo e(__('Public site visitors')); ?></h3>
    <p>
        <?php echo e(__('We measure visits to the public pages (home, agencies, API, guides and legal pages) pseudonymously with our own tool, without cookies, without storage in your browser and without sending anything to third parties. We never measure your card or the dashboards.')); ?>

    </p>
    <ul>
        <li><?php echo __('<strong>What we store:</strong> the page and its title, the domain of the site you come from (not the full address), the link’s campaign parameters (UTM), the device type, browser, operating system and language, the country when our network provider (Cloudflare) reports it, how long you stay on the page and how far you scroll, and clicks on the page with the visible text of the button or link.'); ?></li>
        <li><?php echo __('<strong>What we don’t store in the measurement:</strong> your IP address, what you type into forms or any permanent identifier. Each visitor is counted with a pseudonymous code that is calculated and changes every day, so we can’t follow you from one day to the next.'); ?></li>
        <li><?php echo __('<strong>Site session:</strong> for forms to work (CSRF protection) the site opens a technical session that records the IP and browser for security; it is deleted automatically when the session expires and isn’t used for measurement.'); ?></li>
        <li><?php echo __('<strong>Your choice:</strong> if your browser has Do Not Track or Global Privacy Control turned on, nothing is measured.'); ?></li>
        <li><?php echo __('<strong>Retention:</strong> this data is deleted automatically after :days days.', ['days' => e(\App\WebAnalytics\Visit::retentionDays())]); ?></li>
    </ul>

    <h2><?php echo e(__('4. What we use it for')); ?></h2>
    <ul>
        <li><?php echo e(__('Providing the service: issuing and updating cards, recording transactions, showing reports.')); ?></li>
        <li><?php echo e(__('Sending the messages the business schedules, only to those who gave their consent where the law requires it.')); ?></li>
        <li><?php echo e(__('Protecting the Platform: authentication, fraud prevention, auditing and usage limits.')); ?></li>
        <li><?php echo e(__('Handling support, billing and legal obligations.')); ?></li>
        <li><?php echo e(__('Knowing which pages of the public site are of interest and where their visitors come from, with the pseudonymous measurement described above.')); ?></li>
    </ul>
    <p><?php echo e(__('We don’t sell personal data or use it for our own or third-party advertising.')); ?></p>

    <h2><?php echo e(__('5. Legal basis for processing')); ?></h2>
    <p>
        <?php echo e(__('Performance of the contract with the business, the end customer’s consent (recorded separately for each promotions channel), our legitimate interest in keeping the service secure and compliance with legal obligations.')); ?>

    </p>

    <h2><?php echo e(__('6. Who we share it with')); ?></h2>
    <ul>
        <li><?php echo __('<strong>Apple and Google</strong>, as providers of Apple Wallet and Google Wallet, receive the pass content to display and update it on the customer’s phone.'); ?></li>
        <li><?php echo __('<strong>Meta (WhatsApp)</strong>, only if the business enables that channel with its own WhatsApp Business account.'); ?></li>
        <li><?php echo __('<strong>Our email provider</strong>, to send transactional and promotional emails.'); ?></li>
        <li><?php echo __('<strong>Our hosting provider</strong>, where the application and database are stored.'); ?></li>
        <li><?php echo __('<strong>fonts.bunny.net</strong>, which delivers the site’s fonts and receives your IP address to do so.'); ?></li>
        <li><?php echo e(__('Systems the business itself connects through the API or webhooks, under its responsibility.')); ?></li>
        <li><?php echo e(__('Authorities, when required by law or a competent order.')); ?></li>
    </ul>
    <p><?php echo e(__('Some of these providers may process data outside Honduras. We choose providers with appropriate security measures.')); ?></p>

    <h2><?php echo e(__('7. How long we keep it')); ?></h2>
    <ul>
        <li><?php echo e(__('Account and end-customer data: while the business’s account is active; after it closes, only for as long as needed to meet legal obligations or handle claims.')); ?></li>
        <li><?php echo e(__('Audit logs: :days days.', ['days' => (int) config('app.audit_retention_days')])); ?></li>
        <li><?php echo e(__('Technical keys to prevent duplicate transactions: 24 hours.')); ?></li>
        <li><?php echo e(__('Pseudonymous measurement of public site visits: :days days.', ['days' => \App\WebAnalytics\Visit::retentionDays()])); ?></li>
        <li><?php echo e(__('When an end customer requests deletion, their data is anonymized; the transaction history is kept without data that identifies them.')); ?></li>
    </ul>

    <h2><?php echo e(__('8. Your rights')); ?></h2>
    <p>
        <?php echo e(__('You can request access to, rectification or deletion of your data, or object to its processing, and withdraw your consent at any time.')); ?>

    </p>
    <ul>
        <li><?php echo __('<strong>End customers:</strong> contact the business that issued your card; it can export or anonymize your data from its dashboard. You can also write to us at [Legal email] and we’ll forward your request. You can unsubscribe from promotions with one click from each message or from your card.'); ?></li>
        <li><?php echo __('<strong>Businesses and their team:</strong> write to us at [Legal email]. We’ll respond as soon as possible and within the period set by law.'); ?></li>
    </ul>

    <h2><?php echo e(__('9. Security')); ?></h2>
    <p>
        <?php echo e(__('We isolate each business’s data, encrypt credentials and integration secrets, store passwords with hashing algorithms, offer two-step verification, log sensitive actions and use encrypted connections. A card’s QR code contains no personal data. No system is infallible: if we detect an incident affecting your data, we’ll notify you as required by law.')); ?>

    </p>

    <h2><?php echo e(__('10. Minors')); ?></h2>
    <p>
        <?php echo e(__('The Platform is not directed at minors. Businesses must not sign up minors without the authorization of their parent or guardian where the law requires it.')); ?>

    </p>

    <h2><?php echo e(__('11. Cookies')); ?></h2>
    <p><?php echo __('We only use necessary cookies; visit measurement doesn’t use cookies. The details are in the <a href=":url">cookie policy</a>.', ['url' => e(route('legal', 'cookies'))]); ?></p>

    <h2><?php echo e(__('12. Changes')); ?></h2>
    <p><?php echo e(__('We’ll publish any change on this page with its update date and, if it’s significant, we’ll notify you by email or in the dashboard.')); ?></p>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('legal.layout', ['title' => __('Privacy policy')], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/fidelia/resources/views/legal/privacidad.blade.php ENDPATH**/ ?>