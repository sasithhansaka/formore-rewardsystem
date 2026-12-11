
<?php use \App\Support\Marketing; ?>
<?php use \App\Support\StampIcons; ?>
<?php use \App\Models\SubscriptionPlan; ?>
<?php
    $brand = platform_name();
    $trialDays = Marketing::trialDays();
    $supportEmail = platform_setting('support_email'); // Sin correo de soporte configurado no mostramos el no-reply.
    $agencyPlans = Marketing::agencyPlans();
    // Mismo criterio que AgencyController::subaccountPlan() para el plan que reciben las subcuentas.
    $plans = Marketing::plans();
    $merchantPlan = $plans->firstWhere('code', 'empresarial')
        ?? $plans->sortByDesc('sort')->first(fn (SubscriptionPlan $p) => ! $p->limit('subaccounts'));
    $merchantPlanName = $merchantPlan?->name;
    $has = fn (?string $feature) => $feature === null || in_array($feature, $merchantPlan?->features ?? [], true);

    // Código QR decorativo del teléfono de la portada (21×21: tres marcas de esquina + módulos de relleno).
    $qrCells = [];
    for ($y = 0; $y < 21; $y++) {
        for ($x = 0; $x < 21; $x++) {
            [$fx, $fy] = [$x % 14, $y % 14];
            $finder = ($x < 7 || $x > 13) && ($y < 7 || $y > 13) && ! ($x > 13 && $y > 13);
            $on = $finder ? (min($fx, $fy) === 0 || max($fx, $fy) === 6 || ($fx >= 2 && $fx <= 4 && $fy >= 2 && $fy <= 4)) : ($x * 7 + $y * 13 + $x * $y) % 5 < 2;
            if ($on) {
                $qrCells[] = [$x, $y];
            }
        }
    }

    $section = 'scroll-mt-28 py-16 sm:py-24';
    $wrap = 'mx-auto max-w-6xl px-4 sm:px-6';
    $h2 = 'text-4xl font-semibold tracking-tight text-ink sm:text-5xl';
    $card = 'rounded-3xl bg-white p-6 shadow-[0_18px_50px_-24px_rgba(15,23,42,0.25)] ring-1 ring-slate-200/70';
    $chip = ['brand' => 'bg-brand-50 text-brand-600', 'amber' => 'bg-amber-50 text-amber-600', 'green' => 'bg-emerald-50 text-emerald-700'];
    $ctaGreen = 'inline-flex items-center justify-center gap-2 rounded-full bg-green-700 px-6 py-3.5 text-base font-semibold text-white shadow-sm transition hover:bg-green-800';
    $ctaLight = 'inline-flex items-center justify-center gap-2 rounded-full bg-white px-6 py-3.5 text-base font-semibold text-ink shadow-sm ring-1 ring-slate-300 transition hover:bg-slate-50';
    $ctaDark = 'inline-flex items-center justify-center gap-2 rounded-xl bg-ink px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-800';

    // Lista agrupada de lo que trae cada subcuenta: [texto, función del plan requerida o null].
    $subaccountGroups = [
        __('Cards in the Wallet') => [
            [__('Apple Wallet & Google Wallet'), null],
            [__('8 types: stamps, points, membership, discount, cashback, coupon, visits and gift card'), null],
            [__('Design with logo, colors and stamp icons'), null],
            [__('QR code or PDF417'), null],
            [__('Store location on the pass (Apple can show it on the lock screen near the business)'), null],
        ],
        __('Customers') => [
            [__('Sign-up by link or QR code'), null],
            [__('A profile for each customer with their history'), null],
            [__('RFM segments'), 'rfm'],
            [__('Referral program'), 'referrals'],
            [__('CSV/Excel export'), 'export'],
        ],
        __('Communication') => [
            [__('Notifications on the Wallet card (Google allows up to 3 per card every 24 hours)'), null],
            [__('Campaigns by segment'), 'campaigns'],
            [__('Automations: welcome, birthday, inactive customers and more'), 'automations'],
            [__('WhatsApp (each message has the provider cost)'), 'whatsapp'],
        ],
        __('Operations') => [
            [__('Cashier scanner from the phone browser'), null],
            [__('Branches and team with roles'), null],
            [__('Coupons and rewards'), null],
            [__('Audit trail'), null],
            [__('REST API and webhooks to connect the POS'), 'api'],
        ],
    ];

    $paypal = \App\Billing\PayPal::enabled(); // los textos de pago solo prometen PayPal si está activo (como App\Support\Faq)
    $faqs = [
        [__('What is a sub-account?'), __('It is the account of a business inside your agency. It has its own dashboard, cards, customers, branches and team, and its data never mixes with that of other businesses.')],
        [__('How do I activate the agency plan?'), $paypal
            ? __('Create your trial account with the builder on this page. When you want to add businesses, go to Plan & billing in your dashboard and pay for an agency plan: that same account becomes the main account of your agency.')
            : ($supportEmail
                ? __('Create your trial account with the builder on this page. When you want to add businesses, write to us at :email: we record your payment and turn that same account into the main account of your agency.', ['email' => $supportEmail])
                : __('Create your trial account with the builder on this page. When you want to add businesses, write to us: we record your payment and turn that same account into the main account of your agency.'))],
        [__('Do I need a credit card?'), $paypal
            ? __('Not for the trial: you pay nothing during the trial. When you subscribe, you pay from your dashboard with PayPal: with your PayPal account or with a debit or credit card, without creating an account. PayPal processes the payment and the platform does not store card details.')
            : __('No. You pay nothing during the trial, and we agree on the plan payment with you and record it ourselves.')],
        [__('What if I need more sub-accounts than included?'), $paypal
            ? __('You buy extra sub-accounts in Plan & billing, at the price per sub-account of your plan, or switch to the plan that includes more. The dashboard lets you know when you are using all your seats.')
            : __('You ask us for extra sub-accounts at the price per sub-account of your plan, or switch to the plan that includes more. The dashboard lets you know when you are using all your seats.')],
        [__('Do I lose what I did during the trial?'), __('No. The account you create for the trial is the same one that becomes your agency account; your cards and settings stay.')],
        [__('Can my clients access their own dashboard?'), __('Yes. In each sub-account you can invite the business owner and their team with the right role. You can still enter any of them from your agency.')],
        [__('How much do I charge my businesses?'), __('You decide. We charge you for the agency plan; whatever you agree with each business stays between you.')],
        [__('Does each business keep its own brand?'), __('On the cards, yes: the pass shows the name, logo and colors of each business. The admin dashboard carries the :brand brand; it is not a white-label solution.', ['brand' => $brand])],
        [__('Can I connect the POS of my businesses?'), __('Yes, with our REST API and webhooks. We have no ready-made connectors for specific POS systems: the connection is made through the API.')],
    ];
