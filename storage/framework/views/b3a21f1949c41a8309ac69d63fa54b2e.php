<?php if (isset($component)) { $__componentOriginal5863877a5171c196453bfa0bd807e410 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal5863877a5171c196453bfa0bd807e410 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.layouts.app','data' => ['title' => __('Card design')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('layouts.app'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Card design'))]); ?>
    <?php if (isset($component)) { $__componentOriginal91a231a9270579fa1ae9246bd51fb785 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal91a231a9270579fa1ae9246bd51fb785 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.page-header','data' => ['title' => __('Design: :name', ['name' => $program->name]),'description' => __('Changes show live. When you save, cards already issued in Apple Wallet and Google Wallet are updated.'),'back' => route('app.programs.show', $program)]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.page-header'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Design: :name', ['name' => $program->name])),'description' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Changes show live. When you save, cards already issued in Apple Wallet and Google Wallet are updated.')),'back' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route('app.programs.show', $program))]); ?>
         <?php $__env->slot('actions', null, []); ?> 
            <?php if (isset($component)) { $__componentOriginalab7baa01105b3dfe1e0cf1dfc58879b4 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalab7baa01105b3dfe1e0cf1dfc58879b4 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.badge','data' => ['color' => 'slate']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.badge'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['color' => 'slate']); ?><?php echo e(__('Version :version', ['version' => $program->design_version])); ?> <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalab7baa01105b3dfe1e0cf1dfc58879b4)): ?>
<?php $attributes = $__attributesOriginalab7baa01105b3dfe1e0cf1dfc58879b4; ?>
<?php unset($__attributesOriginalab7baa01105b3dfe1e0cf1dfc58879b4); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalab7baa01105b3dfe1e0cf1dfc58879b4)): ?>
<?php $component = $__componentOriginalab7baa01105b3dfe1e0cf1dfc58879b4; ?>
<?php unset($__componentOriginalab7baa01105b3dfe1e0cf1dfc58879b4); ?>
<?php endif; ?>
            <?php if($program->status !== 'active'): ?>
                <form method="POST" action="<?php echo e(route('app.programs.status', $program)); ?>"><?php echo csrf_field(); ?><input type="hidden" name="status" value="active"><button class="btn-primary"><?php echo e(__('Publish program')); ?></button></form>
            <?php endif; ?>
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

    <?php
        $value = fn ($key, $default = null) => old($key, $program->designValue($key) ?? $default);
        $fileClass = 'block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-brand-700';
        // Mismos valores por defecto que la imagen real de sellos: guardar sin tocar los colores no cambia nada.
        $stampStyle = \App\Wallet\StampStrip::style($program);
        // Se conservan las claves de old() para que cada error (links.{clave}.url) quede en su fila.
        $links = array_filter((array) old('links', $program->designValue('links') ?: [['label' => '', 'url' => '']]), 'is_array');
        $str = fn ($v) => is_scalar($v) ? (string) $v : '';
    ?>

    <div class="grid gap-6 lg:grid-cols-[1fr_380px]">
        <form method="POST" action="<?php echo e(route('app.programs.design', $program)); ?>" enctype="multipart/form-data" data-designer class="min-w-0 space-y-6">
            <?php echo csrf_field(); ?> <?php echo method_field('PUT'); ?>

            <div class="card card-body space-y-4" role="radiogroup" aria-labelledby="code_title">
                <div>
                    <h2 id="code_title" class="font-semibold text-slate-900"><?php echo e(__('Code')); ?></h2>
                    <p class="text-sm text-slate-500"><?php echo e(__('The code your team scans to stamp or redeem.')); ?></p>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <?php $__currentLoopData = ['qr' => [__('QR (recommended)'), __('Square. Any camera and the scanning app can read it.')], 'pdf417' => ['PDF417', __('Elongated. Useful if your register scanners only read this format.')]]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $format => [$title, $text]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-300 p-4 has-checked:border-brand-600 has-checked:ring-1 has-checked:ring-brand-600">
                            <input type="radio" name="barcode_format" value="<?php echo e($format); ?>" data-preview="barcode_format" class="mt-1 size-4 text-brand-600 focus:ring-brand-600" <?php if($value('barcode_format', 'qr') === $format): echo 'checked'; endif; ?>>
                            <span><span class="block text-sm font-semibold text-slate-900"><?php echo e($title); ?></span><span class="block text-xs text-slate-500"><?php echo e($text); ?></span></span>
                        </label>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
                <?php $__errorArgs = ['barcode_format'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="field-error"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>

            <div class="card card-body space-y-5">
                <h2 class="font-semibold text-slate-900"><?php echo e(__('Colors')); ?></h2>
                <div class="grid gap-4 sm:grid-cols-3">
                    <?php $__currentLoopData = ['background_color' => __('Background'), 'foreground_color' => __('Text'), 'label_color' => __('Labels')]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div>
                            <label for="c_<?php echo e($key); ?>" class="field-label"><?php echo e($label); ?></label>
                            <div class="flex items-center gap-2">
                                <input id="c_<?php echo e($key); ?>" type="color" name="<?php echo e($key); ?>" value="<?php echo e($value($key)); ?>" data-preview="<?php echo e($key); ?>" class="h-10 w-14 cursor-pointer rounded-lg border border-slate-300 bg-white p-1">
                                <code class="text-xs text-slate-500" data-hex><?php echo e($value($key)); ?></code>
                            </div>
                            <?php $__errorArgs = [$key];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="field-error"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
                <p class="text-xs text-slate-500"><?php echo e(__('Tip: use high contrast between background and text so the pass is readable outdoors.')); ?></p>
            </div>

            <div class="card card-body space-y-5">
                <h2 class="font-semibold text-slate-900"><?php echo e(__('Wording')); ?></h2>
                <?php if (isset($component)) { $__componentOriginal65bd7e7dbd93cec773ad6501ce127e46 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal65bd7e7dbd93cec773ad6501ce127e46 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.input','data' => ['name' => 'logo_text','label' => __('Text next to the logo'),'value' => $program->designValue('logo_text'),'maxlength' => '30','dataPreview' => 'logo_text']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.input'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'logo_text','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Text next to the logo')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($program->designValue('logo_text')),'maxlength' => '30','data-preview' => 'logo_text']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal65bd7e7dbd93cec773ad6501ce127e46)): ?>
