
<?php ($payload = ['type' => $type, 'code' => $code, 'url' => route('admin.locations.update', [$type, $code])] + $item); ?>
<div class="flex items-center justify-end gap-3 whitespace-nowrap text-xs font-medium">
    <?php if($builtIn): ?><span class="text-slate-400"><?php echo e($custom ? __('Edited') : __('Built-in')); ?></span><?php endif; ?>
    <a href="<?php echo e(route('admin.locations.edit', [$type, $code])); ?>" class="text-brand-700 hover:underline" data-location-edit='<?php echo json_encode($payload, 15, 512) ?>'><?php echo e(__('Edit')); ?></a>
    <?php if($custom): ?>
        <form method="POST" action="<?php echo e(route('admin.locations.destroy', [$type, $code])); ?>" data-location-delete data-no-lock
              data-confirm-text="<?php echo e($builtIn ? __('Restore the original values of :code?', ['code' => $code]) : __('Remove :code?', ['code' => $code])); ?>">
            <?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?>
            <button class="<?php echo e($builtIn ? 'text-slate-600' : 'text-red-600'); ?> hover:underline"><?php echo e($builtIn ? __('Restore original') : __('Remove')); ?></button>
        </form>
    <?php endif; ?>
    <?php if($builtIn): ?>
        <form method="POST" action="<?php echo e(route('admin.locations.hide', [$type, $code])); ?>" data-location-delete data-no-lock
              data-confirm-text="<?php echo e(__('Remove :code from the list? Businesses will no longer be able to choose it; you can restore it later.', ['code' => $code])); ?>">
            <?php echo csrf_field(); ?>
            <button class="text-red-600 hover:underline"><?php echo e(__('Remove')); ?></button>
        </form>
    <?php endif; ?>
</div>
<?php /**PATH /var/www/fidelia/resources/views/admin/partials/location-actions.blade.php ENDPATH**/ ?>