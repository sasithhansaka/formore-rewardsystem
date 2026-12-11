<?php
    // Panel lateral (<dialog> a la derecha). resources/js/locations.js lo abre, envía por AJAX y reemplaza las tablas.
    $panel = 'fixed inset-y-0 right-0 left-auto m-0 h-dvh max-h-dvh w-full max-w-md overflow-y-auto bg-white p-0 text-left shadow-2xl backdrop:bg-slate-900/40';
    $errorP = 'field-error hidden';
?>
<?php if (isset($component)) { $__componentOriginalc8c9fd5d7827a77a31381de67195f0c3 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalc8c9fd5d7827a77a31381de67195f0c3 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.layouts.admin','data' => ['title' => __('Countries & currencies')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('layouts.admin'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Countries & currencies'))]); ?>
    <?php if (isset($component)) { $__componentOriginal91a231a9270579fa1ae9246bd51fb785 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal91a231a9270579fa1ae9246bd51fb785 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.page-header','data' => ['title' => __('Countries & currencies'),'description' => __('The countries and currencies businesses can choose in their settings and in the card creator. The country sets the phone format and the default time zone; the currency is used for amounts, rewards and reports.')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.page-header'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Countries & currencies')),'description' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('The countries and currencies businesses can choose in their settings and in the card creator. The country sets the phone format and the default time zone; the currency is used for amounts, rewards and reports.'))]); ?>
         <?php $__env->slot('actions', null, []); ?> 
            <button type="button" class="btn-secondary" data-location-new="currency"><?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => 'plus','class' => 'size-4']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'plus','class' => 'size-4']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $attributes = $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $component = $__componentOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?> <?php echo e(__('Add currency')); ?></button>
            <button type="button" class="btn-primary" data-location-new="country"><?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => 'plus','class' => 'size-4']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'plus','class' => 'size-4']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $attributes = $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $component = $__componentOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?> <?php echo e(__('Add country')); ?></button>
         <?php $__env->endSlot(); ?>
     <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal91a231a9270579fa1ae9246bd51fb785)): ?>
