
<?php ($favicon = \App\Support\Brand::faviconUrl()); ?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
<?php if (! ($indexable ?? false)): ?><meta name="robots" content="noindex"><?php endif; ?>
<title><?php echo e(($title ?? null) ? $title.' · ' : ''); ?><?php echo e(platform_name()); ?></title>
<meta name="theme-color" content="<?php echo e($theme ?? \App\Support\Brand::THEME_COLOR); ?>">
<?php if($favicon): ?>
<link rel="icon" href="<?php echo e($favicon); ?>">
<?php else: ?>
<link rel="icon" href="<?php echo e(asset('favicon.ico')); ?>" sizes="32x32">
<link rel="icon" href="<?php echo e(asset('favicon.svg')); ?>" type="image/svg+xml">
<?php endif; ?>
<link rel="apple-touch-icon" href="<?php echo e($favicon && ! str_ends_with($favicon, '.ico') ? $favicon : asset('images/brand/icon-512.png')); ?>">
<?php if($indexable ?? false): ?>
<?php echo $__env->make('partials.seo', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php endif; ?>
<link rel="preconnect" href="https://fonts.bunny.net">
<link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet">
<?php if($i18n = js_translations()): ?><script type="application/json" id="i18n"><?php echo json_encode($i18n, 15, 512) ?></script><?php endif; ?>
<?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css', 'resources/js/app.js']); ?>
<?php /**PATH /var/www/fidelia/resources/views/partials/head.blade.php ENDPATH**/ ?>