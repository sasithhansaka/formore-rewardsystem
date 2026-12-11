
<?php
    $pages = ['terminos' => __('Terms and conditions'), 'privacidad' => __('Privacy policy'), 'cookies' => __('Cookie policy'), 'reembolsos' => __('Refund policy')];
    $updated = platform_setting('legal_updated_at');
    [$name, $email, $date] = [__('[Legal name]'), __('[Legal email]'), __('[Date]')];
    $entity = array_filter([
        $name => platform_setting('legal_name'),
        __('[Address]') => platform_setting('legal_address'),
        '[RTN]' => platform_setting('legal_rtn'),
        $email => platform_setting('legal_email'),
        $date => $updated ? \Illuminate\Support\Carbon::parse($updated)->format('d/m/Y') : null,
    ], 'filled');
    $draft = count($entity) < 5;
    $fill = array_map('e', $entity);
    if (isset($entity[$email])) {
        $fill[$email] = '<a href="mailto:'.e($entity[$email]).'">'.e($entity[$email]).'</a>';
    }
?>
<?php if (isset($component)) { $__componentOriginalf103f87f9e6975b672a2453f5462c100 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalf103f87f9e6975b672a2453f5462c100 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.layouts.marketing','data' => ['title' => $title]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('layouts.marketing'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($title)]); ?>
    <div class="mx-auto max-w-3xl px-4 pb-16 pt-28 sm:px-6">
        <a href="<?php echo e(route('landing')); ?>" class="text-sm font-medium text-slate-600 hover:text-slate-900"><?php echo e(__('← Back to home')); ?></a>
        <h1 class="mt-4 text-4xl font-semibold tracking-tight text-slate-900 sm:text-5xl"><?php echo e($title); ?></h1>
        <p class="mt-3 text-sm text-slate-500"><?php echo e(__('Last updated: :date · Responsible party: :name', ['date' => $entity[$date] ?? $date, 'name' => $entity[$name] ?? $name])); ?></p>

        <?php if($draft): ?>
            <div role="note" class="mt-6 rounded-2xl bg-amber-50 p-4 text-sm text-amber-900 ring-1 ring-amber-200">
                <p class="font-semibold"><?php echo e(__('Template: review it with your legal counsel before publishing.')); ?></p>
                <p class="mt-1"><?php echo e(__('Bracketed details, such as [Legal name], [Address] and [Legal email], are filled in from the platform settings. Adapt the text to your operation and the applicable law.')); ?></p>
            </div>
        <?php endif; ?>

        <nav aria-label="<?php echo e(__('Legal documents')); ?>" class="mt-6 flex flex-wrap gap-2 text-sm">
            <?php $__currentLoopData = $pages; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $page => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <a href="<?php echo e(route('legal', $page)); ?>" <?php if(request()->is('legal/'.$page)): ?> aria-current="page" <?php endif; ?>
                   class="rounded-full bg-white px-3 py-1.5 font-medium text-slate-700 ring-1 ring-slate-200 hover:text-slate-900 aria-[current=page]:bg-slate-900 aria-[current=page]:text-white aria-[current=page]:ring-slate-900"><?php echo e($label); ?></a>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </nav>

        <article class="mt-10 text-slate-700 [&_a]:font-medium [&_a]:text-slate-900 [&_a]:underline [&_a]:underline-offset-2 [&_h2]:mt-10 [&_h2]:text-xl [&_h2]:font-semibold [&_h2]:tracking-tight [&_h2]:text-slate-900 [&_h3]:mt-6 [&_h3]:font-semibold [&_h3]:text-slate-900 [&_li]:mt-1.5 [&_p]:mt-3 [&_p]:leading-relaxed [&_ul]:mt-3 [&_ul]:list-disc [&_ul]:pl-6">
            
            <?php echo strtr($__env->yieldContent('content'), $fill); ?>

        </article>
    </div>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalf103f87f9e6975b672a2453f5462c100)): ?>
<?php $attributes = $__attributesOriginalf103f87f9e6975b672a2453f5462c100; ?>
<?php unset($__attributesOriginalf103f87f9e6975b672a2453f5462c100); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalf103f87f9e6975b672a2453f5462c100)): ?>
<?php $component = $__componentOriginalf103f87f9e6975b672a2453f5462c100; ?>
<?php unset($__componentOriginalf103f87f9e6975b672a2453f5462c100); ?>
<?php endif; ?>
<?php /**PATH /var/www/fidelia/resources/views/legal/layout.blade.php ENDPATH**/ ?>