<?php $attributes = $__attributesOriginal65bd7e7dbd93cec773ad6501ce127e46; ?>
<?php unset($__attributesOriginal65bd7e7dbd93cec773ad6501ce127e46); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal65bd7e7dbd93cec773ad6501ce127e46)): ?>
<?php $component = $__componentOriginal65bd7e7dbd93cec773ad6501ce127e46; ?>
<?php unset($__componentOriginal65bd7e7dbd93cec773ad6501ce127e46); ?>
<?php endif; ?>
                <?php if (isset($component)) { $__componentOriginal65bd7e7dbd93cec773ad6501ce127e46 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal65bd7e7dbd93cec773ad6501ce127e46 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.input','data' => ['name' => 'header_message','label' => __('Featured message (optional)'),'value' => $program->designValue('header_message'),'maxlength' => '60','dataPreview' => 'header_message','help' => __('E.g. “2-for-1 on Fridays”. Changing it sends a notification to the customer’s phone.')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.input'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'header_message','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Featured message (optional)')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($program->designValue('header_message')),'maxlength' => '60','data-preview' => 'header_message','help' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('E.g. “2-for-1 on Fridays”. Changing it sends a notification to the customer’s phone.'))]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal65bd7e7dbd93cec773ad6501ce127e46)): ?>
<?php $attributes = $__attributesOriginal65bd7e7dbd93cec773ad6501ce127e46; ?>
<?php unset($__attributesOriginal65bd7e7dbd93cec773ad6501ce127e46); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal65bd7e7dbd93cec773ad6501ce127e46)): ?>
<?php $component = $__componentOriginal65bd7e7dbd93cec773ad6501ce127e46; ?>
<?php unset($__componentOriginal65bd7e7dbd93cec773ad6501ce127e46); ?>
<?php endif; ?>
                <?php if (isset($component)) { $__componentOriginal62d1193389a71cd99ff302a00abbf991 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal62d1193389a71cd99ff302a00abbf991 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.textarea','data' => ['name' => 'back_text','label' => __('Info on the back of the pass'),'value' => $program->designValue('back_text'),'rows' => '3','help' => __('Hours, address, social media. The program terms are added automatically.')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.textarea'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'back_text','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Info on the back of the pass')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($program->designValue('back_text')),'rows' => '3','help' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Hours, address, social media. The program terms are added automatically.'))]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal62d1193389a71cd99ff302a00abbf991)): ?>