?>
<?php if (isset($component)) { $__componentOriginalf103f87f9e6975b672a2453f5462c100 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalf103f87f9e6975b672a2453f5462c100 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.layouts.marketing','data' => ['title' => __('Plans for agencies')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('layouts.marketing'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Plans for agencies'))]); ?>
     <?php $__env->slot('nav', null, []); ?> 
        <a href="#como"><?php echo e(__('How it works')); ?></a>
        <a href="#incluye"><?php echo e(__('What is included')); ?></a>
        <a href="#planes-agencia"><?php echo e(__('Plans')); ?></a>
        <a href="#preguntas"><?php echo e(__('Questions')); ?></a>
        <a href="<?php echo e(route('docs.api')); ?>">API</a>
     <?php $__env->endSlot(); ?>
    <div class="overflow-x-clip">
        
        <section class="relative pb-16 pt-32 sm:pb-24 sm:pt-40">
            <div aria-hidden="true" class="pointer-events-none absolute -left-24 top-20 size-80 rounded-full bg-emerald-200/30 blur-3xl"></div>
            <div class="<?php echo e($wrap); ?> relative grid items-center gap-12 lg:grid-cols-[1.15fr_0.85fr]">
                <div>
                    <p class="inline-flex items-center gap-2 rounded-full bg-white px-3 py-1 text-sm font-medium text-slate-600 shadow-sm ring-1 ring-slate-200">
                        <span class="size-2 rounded-full bg-amber-500" aria-hidden="true"></span> <?php echo e(__('Plans for agencies')); ?>

                    </p>
                    <h1 class="mt-5 text-5xl font-semibold leading-[1.05] tracking-tight text-ink sm:text-6xl lg:text-7xl"><?php echo e(__('Bring digital loyalty to every business you serve.')); ?></h1>
                    <p class="mt-6 max-w-xl text-lg text-slate-600"><?php echo e(__('Manage the cards of several businesses from one dashboard. Your agency pays a fixed plan and you decide how much to charge each client.')); ?></p>
                    <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                        <a href="#crear" class="<?php echo e($ctaGreen); ?>"><?php echo e(__('Try free for :days days', ['days' => $trialDays])); ?></a>
                        <a href="#planes-agencia" class="<?php echo e($ctaLight); ?>"><?php echo e(__('See agency plans')); ?></a>
                    </div>
                    <p class="mt-4 text-sm text-slate-500"><?php echo e(__('No credit card required.')); ?></p>
                </div>

                
                <div class="mx-auto w-full max-w-[300px]" aria-hidden="true">
                    <div class="relative rounded-[3rem] bg-slate-950 p-3 shadow-2xl shadow-slate-900/30">
                        <div class="absolute left-1/2 top-5 h-6 w-24 -translate-x-1/2 rounded-full bg-black"></div>
                        <div class="aspect-[9/18] overflow-hidden rounded-[2.4rem] bg-slate-100 px-4 pb-8 pt-4">
                            <div class="flex items-center justify-between px-2 text-xs font-semibold text-slate-900"><span>9:41</span><span>•••</span></div>
                            <div class="mt-6 flex items-center justify-between px-1 text-xs font-medium text-brand-600"><span><?php echo e(__('Done')); ?></span><span>⋯</span></div>
                            <div class="mt-3 rounded-2xl bg-white p-4 shadow-md">
                                <div class="flex items-center gap-2">
                                    <?php if (isset($component)) { $__componentOriginal282477a66be4db050d8fe3eab27ef4c6 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal282477a66be4db050d8fe3eab27ef4c6 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.brand-mark','data' => ['size' => 'size-7','text' => 'text-sm','class' => 'text-xs']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('brand-mark'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['size' => 'size-7','text' => 'text-sm','class' => 'text-xs']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal282477a66be4db050d8fe3eab27ef4c6)): ?>
<?php $attributes = $__attributesOriginal282477a66be4db050d8fe3eab27ef4c6; ?>
<?php unset($__attributesOriginal282477a66be4db050d8fe3eab27ef4c6); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal282477a66be4db050d8fe3eab27ef4c6)): ?>
<?php $component = $__componentOriginal282477a66be4db050d8fe3eab27ef4c6; ?>
<?php unset($__componentOriginal282477a66be4db050d8fe3eab27ef4c6); ?>
<?php endif; ?>
                                </div>
                                <div class="mt-4 grid grid-cols-5 gap-2">
                                    <?php for($i = 0; $i < 10; $i++): ?>
                                        <span class="<?php echo \Illuminate\Support\Arr::toCssClasses(['grid aspect-square place-items-center rounded-full ring-1', 'bg-brand-600 ring-brand-600' => $i < 7, 'bg-slate-50 ring-slate-200' => $i >= 7]); ?>">
                                            <?php echo StampIcons::svg('star', $i < 7 ? '#ffffff' : '#cbd5e1', 16); ?>

                                        </span>
                                    <?php endfor; ?>
                                </div>
                                <div class="mt-4 flex justify-between text-[10px] font-semibold uppercase tracking-wide text-slate-500">
                                    <span><?php echo e(__('To your prize')); ?><span class="block text-base font-normal normal-case tracking-normal text-ink">3</span></span>
                                    <span class="text-right"><?php echo e(__('Prizes')); ?><span class="block text-base font-normal normal-case tracking-normal text-ink">0</span></span>
                                </div>
                                <div class="mt-5 flex justify-center">
                                    <svg viewBox="0 0 21 21" class="size-24" shape-rendering="crispEdges">
                                        <?php $__currentLoopData = $qrCells; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$x, $y]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><rect x="<?php echo e($x); ?>" y="<?php echo e($y); ?>" width="1" height="1" fill="#0f172a"/><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </svg>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        
        <section id="para-quien" class="<?php echo e($section); ?>">
            <div class="<?php echo e($wrap); ?>">
                <h2 class="<?php echo e($h2); ?>"><?php echo e(__('Who it is for.')); ?></h2>
                <div class="mt-10 grid gap-5 md:grid-cols-3">
                    <?php $__currentLoopData = [
                        ['megaphone', 'brand', __('Marketing agencies'), __('You already handle social media, ads or design for several businesses. Add a loyalty program in the Wallet and bill it as a monthly service.')],
                        ['chart', 'amber', __('Business consultants'), __('You give your clients something concrete to bring their shoppers back: easy to explain and ready to use in an afternoon.')],
                        ['building', 'green', __('Chains and franchises'), __('Each location with its own account, team and card, and the headquarters with access to all of them from one place.')],
                    ]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$icon, $color, $title, $text]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <article class="<?php echo e($card); ?>">
                            <span class="grid size-10 place-items-center rounded-xl <?php echo e($chip[$color]); ?>"><?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => $icon]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($icon)]); ?>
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
                            <h3 class="mt-5 text-lg font-semibold text-ink"><?php echo e($title); ?></h3>
                            <p class="mt-2 text-sm leading-relaxed text-slate-600"><?php echo e($text); ?></p>
                        </article>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            </div>
        </section>

        
        <section id="como" class="<?php echo e($section); ?>">
            <div class="<?php echo e($wrap); ?>">
                <h2 class="<?php echo e($h2); ?>"><?php echo e(__('How it works.')); ?></h2>
                <ol class="mt-10 grid gap-5 md:grid-cols-3">
                    <?php $__currentLoopData = [
                        ['bolt', 'brand', __('Create your trial account'), __('Design your first card with the builder on this page and use it for :days days without paying.', ['days' => $trialDays])],
                        ['credit', 'amber', __('Activate the agency plan'), __('Whenever you want, that same account becomes the main account of your agency. You do not start from scratch.')],
                        ['user-group', 'green', __('One sub-account per business'), __('You add each client as a sub-account: their own dashboard, cards, customers and team.')],
                    ]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => [$icon, $color, $title, $text]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <li class="<?php echo e($card); ?> relative">
                            <span class="absolute right-5 top-5 grid size-7 place-items-center rounded-lg bg-slate-100 text-sm font-semibold text-slate-700" aria-hidden="true"><?php echo e($i + 1); ?></span>
                            <span class="grid size-10 place-items-center rounded-xl <?php echo e($chip[$color]); ?>"><?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => $icon]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($icon)]); ?>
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
                            <h3 class="mt-5 text-lg font-semibold text-ink"><span class="sr-only"><?php echo e(__('Step :number:', ['number' => $i + 1])); ?> </span><?php echo e($title); ?></h3>
                            <p class="mt-2 text-sm leading-relaxed text-slate-600"><?php echo e($text); ?></p>
                        </li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </ol>

                <div class="mt-12">
                    <?php echo $__env->make('agency.partials.demo', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                </div>
            </div>
        </section>

        
        <section id="prueba" class="<?php echo e($section); ?>">
            <div class="<?php echo e($wrap); ?>">
                <div class="<?php echo e($card); ?> grid gap-10 p-6 sm:p-10 lg:grid-cols-2 lg:items-center">
                    <div>
                        <p class="inline-flex items-center gap-2 text-sm font-medium text-slate-600"><span class="size-2 rounded-full bg-amber-500" aria-hidden="true"></span> <?php echo e(__('Before you pay')); ?></p>
                        <h2 class="mt-3 text-3xl font-semibold tracking-tight text-ink sm:text-4xl"><?php echo e(__('Try before you buy.')); ?></h2>
                        <p class="mt-4 text-slate-600"><?php echo e(__('Create your account at the end of this page and use it for real for :days days: design cards, add them to your phone, scan them at the register and send notifications. That way you know exactly what you will offer your clients.', ['days' => $trialDays])); ?></p>
                        <p class="mt-4 text-slate-600"><?php echo __('When you decide, <strong class="font-semibold text-ink">we move that same account to the agency plan</strong> you choose. What you set up during the trial is kept.'); ?></p>
                        <a href="#crear" class="<?php echo e($ctaDark); ?> mt-8"><?php echo e(__('Start my free trial')); ?></a>
                    </div>
                    <ol class="space-y-3">
                        <?php $__currentLoopData = [
                            ['card', 'brand', __('Today'), __('You create your account and your first card.')],
                            ['clock', 'amber', __(':days days', ['days' => $trialDays]), __('You test everything with your team and from your phone.')],
                            ['building', 'green', __('Agency plan'), __('Your account becomes your agency account and you start adding sub-accounts.')],
                        ]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$icon, $color, $title, $text]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <li class="flex gap-4 rounded-2xl bg-slate-50 p-4 ring-1 ring-slate-200/70">
                                <span class="grid size-10 shrink-0 place-items-center rounded-xl <?php echo e($chip[$color]); ?>"><?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => $icon]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($icon)]); ?>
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
                                <span><span class="block font-semibold text-ink"><?php echo e($title); ?></span><span class="mt-1 block text-sm text-slate-600"><?php echo e($text); ?></span></span>
                            </li>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </ol>
                </div>
            </div>
        </section>

        
        <section id="incluye" class="<?php echo e($section); ?>">
            <div class="<?php echo e($wrap); ?>">
                <h2 class="<?php echo e($h2); ?>"><?php echo e(__('What is included.')); ?></h2>
                <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    <?php $__currentLoopData = [
                        ['home', 'green', __('One dashboard'), __('All your sub-accounts in one list: you see their plan, their status and how many you have left.')],
                        ['eye', 'amber', __('Enter any sub-account'), __('You open the dashboard of a business to set it up or support it, and go back to your agency when you are done.')],
                        ['card', 'brand', __('One card, many accounts'), __('Design a card once and assign it to the sub-accounts you choose; each business gets it in its own dashboard.')],
                        ['chart', 'green', __('Consolidated dashboard and leaderboard'), __('The numbers of all your businesses added up and a leaderboard to see which ones are growing most.')],
                        ['shield', 'amber', __('Support for your agency'), $supportEmail
                            ? __('Write to us at :email and we will help you set up sub-accounts and answer the questions of your businesses.', ['email' => $supportEmail])
                            : __('Write to us and we will help you set up sub-accounts and answer the questions of your businesses.')],
                    ]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$icon, $color, $title, $text]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <article class="<?php echo e($card); ?>">
                            <span class="grid size-10 place-items-center rounded-xl <?php echo e($chip[$color]); ?>"><?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => $icon]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($icon)]); ?>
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
                            <h3 class="mt-5 text-lg font-semibold text-ink"><?php echo e($title); ?></h3>
                            <p class="mt-2 break-words text-sm leading-relaxed text-slate-600"><?php echo e($text); ?></p>
                        </article>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
                <div class="mt-6 rounded-2xl border-l-4 border-amber-500 bg-white p-5 text-sm leading-relaxed text-slate-700 shadow-sm ring-1 ring-slate-200/70">
                    <strong class="font-semibold text-ink"><?php echo e(__('Each business with its own brand.')); ?></strong>
                    <?php echo e(__('The cards in Apple Wallet and Google Wallet show the name, logo and colors of each business. The admin dashboard does carry the :brand brand: it is not a white-label solution.', ['brand' => $brand])); ?>

                </div>
            </div>
        </section>

        
        <section id="planes-agencia" class="<?php echo e($section); ?>">
            <div class="<?php echo e($wrap); ?>">
                <h2 class="<?php echo e($h2); ?>"><?php echo e(__('Agency plans.')); ?></h2>
                <p class="mt-4 max-w-2xl text-slate-600"><?php echo e(__('Prices per month, in US dollars (USD).')); ?> <?php echo e($paypal ? __('You pay from your dashboard with PayPal or with a debit or credit card.') : __('No credit card: we activate the plan when we record your payment.')); ?> <?php echo e(__('If you pay for the full year, you only pay :months months.', ['months' => Marketing::YEAR_PAID_MONTHS])); ?></p>

                <?php if($agencyPlans->isEmpty()): ?>
                    <div class="<?php echo e($card); ?> mt-10">
                        <?php if (isset($component)) { $__componentOriginal0d34c8741b1a71c3623a1c9c1f10e756 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal0d34c8741b1a71c3623a1c9c1f10e756 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.empty','data' => ['icon' => 'building','title' => __('No agency plans published yet'),'description' => __('Create your trial account and write to us: we will tell you the options for your agency.')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.empty'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['icon' => 'building','title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('No agency plans published yet')),'description' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Create your trial account and write to us: we will tell you the options for your agency.'))]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal0d34c8741b1a71c3623a1c9c1f10e756)): ?>
