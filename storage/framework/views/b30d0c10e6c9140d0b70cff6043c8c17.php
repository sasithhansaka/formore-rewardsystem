<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['name', 'label' => null, 'type' => 'text', 'value' => null, 'help' => null, 'reveal' => true]));

foreach ($attributes->all() as $__key => $__value) {
    if (in_array($__key, $__propNames)) {
        $$__key = $$__key ?? $__value;
    } else {
        $__newAttributes[$__key] = $__value;
    }
}

$attributes = new \Illuminate\View\ComponentAttributeBag($__newAttributes);

unset($__propNames);
unset($__newAttributes);

foreach (array_filter((['name', 'label' => null, 'type' => 'text', 'value' => null, 'help' => null, 'reveal' => true]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>
<?php
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $id = $attributes->get('id', 'f_'.str_replace('.', '_', $key));
    $current = $type === 'password' ? null : old($key, $value);
    // Contraseñas: botón para mostrar u ocultar lo escrito (:reveal="false" lo quita).
    $toggle = $type === 'password' && $reveal;
?>
<div <?php echo e($attributes->only('class')); ?>>
    <?php if($label): ?><label for="<?php echo e($id); ?>" class="field-label"><?php echo e($label); ?> <?php if($attributes->has('required')): ?><span class="text-red-500" aria-hidden="true">*</span><?php endif; ?></label><?php endif; ?>
    <?php if($toggle): ?><div class="relative"><?php endif; ?>
    <input id="<?php echo e($id); ?>" name="<?php echo e($name); ?>" type="<?php echo e($type); ?>" value="<?php echo e($current); ?>"
           <?php echo e($attributes->except('class')->merge(['class' => 'field-input'])); ?>

           <?php if($toggle): ?> data-reveal-input style="padding-right: 2.75rem" <?php endif; ?>
           <?php $__errorArgs = [$key];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> aria-invalid="true" aria-describedby="<?php echo e($id); ?>_error" <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>>
    <?php if($toggle): ?><?php if (isset($component)) { $__componentOriginaled3e1dc153aa2d9a0f1f37ff089920fc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginaled3e1dc153aa2d9a0f1f37ff089920fc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.password-toggle','data' => ['for' => $id]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.password-toggle'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['for' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($id)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginaled3e1dc153aa2d9a0f1f37ff089920fc)): ?>
<?php $attributes = $__attributesOriginaled3e1dc153aa2d9a0f1f37ff089920fc; ?>
<?php unset($__attributesOriginaled3e1dc153aa2d9a0f1f37ff089920fc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginaled3e1dc153aa2d9a0f1f37ff089920fc)): ?>
<?php $component = $__componentOriginaled3e1dc153aa2d9a0f1f37ff089920fc; ?>
<?php unset($__componentOriginaled3e1dc153aa2d9a0f1f37ff089920fc); ?>
<?php endif; ?></div><?php endif; ?>
    <?php $__errorArgs = [$key];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p id="<?php echo e($id); ?>_error" class="field-error"><?php echo e($message); ?></p><?php else: ?> <?php if($help): ?><p class="field-help"><?php echo e($help); ?></p><?php endif; ?> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
</div>
<?php /**PATH /var/www/fidelia/resources/views/components/ui/input.blade.php ENDPATH**/ ?>