
<?php
    $bg = $program->designValue('background_color');
    $fg = $program->designValue('foreground_color');

    // Campos: los que definió el comercio (config.form_fields) o los de siempre. Misma forma para pintarlos en un solo bucle.
    $types = ['first_name' => ['text', 'given-name'], 'last_name' => ['text', 'family-name'], 'phone' => ['tel', 'tel'], 'email' => ['email', 'email'],
        'birthday' => ['date', 'bday'], 'text' => ['text', 'off'], 'number' => ['number', 'off'], 'date' => ['date', 'off'], 'url' => ['url', 'url']];
    $fields = ! empty($formFields)
        ? array_map(fn ($f) => ['name' => 'f['.$f['key'].']', 'key' => 'f.'.$f['key'], 'id' => 'ff_'.$f['key'], 'label' => $f['label'],
            'type' => $types[$f['type']][0], 'auto' => $types[$f['type']][1], 'required' => ! empty($f['required']), 'kind' => $f['type']], $formFields)
        : [
            ['name' => 'name', 'key' => 'name', 'id' => 'f_name', 'label' => __('Full name'), 'type' => 'text', 'auto' => 'name', 'required' => true, 'kind' => 'text'],
            ['name' => 'phone', 'key' => 'phone', 'id' => 'f_phone', 'label' => __('Phone'), 'type' => 'tel', 'auto' => 'tel', 'required' => true, 'kind' => 'phone'],
            ['name' => 'email', 'key' => 'email', 'id' => 'f_email', 'label' => __('Email'), 'type' => 'email', 'auto' => 'email', 'required' => false, 'kind' => 'email',
                'help' => __('Helps you recover your card if you change phones.')],
            ['name' => 'birthday', 'key' => 'birthday', 'id' => 'f_birthday', 'label' => __('Date of birth'), 'type' => 'date', 'auto' => 'bday', 'required' => false, 'kind' => 'birthday'],
        ];
    $input = 'block h-12 w-full appearance-none rounded-xl border-0 bg-slate-50 px-4 text-base text-slate-900 ring-1 ring-inset ring-slate-200 transition '
        .'placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-inset focus:ring-(--tenant) aria-[invalid=true]:bg-red-50/40 aria-[invalid=true]:ring-red-400';
    $consents = [
        ['accept_terms', __('I accept the program terms and the processing of my data to manage my card.'), true],
        ['marketing_whatsapp', __('I want to receive promotions by WhatsApp'), false],
        ['marketing_email', __('I want to receive promotions by email'), false],
    ];
?>
<?php if (isset($component)) { $__componentOriginal8c0e86a062c1c5bb6d0e151b7076f3fd = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal8c0e86a062c1c5bb6d0e151b7076f3fd = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.layouts.public','data' => ['tenant' => $tenant,'title' => $program->name,'color' => $bg,'bare' => true]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('layouts.public'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['tenant' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($tenant),'title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($program->name),'color' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($bg),'bare' => true]); ?>
    <section class="px-6 pb-14 pt-8 text-center sm:rounded-t-3xl" style="background: <?php echo e($bg); ?>; color: <?php echo e($fg); ?>">
        <div class="flex items-center justify-center gap-2.5">
            <?php if (isset($component)) { $__componentOriginalfc993e43630e2426e64afdc16ce21265 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalfc993e43630e2426e64afdc16ce21265 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.tenant-logo','data' => ['tenant' => $tenant,'class' => 'size-11 ring-1 ring-white/25']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.tenant-logo'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['tenant' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($tenant),'class' => 'size-11 ring-1 ring-white/25']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalfc993e43630e2426e64afdc16ce21265)): ?>
