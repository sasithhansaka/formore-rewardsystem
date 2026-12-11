
<?php use \App\Support\Brand; ?>
<?php use \App\Support\Marketing; ?>
<?php
    $name = Brand::name();
    $home = route('landing');
    $plans = Marketing::plans();
    $agencyPlans = Marketing::agencyPlans();
    $trial = Marketing::trialDays();
    $support = platform_setting('support_email');
    $types = [
        'stamps' => __('one stamp per purchase or visit; when the card is complete the customer earns their reward. For frequent purchases with a similar ticket (coffee shops, barbershops, bakeries).'),
        'points' => __('points based on what the customer spends, redeemable for rewards of different value. Rewards those who spend more.'),
        'cashback' => __('a percentage of each purchase comes back as promotional balance for the next visit (not withdrawable as cash).'),
        'discount' => __('instant discount at checkout that moves up a tier as the customer buys more.'),
        'coupon' => __('single-use offer to attract new customers or win back those who have not come in for a while.'),
        'gift_card' => __('balance to give on special dates; whoever receives it arrives at the business as a new customer.'),
        'membership' => __('membership with tiers and benefits for customers who belong to a club (gyms, studios, subscription services).'),
        'visits' => __('prepaid sessions; each visit uses one and the customer sees how many they have left (spas, therapies, classes).'),
    ];
    $line = fn (?string $text) => trim(preg_replace('/\s+/u', ' ', (string) $text));
?>
# <?php echo $line($name); ?>


> <?php echo $line(Brand::description()); ?>


<?php echo __(':name is an online platform (SaaS) for businesses to create and manage loyalty programs with digital cards that their customers save in Apple Wallet (iPhone) or Google Wallet (Android), without installing an app; those who do not use Wallet open their card from a link in the browser. The business designs the card with its logo and colors, its customers sign up by scanning a QR code and the team adds or redeems from a phone browser. It operates from Honduras and the platform is available in Spanish and English; each business sets its country, currency and time zone.', ['name' => $line($name)]); ?>


## <?php echo __('Product'); ?>


- [<?php echo __('Home'); ?>](<?php echo $home; ?>): <?php echo __('what :name is, how it works, card types, features and pricing.', ['name' => $line($name)]); ?>

- [<?php echo __('How it works'); ?>](<?php echo $home; ?>#como): <?php echo __('the business creates the card, the customer saves it in their Wallet with one scan and the team stamps it on every purchase.'); ?>

- [<?php echo __('Card types'); ?>](<?php echo $home; ?>#tipos): <?php echo __('eight types, each for a different goal.'); ?>

- [<?php echo __('Features'); ?>](<?php echo $home; ?>#funciones): <?php echo __('pass messages, branch locations, automations, automatic gifts, web scanner for checkout, customers and RFM segments, referrals, API and webhooks.'); ?>

- [<?php echo __('Frequently asked questions'); ?>](<?php echo $home; ?>#preguntas)

## <?php echo __('Card types'); ?>


<?php $__currentLoopData = $types; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $text): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<?php if($class = config("loyalty.types.$key")): ?>
- <?php echo __(app($class)->label()); ?>: <?php echo $text; ?>

<?php endif; ?>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

## <?php echo __('Plans and pricing'); ?>


<?php if($plans->isEmpty()): ?>
<?php echo __('Current plans are published in [Pricing](:url).', ['url' => $home.'#precios']); ?>

<?php else: ?>
<?php echo __('Monthly prices in :currency. :days-day free trial with no credit card. Paying every 3 months gives a :discount % discount; paying for the year you pay :months months. Details in [Pricing](:url).', ['currency' => $plans->first()->currency, 'days' => $trial, 'discount' => round(Marketing::QUARTER_DISCOUNT * 100), 'months' => Marketing::YEAR_PAID_MONTHS, 'url' => $home.'#precios']); ?>


<?php $__currentLoopData = $plans; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $plan): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
- <?php echo __(':plan: :price per month.', ['plan' => $line($plan->name), 'price' => money($plan->price, $plan->currency)]); ?> <?php echo implode(' · ', array_map(fn ($item) => __($item), Marketing::planHighlights($plan))); ?>.
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<?php endif; ?>

## <?php echo __('Agencies and franchises'); ?>


- [<?php echo __('Plans for agencies'); ?>](<?php echo route('agency'); ?>): <?php echo __('an agency or franchise manages several business sub-accounts from a single panel; each sub-account has its own panel, cards, customers, branches and team. Cards carry the brand of each business; the panel carries the :name brand (it is not white-label).', ['name' => $line($name)]); ?>

<?php $__currentLoopData = $agencyPlans; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $plan): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
- <?php echo __(':plan: :price per month', ['plan' => $line($plan->name), 'price' => money($plan->price, $plan->currency)]); ?><?php echo $plan->limit('subaccounts') ? __(', includes :count sub-accounts', ['count' => $plan->limit('subaccounts')]) : ''; ?><?php echo $plan->limit('extra_subaccount_price') ? __('; additional sub-account: :price per month', ['price' => money($plan->limit('extra_subaccount_price'), $plan->currency)]) : ''; ?>.
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

## <?php echo __('Developers'); ?>


- [<?php echo __('API documentation'); ?>](<?php echo route('docs.api'); ?>): <?php echo __('REST API v1 for customers, cards, purchases, redemptions and webhooks. API keys are created in the business panel (depending on the plan).'); ?>

- [<?php echo __('OpenAPI specification'); ?>](<?php echo url('docs/openapi.json'); ?>): <?php echo __('the API openapi.json file.'); ?>


## <?php echo __('Guides'); ?>


<?php $__currentLoopData = \App\Support\Guides::all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $slug => $guide): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
- [<?php echo __($guide['title']); ?>](<?php echo route('guides.show', $slug); ?>): <?php echo __($guide['intro']); ?>

<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

## <?php echo __('Legal'); ?>


- [<?php echo __('Terms and conditions'); ?>](<?php echo route('legal', 'terminos'); ?>)
- [<?php echo __('Privacy policy'); ?>](<?php echo route('legal', 'privacidad'); ?>)
- [<?php echo __('Cookie policy'); ?>](<?php echo route('legal', 'cookies'); ?>)
- [<?php echo __('Refund policy'); ?>](<?php echo route('legal', 'reembolsos'); ?>)

## <?php echo __('Contact'); ?>


<?php if($support): ?>
- <?php echo __('Support'); ?>: [<?php echo $support; ?>](mailto:<?php echo $support; ?>)
<?php endif; ?>
- <?php echo __('Create a trial account'); ?>: [<?php echo $home; ?>#crear](<?php echo $home; ?>#crear)

## Optional

- [<?php echo __('Full description'); ?>](<?php echo url('llms-full.txt'); ?>): <?php echo __('features in detail, step-by-step guides and answers to frequently asked questions.'); ?>

<?php /**PATH /var/www/fidelia/resources/views/partials/seo-llms.blade.php ENDPATH**/ ?>