<?php $attributes = $__attributesOriginal62d1193389a71cd99ff302a00abbf991; ?>
<?php unset($__attributesOriginal62d1193389a71cd99ff302a00abbf991); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal62d1193389a71cd99ff302a00abbf991)): ?>
<?php $component = $__componentOriginal62d1193389a71cd99ff302a00abbf991; ?>
<?php unset($__componentOriginal62d1193389a71cd99ff302a00abbf991); ?>
<?php endif; ?>
            </div>

            <div class="card card-body space-y-5">
                <h2 class="font-semibold text-slate-900"><?php echo e(__('Images')); ?></h2>
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="logo" class="field-label"><?php echo e(__('Logo (PNG or JPG)')); ?></label>
                        <input id="logo" type="file" name="logo" accept="image/png,image/jpeg" data-preview-image="logo" class="<?php echo e($fileClass); ?>">
                        <?php $__errorArgs = ['logo'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="field-error"><?php echo e($message); ?></p><?php else: ?><p class="field-help"><?php echo e(__('Min. 160×50 px, max. 1 MB. Transparent background recommended.')); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    </div>
                    <div>
                        <label for="icon" class="field-label"><?php echo e(__('Square icon (PNG or JPG)')); ?></label>
                        <input id="icon" type="file" name="icon" accept="image/png,image/jpeg" data-preview-image="icon" class="<?php echo e($fileClass); ?>">
                        <?php $__errorArgs = ['icon'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="field-error"><?php echo e($message); ?></p><?php else: ?><p class="field-help"><?php echo e(__('Min. 87×87 px, max. 1 MB. It appears in notifications and, in Google Wallet, inside a circle. If you don’t upload one, the logo is used.')); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="strip" class="field-label"><?php echo e(__('Strip / main image')); ?></label>
                        <input id="strip" type="file" name="strip" accept="image/png,image/jpeg" data-preview-image="strip" class="<?php echo e($fileClass); ?>">
                        <?php $__errorArgs = ['strip'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="field-error"><?php echo e($message); ?></p><?php else: ?><p class="field-help"><?php echo e(__('Ratio ~3:1, min. 750×246 px (ideal 1125×369). Apple: strip; Google: main image.')); ?><?php echo e($program->type === 'stamps' ? ' '.__('On stamp cards it sits in the background under the stamps.') : ''); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        <?php if($program->designValue('strip_path')): ?><?php if (isset($component)) { $__componentOriginala40cc9faf0a70b4042aba6747c772818 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginala40cc9faf0a70b4042aba6747c772818 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.checkbox','data' => ['name' => 'remove_strip','label' => __('Remove the current strip'),'class' => 'mt-2']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.checkbox'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'remove_strip','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Remove the current strip')),'class' => 'mt-2']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginala40cc9faf0a70b4042aba6747c772818)): ?>
