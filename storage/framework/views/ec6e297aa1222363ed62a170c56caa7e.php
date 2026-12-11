<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['name', 'label' => null, 'options' => [], 'value' => null, 'placeholder' => null, 'help' => null]));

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

foreach (array_filter((['name', 'label' => null, 'options' => [], 'value' => null, 'placeholder' => null, 'help' => null]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>
<?php
    $key = str_replace(['[', ']'], ['.', ''], rtrim($name, '[]'));
    $id = $attributes->get('id', 'f_'.str_replace('.', '_', $key));
    $current = old($key, $value);
    $multiple = $attributes->has('multiple');
    $isSelected = fn ($v) => $multiple ? in_array((string) $v, array_map('strval', (array) $current), true) : (string) $v === (string) $current;
?>
<div <?php echo e($attributes->only('class')); ?>>
    <?php if($label): ?><label for="<?php echo e($id); ?>" class="field-label"><?php echo e($label); ?> <?php if($attributes->has('required')): ?><span class="text-red-500" aria-hidden="true">*</span><?php endif; ?></label><?php endif; ?>
    <select id="<?php echo e($id); ?>" name="<?php echo e($name); ?>" <?php echo e($attributes->except('class')->merge(['class' => 'field-input'])); ?> <?php $__errorArgs = [$key];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> aria-invalid="true" <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>>
        <?php if($placeholder !== null): ?><option value=""><?php echo e($placeholder); ?></option><?php endif; ?>
        <?php $__currentLoopData = $options; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $optValue => $optLabel): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <option value="<?php echo e($optValue); ?>" <?php if($isSelected($optValue)): echo 'selected'; endif; ?>><?php echo e($optLabel); ?></option>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </select>
    <?php $__errorArgs = [$key];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="field-error"><?php echo e($message); ?></p><?php else: ?> <?php if($help): ?><p class="field-help"><?php echo e($help); ?></p><?php endif; ?> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
</div>
<?php /**PATH /var/www/fidelia/resources/views/components/ui/select.blade.php ENDPATH**/ ?>