<?php $attributes = $__attributesOriginalfc993e43630e2426e64afdc16ce21265; ?>
<?php unset($__attributesOriginalfc993e43630e2426e64afdc16ce21265); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalfc993e43630e2426e64afdc16ce21265)): ?>
<?php $component = $__componentOriginalfc993e43630e2426e64afdc16ce21265; ?>
<?php unset($__componentOriginalfc993e43630e2426e64afdc16ce21265); ?>
<?php endif; ?>
            <span class="text-left text-sm font-semibold leading-tight"><?php echo e($tenant->name); ?></span>
        </div>
        <p class="mt-7 text-[11px] font-semibold uppercase tracking-[0.18em] opacity-75"><?php echo e(__($program->typeLabel())); ?></p>
        <h1 class="mt-1.5 text-[1.75rem] font-bold leading-tight tracking-tight"><?php echo e($program->name); ?></h1>
        <?php if($program->description): ?><p class="mx-auto mt-2 max-w-xs text-[15px] leading-snug opacity-90"><?php echo e($program->description); ?></p><?php endif; ?>
        <?php if($program->welcome_bonus > 0 && in_array($program->type, ['stamps', 'points'])): ?>
            <p class="mt-4 inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3.5 py-1.5 text-sm font-medium ring-1 ring-white/20">🎁 <?php echo e(__('Welcome gift: :gift', ['gift' => $program->engine()->formatUnits($program->welcome_bonus)])); ?></p>
        <?php endif; ?>
    </section>

    <div class="relative -mt-7 rounded-t-[1.75rem] bg-white px-5 pb-8 pt-7 shadow-[0_-16px_40px_-28px_rgba(15,23,42,.5)] sm:rounded-3xl sm:px-7 sm:ring-1 sm:ring-slate-200">
        <?php if (isset($component)) { $__componentOriginalfc2c53cdc76e51152b8f2296be83e0da = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalfc2c53cdc76e51152b8f2296be83e0da = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.flash','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.flash'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalfc2c53cdc76e51152b8f2296be83e0da)): ?>
<?php $attributes = $__attributesOriginalfc2c53cdc76e51152b8f2296be83e0da; ?>
<?php unset($__attributesOriginalfc2c53cdc76e51152b8f2296be83e0da); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalfc2c53cdc76e51152b8f2296be83e0da)): ?>
<?php $component = $__componentOriginalfc2c53cdc76e51152b8f2296be83e0da; ?>
<?php unset($__componentOriginalfc2c53cdc76e51152b8f2296be83e0da); ?>
<?php endif; ?>
        <?php if(! $available): ?>
            <div class="py-6 text-center">
                <p class="text-lg font-semibold text-slate-900"><?php echo e(__('This program is not available right now.')); ?></p>
                <p class="mt-1 text-slate-600"><?php echo e(__('Ask the staff at :business.', ['business' => $tenant->name])); ?></p>
            </div>
        <?php else: ?>
            <h2 class="text-xl font-semibold tracking-tight text-slate-900"><?php echo e(__('Get your card')); ?></h2>
            <p class="mt-1 text-[15px] text-slate-600"><?php echo e(__('Fill in your details and save it on your phone.')); ?></p>

            <form method="POST" action="<?php echo e(url()->full()); ?>" class="mt-6 space-y-5">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="ref" value="<?php echo e(old('ref', $ref)); ?>">
                <div class="hidden" aria-hidden="true"><label><?php echo e(__('Do not fill in')); ?> <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

                <?php $__currentLoopData = $fields; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $f): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div>
                        <label for="<?php echo e($f['id']); ?>" class="mb-1.5 block text-sm font-medium text-slate-800">
                            <?php echo e($f['label']); ?> <?php if($f['required']): ?><span class="text-red-500" aria-hidden="true">*</span><?php else: ?><span class="font-normal text-slate-500"><?php echo e(__('(optional)')); ?></span><?php endif; ?>
                        </label>
                        <input id="<?php echo e($f['id']); ?>" name="<?php echo e($f['name']); ?>" type="<?php echo e($f['type']); ?>" value="<?php echo e(old($f['key'])); ?>" autocomplete="<?php echo e($f['auto']); ?>" class="<?php echo e($input); ?>"
                               <?php if($f['required']): ?> required <?php endif; ?>
                               <?php if($f['kind'] === 'phone'): ?> inputmode="tel" placeholder="<?php echo e(\App\Onboarding\CreatorCatalog::phonePlaceholder($tenant->country)); ?>" maxlength="20" <?php endif; ?>
                               <?php if($f['kind'] === 'number'): ?> step="any" inputmode="decimal" <?php endif; ?>
                               <?php if($f['type'] === 'date'): ?> max="<?php echo e(now()->toDateString()); ?>" <?php endif; ?>
                               <?php if($f['key'] === 'name'): ?> maxlength="120" autocapitalize="words" <?php endif; ?>
                               <?php $__errorArgs = [$f['key']];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> aria-invalid="true" aria-describedby="<?php echo e($f['id']); ?>_error" <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>>
                        <?php $__errorArgs = [$f['key']];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                            <p id="<?php echo e($f['id']); ?>_error" class="mt-1.5 text-sm font-medium text-red-600"><?php echo e($message); ?></p>
                        <?php else: ?>
                            <?php if($f['kind'] === 'birthday' && $program->birthday_bonus): ?>
                                <p class="mt-1.5 text-sm text-slate-500"><?php echo e(__('We give you a gift on your birthday.')); ?></p>
                            <?php elseif($f['help'] ?? null): ?>
                                <p class="mt-1.5 text-sm text-slate-500"><?php echo e($f['help']); ?></p>
                            <?php endif; ?>
                        <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

                <fieldset class="space-y-2.5 pt-1">
                    <legend class="sr-only"><?php echo e(__('Your permissions')); ?></legend>
                    <?php $__currentLoopData = $consents; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$name, $label, $required]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div>
                            <input type="hidden" name="<?php echo e($name); ?>" value="0">
                            <label class="flex cursor-pointer items-start gap-3 rounded-xl p-3 ring-1 ring-inset transition has-checked:bg-slate-50 <?php echo e($errors->has($name) ? 'ring-red-400' : 'ring-slate-200'); ?>">
                                <input type="checkbox" name="<?php echo e($name); ?>" value="1" <?php if(old($name)): echo 'checked'; endif; ?> <?php if($required): ?> required <?php endif; ?>
                                       class="mt-0.5 size-5 shrink-0 accent-(--tenant)" <?php $__errorArgs = [$name];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> aria-invalid="true" aria-describedby="<?php echo e($name); ?>_error" <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>>
                                <span class="text-[15px] leading-snug text-slate-700"><?php echo e($label); ?> <?php if (! ($required)): ?><span class="text-slate-500"><?php echo e(__('(optional)')); ?></span><?php endif; ?></span>
                            </label>
                            <?php $__errorArgs = [$name];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p id="<?php echo e($name); ?>_error" class="mt-1.5 text-sm font-medium text-red-600"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </fieldset>

                <?php if($program->terms): ?>
                    <details class="group rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-600">
                        <summary class="flex cursor-pointer list-none items-center justify-between font-medium text-slate-800"><?php echo e(__('View program terms')); ?> <span class="transition group-open:rotate-45" aria-hidden="true">+</span></summary>
                        <p class="mt-2 whitespace-pre-line"><?php echo e($program->terms); ?></p>
                    </details>
                <?php endif; ?>

                <button class="flex h-14 w-full items-center justify-center rounded-2xl text-base font-semibold shadow-lg shadow-slate-900/15 transition active:scale-[.99] disabled:opacity-60"
                        style="background: <?php echo e($bg); ?>; color: <?php echo e($fg); ?>"><?php echo e(__('Get my card')); ?></button>

                <p class="text-center text-sm text-slate-500"><?php echo e(__('Works with Apple Wallet and Google Wallet.')); ?><br><?php echo e(__('No app download needed.')); ?></p>
                <?php if($url = $tenant->setting('privacy_policy_url')): ?>
                    <p class="text-center text-xs text-slate-500"><?php echo __('See the <a href=":url" class="underline" target="_blank" rel="noopener">privacy policy of :business</a>.', ['url' => e($url), 'business' => e($tenant->name)]); ?></p>
                <?php endif; ?>
            </form>
        <?php endif; ?>
    </div>
    <p class="mt-6 text-center text-sm"><a href="<?php echo e(route('public.recover', $tenant)); ?>" class="font-medium text-slate-600 underline underline-offset-4"><?php echo e(__('Already have a card? Recover it')); ?></a></p>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal8c0e86a062c1c5bb6d0e151b7076f3fd)): ?>
<?php $attributes = $__attributesOriginal8c0e86a062c1c5bb6d0e151b7076f3fd; ?>
<?php unset($__attributesOriginal8c0e86a062c1c5bb6d0e151b7076f3fd); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal8c0e86a062c1c5bb6d0e151b7076f3fd)): ?>
<?php $component = $__componentOriginal8c0e86a062c1c5bb6d0e151b7076f3fd; ?>
<?php unset($__componentOriginal8c0e86a062c1c5bb6d0e151b7076f3fd); ?>
<?php endif; ?>
<?php /**PATH /var/www/fidelia/resources/views/public/enroll.blade.php ENDPATH**/ ?>