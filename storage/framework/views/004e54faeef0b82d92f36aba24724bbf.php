
<div class="cr-phone" role="group" aria-label="<?php echo e(__('Preview of your card')); ?>">
    <div class="cr-phone__notch" aria-hidden="true"></div>
    <div class="cr-phone__screen">
        <div id="cr-pane-apple" role="tabpanel" aria-labelledby="cr-tab-apple" data-pane="apple" class="cr-pane cr-pane--wallet">
            <div class="cr-status" aria-hidden="true"><span>9:41</span><span>●●●</span></div>
            <div class="cr-walletbar" aria-hidden="true"><span><?php echo e(__('Done')); ?></span><span>•••</span></div>
            <div data-view="apple"></div>
        </div>
        <div id="cr-pane-android" role="tabpanel" aria-labelledby="cr-tab-android" data-pane="android" class="cr-pane cr-pane--android" hidden>
            <div class="cr-status" aria-hidden="true"><span>9:41</span><span>●●●</span></div>
            <div class="cr-androidbar"><span aria-hidden="true">←</span><span class="truncate" data-text="business_name"></span><span aria-hidden="true">⋮</span></div>
            <div data-view="android"></div>
        </div>
        <div id="cr-pane-notice" role="tabpanel" aria-labelledby="cr-tab-notice" data-pane="notice" class="cr-pane cr-pane--lock" hidden>
            <p class="cr-lock__time" aria-hidden="true">9:41</p>
            <p class="cr-lock__date" data-lock-date></p>
            <div data-view="notice"></div>
        </div>
        <div id="cr-pane-back" role="tabpanel" aria-labelledby="cr-tab-back" data-pane="back" class="cr-pane cr-pane--wallet" hidden>
            <div class="cr-status" aria-hidden="true"><span>9:41</span><span>●●●</span></div>
            <div class="cr-walletbar" aria-hidden="true"><span><?php echo e(__('Done')); ?></span><span>•••</span></div>
            <div data-view="back"></div>
        </div>
    </div>
</div>

<div class="mt-5 flex flex-wrap justify-center gap-2" role="tablist" aria-label="<?php echo e(__('How the card looks')); ?>" data-tablist>
    <button type="button" role="tab" id="cr-tab-apple" aria-controls="cr-pane-apple" aria-selected="true" data-tab="apple" class="cr-tab">
        <span class="cr-tab__dot bg-gradient-to-br from-slate-700 to-slate-900" aria-hidden="true"></span>Apple
    </button>
    <button type="button" role="tab" id="cr-tab-android" aria-controls="cr-pane-android" aria-selected="false" tabindex="-1" data-tab="android" class="cr-tab">
        <span class="cr-tab__dot bg-gradient-to-br from-sky-500 via-amber-400 to-rose-500" aria-hidden="true"></span>Android
    </button>
    <button type="button" role="tab" id="cr-tab-notice" aria-controls="cr-pane-notice" aria-selected="false" tabindex="-1" data-tab="notice" class="cr-tab"><?php echo e(__('Lock screen')); ?></button>
    <button type="button" role="tab" id="cr-tab-back" aria-controls="cr-pane-back" aria-selected="false" tabindex="-1" data-tab="back" class="cr-tab"><?php echo e(__('Back of card')); ?></button>
</div>
<p class="mx-auto mt-3 max-w-xs text-center text-xs text-slate-500"><?php echo e(__('Approximate preview: Apple and Google render the card in their own style.')); ?></p>


<template data-qr><img src="<?php echo e($cr['qr']); ?>" alt="" class="cr-qr" width="160" height="160"></template>
<?php /**PATH /var/www/fidelia/resources/views/landing/partials/creator-preview.blade.php ENDPATH**/ ?>