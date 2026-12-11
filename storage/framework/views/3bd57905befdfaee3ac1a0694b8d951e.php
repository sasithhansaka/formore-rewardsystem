
<?php ($faqs = \App\Support\Faq::all()); ?>


<section id="preguntas" class="scroll-mt-24 pb-6 pt-20 sm:py-28" aria-labelledby="preguntas-title">
    <div class="mx-auto max-w-3xl px-4 sm:px-6">
        <h2 id="preguntas-title" class="text-4xl font-semibold tracking-tight text-slate-900 sm:text-6xl"><?php echo e(__('Frequently asked questions.')); ?></h2>

        <div class="mt-10 divide-y divide-slate-200 border-y border-slate-200">
            <?php $__currentLoopData = $faqs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $faq): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <details class="group" <?php if(is_string($key)): ?> id="pregunta-<?php echo e($key); ?>" <?php endif; ?>>
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 py-5 font-medium text-slate-900 hover:text-brand-700 [&::-webkit-details-marker]:hidden">
                        <?php echo e($faq[0]); ?>

                        <span aria-hidden="true" class="text-xl leading-none text-slate-500 transition-transform group-open:rotate-45 motion-reduce:transition-none">+</span>
                    </summary>
                    <div class="pb-5 text-slate-600">
                        <p><?php echo e($faq[1]); ?></p>
                        <?php if(isset($faq[2])): ?>
                            <a href="<?php echo e($faq[2][1]); ?>" class="mt-2 inline-block font-medium text-slate-900 underline decoration-slate-300 underline-offset-4 hover:decoration-slate-900"><?php echo e($faq[2][0]); ?></a>
                        <?php endif; ?>
                    </div>
                </details>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </div>
</section>
<?php /**PATH /var/www/fidelia/resources/views/landing/sections/faq.blade.php ENDPATH**/ ?>