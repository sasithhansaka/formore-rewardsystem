
<?php
    $rows = [
        [['☕', __('Coffee shops')], ['💈', __('Barbershops')], ['🏋️', __('Gyms')], ['🍽️', __('Restaurants')], ['💆', __('Spas')], ['👗', __('Clothing stores')],
            ['🩺', __('Clinics')], ['🚗', __('Car washes')], ['💊', __('Pharmacies')], ['💐', __('Flower shops')], ['🥐', __('Bakeries')], ['🔧', __('Hardware stores')]],
        [['🍕', __('Pizzerias')], ['🐾', __('Vet clinics')], ['💅', __('Beauty salons')], ['🍦', __('Ice cream shops')], ['📚', __('Bookstores')], ['🧺', __('Laundromats')],
            ['🍔', __('Burger joints')], ['🦷', __('Dental offices')], ['🌮', __('Taco shops')], ['🧁', __('Pastry shops')], ['🛒', __('Mini-marts')], ['🥗', __('Healthy food')]],
    ];
?>
<section id="brands" class="mk-brands py-20 sm:py-28" aria-labelledby="brands-title">
    <div class="mx-auto max-w-3xl px-4 text-center sm:px-6">
        <h2 id="brands-title" class="text-4xl font-semibold tracking-tight text-balance text-slate-900 sm:text-5xl"><?php echo e(__('Built for businesses that know their customers by name.')); ?></h2>
        <p class="mx-auto mt-5 max-w-2xl text-base text-pretty text-slate-600 sm:text-lg"><?php echo e(__('If you have customers who come back, you have a reason for a card: coffee shops, barbershops, gyms, restaurants, clinics, stores and any business with frequent visits.')); ?></p>
    </div>

    <div class="mt-12 border-y border-slate-200/70 bg-white py-6">
        <div class="space-y-4">
            <?php $__currentLoopData = $rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r => $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="<?php echo \Illuminate\Support\Arr::toCssClasses(['mk-marquee', 'mk-marquee--reverse' => $r === 1]); ?>">
                    <?php $__currentLoopData = [false, true]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $copy): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <ul class="mk-marquee__track" <?php if($copy): ?> aria-hidden="true" <?php else: ?> aria-label="<?php echo e(__('Industries')); ?>" <?php endif; ?>>
                            <?php $__currentLoopData = $row; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$icon, $label]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <li class="flex shrink-0 items-center gap-2.5 rounded-2xl bg-slate-50 px-5 py-3 text-lg font-medium whitespace-nowrap text-slate-700 ring-1 ring-slate-200/80">
                                    <span aria-hidden="true"><?php echo e($icon); ?></span><?php echo e($label); ?>

                                </li>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </ul>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
        <label class="mx-auto mt-5 flex w-fit cursor-pointer items-center gap-2 rounded-full px-3 py-1.5 text-xs font-medium text-slate-500 hover:text-slate-700 motion-reduce:hidden">
            <input type="checkbox" class="mk-brands__pause size-3.5 rounded accent-slate-700"> <?php echo e(__('Pause animation')); ?>

        </label>
    </div>
</section>
<?php /**PATH /var/www/fidelia/resources/views/landing/sections/brands.blade.php ENDPATH**/ ?>