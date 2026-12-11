<?php if (isset($component)) { $__componentOriginalc8c9fd5d7827a77a31381de67195f0c3 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalc8c9fd5d7827a77a31381de67195f0c3 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.layouts.admin','data' => ['title' => __('Website analytics settings')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('layouts.admin'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Website analytics settings'))]); ?>
    <?php if (isset($component)) { $__componentOriginal91a231a9270579fa1ae9246bd51fb785 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal91a231a9270579fa1ae9246bd51fb785 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.page-header','data' => ['title' => __('Website analytics settings'),'description' => __('Built-in tracking of public site visits (home, agencies, API, guides and legal pages).'),'back' => route('admin.analytics.overview')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.page-header'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Website analytics settings')),'description' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Built-in tracking of public site visits (home, agencies, API, guides and legal pages).')),'back' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route('admin.analytics.overview'))]); ?>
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

    <div class="grid max-w-5xl gap-6 lg:grid-cols-5">
        <form method="POST" action="<?php echo e(route('admin.analytics.settings.save')); ?>" class="card card-body grid gap-5 lg:col-span-3">
            <?php echo csrf_field(); ?> <?php echo method_field('PUT'); ?>
            <?php if (isset($component)) { $__componentOriginala40cc9faf0a70b4042aba6747c772818 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginala40cc9faf0a70b4042aba6747c772818 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.checkbox','data' => ['name' => 'enabled','label' => __('Track public site visits'),'checked' => $enabled,'help' => __('When off, the site does not load the tracker and nothing new is saved. Data already saved stays visible in the Overview until its retention period ends.')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.checkbox'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'enabled','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Track public site visits')),'checked' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($enabled),'help' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('When off, the site does not load the tracker and nothing new is saved. Data already saved stays visible in the Overview until its retention period ends.'))]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginala40cc9faf0a70b4042aba6747c772818)): ?>
<?php $attributes = $__attributesOriginala40cc9faf0a70b4042aba6747c772818; ?>
<?php unset($__attributesOriginala40cc9faf0a70b4042aba6747c772818); ?>
<?php endif; ?>
<?php if (isset($__componentOriginala40cc9faf0a70b4042aba6747c772818)): ?>
<?php $component = $__componentOriginala40cc9faf0a70b4042aba6747c772818; ?>
<?php unset($__componentOriginala40cc9faf0a70b4042aba6747c772818); ?>
<?php endif; ?>
            <?php if (isset($component)) { $__componentOriginal65bd7e7dbd93cec773ad6501ce127e46 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal65bd7e7dbd93cec773ad6501ce127e46 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.input','data' => ['name' => 'retention_days','type' => 'number','min' => '30','max' => '1095','step' => '1','label' => __('Retention days'),'value' => $retention,'required' => true,'help' => __('Older visits, clicks and events are deleted automatically every day. Between 30 and 1095 days (default 400).'),'class' => 'max-w-xs']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.input'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'retention_days','type' => 'number','min' => '30','max' => '1095','step' => '1','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Retention days')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($retention),'required' => true,'help' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Older visits, clicks and events are deleted automatically every day. Between 30 and 1095 days (default 400).')),'class' => 'max-w-xs']); ?>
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
            <div><button class="btn-primary"><?php echo e(__('Save')); ?></button></div>
        </form>

        <section class="card card-body lg:col-span-2">
            <h2 class="font-semibold text-slate-900"><?php echo e(__('What is stored and what is not')); ?></h2>
            <ul class="mt-3 list-disc space-y-2 pl-5 text-sm text-slate-600">
                <li><?php echo e(__('No cookies or browser storage, and no Google or other third-party services.')); ?></li>
                <li><?php echo e(__('The IP is not stored: each visitor is a code that changes every day, so nobody is tracked across days.')); ?></li>
                <li><?php echo e(__('Do Not Track and Global Privacy Control are respected; bots and link previews are ignored.')); ?></li>
                <li><?php echo e(__('Per visit: page, title, referring site (domain only), UTM parameters, device type, browser, system, language, country (reported by Cloudflare), time and scroll depth.')); ?></li>
                <li><?php echo e(__('Heatmap: where the click happened and the visible text of the button or link, never what is typed into a field.')); ?></li>
                <li><?php echo e(__('Only public site pages are tracked; never customer cards or the admin panels.')); ?></li>
                <li><?php echo __('This is explained in the <a href=":privacy" class=":class">privacy policy</a> and the <a href=":cookies" class=":class">cookie policy</a>.', ['privacy' => e(route('legal', 'privacidad')), 'cookies' => e(route('legal', 'cookies')), 'class' => 'font-medium text-brand-700 underline underline-offset-2']); ?></li>
            </ul>
        </section>
    </div>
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
<?php /**PATH /var/www/fidelia/resources/views/admin/analytics/settings.blade.php ENDPATH**/ ?>