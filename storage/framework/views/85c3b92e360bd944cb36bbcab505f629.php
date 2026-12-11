
<div class="grid gap-6 lg:grid-cols-2">
    <div class="card overflow-hidden">
        <div class="border-b border-slate-100 px-5 py-4"><h2 class="font-semibold text-slate-900"><?php echo e(__('Countries')); ?></h2></div>
        <div class="overflow-x-auto"><table class="table-base">
            <thead><tr><th><?php echo e(__('Country')); ?></th><th><?php echo e(__('Currency')); ?></th><th><?php echo e(__('Phone')); ?></th><th><?php echo e(__('Time zone')); ?></th><th></th></tr></thead>
            <tbody><?php $__currentLoopData = $countries; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $code => $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php $calling = \App\Onboarding\CreatorCatalog::callingCode($code); ?>
                <tr data-location-row="country-<?php echo e($code); ?>">
                    <td><span class="font-mono text-xs text-slate-500"><?php echo e($code); ?></span> <?php echo e(__($c['name'])); ?></td>
                    <td class="font-mono text-xs"><?php echo e($c['currency']); ?></td>
                    <td class="text-xs text-slate-600"><?php if($calling): ?>+<?php echo e($calling[0]); ?> · <?php echo e(trans_choice(':count digit|:count digits', $calling[1])); ?><?php endif; ?></td>
                    <td class="text-xs text-slate-600"><?php echo e(str_replace('_', ' ', $c['timezone'])); ?></td>
                    <td class="text-right"><?php echo $__env->make('admin.partials.location-actions', [
                        'type' => 'country', 'code' => $code, 'custom' => isset($customCountries[$code]),
                        'builtIn' => isset(\App\Onboarding\CreatorCatalog::COUNTRIES[$code]),
                        'item' => ['name' => __($c['name']), 'currency' => $c['currency'], 'timezone' => $c['timezone'], 'dial' => $calling[0] ?? '', 'digits' => $calling[1] ?? ''],
                    ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></tbody>
        </table></div>
        <?php if($hiddenCountries): ?>
            <div class="border-t border-slate-100 px-5 py-3 text-xs text-slate-500">
                <p class="font-medium text-slate-600"><?php echo e(__('Removed from the list')); ?></p>
                <ul class="mt-2 flex flex-wrap gap-2"><?php $__currentLoopData = $hiddenCountries; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $code => $name): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <li class="flex items-center gap-2 rounded-full bg-slate-100 py-1 pl-3 pr-1" data-location-row="hidden-country-<?php echo e($code); ?>">
                        <span><span class="font-mono"><?php echo e($code); ?></span> <?php echo e($name); ?></span>
                        <form method="POST" action="<?php echo e(route('admin.locations.restore', ['country', $code])); ?>" data-location-delete data-no-lock
                              data-confirm-text="<?php echo e(__('Restore :code to the list?', ['code' => $code])); ?>"><?php echo csrf_field(); ?>
                            <button class="rounded-full bg-white px-2 py-0.5 font-medium text-brand-700 ring-1 ring-slate-200 hover:bg-brand-50"><?php echo e(__('Restore')); ?></button>
                        </form>
                    </li>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></ul>
            </div>
        <?php endif; ?>
    </div>

    <div class="card self-start overflow-hidden">
        <div class="border-b border-slate-100 px-5 py-4"><h2 class="font-semibold text-slate-900"><?php echo e(__('Currencies')); ?></h2></div>
        <div class="overflow-x-auto"><table class="table-base">
            <thead><tr><th><?php echo e(__('Currency')); ?></th><th><?php echo e(__('Example')); ?></th><th></th></tr></thead>
            <tbody><?php $__currentLoopData = $currencies; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $code => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr data-location-row="currency-<?php echo e($code); ?>">
                    <td><?php echo e(__($label)); ?></td>
                    <td class="text-xs text-slate-600"><?php echo e(money(123450, $code)); ?></td>
                    <td class="text-right"><?php echo $__env->make('admin.partials.location-actions', [
                        'type' => 'currency', 'code' => $code, 'custom' => isset($customCurrencies[$code]),
                        'builtIn' => isset(\App\Onboarding\CreatorCatalog::CURRENCIES[$code]),
                        'item' => ['name' => trim(preg_replace('/\s*\('.preg_quote($code, '/').'\)$/', '', __($label)))],
                    ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></tbody>
        </table></div>
        <?php if($hiddenCurrencies): ?>
            <div class="border-t border-slate-100 px-5 py-3 text-xs text-slate-500">
                <p class="font-medium text-slate-600"><?php echo e(__('Removed from the list')); ?></p>
                <ul class="mt-2 flex flex-wrap gap-2"><?php $__currentLoopData = $hiddenCurrencies; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $code => $name): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <li class="flex items-center gap-2 rounded-full bg-slate-100 py-1 pl-3 pr-1" data-location-row="hidden-currency-<?php echo e($code); ?>">
                        <span><span class="font-mono"><?php echo e($code); ?></span> <?php echo e($name); ?></span>
                        <form method="POST" action="<?php echo e(route('admin.locations.restore', ['currency', $code])); ?>" data-location-delete data-no-lock
                              data-confirm-text="<?php echo e(__('Restore :code to the list?', ['code' => $code])); ?>"><?php echo csrf_field(); ?>
                            <button class="rounded-full bg-white px-2 py-0.5 font-medium text-brand-700 ring-1 ring-slate-200 hover:bg-brand-50"><?php echo e(__('Restore')); ?></button>
                        </form>
                    </li>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></ul>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php /**PATH /var/www/fidelia/resources/views/admin/partials/locations-tables.blade.php ENDPATH**/ ?>