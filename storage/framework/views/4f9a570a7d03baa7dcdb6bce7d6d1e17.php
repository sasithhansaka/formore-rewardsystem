<?php if (isset($component)) { $__componentOriginalc8c9fd5d7827a77a31381de67195f0c3 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalc8c9fd5d7827a77a31381de67195f0c3 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.layouts.admin','data' => ['title' => __('Updates')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('layouts.admin'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Updates'))]); ?>
    <?php if (isset($component)) { $__componentOriginal91a231a9270579fa1ae9246bd51fb785 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal91a231a9270579fa1ae9246bd51fb785 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.page-header','data' => ['title' => __('Updates'),'description' => __('Install new versions of Fidelia from the dashboard: upload the update package and the files, database migrations and caches are updated automatically.')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.page-header'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Updates')),'description' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Install new versions of Fidelia from the dashboard: upload the update package and the files, database migrations and caches are updated automatically.'))]); ?>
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

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="card p-5 lg:col-span-2">
            <dl>
                <dt class="text-xs font-medium text-slate-500"><?php echo e(__('Installed version')); ?></dt>
                <dd class="mt-1 text-2xl font-semibold text-slate-900"><?php echo e($version); ?></dd>
            </dl>

            <form method="POST" action="<?php echo e(route('admin.updates.upload')); ?>" enctype="multipart/form-data" class="mt-5 border-t border-slate-100 pt-5" data-update-form
                  data-confirm="<?php echo e(__('The files will be replaced and the migrations applied. Have you backed up the database? (Fidelia saves a copy of the replaced files.)')); ?>">
                <?php echo csrf_field(); ?>
                <label for="package" class="field-label"><?php echo e(__('Update package')); ?></label>
                <input id="package" name="package" type="file" accept=".zip,application/zip" required
                       class="block w-full text-sm text-slate-700 file:mr-4 file:rounded-lg file:border-0 file:bg-slate-100 file:px-4 file:py-2 file:text-sm file:font-medium file:text-slate-800 hover:file:bg-slate-200"
                       <?php $__errorArgs = ['package'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> aria-invalid="true" <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>>
                <?php $__errorArgs = ['package'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="field-error"><?php echo e($message); ?></p><?php else: ?>
                    <p class="field-help"><?php echo e(__('The update_X.Y.Z.zip file from the updates folder of the version you downloaded from Codester. Maximum :mb MB (PHP limit).', ['mb' => $maxUpload])); ?></p>
                <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                <button class="btn-primary mt-4"><?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => 'download','class' => 'size-4']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'download','class' => 'size-4']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $attributes = $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $component = $__componentOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?> <?php echo e(__('Upload and install')); ?></button>
            </form>
        </section>

        <section class="card p-5 text-sm text-slate-600">
            <h2 class="font-semibold text-slate-900"><?php echo e(__('How it works')); ?></h2>
            <ol class="mt-3 list-decimal space-y-2 pl-5">
                <li><?php echo e(__('Back up the database (cPanel › phpMyAdmin › Export).')); ?></li>
                <li><?php echo e(__('Download the new version from Codester and unzip it on your computer.')); ?></li>
                <li><?php echo e(__('Upload updates/update_X.Y.Z.zip here. It contains only the new and changed files.')); ?></li>
                <li><?php echo e(__('Fidelia checks the package, saves a copy of the files it replaces (storage/app/updates), copies the new ones, runs the migrations and clears the caches.')); ?></li>
            </ol>
            <p class="mt-3 text-xs text-slate-500"><?php echo e(__('Updates are installed in order: each package says which version it requires. Your .env file and the storage folder are never touched.')); ?></p>
        </section>
    </div>

    <section class="card mt-6 overflow-hidden">
        <div class="border-b border-slate-100 px-5 py-4"><h2 class="font-semibold text-slate-900"><?php echo e(__('Update history')); ?></h2></div>
        <?php if($history): ?>
            <div class="overflow-x-auto"><table class="table-base">
                <thead><tr><th><?php echo e(__('Date')); ?></th><th><?php echo e(__('Version')); ?></th><th><?php echo e(__('Files')); ?></th><th><?php echo e(__('Backup')); ?></th><th><?php echo e(__('By')); ?></th></tr></thead>
                <tbody><?php $__currentLoopData = $history; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $h): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr>
                        <td class="text-xs text-slate-600"><?php echo e(\Illuminate\Support\Carbon::parse($h['at'])->format('Y-m-d H:i')); ?></td>
                        <td class="font-medium"><?php echo e($h['from']); ?> → <?php echo e($h['to']); ?></td>
                        <td class="text-xs text-slate-600"><?php echo e(trans_choice(':count replaced|:count replaced', $h['files'])); ?><?php if($h['deleted']): ?>, <?php echo e(trans_choice(':count removed|:count removed', $h['deleted'])); ?><?php endif; ?></td>
                        <td class="font-mono text-xs text-slate-500">storage/app/updates/<?php echo e($h['backup']); ?></td>
                        <td class="text-xs text-slate-600"><?php echo e($h['by']); ?></td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></tbody>
            </table></div>
        <?php else: ?>
            <p class="px-5 py-4 text-sm text-slate-500"><?php echo e(__('No updates have been installed from the dashboard yet.')); ?></p>
        <?php endif; ?>
    </section>

    
    <dialog data-update-progress aria-labelledby="update-progress-title" class="m-auto w-[calc(100%-2rem)] max-w-md rounded-2xl bg-white p-0 shadow-2xl backdrop:bg-slate-950/40"
            data-text-upload="<?php echo e(__('Uploading the package… :percent%')); ?>"
            data-text-install="<?php echo e(__('Installing: saving a copy of the replaced files, copying the new ones, running the migrations and clearing the caches…')); ?>"
            data-text-done="<?php echo e(__('Update installed')); ?>"
            data-text-failed="<?php echo e(__('The update was not installed')); ?>"
            data-text-http="<?php echo e(__('The server answered with an error (HTTP :status). Reload this page to see the installed version; the details are in storage/logs.')); ?>"
            data-text-expired="<?php echo e(__('Your session expired. Reload the page, sign in and upload the package again.')); ?>"
            data-text-offline="<?php echo e(__('No connection to the server. Check your connection and reload this page to see the installed version.')); ?>"
            data-text-close="<?php echo e(__('Close')); ?>">
        <div class="p-6">
            <div class="flex items-center gap-3">
                <span class="grid size-10 shrink-0 place-items-center rounded-full bg-brand-50 text-brand-600" data-update-icon><?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => 'download','class' => 'size-5']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'download','class' => 'size-5']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $attributes = $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $component = $__componentOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?></span>
                <h2 id="update-progress-title" class="text-base font-semibold text-slate-900" data-update-title><?php echo e(__('Installing the update')); ?></h2>
            </div>
            <p class="mt-3 min-h-10 text-sm text-slate-600" data-update-step aria-live="polite"></p>
            <div class="mt-3 h-2.5 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-labelledby="update-progress-title" aria-valuemin="0" aria-valuemax="100" data-update-bar>
                <div class="h-full w-0 rounded-full bg-brand-600 transition-[width] duration-300" data-update-fill></div>
            </div>
            <p class="mt-3 text-xs text-slate-500" data-update-note><?php echo e(__('Do not close or reload this page until it finishes.')); ?></p>
        </div>
        <div class="hidden justify-end rounded-b-2xl border-t border-slate-100 bg-slate-50 px-6 py-4" data-update-actions>
            <button type="button" class="btn-primary" data-update-close><?php echo e(__('Continue')); ?></button>
        </div>
    </dialog>

    
    <?php if ($__env->exists('licensing::panel')) echo $__env->make('licensing::panel', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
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
<?php /**PATH /var/www/fidelia/resources/views/admin/updates.blade.php ENDPATH**/ ?>