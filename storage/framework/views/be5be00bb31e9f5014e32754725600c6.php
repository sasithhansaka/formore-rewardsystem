
<?php use \App\Support\Brand; ?>
<?php
    $name = Brand::name();
    $description = ($description ?? null) ?: Brand::description();
    $canonical = ($canonical ?? null) ?: url()->current();
    $defaultImage = asset('images/brand/og-default.png');
    $image = ($image ?? null) ?: Brand::shareImageUrl();
    $home = url('/');
    $org = ['@id' => $home.'#organizacion'];
    $graph = [
        array_filter(['@type' => 'Organization', '@id' => $org['@id'], 'name' => $name, 'url' => $home, 'logo' => Brand::iconUrl(),
            'slogan' => Brand::tagline(), 'email' => platform_setting('support_email'), 'sameAs' => array_values(Brand::socialLinks())]),
        ['@type' => 'WebSite', '@id' => $home.'#sitio', 'name' => $name, 'url' => $home, 'description' => Brand::description(), 'inLanguage' => str_replace('_', '-', app()->getLocale()), 'publisher' => $org],
    ];
    if (request()->routeIs('landing')) {
        $offers = \App\Support\Marketing::plans()->map(fn ($plan) => [
            '@type' => 'Offer', 'name' => $plan->name, 'url' => route('landing').'#precios',
            'price' => number_format($plan->price / 100, 2, '.', ''), 'priceCurrency' => $plan->currency,
            'priceSpecification' => ['@type' => 'UnitPriceSpecification', 'price' => number_format($plan->price / 100, 2, '.', ''), 'priceCurrency' => $plan->currency,
                'referenceQuantity' => ['@type' => 'QuantitativeValue', 'value' => 1, 'unitCode' => $plan->interval === 'year' ? 'ANN' : 'MON']],
        ])->values()->all();
        $graph[] = array_filter(['@type' => 'SoftwareApplication', 'name' => $name, 'url' => $home, 'description' => Brand::description(),
            'applicationCategory' => 'BusinessApplication', 'operatingSystem' => 'Web', 'inLanguage' => str_replace('_', '-', app()->getLocale()), 'image' => $image,
            'publisher' => $org, 'offers' => $offers]);
        $graph[] = ['@type' => 'FAQPage', 'mainEntity' => collect(\App\Support\Faq::all())->map(fn ($faq) => [
            '@type' => 'Question', 'name' => __($faq[0]), 'acceptedAnswer' => ['@type' => 'Answer', 'text' => __($faq[1])],
        ])->values()->all()];
    }
    // '@context' va aquí dentro: fuera de @php, Blade lo tomaría por la directiva @context.
    $jsonLd = Brand::jsonLd(['@context' => 'https://schema.org', '@graph' => $graph]);
?>
<meta name="description" content="<?php echo e($description); ?>">
<?php if($keywords = Brand::keywords()): ?><meta name="keywords" content="<?php echo e($keywords); ?>"><?php endif; ?>
<link rel="canonical" href="<?php echo e($canonical); ?>">
<meta property="og:site_name" content="<?php echo e($name); ?>">
<meta property="og:title" content="<?php echo e(($title ?? null) ?: $name); ?>">
<meta property="og:description" content="<?php echo e($description); ?>">
<meta property="og:url" content="<?php echo e($canonical); ?>">
<meta property="og:type" content="<?php echo e($type ?? 'website'); ?>">
<meta property="og:locale" content="<?php echo e(app()->getLocale() === 'es' ? 'es_HN' : 'en_US'); ?>">
<meta property="og:image" content="<?php echo e($image); ?>">
<?php if($image === $defaultImage): ?>
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<?php endif; ?>
<meta property="og:image:alt" content="<?php echo e($image === $defaultImage ? __('Loyalty cards in Apple Wallet and Google Wallet') : $name); ?>">
<meta name="twitter:card" content="summary_large_image">
<script type="application/ld+json"><?php echo $jsonLd; ?></script>
<?php /**PATH /var/www/fidelia/resources/views/partials/seo.blade.php ENDPATH**/ ?>