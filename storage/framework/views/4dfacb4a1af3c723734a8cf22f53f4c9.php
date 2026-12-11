
<fieldset data-step="programa" hidden class="cr-step">
    <legend class="cr-legend" tabindex="-1"><?php echo e(__('Earning rules')); ?></legend>
    <p class="cr-sub"><?php echo e(__('Decide when your customer earns and what reward is waiting at the end.')); ?></p>
    <div class="grid gap-3" data-only="stamps" data-error-for="earn_mode">
        <label class="cr-choice cr-choice--outline">
            <input type="radio" name="cr_earn" value="purchase" data-k="earn_mode" class="sr-only">
            <span class="block font-semibold"><?php echo e(__('Per visit or purchase (recommended)')); ?></span>
            <span class="cr-muted block text-sm"><?php echo e(__('Every time they come in and pay, they get the same number of stamps, no matter the amount.')); ?></span>
        </label>
        <label class="cr-choice cr-choice--outline">
            <input type="radio" name="cr_earn" value="amount" data-k="earn_mode" class="sr-only">
            <span class="block font-semibold"><?php echo e(__('By amount spent')); ?></span>
            <span class="cr-muted block text-sm"><?php echo e(__('They get a stamp for every set amount they spend (for example, one for every 100).')); ?></span>
        </label>
    </div>
    <div class="grid gap-4 sm:grid-cols-2" data-config-fields></div>
    <div class="grid gap-4 sm:grid-cols-2" data-only="stamps,points">
        <div class="cr-field">
            <label for="cr-reward" class="field-label"><?php echo e(__('Reward name')); ?></label>
            <input id="cr-reward" type="text" class="field-input" data-k="reward_name" maxlength="60">
            <p class="field-help" data-only="stamps"><?php echo e(__('What they get when they complete the card.')); ?></p>
            <p class="field-help" data-only="points"><?php echo e(__('This will be the first reward in your catalog (100 points). We’ll also create “Product of your choice” (250) and “Grand prize” (500); you can edit them in your dashboard.')); ?></p>
        </div>
        <div class="cr-field">
            <label for="cr-reward-kind" class="field-label"><?php echo e(__('Reward type')); ?></label>
            <select id="cr-reward-kind" class="field-input" data-k="reward_kind">
                <?php $__currentLoopData = \App\Onboarding\CreatorCatalog::REWARD_KINDS; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($value); ?>"><?php echo e(__($label)); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
            <p class="field-help"><?php echo e(__('It’s saved as the reward description in your dashboard.')); ?></p>
        </div>
    </div>
    <p class="rounded-xl bg-slate-50 p-3 text-sm text-slate-600" data-only="membership,discount"><?php echo e(__('We create four tiers (Bronze, Silver, Gold and Platinum) based on how much each customer spends. You can adjust them in your dashboard.')); ?></p>
</fieldset>

<fieldset data-step="duracion" hidden class="cr-step">
    <legend class="cr-legend" tabindex="-1"><?php echo e(__('Expiration')); ?></legend>
    <p class="cr-sub"><?php echo e(__('Decide whether earned balances expire when a customer stops coming in.')); ?></p>
    <label class="cr-switch">
        <span><?php echo e(__('Expires after a period of customer inactivity')); ?></span>
        <input type="checkbox" role="switch" data-k="expire_on">
    </label>
    <div class="cr-field" data-show-if="expire_on">
        <label for="cr-expire-days" class="field-label"><?php echo e(__('Days without activity')); ?></label>
        <input id="cr-expire-days" type="number" min="1" max="3650" step="1" inputmode="numeric" class="field-input w-40" data-k="config.expiration_days" data-num>
        <p class="field-help"><?php echo e(__('Counted from their last purchase or redemption. Checked once a day.')); ?></p>
    </div>
    <p class="text-sm text-slate-600" data-show-if="!expire_on"><?php echo e(__('No expiration: earned balances are kept forever.')); ?></p>
</fieldset>

<fieldset data-step="horas" hidden class="cr-step">
    <legend class="cr-legend" tabindex="-1"><?php echo e(__('Happy hours')); ?></legend>
    <p class="cr-sub"><?php echo e(__('Optional. Multiply what customers earn on certain days and times (your business’s local time).')); ?></p>
    <div class="space-y-3" data-list="happy_hours" data-error-for="happy_hours"></div>
    <button type="button" class="cr-add" data-add="happy_hours"><?php echo e(__('+ Add time slot')); ?></button>
    <p class="field-help"><?php echo e(__('Up to 5 time slots. For example, double stamps on Tuesdays from 3 to 5 p.m.')); ?></p>
</fieldset>

