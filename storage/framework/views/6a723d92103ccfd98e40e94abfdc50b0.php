
<?php if($user && ! $user->is_superadmin && $user->is_active && $user->tenant_id): ?>
    <form method="POST" action="<?php echo e(route('admin.users.impersonate', $user)); ?>" data-confirm="<?php echo e(__('Log in as :email? You will see and do the same as that person; it is recorded in the audit log.', ['email' => $user->email])); ?>">
        <?php echo csrf_field(); ?>
        <button class="btn-secondary px-2.5 py-1 text-xs" aria-label="<?php echo e(__('Log in as :email', ['email' => $user->email])); ?>"><?php echo e(__('Impersonate')); ?></button>
    </form>
<?php endif; ?>
<?php /**PATH /var/www/fidelia/resources/views/admin/partials/impersonate-button.blade.php ENDPATH**/ ?>