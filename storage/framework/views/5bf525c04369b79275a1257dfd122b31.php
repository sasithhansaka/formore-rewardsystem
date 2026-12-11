
<fieldset data-step="tipo" class="cr-step">
    <legend class="cr-legend" tabindex="-1"><?php echo e(__('Start with the program type')); ?></legend>
    <p class="cr-sub"><?php echo e(__('It’s not set in stone: if you change your mind, come back to this step and everything else adjusts.')); ?></p>
    <div class="grid gap-3 sm:grid-cols-2" data-error-for="type">
        <?php $__currentLoopData = $cr['catalog']['types']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $type): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <label class="cr-choice">
                <input type="radio" name="cr_type" value="<?php echo e($key); ?>" data-k="type" class="sr-only">
                <span class="cr-badge <?php echo e($type['goal'] === 'acquire' ? 'cr-badge--acq' : ''); ?>"><?php echo e(__($type['badge'])); ?></span>
                <span class="mt-2 block font-semibold"><?php echo e(__($type['name'])); ?></span>
                <span class="cr-muted mt-1 block text-sm"><?php echo e(__($type['blurb'])); ?></span>
            </label>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
</fieldset>

<fieldset data-step="codigo" hidden class="cr-step">
    <legend class="cr-legend" tabindex="-1"><?php echo e(__('Code type')); ?></legend>
    <p class="cr-sub"><?php echo e(__('It’s the code your team scans at checkout.')); ?></p>
    <div class="grid gap-3" data-error-for="barcode_format">
        <label class="cr-choice cr-choice--outline">
            <input type="radio" name="cr_barcode" value="qr" data-k="barcode_format" class="sr-only">
            <span class="block font-semibold"><?php echo e(__('QR code (recommended)')); ?></span>
            <span class="cr-muted block text-sm"><?php echo e(__('Scans faster with any phone’s camera.')); ?></span>
        </label>
        <label class="cr-choice cr-choice--outline">
            <input type="radio" name="cr_barcode" value="pdf417" data-k="barcode_format" class="sr-only">
            <span class="block font-semibold">PDF417</span>
            <span class="cr-muted block text-sm"><?php echo e(__('A wide barcode, handy if your checkout scanners already use it.')); ?></span>
        </label>
    </div>
</fieldset>

<fieldset data-step="negocio" hidden class="cr-step">
    <legend class="cr-legend" tabindex="-1"><?php echo e(__('Business details')); ?></legend>
    <div class="cr-field">
        <label for="cr-business" class="field-label"><?php echo e(__('Your business name')); ?></label>
        <input id="cr-business" type="text" class="field-input" data-k="business_name" maxlength="80" autocomplete="organization" required>
        <p class="field-help"><?php echo e(__('It goes at the top of the pass, next to your logo.')); ?></p>
    </div>
    <div class="cr-field">
        <label for="cr-card-name" class="field-label"><?php echo e(__('Card name')); ?> <span class="font-normal text-slate-500"><?php echo e(__('(optional)')); ?></span></label>
        <input id="cr-card-name" type="text" class="field-input" data-k="card_name" maxlength="60">
        <p class="field-help"><?php echo e(__('To recognize it in your dashboard, for example “Customer Club”.')); ?></p>
    </div>
</fieldset>

