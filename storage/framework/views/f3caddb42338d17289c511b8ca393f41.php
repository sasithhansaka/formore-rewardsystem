
<?php
    $steps = [
        [__('Paper punch cards get wet, bent or left in another wallet.'), __('And with them goes the reason to come back.')],
        [__('You don’t know who’s buying from you.'), __('Not their name, not how often they visit.')],
        [__('You launch a promotion and have no way to tell them.'), __('They find out after it’s over.')],
        [__('Their birthday comes and goes without you knowing.'), __('Weeks go by with no one inviting them back.')],
        [__('With :name, all of that happens on its own.', ['name' => platform_name()]), __('Stamps, updates and greetings go straight to their phone.')],
    ];
?>
<section id="story" class="mk-story" data-story data-step="0" aria-labelledby="story-title">
    <h2 id="story-title" class="sr-only"><?php echo e(__('Why paper punch cards no longer cut it')); ?></h2>
    <div class="mk-story__pin">
        <div class="mk-story__visual" aria-hidden="true">
            <div class="mk-story__scene">
                <div class="mk-story__table"></div>
                <div class="mk-story__paper">
                    <span class="mk-story__paper-title"><?php echo e(__('Stamp card')); ?></span>
                    <span class="mk-story__paper-dots"><?php for($s = 0; $s < 10; $s++): ?><i class="<?php echo \Illuminate\Support\Arr::toCssClasses(['is-on' => $s < 6]); ?>"></i><?php endfor; ?></span>
                </div>
                <div class="mk-story__cup"></div>
                <div class="mk-story__note mk-story__note--who"><?php echo e(__('What was their name?')); ?></div>
                <div class="mk-story__note mk-story__note--promo">📣 <?php echo e(__('2-for-1 today only')); ?></div>
                <div class="mk-story__phone">
                    <span class="mk-story__push"><b>Tostadero Luna</b><?php echo e(__('Just 2 more stamps to your free coffee!')); ?></span>
                    <span class="mk-story__push"><b>Tostadero Luna</b>🎂 <?php echo e(__('Happy birthday, :name! You have a gift.', ['name' => 'Sofía'])); ?></span>
                </div>
            </div>
        </div>

        <ol class="mk-story__steps">
            <?php $__currentLoopData = $steps; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$strong, $soft]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <li class="mk-story__step" data-story-step>
                    <p class="text-3xl leading-[1.12] font-semibold tracking-tight text-balance text-slate-900 sm:text-4xl lg:text-5xl">
                        <?php echo e($strong); ?> <span class="text-slate-500"><?php echo e($soft); ?></span>
                    </p>
                </li>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </ol>
    </div>
</section>
<?php /**PATH /var/www/fidelia/resources/views/landing/sections/story.blade.php ENDPATH**/ ?>