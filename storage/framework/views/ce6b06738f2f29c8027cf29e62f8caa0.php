<?php $__env->startSection('content'); ?>
    <?php ($trial = \App\Support\Marketing::trialDays()); ?>

    <p>
        <?php echo e(__('These terms govern the use of :platform (the "Platform"), an online service for creating and managing loyalty programs with digital cards for Apple Wallet and Google Wallet. By creating an account or using the Platform, you accept these terms on your own behalf and on behalf of the business you represent (the "Business").', ['platform' => platform_name()])); ?>

    </p>

    <h2><?php echo e(__('1. Who we are')); ?></h2>
    <p>
        <?php echo e(__('The Platform is operated by [Legal name], domiciled at [Address], Honduras, National Tax Registry (RTN) number [RTN]. You can write to us at [Legal email].')); ?>

    </p>

    <h2><?php echo e(__('2. What the Platform offers')); ?></h2>
    <ul>
        <li><?php echo e(__('Design and issuance of loyalty cards (stamps, points, cashback, coupons, memberships, discounts, visit packs and gift cards).')); ?></li>
        <li><?php echo e(__('Admin dashboard, web scanner for the Business’s team and customer registration.')); ?></li>
        <li><?php echo e(__('Messages through the pass, email or WhatsApp, automations, referrals, reports, API and webhooks, depending on the plan purchased.')); ?></li>
    </ul>
    <p><?php echo e(__('The features and limits of each plan are those published on the pricing page at the time of purchase or renewal.')); ?></p>

    <h2><?php echo e(__('3. Account and access')); ?></h2>
    <ul>
        <li><?php echo e(__('You must be of legal age and have authority to bind the Business.')); ?></li>
        <li><?php echo e(__('Registration details must be truthful and kept up to date.')); ?></li>
        <li><?php echo e(__('You are responsible for your account’s credentials and your team’s, and for whatever is done with them. We recommend turning on two-step verification.')); ?></li>
        <li><?php echo e(__('You assign each team member a role with limited permissions. You must immediately deactivate the access of anyone who stops working with you.')); ?></li>
    </ul>

    <h2><?php echo e(__('4. Free trial')); ?></h2>
    <p>
        <?php echo e(__('New accounts get a free :days-day trial, with no need to register a credit card. If the trial ends without an active plan, the account switches to read-only mode: you can view your data, but not earn, redeem or sign up new customers until you activate a plan.', ['days' => $trial])); ?>

    </p>

    <h2><?php echo e(__('5. Plans, pricing and payment')); ?></h2>
    <ul>
        <li><?php echo e(__('Prices are published in US dollars (USD) per monthly, quarterly or yearly cycle. If taxes apply, they are shown before payment.')); ?></li>
        <?php if(\App\Billing\PayPal::enabled()): ?>
            <li><?php echo e(__('Payment is made from the dashboard with PayPal, using a PayPal account or a debit or credit card processed by PayPal. The Platform does not receive or store bank card details.')); ?></li>
        <?php else: ?>
            <li><?php echo e(__('Payment is arranged with our team through the agreed methods and recorded in your account. The Platform does not process card payments or store bank card details.')); ?></li>
        <?php endif; ?>
        <li><?php echo e(__('If payment isn’t received on time, we may suspend the account’s operation (read-only mode) until it’s settled.')); ?></li>
        <li><?php echo e(__('We may change prices with at least 30 days’ notice; the change applies from the next renewal.')); ?></li>
        <li><?php echo __('Refunds are governed by the <a href=":url">refund policy</a>.', ['url' => e(route('legal', 'reembolsos'))]); ?></li>
    </ul>

    <h2><?php echo e(__('6. Your loyalty program')); ?></h2>
    <ul>
        <li><?php echo e(__('The Business defines its program’s rules, rewards and terms and is solely responsible for honoring them toward its customers.')); ?></li>
        <li><?php echo e(__('The Business must publish its program terms for its customers; the Platform allows them to be shown on the card and on the sign-up form.')); ?></li>
        <li><?php echo e(__('Cashback, points and stamp balances are promotional benefits: they are not money, cannot be withdrawn as cash and are not transferable, unless the Business provides otherwise. Gift cards are governed by the terms set by the Business.')); ?></li>
    </ul>

    <h2><?php echo e(__('7. Acceptable use')); ?></h2>
    <p><?php echo e(__('The following is not permitted:')); ?></p>
    <ul>
        <li><?php echo e(__('Sending promotional messages to people who did not give their consent or who unsubscribed.')); ?></li>
        <li><?php echo e(__('Using trademarks, logos or images you don’t have rights to, or impersonating another business.')); ?></li>
        <li><?php echo e(__('Publishing content that is illegal, misleading, offensive or that infringes third-party rights.')); ?></li>
        <li><?php echo e(__('Attempting to access other businesses’ data, circumventing technical or plan limits, or compromising the Platform’s security.')); ?></li>
        <li><?php echo e(__('Breaching the Apple, Google or Meta policies that apply to passes and messages.')); ?></li>
    </ul>

    <h2><?php echo e(__('8. Your customers’ data')); ?></h2>
    <p>
        <?php echo __('End customers’ data belongs to the Business, which acts as the controller of its processing. We process it as a processor, only to provide the service and in accordance with the <a href=":url">privacy policy</a>. The Business must have a legitimate basis for processing it and must handle its customers’ requests; the Platform offers export and anonymization tools to do so.', ['url' => e(route('legal', 'privacidad'))]); ?>

    </p>

    <h2><?php echo e(__('9. Third-party services')); ?></h2>
    <p>
        <?php echo e(__('Apple Wallet, Google Wallet, WhatsApp and email providers are third-party services with their own terms and limits (for example, Google shows at most 3 notifications per pass every 24 hours). We don’t control their availability or their changes. WhatsApp messages are sent with the Business’s WhatsApp Business account and Meta charges for them directly.')); ?>

    </p>

    <h2><?php echo e(__('10. API and integrations')); ?></h2>
    <p>
        <?php echo e(__('API keys are confidential and their use is the Business’s responsibility. We apply usage limits and may revoke a key in the event of abusive use or a security risk, notifying you when possible.')); ?>

    </p>

    <h2><?php echo e(__('11. Availability and support')); ?></h2>
    <p>
        <?php echo e(($support = platform_setting('support_email'))
            ? __('We make reasonable efforts to keep the Platform available, but we don’t guarantee uninterrupted or error-free service. We may carry out maintenance, which we’ll try to schedule during low-activity hours. Support is provided by email at :email.', ['email' => $support])
            : __('We make reasonable efforts to keep the Platform available, but we don’t guarantee uninterrupted or error-free service. We may carry out maintenance, which we’ll try to schedule during low-activity hours. Support is provided by email.')); ?>

    </p>

    <h2><?php echo e(__('12. Intellectual property')); ?></h2>
    <p>
        <?php echo e(__('The Platform, its code and its design belong to [Legal name]. The Business retains the rights to its brand, logos, images and text, and grants us a limited license to use them for the sole purpose of providing the service.')); ?>

    </p>

    <h2><?php echo e(__('13. Cancellation and suspension')); ?></h2>
    <ul>
        <li><?php echo e(__('You can cancel your plan at any time; the service continues until the end of the paid period.')); ?></li>
        <li><?php echo e(__('We may suspend or close an account for non-payment or a serious breach of these terms, with prior notice except in a security emergency or when legally required.')); ?></li>
        <li><?php echo e(__('Before closure you can export your data. Afterwards we retain and delete it in accordance with the privacy policy.')); ?></li>
    </ul>

    <h2><?php echo e(__('14. Limitation of liability')); ?></h2>
    <p>
        <?php echo e(__('To the extent permitted by law, we are not liable for indirect damages, lost profits or failures of third-party services. Our total liability to the Business is limited to the amount paid for the service in the 12 months preceding the event giving rise to it.')); ?>

    </p>

    <h2><?php echo e(__('15. Changes to these terms')); ?></h2>
    <p>
        <?php echo e(__('If we change these terms, we’ll notify you by email or within the dashboard at least 15 days in advance. If you continue using the Platform after that date, you accept the new version.')); ?>

    </p>

    <h2><?php echo e(__('16. Governing law')); ?></h2>
    <p>
        <?php echo e(__('These terms are governed by the laws of the Republic of Honduras. Any dispute shall be submitted to the competent courts of Honduras, unless the law provides otherwise.')); ?>

    </p>

    <h2><?php echo e(__('17. Contact')); ?></h2>
    <p><?php echo e(__('[Legal name] · [Address] · [Legal email]')); ?></p>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('legal.layout', ['title' => __('Terms and conditions')], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/fidelia/resources/views/legal/terminos.blade.php ENDPATH**/ ?>