
<fieldset data-step="textos" hidden class="cr-step">
    <legend class="cr-legend" tabindex="-1"><?php echo e(__('Card text')); ?></legend>
    <p class="cr-sub"><?php echo e(__('Shown on the back of the pass.')); ?></p>
    <div class="cr-field">
        <label for="cr-description" class="field-label"><?php echo e(__('Description')); ?></label>
        <textarea id="cr-description" rows="2" maxlength="500" class="field-input" data-k="description"></textarea>
    </div>
    <div class="cr-field">
        <label for="cr-how" class="field-label"><?php echo e(__('How to earn')); ?></label>
        <textarea id="cr-how" rows="2" maxlength="300" class="field-input" data-k="how_to_earn"></textarea>
    </div>
    <div class="cr-field">
        <label for="cr-reward-text" class="field-label"><?php echo e(__('What they get')); ?></label>
        <textarea id="cr-reward-text" rows="2" maxlength="300" class="field-input" data-k="reward_text"></textarea>
    </div>
</fieldset>

<fieldset data-step="mensajes" hidden class="cr-step">
    <legend class="cr-legend" tabindex="-1"><?php echo e(__('Automatic notifications')); ?></legend>
    <p class="cr-sub"><?php echo e(__('They arrive as a pass notification in your customer’s Wallet. Leave them blank to skip them.')); ?></p>
    <div class="cr-field">
        <label for="cr-msg-earned" class="field-label"><?php echo e(__('When they earn')); ?></label>
        <textarea id="cr-msg-earned" rows="2" maxlength="200" class="field-input" data-k="messages.earned"></textarea>
        <p class="field-help"><?php echo e(__('You can use {name} and {missing} (what’s left until the reward).')); ?></p>
    </div>
    <div class="cr-field" data-only="stamps,points">
        <label for="cr-msg-reward" class="field-label"><?php echo e(__('When they have a reward available')); ?></label>
        <textarea id="cr-msg-reward" rows="2" maxlength="200" class="field-input" data-k="messages.reward"></textarea>
    </div>
    <p class="rounded-xl bg-slate-50 p-3 text-xs text-slate-600"><?php echo e(__('Sent on plans with automations. Google Wallet shows at most 3 notifications per pass every 24 hours.')); ?></p>
</fieldset>

<fieldset data-step="canje" hidden class="cr-step">
    <legend class="cr-legend" tabindex="-1"><?php echo e(__('Milestone rewards')); ?></legend>
    <div class="cr-field">
        <label for="cr-milestones" class="field-label"><?php echo e(__('Rewards at these stamps')); ?> <span class="font-normal text-slate-500"><?php echo e(__('(optional)')); ?></span></label>
        <input id="cr-milestones" type="text" inputmode="numeric" maxlength="40" placeholder="5,10" class="field-input" data-k="milestones">
        <p class="field-help"><?php echo e(__('With “5,10” your customer gets a reward at stamp 5 and another at 10. The reward for completing the card is always included; blank = only when the card is complete.')); ?></p>
    </div>
</fieldset>

<fieldset data-step="enlaces" hidden class="cr-step">
    <legend class="cr-legend" tabindex="-1"><?php echo e(__('Links')); ?></legend>
    <p class="cr-sub"><?php echo e(__('They appear on the back: WhatsApp, Instagram, your website…')); ?></p>
    <div class="space-y-3" data-list="links" data-error-for="links"></div>
    <button type="button" class="cr-add" data-add="links"><?php echo e(__('+ Add link')); ?></button>
    <p class="field-help"><?php echo e(__('Up to 5. They must start with https://')); ?></p>
</fieldset>

<fieldset data-step="referidos" hidden class="cr-step">
    <legend class="cr-legend" tabindex="-1"><?php echo e(__('Referral program')); ?></legend>
    <label class="cr-switch">
        <span><?php echo e(__('Turn on referrals')); ?></span>
        <input type="checkbox" role="switch" data-k="referral_enabled">
    </label>
    <p class="text-sm text-slate-600"><?php echo e(__('Each customer gets a code to invite friends. Both earn a reward when the invited friend makes their first purchase. You can adjust it in your dashboard; it works on plans that include “Referral program”.')); ?></p>
</fieldset>

<fieldset data-step="terminos" hidden class="cr-step">
    <legend class="cr-legend" tabindex="-1"><?php echo e(__('Terms of use')); ?></legend>
    <label class="cr-switch">
        <span><?php echo e(__('Show terms of use')); ?></span>
        <input type="checkbox" role="switch" data-k="terms_enabled">
    </label>
    <div class="space-y-4" data-show-if="terms_enabled">
        <div class="cr-field">
            <label for="cr-terms" class="field-label"><?php echo e(__('Terms')); ?></label>
            <textarea id="cr-terms" rows="6" maxlength="3000" class="field-input" data-k="terms"></textarea>
        </div>
        <div class="cr-field">
            <label for="cr-terms-url" class="field-label"><?php echo e(__('Link to your full terms')); ?> <span class="font-normal text-slate-500"><?php echo e(__('(optional)')); ?></span></label>
            <input id="cr-terms-url" type="url" inputmode="url" maxlength="255" placeholder="https://" class="field-input" data-k="terms_url">
        </div>
    </div>
</fieldset>
<?php /**PATH /var/www/fidelia/resources/views/landing/partials/creator-steps-info.blade.php ENDPATH**/ ?>