
<?php
    $icon = fn (string $key) => \App\Support\StampIcons::has($key) ? $key : 'star';
    $qr = \App\Support\Qr::svg('Tarjeta de ejemplo', 72);
    $catalog = \App\Onboarding\CreatorCatalog::types();
    $badgeClass = ['retain' => 'bg-emerald-50 text-emerald-800 ring-emerald-200', 'acquire' => 'bg-amber-50 text-amber-900 ring-amber-200'];
    $types = [
        'stamps' => [
            'brand' => 'Grano Norte', 'font' => 'font-serif italic', 'bg' => '#2B1D14', 'fg' => '#FDF4E7', 'label' => '#E7C9A0',
            'strip' => '#F7EBDD', 'stamps' => [10, 4, $icon('coffee'), '#7C4A23', '#D9C2A3'],
            'header' => null, 'fields' => [[__('Until your reward'), '6'], [__('Rewards earned'), '0']],
            'when' => __('Frequent purchases with a similar ticket: coffee shops, barbershops, bakeries, car washes.'),
            'example' => __('After 10 stamps, the next coffee is on the house.'),
        ],
        'cashback' => [
            'brand' => 'Hilo & Trama', 'font' => 'uppercase tracking-wide', 'bg' => '#F5EFE6', 'fg' => '#1F2937', 'label' => '#6B5232',
            'strip' => 'linear-gradient(135deg,#E9DCC8,#D5BE9C)', 'emoji' => '👕 👗 🧥',
            'header' => [__('Balance'), money(12500, 'HNL')], 'fields' => [[__('Tier'), __('Customer')], [__('Cash back rate'), '5 %']],
            'when' => __('Varying ticket sizes where you want the balance spent on a new visit: clothing, hardware stores, supermarkets.'),
            'example' => __('5 % of every purchase comes back as balance for the next one. It’s promotional credit: it can’t be withdrawn as cash.'),
        ],
        'points' => [
            'brand' => 'Leña y Carbón', 'font' => 'font-black uppercase', 'bg' => '#111827', 'fg' => '#F9FAFB', 'label' => '#FBBF24',
            'strip' => 'linear-gradient(135deg,#7C2D12,#F97316)', 'emoji' => '🔥 🥩 🌽',
            'header' => [__('Points'), '340'], 'fields' => [[__('Next reward'), __('Dessert')], [__('To go'), '60 pts']],
            'when' => __('When you want to reward your biggest spenders more and offer a catalog of rewards at different values.'),
            'example' => __('1 point per lempira; 400 points gets a dessert; 1,000 gets a grill platter for two.'),
        ],
        'coupon' => [
            'brand' => 'Horno Alegre', 'font' => 'font-serif italic', 'bg' => '#9F1239', 'fg' => '#FFF1F2', 'label' => '#FECDD3',
            'strip' => 'linear-gradient(135deg,#FDE68A,#FB923C)', 'emoji' => '🍕',
            'header' => [__('Expires'), __('11/30')], 'fields' => [[__('Offer'), __('2-for-1 mediums')], [__('Uses'), '1']],
            'when' => __('To attract new customers or win back those who haven’t visited in a while, with a single-use offer.'),
            'example' => __('2-for-1 medium pizzas, valid for 30 days after the customer gets the coupon.'),
        ],
        'membership' => [
            'brand' => 'Ritmo Gym', 'font' => 'font-black uppercase tracking-wider', 'bg' => '#064E3B', 'fg' => '#ECFDF5', 'label' => '#6EE7B7',
            'strip' => 'linear-gradient(135deg,#065F46,#10B981)', 'emoji' => '🏋️ 🚴 🧘',
            'header' => [__('Member'), 'Ana M.'], 'fields' => [[__('Tier'), __('Gold')], [__('Classes this month'), '8']],
            'when' => __('Repeat customers who belong to a club: gyms, studios, clubs and subscription services.'),
            'example' => __('Gold tier with 10 % off and 8 classes included every month.'),
        ],
        'discount' => [
            'brand' => 'Botica del Parque', 'font' => 'font-semibold', 'bg' => '#FFFFFF', 'fg' => '#065F46', 'label' => '#047857',
            'strip' => 'linear-gradient(135deg,#D1FAE5,#A7F3D0)', 'emoji' => '💊 🌿 🧴',
            'header' => null, 'fields' => [[__('Tier'), __('Frequent')], [__('Discount'), '10 %']],
            'when' => __('When you want an instant perk that’s easy to explain at the register and grows as the customer buys more.'),
            'example' => __('5 % off from the first purchase and 10 % on reaching the Frequent tier.'),
        ],
        'visits' => [
            'brand' => 'Spa Brisa', 'font' => 'uppercase tracking-[0.25em]', 'bg' => '#EDE4D8', 'fg' => '#44403C', 'label' => '#6B635B',
            'strip' => '#E2D6C6', 'stamps' => [8, 6, $icon('leaf'), '#57534E', '#B8A994'],
            'header' => null, 'fields' => [[__('Sessions left'), '2'], [__('Used'), '6']],
            'when' => __('Services sold as packages: spas, therapy, classes, prepaid washes.'),
            'example' => __('Prepaid pack of 8 sessions: each visit uses one up and the customer sees how many are left.'),
        ],
        'gift_card' => [
            'brand' => 'Florería Pétalo', 'font' => 'font-serif italic', 'bg' => '#FCE7F3', 'fg' => '#831843', 'label' => '#9D174D',
            'strip' => 'linear-gradient(135deg,#FBCFE8,#F9A8D4)', 'emoji' => '💐 🌷 🌸',
            'header' => [__('Balance'), money(50000, 'HNL')], 'fields' => [[__('Gift for'), 'Luis R.'], [__('Gift from'), 'Ana M.']],
            'when' => __('Special occasions and corporate gifts: whoever receives the card walks into your business as a new customer.'),
            'example' => __('A card with :amount in balance to give for Mother’s Day.', ['amount' => money(50000, 'HNL')]),
        ],
    ];