<fieldset data-step="imagenes" hidden class="cr-step">
    <legend class="cr-legend" tabindex="-1"><?php echo e(__('Your logo and images')); ?></legend>
    <p class="cr-sub"><?php echo e(__('Optional. PNG or JPG; you can also upload them later from your dashboard.')); ?></p>
    <?php $__currentLoopData = [
        ['logo', __('Logo'), __('Goes at the top left of the card. At least 160×50 px, up to 1 MB.')],
        ['icon', __('Icon'), __('Square, at least 87×87 px. Shown in notifications and, on Android, inside a circle.')],
        ['strip', __('Strip image'), __('Horizontal (3:1), at least 750×246 px, up to 2 MB. Sits behind the stamps or the balance.')],
    ]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$kind, $label, $help]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="flex items-center gap-4 rounded-2xl p-4 ring-1 ring-slate-200" data-image="<?php echo e($kind); ?>">
            <span class="cr-thumb" data-thumb aria-hidden="true"></span>
            <div class="min-w-0 flex-1" data-error-for="<?php echo e($kind); ?>">
                <p class="font-medium text-slate-900"><?php echo e($label); ?></p>
                <p class="text-xs text-slate-500"><?php echo e($help); ?></p>
                <div class="mt-2 flex flex-wrap items-center gap-2">
                    <label class="cr-add cursor-pointer">
                        <?php echo e(__('Choose image')); ?>

                        <input type="file" accept="image/png,image/jpeg" class="sr-only" data-file="<?php echo e($kind); ?>" aria-label="<?php echo e(__('Choose :item', ['item' => mb_strtolower($label)])); ?>">
                    </label>
                    <button type="button" class="text-sm font-medium text-slate-600 underline underline-offset-2 hover:text-slate-900" data-remove-image="<?php echo e($kind); ?>" hidden><?php echo e(__('Remove')); ?></button>
                </div>
                <p class="mt-1 text-xs text-amber-700" data-image-note hidden><?php echo e(__('Large image: we’ll use it when creating your account, but it won’t be kept if you reload the page.')); ?></p>
            </div>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</fieldset>

<fieldset data-step="sellos" hidden class="cr-step">
    <legend class="cr-legend" tabindex="-1"><?php echo e(__('Your stamps')); ?></legend>
    <fieldset class="cr-field" data-error-for="config.stamps_target">
        <legend class="field-label"><?php echo e(__('Stamps for the reward:')); ?> <span class="font-semibold text-[#0F172A]" data-text="config.stamps_target"></span></legend>
        <div class="grid grid-cols-6 gap-1.5 sm:grid-cols-10">
            <?php for($n = 1; $n <= 30; $n++): ?>
                <label class="cr-num">
                    <input type="radio" name="cr_target" value="<?php echo e($n); ?>" data-k="config.stamps_target" data-num class="sr-only" <?php if($n < 2): echo 'disabled'; endif; ?>>
                    <span><?php echo e($n); ?></span>
                </label>
            <?php endfor; ?>
        </div>
        <p class="field-help"><?php echo e(__('At least 2 stamps.')); ?></p>
    </fieldset>
    <div class="cr-field" data-error-for="stamp_icon_active">
        <p class="field-label" id="cr-icon-on"><?php echo e(__('Filled stamp icon')); ?></p>
        <div class="grid grid-cols-6 gap-2 sm:grid-cols-8" role="radiogroup" aria-labelledby="cr-icon-on" data-icon-gallery="stamp_icon_active"></div>
    </div>
    <div class="cr-field" data-error-for="stamp_icon_inactive">
        <p class="field-label" id="cr-icon-off"><?php echo e(__('Empty stamp icon')); ?></p>
        <div class="grid grid-cols-6 gap-2 sm:grid-cols-8" role="radiogroup" aria-labelledby="cr-icon-off" data-icon-gallery="stamp_icon_inactive"></div>
    </div>
</fieldset>

