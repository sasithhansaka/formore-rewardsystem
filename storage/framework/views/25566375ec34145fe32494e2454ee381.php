
<?php use \App\Support\Marketing; ?>
<?php
    $plans = Marketing::plans();
    // Plan(es) que incluyen la función, o nada si están en todos (misma regla que las insignias de la portada).
    $in = function (string $feature) use ($plans) {
        $p = $plans->isEmpty() ? null : Marketing::featurePlans($plans, $feature);

        return $p === null ? '' : ' '.__(\App\Models\SubscriptionPlan::FEATURES[$feature]).': '.(str_starts_with($p, 'No ') ? mb_strtolower($p) : $p).'.';
    };
    $features = [
        __('Pass messages') => __("Short texts that reach the customer's phone through the pass saved in their Wallet, with no app of your own. You write a campaign, choose the customer group and send it right away or at a scheduled date and time. Google Wallet shows at most 3 notifications per pass every 24 hours and Apple decides how to present them. You can also send through WhatsApp with the business's WhatsApp Business account (Meta charges for these).").$in('campaigns'),
        __('Pass location') => __('The address and coordinates of the branches travel inside the pass. On iPhone, Apple Wallet can suggest the pass on the lock screen near the store; it is not a guaranteed notification and Android does not show it.'),
        __('Automations') => __('Messages and bonuses sent automatically when someone earns a stamp or a reward, on their birthday or when they have not come back for some days. There is a weekly cap on promotional messages per customer.').$in('automations'),
        __('Automatic gifts') => __("Stamps, points or balance credited automatically on sign-up and on the customer's birthday. The welcome gift applies to stamp, points and cashback cards."),
        __('Web scanner for the team') => __("Checkout screen that opens in the phone's browser, with nothing to install: scan the pass's QR code (or search by phone), choose the amount and confirm. Every operation is recorded with user, branch and time, and can be reversed with a reason."),
        __('Customers and RFM segments') => __('Profile per customer with their sign-up form answers and their history of purchases and redemptions. Customers are grouped by recency, frequency and spend (champions, loyal, at risk…) and can be exported to CSV or Excel. The customer base comes with every plan.').$in('rfm'),
        __('Referral program') => __('Each customer has a personal link to invite others; when the invited person makes their first purchase, both get their reward.').$in('referrals'),
        __('API and webhooks') => __('REST API and webhook notifications to connect a point-of-sale system or an online store and add stamps or points without scanning. There are no ready-made connectors for specific point-of-sale systems.').$in('api'),
    ];
?>
<?php echo $__env->make('partials.seo-llms', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

## <?php echo __('Features in detail'); ?>


<?php $__currentLoopData = $features; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $title => $text): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
### <?php echo $title; ?>


<?php echo $text; ?>


<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
## <?php echo __('Step-by-step guides'); ?>


<?php $__currentLoopData = \App\Support\Guides::all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $slug => $guide): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
### <?php echo __($guide['title']); ?>


<?php echo __($guide['intro']); ?> <?php echo __('Guide: :url', ['url' => route('guides.show', $slug)]); ?>


<?php $__currentLoopData = $guide['steps']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $step): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<?php echo $i + 1; ?>. <?php echo __($step); ?>

<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<?php if($guide['note'] ?? null): ?>

<?php echo __('Note: :text', ['text' => __($guide['note'])]); ?>

<?php endif; ?>

<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
## <?php echo __('Frequently asked questions'); ?>


<?php $__currentLoopData = \App\Support\Faq::all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $faq): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
### <?php echo __($faq[0]); ?>


<?php echo __($faq[1]); ?>


<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<?php /**PATH /var/www/fidelia/resources/views/partials/seo-llms-full.blade.php ENDPATH**/ ?>