<fieldset data-step="mascara" hidden class="cr-step">
    <legend class="cr-legend" tabindex="-1"><?php echo e(__('Country and currency')); ?></legend>
    <p class="cr-sub"><?php echo e(__('They set the phone number format, the currency for amounts and your time zone.')); ?></p>
    <div class="grid gap-4 sm:grid-cols-2">
        <div class="cr-field">
            <label for="cr-country" class="field-label"><?php echo e(__('Country')); ?></label>
            <select id="cr-country" class="field-input" data-k="country">
                <?php $__currentLoopData = $cr['countries']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $code => $country): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($code); ?>"><?php echo e(__($country['name'])); ?> (+<?php echo e($country['dial']); ?>)</option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </div>
        <div class="cr-field">
            <label for="cr-currency" class="field-label"><?php echo e(__('Currency')); ?></label>
            <select id="cr-currency" class="field-input" data-k="currency">
                <?php $__currentLoopData = $cr['currencies']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $code => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($code); ?>"><?php echo e(__($label)); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </div>
    </div>
</fieldset>

<fieldset data-step="ubicacion" hidden class="cr-step">
    <legend class="cr-legend" tabindex="-1"><?php echo e(__('Location')); ?></legend>
    <p class="cr-sub"><?php echo e(__('Your card can show up when the customer walks by your store.')); ?></p>
    <label class="cr-switch">
        <span><?php echo e(__('Show the card near my store')); ?></span>
        <input type="checkbox" role="switch" data-k="location.enabled">
    </label>
    <div class="space-y-3" data-show-if="location.enabled">
        <div class="cr-field">
            <label for="cr-address" class="field-label"><?php echo e(__('Store address')); ?></label>
            <input id="cr-address" type="text" class="field-input" data-k="location.address" maxlength="200" autocomplete="street-address">
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <button type="button" class="cr-add" data-geolocate><?php echo e(__('Use my location')); ?></button>
            <button type="button" class="text-xs font-medium text-slate-600 underline underline-offset-2" data-geo-clear hidden><?php echo e(__('Clear coordinates')); ?></button>
        </div>
        <p class="text-xs text-slate-600" data-geo-status aria-live="polite"></p>
    </div>
    <p class="rounded-xl bg-slate-50 p-3 text-xs text-slate-600"><?php echo e(__('On iPhone, Apple Wallet may suggest your card on the lock screen when the customer is nearby. It isn’t a guaranteed notification, and Android doesn’t do it. You can add more branches from your dashboard.')); ?></p>
</fieldset>

<fieldset data-step="formulario" hidden class="cr-step">
    <legend class="cr-legend" tabindex="-1"><?php echo e(__('Sign-up form')); ?></legend>
    <p class="cr-sub"><?php echo e(__('The details your customer fills in to get their card.')); ?></p>
    <div class="space-y-3" data-list="form_fields" data-error-for="form_fields"></div>
    <button type="button" class="cr-add" data-add="form_fields"><?php echo e(__('+ Add field')); ?></button>
    <p class="field-help"><?php echo e(__('Phone and email identify each customer: if someone signs up with one that’s already registered, no new card is created and the link goes to the contact we already had. Make at least one of the two required. Up to 12 fields.')); ?></p>
</fieldset>

<fieldset data-step="regalos" hidden class="cr-step">
    <legend class="cr-legend" tabindex="-1"><?php echo e(__('Automatic gifts')); ?></legend>
    <p class="cr-sub"><?php echo e(__('They’re credited to the card automatically. 0 = no gift.')); ?></p>
    <div class="grid gap-4 sm:grid-cols-2">
        <div class="cr-field">
            <label for="cr-welcome" class="field-label"><?php echo e(__('On sign-up')); ?> (<span data-unit></span>)</label>
            <input id="cr-welcome" type="number" min="0" max="1000" step="1" inputmode="numeric" class="field-input" data-k="welcome_bonus" data-num>
        </div>
        <div class="cr-field">
            <label for="cr-birthday" class="field-label"><?php echo e(__('On their birthday')); ?> (<span data-unit></span>)</label>
            <input id="cr-birthday" type="number" min="0" max="1000" step="1" inputmode="numeric" class="field-input" data-k="birthday_bonus" data-num>
            <p class="field-help"><?php echo e(__('Only if the customer entered their date of birth.')); ?></p>
        </div>
    </div>
</fieldset>

<fieldset data-step="limites" hidden class="cr-step">
    <legend class="cr-legend" tabindex="-1"><?php echo e(__('Limits')); ?></legend>
    <p class="cr-sub"><?php echo e(__('Optional.')); ?></p>
    <div class="cr-field">
        <label for="cr-limit" class="field-label"><?php echo e(__('Maximum earns per card per day')); ?></label>
        <input id="cr-limit" type="number" min="0" max="100" step="1" inputmode="numeric" class="field-input w-40" data-k="daily_limit" data-num>
        <p class="field-help"><?php echo e(__('0 = no limit. A cap helps prevent mistakes or abuse at the register.')); ?></p>
    </div>
</fieldset>
<?php /**PATH /var/www/fidelia/resources/views/landing/partials/creator-steps-settings.blade.php ENDPATH**/ ?>