<?php $attributes = $__attributesOriginala40cc9faf0a70b4042aba6747c772818; ?>
<?php unset($__attributesOriginala40cc9faf0a70b4042aba6747c772818); ?>
<?php endif; ?>
<?php if (isset($__componentOriginala40cc9faf0a70b4042aba6747c772818)): ?>
<?php $component = $__componentOriginala40cc9faf0a70b4042aba6747c772818; ?>
<?php unset($__componentOriginala40cc9faf0a70b4042aba6747c772818); ?>
<?php endif; ?><?php endif; ?>
                    </div>
                </div>
            </div>

            <?php if($program->type === 'stamps'): ?>
                <div class="card card-body space-y-5">
                    <div>
                        <h2 class="font-semibold text-slate-900"><?php echo e(__('Stamps')); ?></h2>
                        <p class="text-sm text-slate-500"><?php echo __('Choose how each stamp looks. The number of stamps is changed in <a href=":url" class="font-medium text-brand-700 hover:underline">Rules</a>.', ['url' => e(route('app.programs.edit', $program))]); ?></p>
                    </div>
                    <?php $__currentLoopData = ['stamp_icon_active' => __('Earned stamp icon'), 'stamp_icon_inactive' => __('Pending stamp icon')]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <fieldset>
                            <legend class="field-label"><?php echo e($label); ?></legend>
                            <div class="flex flex-wrap gap-2">
                                <?php $__currentLoopData = \App\Support\StampIcons::keys(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $icon): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <label class="cursor-pointer" title="<?php echo e(__(\App\Support\StampIcons::LABELS[$icon] ?? $icon)); ?>">
                                        <input type="radio" name="<?php echo e($key); ?>" value="<?php echo e($icon); ?>" data-preview="<?php echo e($key); ?>" class="peer sr-only" <?php if($value($key, $stampStyle[$key === 'stamp_icon_active' ? 'icon_active' : 'icon_inactive']) === $icon): echo 'checked'; endif; ?>>
                                        <span class="grid size-11 place-items-center rounded-xl border border-slate-300 bg-white peer-checked:border-brand-600 peer-checked:bg-brand-50 peer-checked:ring-2 peer-checked:ring-brand-600 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand-600 [&_svg]:size-6">
                                            <?php echo \App\Support\StampIcons::svg($icon, '#0F172A', 24); ?><span class="sr-only"><?php echo e(__(\App\Support\StampIcons::LABELS[$icon] ?? $icon)); ?></span>
                                        </span>
                                    </label>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </div>
                            <?php $__errorArgs = [$key];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="field-error"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </fieldset>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>

                <div class="card card-body space-y-5">
                    <h2 class="font-semibold text-slate-900"><?php echo e(__('Stamp colors')); ?></h2>
                    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        <?php $__currentLoopData = ['stamp_area_color' => [__('Stamp area background'), 'area'], 'stamp_bg_color' => [__('Background of each stamp'), 'bg'], 'stamp_border_color' => [__('Stamp outline'), 'border'], 'stamp_active_color' => [__('Earned stamp'), 'active'], 'stamp_inactive_color' => [__('Pending stamp'), 'inactive']]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => [$label, $styleKey]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <div>
                                <label for="c_<?php echo e($key); ?>" class="field-label"><?php echo e($label); ?></label>
                                <div class="flex items-center gap-2">
                                    <input id="c_<?php echo e($key); ?>" type="color" name="<?php echo e($key); ?>" value="<?php echo e($value($key, $stampStyle[$styleKey])); ?>" data-preview="<?php echo e($key); ?>" class="h-10 w-14 cursor-pointer rounded-lg border border-slate-300 bg-white p-1">
                                    <code class="text-xs text-slate-500" data-hex><?php echo e($value($key, $stampStyle[$styleKey])); ?></code>
                                </div>
                                <?php $__errorArgs = [$key];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="field-error"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                            </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="card card-body space-y-5">
                <div>
                    <h2 class="font-semibold text-slate-900"><?php echo e(__('Visible fields')); ?></h2>
                    <p class="text-sm text-slate-500"><?php echo e(__('Two details shown on the front of the card. The preview shows them with sample data.')); ?></p>
                </div>
                <?php $__currentLoopData = ['field_1' => __('Field 1'), 'field_2' => __('Field 2')]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php $field = $program->designValue($key) ?? []; ?>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <?php if (isset($component)) { $__componentOriginal231e2c645bf8af0c5c05a5dc5a94c862 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal231e2c645bf8af0c5c05a5dc5a94c862 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.select','data' => ['name' => $key.'[source]','label' => $label,'options' => collect($fieldSources)->map(fn ($l) => __($l)),'value' => $field['source'] ?? 'default']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.select'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($key.'[source]'),'label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($label),'options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(collect($fieldSources)->map(fn ($l) => __($l))),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($field['source'] ?? 'default')]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal231e2c645bf8af0c5c05a5dc5a94c862)): ?>
<?php $attributes = $__attributesOriginal231e2c645bf8af0c5c05a5dc5a94c862; ?>
<?php unset($__attributesOriginal231e2c645bf8af0c5c05a5dc5a94c862); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal231e2c645bf8af0c5c05a5dc5a94c862)): ?>
<?php $component = $__componentOriginal231e2c645bf8af0c5c05a5dc5a94c862; ?>
<?php unset($__componentOriginal231e2c645bf8af0c5c05a5dc5a94c862); ?>
<?php endif; ?>
                        <?php if (isset($component)) { $__componentOriginal65bd7e7dbd93cec773ad6501ce127e46 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal65bd7e7dbd93cec773ad6501ce127e46 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.input','data' => ['name' => $key.'[label]','label' => __('Label for :field (optional)', ['field' => mb_strtolower($label)]),'value' => $field['label'] ?? '','maxlength' => '20','placeholder' => __('E.g.: Your stamps')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.input'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($key.'[label]'),'label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Label for :field (optional)', ['field' => mb_strtolower($label)])),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($field['label'] ?? ''),'maxlength' => '20','placeholder' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('E.g.: Your stamps'))]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal65bd7e7dbd93cec773ad6501ce127e46)): ?>
