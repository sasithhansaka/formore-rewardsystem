<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['name', 'label', 'checked' => false, 'value' => '1', 'help' => null]));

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

foreach (array_filter((['name', 'label', 'checked' => false, 'value' => '1', 'help' => null]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>
<?php
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $id = $attributes->get('id', 'f_'.str_replace('.', '_', $key).(str_ends_with($name, '[]') ? '_'.$value : ''));
    $isChecked = str_ends_with($name, '[]')
        ? in_array((string) $value, array_map('strval', (array) old(rtrim($key, '.'), $checked ? [$value] : [])), true)
        : (bool) old($key, $checked);
?>
<div <?php echo e($attributes->only('class')->merge(['class' => 'flex items-start gap-3'])); ?>>
    <?php if (! (str_ends_with($name, '[]'))): ?><input type="hidden" name="<?php echo e($name); ?>" value="0"><?php endif; ?>
    <input id="<?php echo e($id); ?>" type="checkbox" name="<?php echo e($name); ?>" value="<?php echo e($value); ?>" <?php if($isChecked): echo 'checked'; endif; ?>
           <?php echo e($attributes->except(['class', 'id'])->merge(['class' => 'mt-0.5 size-4 rounded border-slate-300 text-brand-600 focus:ring-brand-600'])); ?>>
    <label for="<?php echo e($id); ?>" class="text-sm text-slate-700">
        <?php echo e($label); ?>

        <?php if($help): ?><span class="block text-xs text-slate-500"><?php echo e($help); ?></span><?php endif; ?>
        <?php $__errorArgs = [$key];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="block text-xs font-medium text-red-600"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </label>
</div>
<?php /**PATH /var/www/fidelia/resources/views/components/ui/checkbox.blade.php ENDPATH**/ ?>