?>

<section id="tipos" class="scroll-mt-24 py-20 sm:py-28" aria-labelledby="tipos-title">
    <div class="mx-auto max-w-6xl px-4 sm:px-6">
        <h2 id="tipos-title" class="text-4xl font-semibold tracking-tight text-slate-900 sm:text-6xl"><?php echo e(__('Choose how to reward.')); ?></h2>
        <p class="mt-4 max-w-2xl text-lg text-slate-600">
            <?php echo e(__('Eight card types, each built for a different goal. The examples come from fictional businesses: yours carries your logo, your colors and your images. Open “When to use it?” to see where each one fits best.')); ?>

        </p>

        <div class="mt-12 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <?php $__currentLoopData = $types; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php ([$engine, $type] = [app(config("loyalty.types.$key")), $catalog[$key]]); ?>
                <article class="flex flex-col rounded-3xl bg-white p-3 shadow-[0_18px_50px_-30px_rgba(15,23,42,.45)] ring-1 ring-slate-200/70">
                    <div class="rounded-2xl bg-slate-100 px-4 py-5">
                        <div role="img" aria-label="<?php echo e(__('Sample :type from a fictional business, :brand', ['type' => mb_strtolower(__($type['name'])), 'brand' => $t['brand']])); ?>"
                             class="mx-auto w-full max-w-[210px] overflow-hidden rounded-2xl shadow-lg ring-1 ring-black/10"
                             style="background-color: <?php echo e($t['bg']); ?>; color: <?php echo e($t['fg']); ?>">
                            <div class="flex min-h-11 items-start justify-between gap-2 px-3 pt-3">
                                <span class="truncate text-sm leading-tight <?php echo e($t['font']); ?>"><?php echo e($t['brand']); ?></span>
                                <?php if($t['header']): ?>
                                    <span class="shrink-0 text-right leading-tight">
                                        <span class="block text-[8px] font-semibold uppercase tracking-wide" style="color: <?php echo e($t['label']); ?>"><?php echo e($t['header'][0]); ?></span>
                                        <span class="text-xs font-semibold"><?php echo e($t['header'][1]); ?></span>
                                    </span>
                                <?php endif; ?>
                            </div>
                            <?php if(isset($t['stamps'])): ?>
                                <?php ([$total, $done, $stamp, $on, $off] = $t['stamps']); ?>
                                <div class="mt-1 grid h-20 grid-cols-5 content-center gap-1.5 px-3" style="background: <?php echo e($t['strip']); ?>">
                                    <?php for($i = 1; $i <= $total; $i++): ?>
                                        <span class="mx-auto grid size-6 place-items-center rounded-full bg-white/80 ring-1" style="--tw-ring-color: <?php echo e($i <= $done ? $on : $off); ?>">
                                            <?php echo \App\Support\StampIcons::svg($stamp, $i <= $done ? $on : $off, 13); ?>

                                        </span>
                                    <?php endfor; ?>
                                </div>
                            <?php else: ?>
                                <div class="mt-1 flex h-20 items-center justify-center gap-3 text-3xl" style="background: <?php echo e($t['strip']); ?>"><?php echo e($t['emoji']); ?></div>
                            <?php endif; ?>
                            <div class="grid grid-cols-2 gap-2 px-3 py-2">
                                <?php $__currentLoopData = $t['fields']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$label, $value]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <div class="min-w-0 last:text-right">
                                        <span class="block truncate text-[8px] font-semibold uppercase tracking-wide" style="color: <?php echo e($t['label']); ?>"><?php echo e($label); ?></span>
                                        <span class="block truncate text-xs font-medium"><?php echo e($value); ?></span>
                                    </div>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </div>
                            <div class="flex justify-center pb-3 pt-1">
                                <div class="rounded-md bg-white p-1 [&_svg]:size-16"><?php echo $qr; ?></div>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-1 flex-col px-2 pb-2 pt-4">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-lg font-semibold tracking-tight text-slate-900"><?php echo e(__($type['name'])); ?></h3>
                            <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold ring-1 <?php echo e($badgeClass[$type['goal']]); ?>"><?php echo e(__($type['badge'])); ?></span>
                        </div>
                        <p class="mt-1.5 text-sm text-slate-600"><?php echo e(__($engine->description())); ?></p>
                        <div class="mt-auto pt-4">
                            <button type="button" data-disclosure aria-expanded="false" aria-controls="tipo-<?php echo e($key); ?>-uso"
                                    class="group inline-flex items-center gap-1.5 rounded-lg py-1 text-sm font-semibold text-slate-900 hover:text-brand-700">
                                <?php echo e(__('When to use it?')); ?>

                                <span aria-hidden="true" class="text-base leading-none transition-transform group-aria-expanded:rotate-45 motion-reduce:transition-none">+</span>
                            </button>
                            <div id="tipo-<?php echo e($key); ?>-uso" hidden class="mt-2 space-y-2 rounded-xl bg-slate-50 p-3 text-sm text-slate-700">
                                <p><strong class="font-semibold text-slate-900"><?php echo e(__('When:')); ?></strong> <?php echo e($t['when']); ?></p>
                                <p><strong class="font-semibold text-slate-900"><?php echo e(__('Example:')); ?></strong> <?php echo e($t['example']); ?></p>
                            </div>
                        </div>
                    </div>
                </article>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </div>
</section>
<?php /**PATH /var/www/fidelia/resources/views/landing/sections/types.blade.php ENDPATH**/ ?>