<?php $attributes = $__attributesOriginal65bd7e7dbd93cec773ad6501ce127e46; ?>
<?php unset($__attributesOriginal65bd7e7dbd93cec773ad6501ce127e46); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal65bd7e7dbd93cec773ad6501ce127e46)): ?>
<?php $component = $__componentOriginal65bd7e7dbd93cec773ad6501ce127e46; ?>
<?php unset($__componentOriginal65bd7e7dbd93cec773ad6501ce127e46); ?>
<?php endif; ?>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>

            <div class="card card-body space-y-4" data-links>
                <div>
                    <h2 class="font-semibold text-slate-900"><?php echo e(__('Links')); ?></h2>
                    <p class="text-sm text-slate-500"><?php echo e(__('Up to 5 links on the back of the pass: WhatsApp, Instagram, your website… https:// addresses only.')); ?></p>
                </div>
                <div class="space-y-3" data-links-list>
                    <?php $__currentLoopData = $links + ['__i__' => ['label' => '', 'url' => '']]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $link): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php if($i === '__i__'): ?><template data-link-template><?php endif; ?>
                        <div class="grid gap-2 sm:grid-cols-[1fr_2fr_auto] sm:items-start" data-link-row>
                            <div>
                                <label for="link_<?php echo e($i); ?>_label" class="sr-only"><?php echo e(__('Link text')); ?></label>
                                <input id="link_<?php echo e($i); ?>_label" name="links[<?php echo e($i); ?>][label]" value="<?php echo e($str($link['label'] ?? '')); ?>" maxlength="30" placeholder="Instagram" class="field-input" <?php $__errorArgs = ["links.$i.label"];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> aria-invalid="true" <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>>
                                <?php $__errorArgs = ["links.$i.label"];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="field-error"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                            </div>
                            <div>
                                <label for="link_<?php echo e($i); ?>_url" class="sr-only"><?php echo e(__('Link address (https)')); ?></label>
                                <input id="link_<?php echo e($i); ?>_url" type="url" name="links[<?php echo e($i); ?>][url]" value="<?php echo e($str($link['url'] ?? '')); ?>" maxlength="255" placeholder="<?php echo e(__('https://instagram.com/yourbusiness')); ?>" class="field-input" <?php $__errorArgs = ["links.$i.url"];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> aria-invalid="true" <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>>
                                <?php $__errorArgs = ["links.$i.url"];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="field-error"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                            </div>
                            <button type="button" class="btn-ghost justify-self-end" data-link-remove aria-label="<?php echo e(__('Remove link')); ?>"><?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => 'trash','class' => 'size-4']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'trash','class' => 'size-4']); ?>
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
                        <?php if($i === '__i__'): ?></template><?php endif; ?>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
                <?php $__errorArgs = ['links'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="field-error"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                <button type="button" class="btn-secondary" data-link-add><?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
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
<?php endif; ?> <?php echo e(__('Add link')); ?></button>
            </div>

            <div class="card card-body space-y-5">
                <h2 class="font-semibold text-slate-900"><?php echo e(__('Terms')); ?></h2>
                <?php if (isset($component)) { $__componentOriginal65bd7e7dbd93cec773ad6501ce127e46 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal65bd7e7dbd93cec773ad6501ce127e46 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.input','data' => ['name' => 'terms_url','type' => 'url','label' => __('Link to your full terms (optional)'),'value' => $program->designValue('terms_url'),'maxlength' => '255','placeholder' => __('https://yourbusiness.com/terms'),'help' => __('Shown on the back next to the program terms (edited in Rules).')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.input'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'terms_url','type' => 'url','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Link to your full terms (optional)')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($program->designValue('terms_url')),'maxlength' => '255','placeholder' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('https://yourbusiness.com/terms')),'help' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Shown on the back next to the program terms (edited in Rules).'))]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal65bd7e7dbd93cec773ad6501ce127e46)): ?>
<?php $attributes = $__attributesOriginal65bd7e7dbd93cec773ad6501ce127e46; ?>
<?php unset($__attributesOriginal65bd7e7dbd93cec773ad6501ce127e46); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal65bd7e7dbd93cec773ad6501ce127e46)): ?>
<?php $component = $__componentOriginal65bd7e7dbd93cec773ad6501ce127e46; ?>
<?php unset($__componentOriginal65bd7e7dbd93cec773ad6501ce127e46); ?>
<?php endif; ?>
            </div>

            <div class="card card-body text-sm">
                <h2 class="font-semibold text-slate-900"><?php echo e(__('What can be changed after issuing?')); ?></h2>
                <div class="mt-3 grid gap-4 sm:grid-cols-2">
                    <div class="rounded-xl bg-emerald-50 p-4 text-emerald-900">
                        <p class="font-semibold"><?php echo e(__('Updates on issued cards')); ?></p>
                        <ul class="mt-2 list-disc space-y-1 pl-4 text-xs"><li><?php echo e(__('Colors, logo, icon, strip and text')); ?></li><li><?php echo e(__('Balance, stamps, tier, rewards')); ?></li><li><?php echo e(__('Featured message, back and links')); ?></li><li><?php echo e(__('Branch locations (Apple)')); ?></li></ul>
                    </div>
                    <div class="rounded-xl bg-slate-100 p-4 text-slate-700">
                        <p class="font-semibold"><?php echo e(__('Can’t be changed')); ?></p>
                        <ul class="mt-2 list-disc space-y-1 pl-4 text-xs"><li><?php echo e(__('Program type')); ?></li><li><?php echo e(__('Card number (QR / serial)')); ?></li><li><?php echo e(__('Pass type identifier (Apple) and issuer/class (Google)')); ?></li><li><?php echo e(__('Pass format (storeCard / loyalty)')); ?></li></ul>
                    </div>
                </div>
            </div>

            <div class="flex justify-end"><button class="btn-primary btn-lg"><?php echo e(__('Save design')); ?></button></div>
        </form>

        <aside class="lg:sticky lg:top-24 lg:self-start">
            <div class="card card-body">
                <div class="mb-4 flex gap-6 border-b border-slate-200">
                    <button type="button" class="tab tab-active" data-preview-platform="apple">Apple Wallet</button>
                    <button type="button" class="tab" data-preview-platform="google">Google Wallet</button>
                </div>
                <?php if (isset($component)) { $__componentOriginal8c16a6ad368df7f574e20d1ac0ffd892 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal8c16a6ad368df7f574e20d1ac0ffd892 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.pass-preview','data' => ['program' => $program,'live' => true]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.pass-preview'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['program' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($program),'live' => true]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal8c16a6ad368df7f574e20d1ac0ffd892)): ?>