<fieldset data-step="colores" hidden class="cr-step">
    <legend class="cr-legend" tabindex="-1"><?php echo e(__('Colors')); ?></legend>
    <p class="cr-sub"><?php echo e(__('Use the picker or paste your brand’s hex code (#RRGGBB).')); ?></p>
    <div class="divide-y divide-slate-100">
        <?php $__currentLoopData = [
            ['background_color', __('Card background'), null],
            ['foreground_color', __('Text'), null],
            ['label_color', __('Labels'), null],
            ['stamp_area_color', __('Background behind the stamps'), 'stamps'],
            ['stamp_bg_color', __('Background of each stamp'), 'stamps'],
            ['stamp_border_color', __('Stamp outline'), 'stamps'],
            ['stamp_active_color', __('Filled stamp'), 'stamps'],
            ['stamp_inactive_color', __('Empty stamp'), 'stamps'],
        ]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$key, $label, $only]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <div class="cr-field flex flex-wrap items-center gap-3 py-2.5" <?php if($only): ?> data-only="<?php echo e($only); ?>" <?php endif; ?>>
                <label for="cr-c-<?php echo e($key); ?>" class="min-w-0 flex-1 text-sm text-slate-700"><?php echo e($label); ?></label>
                <input type="color" data-k="colors.<?php echo e($key); ?>" class="h-10 w-12 cursor-pointer rounded-lg border border-slate-200 bg-white p-1" aria-label="<?php echo e(__(':label: color picker', ['label' => $label])); ?>">
                <input id="cr-c-<?php echo e($key); ?>" type="text" data-k="colors.<?php echo e($key); ?>" data-hex maxlength="7" spellcheck="false" autocomplete="off" class="field-input w-28 font-mono uppercase">
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
</fieldset>

<fieldset data-step="miembro" hidden class="cr-step">
    <legend class="cr-legend" tabindex="-1"><?php echo e(__('Member name')); ?></legend>
    <p class="cr-sub"><?php echo e(__('On a membership, the card can show the name of the person who uses it.')); ?></p>
    <label class="cr-switch">
        <span><?php echo e(__('Show the name on the card')); ?></span>
        <input type="checkbox" role="switch" data-k="member.show">
    </label>
    <div class="cr-field" data-show-if="member.show">
        <label for="cr-member-label" class="field-label"><?php echo e(__('Label')); ?></label>
        <input id="cr-member-label" type="text" class="field-input" data-k="member.label" maxlength="20">
        <p class="field-help"><?php echo e(__('For example “Member” or “Partner”. Up to 20 characters.')); ?></p>
    </div>
</fieldset>

<fieldset data-step="campos" hidden class="cr-step">
    <legend class="cr-legend" tabindex="-1"><?php echo e(__('Details shown on the card')); ?></legend>
    <p class="cr-sub"><?php echo e(__('Two details your customer sees at a glance.')); ?></p>
    <?php $__currentLoopData = ['field_1' => __('Detail :n', ['n' => 1]), 'field_2' => __('Detail :n', ['n' => 2])]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $title): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="space-y-3 rounded-2xl p-4 ring-1 ring-slate-200">
            <p class="font-medium text-slate-900"><?php echo e($title); ?></p>
            <?php if($key === 'field_1'): ?>
                <p class="rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600" data-only="membership" data-show-if="member.show"><?php echo e(__('On your membership this detail shows the member’s name (you can change it in the previous step).')); ?></p>
            <?php endif; ?>
            <div class="grid gap-3 sm:grid-cols-2">
                <div class="cr-field">
                    <label for="cr-<?php echo e($key); ?>-source" class="field-label"><?php echo e(__('What to show')); ?></label>
                    <select id="cr-<?php echo e($key); ?>-source" class="field-input" data-k="<?php echo e($key); ?>.source">
                        <?php $__currentLoopData = $cr['sources']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($value); ?>"><?php echo e(__($label)); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
                <div class="cr-field">
                    <label for="cr-<?php echo e($key); ?>-label" class="field-label"><?php echo e(__('Label')); ?></label>
                    <input id="cr-<?php echo e($key); ?>-label" type="text" class="field-input" data-k="<?php echo e($key); ?>.label" maxlength="20">
                    <p class="field-help"><?php echo e(__('Up to 20 characters.')); ?></p>
                </div>
            </div>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</fieldset>
<?php /**PATH /var/www/fidelia/resources/views/landing/partials/creator-steps-design.blade.php ENDPATH**/ ?>