<?php $attributes = $__attributesOriginal91a231a9270579fa1ae9246bd51fb785; ?>
<?php unset($__attributesOriginal91a231a9270579fa1ae9246bd51fb785); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal91a231a9270579fa1ae9246bd51fb785)): ?>
<?php $component = $__componentOriginal91a231a9270579fa1ae9246bd51fb785; ?>
<?php unset($__componentOriginal91a231a9270579fa1ae9246bd51fb785); ?>
<?php endif; ?>

    <div data-locations>
        <div id="location-status" class="mb-5 space-y-3 empty:hidden" role="status" aria-live="polite"></div>
        <div id="location-tables"><?php echo $__env->make('admin.partials.locations-tables', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
    </div>

    <dialog id="location-panel" class="<?php echo e($panel); ?>" aria-labelledby="location-panel-title">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
            <h2 id="location-panel-title" class="font-semibold text-slate-900"></h2>
            <button type="button" data-dialog-close class="text-slate-400 hover:text-slate-700" aria-label="<?php echo e(__('Close')); ?>"><?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => 'x','class' => 'size-5']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'x','class' => 'size-5']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $attributes = $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $component = $__componentOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?></button>
        </div>

        <form method="POST" action="<?php echo e(route('admin.locations.countries.store')); ?>" data-location-form="country" data-no-lock class="grid gap-4 p-5" hidden
              data-store="<?php echo e(route('admin.locations.countries.store')); ?>" data-title-new="<?php echo e(__('Add a country')); ?>" data-title-edit="<?php echo e(__('Edit country :code')); ?>">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="_method" value="POST">
            <div>
                <label for="lc_code" class="field-label"><?php echo e(__('ISO code')); ?> <span class="text-red-500" aria-hidden="true">*</span></label>
                <input id="lc_code" name="code" maxlength="2" placeholder="CA" required class="field-input uppercase">
                <p class="field-help"><?php echo e(__('2 letters (ISO 3166).')); ?></p><p data-error="code" class="<?php echo e($errorP); ?>"></p>
            </div>
            <div>
                <label for="lc_name" class="field-label"><?php echo e(__('Name')); ?> <span class="text-red-500" aria-hidden="true">*</span></label>
                <input id="lc_name" name="name" maxlength="60" placeholder="Canada" required class="field-input">
                <p data-error="name" class="<?php echo e($errorP); ?>"></p>
            </div>
            <div>
                <label for="lc_currency" class="field-label"><?php echo e(__('Currency')); ?> <span class="text-red-500" aria-hidden="true">*</span></label>
                <select id="lc_currency" name="currency" required class="field-input" data-currency-options>
                    <?php $__currentLoopData = $currencies; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $code => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($code); ?>"><?php echo e(__($label)); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
                <p data-error="currency" class="<?php echo e($errorP); ?>"></p>
            </div>
            <div>
                <label for="lc_timezone" class="field-label"><?php echo e(__('Time zone')); ?> <span class="text-red-500" aria-hidden="true">*</span></label>
                <select id="lc_timezone" name="timezone" required class="field-input">
                    <option value=""><?php echo e(__('Choose a time zone')); ?></option>
                    <?php $__currentLoopData = $zones; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $zone => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($zone); ?>"><?php echo e($label); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
                <p data-error="timezone" class="<?php echo e($errorP); ?>"></p>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="lc_dial" class="field-label"><?php echo e(__('Calling code')); ?> <span class="text-red-500" aria-hidden="true">*</span></label>
                    <input id="lc_dial" name="dial" maxlength="5" placeholder="1" inputmode="numeric" required class="field-input">
                    <p class="field-help"><?php echo e(__('Without + (e.g. 1, 44, 506).')); ?></p><p data-error="dial" class="<?php echo e($errorP); ?>"></p>
                </div>
                <div>
                    <label for="lc_digits" class="field-label"><?php echo e(__('Digits of a local phone number')); ?> <span class="text-red-500" aria-hidden="true">*</span></label>
                    <input id="lc_digits" name="digits" type="number" min="4" max="15" placeholder="10" required class="field-input">
                    <p data-error="digits" class="<?php echo e($errorP); ?>"></p>
                </div>
            </div>
            <p class="field-help -mt-2"><?php echo e(__('Used to complete local numbers with the calling code.')); ?></p>
            <p data-error="_form" class="<?php echo e($errorP); ?>"></p>
            <div class="flex gap-3"><button class="btn-primary"><?php echo e(__('Save')); ?></button><button type="button" data-dialog-close class="btn-secondary"><?php echo e(__('Cancel')); ?></button></div>
        </form>

        <form method="POST" action="<?php echo e(route('admin.locations.currencies.store')); ?>" data-location-form="currency" data-no-lock class="grid gap-4 p-5" hidden
              data-store="<?php echo e(route('admin.locations.currencies.store')); ?>" data-title-new="<?php echo e(__('Add a currency')); ?>" data-title-edit="<?php echo e(__('Edit currency :code')); ?>">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="_method" value="POST">
            <div>
                <label for="lcu_code" class="field-label"><?php echo e(__('ISO code')); ?> <span class="text-red-500" aria-hidden="true">*</span></label>
                <input id="lcu_code" name="currency_code" maxlength="3" placeholder="CAD" required class="field-input uppercase">
                <p class="field-help"><?php echo e(__('3 letters (ISO 4217).')); ?></p><p data-error="currency_code" class="<?php echo e($errorP); ?>"></p>
            </div>
            <div>
                <label for="lcu_name" class="field-label"><?php echo e(__('Name')); ?> <span class="text-red-500" aria-hidden="true">*</span></label>
                <input id="lcu_name" name="currency_name" maxlength="60" placeholder="Canadian dollar" required class="field-input">
                <p class="field-help" data-code-help="<?php echo e(__('It is shown as “Name (:code)”.')); ?>"></p><p data-error="currency_name" class="<?php echo e($errorP); ?>"></p>
            </div>
            <p class="field-help"><?php echo e(__('Add the currency first, then the countries that use it. Plan prices (PayPal) are always charged in USD.')); ?></p>
            <p data-error="_form" class="<?php echo e($errorP); ?>"></p>
            <div class="flex gap-3"><button class="btn-primary"><?php echo e(__('Save')); ?></button><button type="button" data-dialog-close class="btn-secondary"><?php echo e(__('Cancel')); ?></button></div>
        </form>
    </dialog>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalc8c9fd5d7827a77a31381de67195f0c3)): ?>
<?php $attributes = $__attributesOriginalc8c9fd5d7827a77a31381de67195f0c3; ?>
<?php unset($__attributesOriginalc8c9fd5d7827a77a31381de67195f0c3); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalc8c9fd5d7827a77a31381de67195f0c3)): ?>
<?php $component = $__componentOriginalc8c9fd5d7827a77a31381de67195f0c3; ?>
<?php unset($__componentOriginalc8c9fd5d7827a77a31381de67195f0c3); ?>
<?php endif; ?>
<?php /**PATH /var/www/fidelia/resources/views/admin/locations.blade.php ENDPATH**/ ?>