<?php $attributes = $__attributesOriginal8c16a6ad368df7f574e20d1ac0ffd892; ?>
<?php unset($__attributesOriginal8c16a6ad368df7f574e20d1ac0ffd892); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal8c16a6ad368df7f574e20d1ac0ffd892)): ?>
<?php $component = $__componentOriginal8c16a6ad368df7f574e20d1ac0ffd892; ?>
<?php unset($__componentOriginal8c16a6ad368df7f574e20d1ac0ffd892); ?>
<?php endif; ?>
                <p class="mt-4 text-center text-xs text-slate-500"><?php echo e(__('Approximate view with sample data. Each operating system applies its own final style.')); ?></p>
            </div>
        </aside>
    </div>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal5863877a5171c196453bfa0bd807e410)): ?>
<?php $attributes = $__attributesOriginal5863877a5171c196453bfa0bd807e410; ?>
<?php unset($__attributesOriginal5863877a5171c196453bfa0bd807e410); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal5863877a5171c196453bfa0bd807e410)): ?>
<?php $component = $__componentOriginal5863877a5171c196453bfa0bd807e410; ?>
<?php unset($__componentOriginal5863877a5171c196453bfa0bd807e410); ?>
<?php endif; ?>
<?php /**PATH /var/www/fidelia/resources/views/app/programs/design.blade.php ENDPATH**/ ?>