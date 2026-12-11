<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['user', 'size' => 'size-9']));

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

foreach (array_filter((['user', 'size' => 'size-9']), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<?php if($url = $user->avatarUrl()): ?>
    <img src="<?php echo e($url); ?>" alt="" <?php echo e($attributes->class([$size, 'shrink-0 rounded-full object-cover'])); ?>>
<?php else: ?>
    <span aria-hidden="true" <?php echo e($attributes->class([$size, 'grid shrink-0 place-items-center rounded-full font-semibold'])); ?>><?php echo e(mb_strtoupper(mb_substr($user->name, 0, 1))); ?></span>
<?php endif; ?>
<?php /**PATH /var/www/fidelia/resources/views/components/user-avatar.blade.php ENDPATH**/ ?>