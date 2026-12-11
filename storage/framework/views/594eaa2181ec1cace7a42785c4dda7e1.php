
<?php
    $icon = fn (string $key) => \App\Support\StampIcons::has($key) ? $key : 'star';
    $cup = $icon('coffee');
    $swatches = ['#64748b' => [1], '#1e3a8a' => [2, 3, 4], '#7c2d12' => [5], '#14532d' => []];
    $in = fn (array $scenes) => implode(' ', array_map(fn ($s) => 'lb-in-'.$s, $scenes));
    $corners = fn (string $size) => collect(['left-0 top-0 rounded-tl-xl border-l-[3px] border-t-[3px]', 'right-0 top-0 rounded-tr-xl border-r-[3px] border-t-[3px]', 'bottom-0 left-0 rounded-bl-xl border-b-[3px] border-l-[3px]', 'bottom-0 right-0 rounded-br-xl border-b-[3px] border-r-[3px]'])
        ->map(fn ($c) => '<span class="absolute '.$size.' '.$c.' border-amber-400"></span>')->implode('');
?>

<section id="como" class="scroll-mt-24 py-20 sm:py-28" aria-labelledby="como-title">
    <div class="mx-auto max-w-6xl px-4 sm:px-6">
        <h2 id="como-title" class="text-4xl font-semibold tracking-tight text-slate-900 sm:text-6xl"><?php echo e(__('Three steps. That’s it.')); ?></h2>
        <p class="mt-4 max-w-xl text-lg text-slate-600"><?php echo e(__('You design the card, your customers save it on their phone, and you stamp it with every purchase.')); ?></p>

        <ol class="mt-12 grid gap-5 lg:grid-cols-3">
            
            <li class="overflow-hidden rounded-3xl bg-white shadow-[0_24px_60px_-34px_rgba(15,23,42,.45)] ring-1 ring-slate-200/70">
                <div class="relative h-[400px] overflow-hidden bg-gradient-to-b from-slate-100 to-slate-200/80" aria-hidden="true"
                     data-demo="crear" data-scenes="1600,2300,2300,2300,2600" data-scene="5">
                    <div class="absolute left-1/2 top-8 w-[224px] -translate-x-1/2 rounded-[2.6rem] bg-slate-900 p-[7px] shadow-2xl">
                        <div class="relative h-[460px] overflow-hidden rounded-[2.2rem] bg-slate-100">
                            <div class="absolute left-1/2 top-2 h-[18px] w-[70px] -translate-x-1/2 rounded-full bg-black"></div>
                            <div class="flex justify-between px-6 pt-2.5 text-[10px] font-semibold text-slate-900"><span>9:41</span><span>●●●</span></div>
                            <div class="flex justify-between px-4 pt-3 text-[10px] text-blue-600"><span><?php echo e(__('Done')); ?></span><span>•••</span></div>

                            <div class="lb-card mx-3 mt-2 rounded-xl p-3 text-white shadow-md">
                                <div class="flex items-center gap-1.5">
                                    <span class="lb-fx <?php echo e($in([3, 4, 5])); ?> grid size-6 shrink-0 place-items-center rounded-full bg-amber-100 text-[9px] font-bold text-amber-900 ring-2 ring-white/70">CS</span>
                                    <p class="whitespace-nowrap font-serif text-[12.5px] italic">CEY Systems Solutions</p>
                                </div>
                                <div class="mt-2 grid grid-cols-5 gap-1.5 rounded-lg bg-amber-50/95 p-2">
                                    <?php for($i = 1; $i <= 10; $i++): ?>
                                        <span class="<?php echo \Illuminate\Support\Arr::toCssClasses(['relative grid aspect-square place-items-center rounded-full', 'bg-amber-200' => $i <= 6, 'ring-1 ring-amber-300' => $i > 6]); ?>">
                                            <span class="lb-fx <?php echo e($in([1, 2, 3])); ?> absolute inset-0 grid place-items-center"><?php echo \App\Support\StampIcons::svg('star', $i <= 6 ? '#78350F' : '#D6B98C', 12); ?></span>
                                            <span class="lb-fx <?php echo e($in([4, 5])); ?> absolute inset-0 grid place-items-center"><?php echo \App\Support\StampIcons::svg($cup, $i <= 6 ? '#78350F' : '#D6B98C', 12); ?></span>
                                        </span>
                                    <?php endfor; ?>
                                </div>
                                <div class="mt-2 flex justify-between text-[8px] uppercase tracking-wide text-white/70"><span><?php echo e(__('Until your reward')); ?></span><span><?php echo e(__('Rewards earned')); ?></span></div>
                                <div class="flex justify-between text-sm"><span>4</span><span>0</span></div>
                            </div>

                            <div class="mt-3 h-full space-y-2.5 rounded-t-2xl bg-white p-3 text-[10px] font-medium text-slate-700 shadow-[0_-8px_24px_-12px_rgba(15,23,42,.3)]">
                                <div class="flex items-center gap-2">
                                    <span class="w-11"><?php echo e(__('Colors')); ?></span>
                                    <span class="flex gap-2">
                                        <?php $__currentLoopData = $swatches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $color => $selected): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <span class="relative size-6 rounded-full ring-1 ring-black/10" style="background-color: <?php echo e($color); ?>">
                                                <?php if($selected): ?><span class="lb-fx <?php echo e($in($selected)); ?> absolute -inset-[3px] rounded-full ring-2 ring-brand-600"></span><?php endif; ?>
                                                <?php if($color === '#1e3a8a'): ?><span class="lb-tap lb-in-2"></span><?php endif; ?>
                                                <?php if($color === '#7c2d12'): ?><span class="lb-tap lb-in-5"></span><?php endif; ?>
                                            </span>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="w-11">Logo</span>
                                    <span class="relative grid">
                                        <span class="lb-fx <?php echo e($in([1, 2])); ?> col-start-1 row-start-1 rounded-md border border-dashed border-slate-300 px-2 py-1 text-slate-500"><?php echo e(__('Upload logo')); ?></span>
                                        <span class="lb-fx <?php echo e($in([3, 4, 5])); ?> col-start-1 row-start-1 rounded-md bg-emerald-50 px-2 py-1 text-emerald-700 ring-1 ring-emerald-200">logo.png ✓</span>
                                        <span class="lb-tap lb-in-3"></span>
                                    </span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="w-11"><?php echo e(__('Stamps')); ?></span>
                                    <?php $__currentLoopData = ['star' => [1, 2, 3], $cup => [4, 5], $icon('heart') => []]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $selected): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <span class="relative grid size-6 place-items-center rounded-md bg-slate-100">
                                            <?php echo \App\Support\StampIcons::svg($key, '#334155', 13); ?>

                                            <?php if($selected): ?><span class="lb-fx <?php echo e($in($selected)); ?> absolute -inset-[2px] rounded-lg ring-2 ring-brand-600"></span><?php endif; ?>
                                            <?php if($key === $cup): ?><span class="lb-tap lb-in-4"></span><?php endif; ?>
                                        </span>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="p-6">
                    <p class="text-sm font-semibold text-brand-600"><?php echo e(__('Step :n', ['n' => 1])); ?></p>
                    <h3 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900"><?php echo e(__('You design it')); ?></h3>
                    <p class="mt-2 text-slate-600"><?php echo e(__('Pick the card type, your colors, your logo and the stamp icon. See the result instantly, exactly as your customers will.')); ?></p>
                </div>
            </li>

            
            <li class="overflow-hidden rounded-3xl bg-white shadow-[0_24px_60px_-34px_rgba(15,23,42,.45)] ring-1 ring-slate-200/70">
                <div class="relative h-[400px] overflow-hidden bg-gradient-to-b from-slate-100 to-slate-200/80" aria-hidden="true"
                     data-demo="guardar" data-scenes="2600,4300,2600,2600" data-scene="2">
                    <div class="absolute left-1/2 top-8 w-[224px] -translate-x-1/2 rounded-[2.6rem] bg-slate-900 p-[7px] shadow-2xl">
                        <div class="relative h-[460px] overflow-hidden rounded-[2.2rem] bg-white">
                            
                            <div class="lb-scene lb-in-1 bg-gradient-to-b from-slate-600 via-slate-800 to-slate-950">
                                <div class="flex justify-between px-6 pt-2.5 text-[10px] font-semibold text-white"><span>9:41</span><span>●●●</span></div>
                                <div class="absolute left-1/2 top-[64px] size-[176px] -translate-x-1/2">
                                    <div class="absolute inset-3 -rotate-2 rounded-lg bg-white p-2 text-center shadow-xl">
                                        <p class="font-serif text-[11px] italic text-slate-900">CEY Systems Solutions</p>
                                        <div class="mx-auto mt-1 w-[96px] [&_svg]:h-auto [&_svg]:w-full"><?php echo \App\Support\Qr::svg('Ejemplo: QR de inscripción', 96); ?></div>
                                        <p class="mt-1 text-[8px] font-medium text-slate-600"><?php echo e(__('Scan to get your card')); ?></p>
                                    </div>
                                    <div class="lb-frame absolute inset-0"><?php echo $corners('size-7'); ?></div>
                                    <span class="lb-scanline absolute inset-x-3 top-[6%] h-0.5 rounded bg-amber-300 shadow-[0_0_12px_3px_rgba(252,211,77,.65)]"></span>
                                </div>
                                <div class="absolute inset-x-3 top-[262px] flex items-center justify-center gap-1.5 whitespace-nowrap rounded-full bg-amber-300 px-2 py-1.5 text-[9px] font-semibold text-slate-900 shadow-lg">
                                    <span><?php echo e(__('Get your card')); ?> · CEY Systems Solutions</span>
                                    <span class="lb-tap lb-in-1" style="--lb-tap-at: 1.5s"></span>
                                </div>
                                <p class="absolute inset-x-0 top-[310px] text-center text-[10px] text-white/70"><?php echo e(__('Point your camera at the code')); ?></p>
                            </div>

                            
                            <div class="lb-scene lb-in-2 bg-slate-50">
                                <div class="bg-[#1e3a8a] px-4 pb-4 pt-2.5 text-center text-white">
                                    <div class="flex justify-between px-2 text-[10px] font-semibold"><span>9:41</span><span>●●●</span></div>
                                    <p class="mt-3 text-[8px] font-semibold uppercase tracking-widest text-white/80"><?php echo e(__('Stamp card')); ?></p>
                                    <p class="text-sm font-bold">Club CEYSS</p>
                                    <p class="mx-auto mt-1.5 w-fit rounded-full bg-white/15 px-2 py-0.5 text-[8px]">🎁 <?php echo e(__('Welcome gift: 1 stamp')); ?></p>
                                </div>
                                <div class="space-y-2 p-3 text-[9px] text-slate-700">
                                    <div>
                                        <p class="font-medium"><?php echo e(__('Name')); ?> <span class="text-red-500">*</span></p>
                                        <p class="mt-0.5 h-6 rounded-md bg-white px-2 py-1.5 text-[10px] text-slate-900 ring-1 ring-slate-300"><span data-type data-at="2" data-delay="250">Mateo Amaya</span><span class="lb-caret"></span></p>
                                    </div>
                                    <div>
                                        <p class="font-medium"><?php echo e(__('Phone (WhatsApp)')); ?> <span class="text-red-500">*</span></p>
                                        <p class="mt-0.5 h-6 rounded-md bg-white px-2 py-1.5 text-[10px] text-slate-900 ring-1 ring-slate-300"><span data-type data-at="2" data-delay="1500">8883-6003</span></p>
                                    </div>
                                    <div>
                                        <p class="font-medium"><?php echo e(__('Date of birth')); ?> <span class="font-normal text-slate-500"><?php echo e(__('(optional)')); ?></span></p>
                                        <p class="mt-0.5 h-6 rounded-md bg-white px-2 py-1.5 text-[10px] text-slate-400 ring-1 ring-slate-300"><?php echo e(__('dd/mm/yyyy')); ?></p>
                                    </div>
                                    <p class="flex items-start gap-1.5 rounded-lg bg-white p-2 ring-1 ring-slate-200">
                                        <span class="relative mt-px grid size-3 shrink-0 place-items-center rounded-sm ring-1 ring-slate-400">
                                            <span class="lb-fx lb-in-2 absolute inset-0 grid place-items-center rounded-sm bg-[#1e3a8a] text-[8px] leading-none text-white" style="--lb-delay: 2.4s">✓</span>
                                        </span>
                                        <?php echo e(__('I accept the program terms.')); ?>

                                    </p>
                                    <p class="relative rounded-lg bg-[#1e3a8a] py-2 text-center text-[10px] font-semibold text-white">
                                        <?php echo e(__('Get my card')); ?>

                                        <span class="lb-tap lb-in-2" style="--lb-tap-at: 3.1s; left: 50%; top: 50%"></span>
                                    </p>
                                </div>
                            </div>

                            
                            <div class="lb-scene lb-in-3 bg-slate-100">
                                <div class="flex justify-between px-6 pt-2.5 text-[10px] font-semibold text-slate-900"><span>9:41</span><span>●●●</span></div>
                                <div class="mt-3 flex items-center justify-between px-4 text-[10px]">
                                    <span class="text-blue-600"><?php echo e(__('Cancel')); ?></span>
                                    <span class="relative font-semibold text-blue-600"><?php echo e(__('Add')); ?><span class="lb-tap lb-in-3" style="--lb-tap-at: 1.4s"></span></span>
                                </div>
                                <div class="lb-fx lb-in-3 mx-4 mt-4 rounded-xl bg-[#1e3a8a] p-3 text-white shadow-lg" style="--lb-delay: .1s">
                                    <p class="font-serif text-xs italic">CEY Systems Solutions</p>
                                    <div class="mt-2 grid grid-cols-5 gap-1 rounded-md bg-amber-50/95 p-1.5">
                                        <?php for($i = 1; $i <= 10; $i++): ?>
                                            <span class="<?php echo \Illuminate\Support\Arr::toCssClasses(['grid aspect-square place-items-center rounded-full', 'bg-amber-200' => $i === 1, 'ring-1 ring-amber-300' => $i > 1]); ?>"><?php echo \App\Support\StampIcons::svg($cup, $i === 1 ? '#78350F' : '#D6B98C', 10); ?></span>
                                        <?php endfor; ?>
                                    </div>
                                    <div class="mt-1.5 flex justify-between text-[7px] uppercase tracking-wide text-white/70"><span><?php echo e(__('Stamps')); ?></span><span><?php echo e(__('Until your reward')); ?></span></div>
                                    <div class="flex justify-between text-xs"><span>1 / 10</span><span>9</span></div>
                                    <div class="mx-auto mt-2 w-[64px] rounded-md bg-white p-1 [&_svg]:h-auto [&_svg]:w-full"><?php echo \App\Support\Qr::svg('Ejemplo: tarjeta nueva', 64); ?></div>
                                </div>
                                <p class="mt-3 text-center text-[9px] text-slate-500"><?php echo e(__('Add to Apple Wallet')); ?></p>
                            </div>

                            
                            <div class="lb-scene lb-in-4 bg-black">
                                <div class="flex justify-between px-6 pt-2.5 text-[10px] font-semibold text-white"><span>9:41</span><span>●●●</span></div>
                                <p class="px-4 pt-4 text-lg font-bold text-white">Wallet</p>
                                <div class="mx-3 mt-3 h-12 rounded-t-xl bg-slate-700 px-3 pt-2 text-[9px] font-semibold text-white/80"><?php echo e(__('Boarding pass')); ?></div>
                                <div class="lb-fx lb-in-4 lb-rise relative -mt-5 mx-3 rounded-xl bg-[#1e3a8a] p-3 text-white shadow-2xl">
                                    <p class="font-serif text-xs italic">CEY Systems Solutions</p>
                                    <div class="mt-2 grid grid-cols-5 gap-1 rounded-md bg-amber-50/95 p-1.5">
                                        <?php for($i = 1; $i <= 10; $i++): ?>
                                            <span class="<?php echo \Illuminate\Support\Arr::toCssClasses(['grid aspect-square place-items-center rounded-full', 'bg-amber-200' => $i === 1, 'ring-1 ring-amber-300' => $i > 1]); ?>"><?php echo \App\Support\StampIcons::svg($cup, $i === 1 ? '#78350F' : '#D6B98C', 10); ?></span>
                                        <?php endfor; ?>
                                    </div>
                                    <div class="mt-1.5 flex justify-between text-xs"><span>1 / 10</span><span>9</span></div>
                                </div>
                                <p class="lb-fx lb-in-4 mx-auto mt-4 w-fit rounded-full bg-white/15 px-3 py-1 text-[10px] font-medium text-white" style="--lb-delay: .9s">✓ <?php echo e(__('Card saved')); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="p-6">
                    <p class="text-sm font-semibold text-brand-600"><?php echo e(__('Step :n', ['n' => 2])); ?></p>
                    <h3 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900"><?php echo e(__('They save it')); ?></h3>
                    <p class="mt-2 text-slate-600"><?php echo e(__('Your customers scan your store’s QR code with their camera, fill out a short form and save the card to Apple Wallet or Google Wallet. No app to install.')); ?></p>
                </div>
            </li>

            
            <li class="overflow-hidden rounded-3xl bg-white shadow-[0_24px_60px_-34px_rgba(15,23,42,.45)] ring-1 ring-slate-200/70">
                <div class="relative h-[400px] overflow-hidden bg-gradient-to-b from-slate-100 to-slate-200/80" aria-hidden="true"
                     data-demo="sellar" data-scenes="2600,2800,3400" data-scene="3">
                    
                    <div class="absolute left-[6%] top-10 w-[190px] -rotate-6 rounded-[2.3rem] bg-slate-900 p-[6px] shadow-xl">
                        <div class="relative h-[400px] overflow-hidden rounded-[2rem] bg-slate-100">
                            <div class="absolute left-1/2 top-2 h-4 w-16 -translate-x-1/2 rounded-full bg-black"></div>
                            <div class="lb-fx lb-in-3 lb-drop absolute inset-x-2 top-7 z-10 rounded-xl bg-white/95 p-2 text-[8px] text-slate-800 shadow-lg ring-1 ring-black/5" style="--lb-delay: .9s">
                                <p class="flex items-center gap-1 font-semibold"><span class="size-3 rounded bg-[#1e293b]"></span> CEY Systems Solutions <span class="ml-auto font-normal text-slate-400"><?php echo e(__('now')); ?></span></p>
                                <p class="mt-0.5"><?php echo e(__('Until your reward: :n', ['n' => 4])); ?></p>
                            </div>
                            <div class="mx-2.5 mt-9 rounded-xl bg-[#1e293b] p-2.5 text-white">
                                <p class="font-serif text-xs italic">CEY Systems Solutions</p>
                                <div class="mt-2 grid grid-cols-5 gap-1 rounded-md bg-amber-50/95 p-1.5">
                                    <?php for($i = 1; $i <= 10; $i++): ?>
                                        <span class="<?php echo \Illuminate\Support\Arr::toCssClasses(['relative grid aspect-square place-items-center rounded-full', 'bg-amber-200' => $i <= 5, 'ring-1 ring-amber-300' => $i > 5]); ?>">
                                            <?php echo \App\Support\StampIcons::svg($cup, $i <= 5 ? '#78350F' : '#D6B98C', 10); ?>

                                            <?php if($i === 6): ?>
                                                <span class="lb-fx lb-in-3 lb-stamp absolute inset-0 grid place-items-center rounded-full bg-amber-200" style="--lb-delay: .5s"><?php echo \App\Support\StampIcons::svg($cup, '#78350F', 10); ?></span>
                                            <?php endif; ?>
                                        </span>
                                    <?php endfor; ?>
                                </div>
                                <div class="mt-1.5 flex justify-between text-[7px] uppercase tracking-wide text-white/70"><span><?php echo e(__('Until your reward')); ?></span><span><?php echo e(__('Rewards earned')); ?></span></div>
                                <div class="flex justify-between text-xs">
                                    <span class="relative grid"><span class="lb-fx <?php echo e($in([1, 2])); ?> col-start-1 row-start-1">5</span><span class="lb-fx lb-in-3 col-start-1 row-start-1" style="--lb-delay: .5s">4</span></span>
                                    <span>0</span>
                                </div>
                            </div>
                            <div class="mx-auto mt-3 w-[84px] rounded-md bg-white p-1.5 shadow [&_svg]:h-auto [&_svg]:w-full"><?php echo \App\Support\Qr::svg('Ejemplo: tarjeta de cliente', 84); ?></div>
                        </div>
                    </div>

                    
                    <div class="absolute right-[4%] top-24 w-[190px] rotate-3 rounded-[2.3rem] bg-slate-900 p-[6px] shadow-2xl">
                        <div class="relative h-[400px] overflow-hidden rounded-[2rem] bg-slate-50">
                            <div class="lb-scene lb-in-1 bg-gradient-to-b from-slate-600 via-slate-800 to-slate-950">
                                <div class="absolute left-1/2 top-2 h-4 w-16 -translate-x-1/2 rounded-full bg-black"></div>
                                <p class="pt-8 text-center text-[10px] font-medium text-white/80"><?php echo e(__('Scan card')); ?></p>
                                <div class="absolute left-1/2 top-16 size-[140px] -translate-x-1/2">
                                    <div class="absolute inset-4 rounded-md bg-white p-1.5 [&_svg]:h-auto [&_svg]:w-full"><?php echo \App\Support\Qr::svg('Ejemplo: tarjeta de cliente', 96); ?></div>
                                    <div class="lb-frame absolute inset-0"><?php echo $corners('size-6'); ?></div>
                                    <span class="lb-scanline absolute inset-x-3 top-[6%] h-0.5 rounded bg-amber-300 shadow-[0_0_12px_3px_rgba(252,211,77,.65)]"></span>
                                </div>
                            </div>

                            <div class="lb-scene <?php echo e($in([2, 3])); ?>">
                                <div class="absolute left-1/2 top-2 z-10 h-4 w-16 -translate-x-1/2 rounded-full bg-black"></div>
                                <div class="bg-[#1e293b] px-3 pb-3 pt-8 text-white">
                                    <p class="text-[8px] opacity-80">Club CEYSS · <?php echo e(__('Stamp card')); ?></p>
                                    <div class="mt-1 flex items-end justify-between">
                                        <p class="text-sm font-semibold">Mateo A.</p>
                                        <p class="text-right"><span class="block text-[7px] uppercase opacity-80"><?php echo e(__('Stamps')); ?></span>
                                            <span class="relative grid text-lg font-light leading-none"><span class="lb-fx lb-in-2 col-start-1 row-start-1">5 / 10</span><span class="lb-fx lb-in-3 col-start-1 row-start-1">6 / 10</span></span>
                                        </p>
                                    </div>
                                </div>
                                <p class="lb-fx lb-in-3 mx-2.5 mt-2.5 rounded-lg bg-emerald-50 px-2 py-1.5 text-[9px] font-medium text-emerald-800 ring-1 ring-emerald-200"><?php echo e(__('Credited: +1 stamp.')); ?></p>
                                <div class="mx-2.5 mt-2.5 rounded-xl bg-white p-2.5 text-[9px] text-slate-700 ring-1 ring-slate-200">
                                    <p class="font-medium"><?php echo e(__('Record purchase (:currency)', ['currency' => 'HNL'])); ?></p>
                                    <div class="mt-1 flex gap-1.5"><span class="flex-1 rounded-md px-2 py-1.5 text-slate-400 ring-1 ring-slate-300">0.00</span><span class="rounded-md bg-slate-900 px-2 py-1.5 font-semibold text-white"><?php echo e(__('Credit')); ?></span></div>
                                </div>
                                <div class="mx-2.5 mt-2 flex items-end gap-1.5 rounded-xl bg-white p-2.5 text-[9px] text-slate-700 ring-1 ring-slate-200">
                                    <div class="flex-1"><p class="font-medium"><?php echo e(__('Stamp without an amount (visit)')); ?></p><p class="mt-1 rounded-md px-2 py-1.5 text-slate-900 ring-1 ring-slate-300">1</p></div>
                                    <span class="relative rounded-md bg-slate-100 px-2 py-1.5 font-semibold text-slate-900 ring-1 ring-slate-300"><?php echo e(__('+ Stamp')); ?><span class="lb-tap lb-in-2" style="--lb-tap-at: 1.5s"></span></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="p-6">
                    <p class="text-sm font-semibold text-brand-600"><?php echo e(__('Step :n', ['n' => 3])); ?></p>
                    <h3 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900"><?php echo e(__('You stamp it')); ?></h3>
                    <p class="mt-2 text-slate-600"><?php echo e(__('Your team scans the customer’s card from their phone’s browser and adds the stamp. The pass updates itself in their Wallet.')); ?></p>
                </div>
            </li>
        </ol>
    </div>
</section>
<?php /**PATH /var/www/fidelia/resources/views/landing/sections/steps.blade.php ENDPATH**/ ?>