<?php $attributes = $__attributesOriginal0d34c8741b1a71c3623a1c9c1f10e756; ?>
<?php unset($__attributesOriginal0d34c8741b1a71c3623a1c9c1f10e756); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal0d34c8741b1a71c3623a1c9c1f10e756)): ?>
<?php $component = $__componentOriginal0d34c8741b1a71c3623a1c9c1f10e756; ?>
<?php unset($__componentOriginal0d34c8741b1a71c3623a1c9c1f10e756); ?>
<?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="mt-10 grid gap-5 md:grid-cols-2">
                        <?php $__currentLoopData = $agencyPlans; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $plan): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php
                                $seats = (int) ($plan->limits['subaccounts'] ?? 0);
                                $extra = $plan->limits['extra_subaccount_price'] ?? null;
                            ?>
                            <article class="<?php echo \Illuminate\Support\Arr::toCssClasses([$card, 'flex flex-col p-6 sm:p-8', 'ring-2 ring-ink' => $loop->last && $loop->count > 1]); ?>">
                                <div class="flex items-center justify-between gap-3">
                                    <span class="grid size-10 place-items-center rounded-xl <?php echo e($loop->last ? $chip['green'] : $chip['brand']); ?>"><?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => $loop->last ? 'building' : 'home']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($loop->last ? 'building' : 'home')]); ?>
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
                                    <?php if($loop->last && $loop->count > 1): ?><span class="rounded-full bg-ink px-3 py-1 text-xs font-semibold text-white"><?php echo e(__('More sub-accounts')); ?></span><?php endif; ?>
                                </div>
                                <h3 class="mt-5 text-xl font-semibold text-ink"><?php echo e($plan->name); ?></h3>
                                <p class="mt-2 flex flex-wrap items-baseline gap-x-2">
                                    <span class="text-4xl font-semibold tracking-tight text-ink"><?php echo e(money($plan->price, $plan->currency)); ?></span>
                                    <span class="text-sm text-slate-500"><?php echo e(__(Marketing::cycleLabel('month'))); ?></span>
                                </p>
                                <p class="mt-1 text-sm text-slate-500"><?php echo e(__('or :price :cycle', ['price' => money(Marketing::cyclePrice($plan, 'year'), $plan->currency), 'cycle' => __(Marketing::cycleLabel('year'))])); ?></p>
                                <ul class="mt-6 flex-1 divide-y divide-slate-100 text-sm text-slate-700">
                                    <?php if($seats > 0): ?>
                                        <li class="flex gap-3 py-3"><?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => 'check','class' => 'size-5 shrink-0 text-emerald-600']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'check','class' => 'size-5 shrink-0 text-emerald-600']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $attributes = $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $component = $__componentOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?><span><strong class="font-semibold text-ink"><?php echo e(__(':count sub-accounts', ['count' => $seats])); ?></strong><?php if($merchantPlanName): ?> <?php echo e(__('on the :plan plan', ['plan' => $merchantPlanName])); ?><?php endif; ?></span></li>
                                    <?php endif; ?>
                                    <?php if($extra): ?>
                                        <li class="flex gap-3 py-3"><?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => 'check','class' => 'size-5 shrink-0 text-emerald-600']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'check','class' => 'size-5 shrink-0 text-emerald-600']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $attributes = $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $component = $__componentOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?><?php echo e(__('Extra sub-account: :price :cycle', ['price' => money($extra, $plan->currency), 'cycle' => __(Marketing::cycleLabel('month'))])); ?></li>
                                    <?php endif; ?>
                                    <?php $__currentLoopData = $plan->features ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $feature): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <?php if(isset(SubscriptionPlan::FEATURES[$feature])): ?>
                                            <li class="flex gap-3 py-3"><?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => 'check','class' => 'size-5 shrink-0 text-emerald-600']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'check','class' => 'size-5 shrink-0 text-emerald-600']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $attributes = $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $component = $__componentOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?><?php echo e(__(SubscriptionPlan::FEATURES[$feature])); ?></li>
                                        <?php endif; ?>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </ul>
                                <a href="#crear" class="<?php echo e($ctaDark); ?> mt-6 w-full"><?php echo e(__('Start with the free trial')); ?></a>
                            </article>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        
        <section id="cada-subcuenta" class="<?php echo e($section); ?>">
            <div class="<?php echo e($wrap); ?>">
                <h2 class="<?php echo e($h2); ?>"><?php echo e(__('What each sub-account includes.')); ?></h2>
                <p class="mt-4 max-w-2xl text-slate-600">
                    <?php if($merchantPlanName): ?>
                        <?php echo e(__('Each business you add works on the :plan plan, with all its features.', ['plan' => $merchantPlanName])); ?>

                    <?php else: ?>
                        <?php echo e(__('Each business you add has its own dashboard, cards, customers and team.')); ?>

                    <?php endif; ?>
                </p>
                <?php if($merchantPlan): ?>
                    <dl class="mt-10 grid grid-cols-2 gap-4 lg:grid-cols-4">
                        <?php $__currentLoopData = SubscriptionPlan::LIMITS; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <div class="<?php echo e($card); ?> p-5">
                                <dt class="text-sm text-slate-500"><?php echo e(__($label)); ?></dt>
                                <dd class="mt-1 text-3xl font-semibold tracking-tight text-ink"><?php echo e($merchantPlan->limit($key) ?? __('No limit')); ?></dd>
                            </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </dl>
                <?php endif; ?>
                <div class="mt-6 grid gap-5 sm:grid-cols-2">
                    <?php $__currentLoopData = $subaccountGroups; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $group => $items): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div class="<?php echo e($card); ?>">
                            <h3 class="font-semibold text-ink"><?php echo e($group); ?></h3>
                            <ul class="mt-4 space-y-2.5 text-sm text-slate-700">
                                <?php $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$text, $feature]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <?php if($has($feature)): ?>
                                        <li class="flex gap-3"><?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => 'check','class' => 'size-5 shrink-0 text-emerald-600']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'check','class' => 'size-5 shrink-0 text-emerald-600']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $attributes = $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $component = $__componentOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?><?php echo e($text); ?></li>
                                    <?php endif; ?>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </ul>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            </div>
        </section>

        
        <section id="empieza" class="scroll-mt-28 pt-16 sm:pt-24">
            <div class="<?php echo e($wrap); ?>">
                <h2 class="<?php echo e($h2); ?>"><?php echo e(__('Start here.')); ?></h2>
                <p class="mt-4 max-w-2xl text-slate-600"><?php echo e($paypal ? __('Create your trial account with your first card. When you are ready to add businesses, you move it to an agency plan from your dashboard.') : __('Create your trial account with your first card. When you are ready to add businesses, we move it to the agency plan.')); ?></p>
            </div>
            <?php echo $__env->make('landing.sections.creator', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        </section>

        
        <section id="preguntas" class="<?php echo e($section); ?>">
            <div class="mx-auto max-w-3xl px-4 sm:px-6">
                <h2 class="<?php echo e($h2); ?>"><?php echo e(__('Agency questions.')); ?></h2>
                <div class="mt-10 divide-y divide-slate-200 border-y border-slate-200">
                    <?php $__currentLoopData = $faqs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$question, $answer]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <details class="group py-1">
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-4 rounded-lg py-4 text-left font-medium text-ink [&::-webkit-details-marker]:hidden">
                                <?php echo e($question); ?>

                                <?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => 'plus','class' => 'size-5 shrink-0 text-slate-500 transition group-open:rotate-45 motion-reduce:transition-none']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'plus','class' => 'size-5 shrink-0 text-slate-500 transition group-open:rotate-45 motion-reduce:transition-none']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $attributes = $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $component = $__componentOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?>
                            </summary>
                            <p class="pb-5 pr-8 leading-relaxed text-slate-600"><?php echo e($answer); ?></p>
                        </details>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
                <p class="mt-6 text-sm text-slate-600"><?php echo __('Connecting a system? Check the <a href=":url" class=":class">API documentation</a>.', ['url' => e(route('docs.api')), 'class' => 'font-medium text-brand-700 underline underline-offset-2']); ?></p>
            </div>
        </section>

        
        <section class="pb-24">
            <div class="<?php echo e($wrap); ?>">
                <div class="rounded-3xl bg-ink px-6 py-14 text-center text-white sm:px-12">
                    <h2 class="text-3xl font-semibold tracking-tight sm:text-5xl"><?php echo e(__('Start today with your first business.')); ?></h2>
                    <p class="mx-auto mt-4 max-w-xl text-slate-300"><?php echo e($paypal ? __('Try it free for :days days, no credit card required. When you want to add more businesses, you activate your agency plan from your dashboard.', ['days' => $trialDays]) : __('Try it free for :days days, no credit card required. When you want to add more businesses, we activate your agency plan.', ['days' => $trialDays])); ?></p>
                    <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                        <a href="#crear" class="<?php echo e($ctaGreen); ?>"><?php echo e(__('Create my trial account')); ?></a>
                        <a href="#planes-agencia" class="inline-flex items-center justify-center rounded-full px-6 py-3.5 font-semibold text-white ring-1 ring-white/30 transition hover:bg-white/10"><?php echo e(__('See agency plans')); ?></a>
                    </div>
                </div>
            </div>
        </section>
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
<?php /**PATH /var/www/fidelia/resources/views/agency/index.blade.php ENDPATH**/ ?>