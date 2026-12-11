{{--
    llms.txt (https://llmstxt.org): resumen del sitio público para asistentes de IA, en Markdown. Lo sirve routes/seo.php
    como text/markdown (texto plano: {!! !!} sin escapar HTML). Precios, planes y guías salen de la base de datos y de
    App\Support\Guides; no agregues cifras ni clientes que no existan.
--}}
@use('App\Support\Brand')
@use('App\Support\Marketing')
@php
    $name = Brand::name();
    $home = route('landing');
    $plans = Marketing::plans();
    $agencyPlans = Marketing::agencyPlans();
    $trial = Marketing::trialDays();
    $support = platform_setting('support_email');
    $types = [
        'stamps' => __('one stamp per purchase or visit; when the card is complete the customer earns their reward. For frequent purchases with a similar ticket (coffee shops, barbershops, bakeries).'),
        'points' => __('points based on what the customer spends, redeemable for rewards of different value. Rewards those who spend more.'),
        'cashback' => __('a percentage of each purchase comes back as promotional balance for the next visit (not withdrawable as cash).'),
        'discount' => __('instant discount at checkout that moves up a tier as the customer buys more.'),
        'coupon' => __('single-use offer to attract new customers or win back those who have not come in for a while.'),
        'gift_card' => __('balance to give on special dates; whoever receives it arrives at the business as a new customer.'),
        'membership' => __('membership with tiers and benefits for customers who belong to a club (gyms, studios, subscription services).'),
        'visits' => __('prepaid sessions; each visit uses one and the customer sees how many they have left (spas, therapies, classes).'),
    ];
    $line = fn (?string $text) => trim(preg_replace('/\s+/u', ' ', (string) $text));
@endphp
# {!! $line($name) !!}

> {!! $line(Brand::description()) !!}

{!! __(':name is an online platform (SaaS) for businesses to create and manage loyalty programs with digital cards that their customers save in Apple Wallet (iPhone) or Google Wallet (Android), without installing an app; those who do not use Wallet open their card from a link in the browser. The business designs the card with its logo and colors, its customers sign up by scanning a QR code and the team adds or redeems from a phone browser. It operates from Honduras and the platform is available in Spanish and English; each business sets its country, currency and time zone.', ['name' => $line($name)]) !!}

## {!! __('Product') !!}

- [{!! __('Home') !!}]({!! $home !!}): {!! __('what :name is, how it works, card types, features and pricing.', ['name' => $line($name)]) !!}
- [{!! __('How it works') !!}]({!! $home !!}#como): {!! __('the business creates the card, the customer saves it in their Wallet with one scan and the team stamps it on every purchase.') !!}
- [{!! __('Card types') !!}]({!! $home !!}#tipos): {!! __('eight types, each for a different goal.') !!}
- [{!! __('Features') !!}]({!! $home !!}#funciones): {!! __('pass messages, branch locations, automations, automatic gifts, web scanner for checkout, customers and RFM segments, referrals, API and webhooks.') !!}
- [{!! __('Frequently asked questions') !!}]({!! $home !!}#preguntas)

## {!! __('Card types') !!}

@foreach ($types as $key => $text)
@if ($class = config("loyalty.types.$key"))
- {!! __(app($class)->label()) !!}: {!! $text !!}
@endif
@endforeach

## {!! __('Plans and pricing') !!}

@if ($plans->isEmpty())
{!! __('Current plans are published in [Pricing](:url).', ['url' => $home.'#precios']) !!}
@else
{!! __('Monthly prices in :currency. :days-day free trial with no credit card. Paying every 3 months gives a :discount % discount; paying for the year you pay :months months. Details in [Pricing](:url).', ['currency' => $plans->first()->currency, 'days' => $trial, 'discount' => round(Marketing::QUARTER_DISCOUNT * 100), 'months' => Marketing::YEAR_PAID_MONTHS, 'url' => $home.'#precios']) !!}

@foreach ($plans as $plan)
- {!! __(':plan: :price per month.', ['plan' => $line($plan->name), 'price' => money($plan->price, $plan->currency)]) !!} {!! implode(' · ', array_map(fn ($item) => __($item), Marketing::planHighlights($plan))) !!}.
@endforeach
@endif

## {!! __('Agencies and franchises') !!}

- [{!! __('Plans for agencies') !!}]({!! route('agency') !!}): {!! __('an agency or franchise manages several business sub-accounts from a single panel; each sub-account has its own panel, cards, customers, branches and team. Cards carry the brand of each business; the panel carries the :name brand (it is not white-label).', ['name' => $line($name)]) !!}
@foreach ($agencyPlans as $plan)
- {!! __(':plan: :price per month', ['plan' => $line($plan->name), 'price' => money($plan->price, $plan->currency)]) !!}{!! $plan->limit('subaccounts') ? __(', includes :count sub-accounts', ['count' => $plan->limit('subaccounts')]) : '' !!}{!! $plan->limit('extra_subaccount_price') ? __('; additional sub-account: :price per month', ['price' => money($plan->limit('extra_subaccount_price'), $plan->currency)]) : '' !!}.
@endforeach

## {!! __('Developers') !!}

- [{!! __('API documentation') !!}]({!! route('docs.api') !!}): {!! __('REST API v1 for customers, cards, purchases, redemptions and webhooks. API keys are created in the business panel (depending on the plan).') !!}
- [{!! __('OpenAPI specification') !!}]({!! url('docs/openapi.json') !!}): {!! __('the API openapi.json file.') !!}

## {!! __('Guides') !!}

@foreach (\App\Support\Guides::all() as $slug => $guide)
- [{!! __($guide['title']) !!}]({!! route('guides.show', $slug) !!}): {!! __($guide['intro']) !!}
@endforeach

## {!! __('Legal') !!}

- [{!! __('Terms and conditions') !!}]({!! route('legal', 'terminos') !!})
- [{!! __('Privacy policy') !!}]({!! route('legal', 'privacidad') !!})
- [{!! __('Cookie policy') !!}]({!! route('legal', 'cookies') !!})
- [{!! __('Refund policy') !!}]({!! route('legal', 'reembolsos') !!})

## {!! __('Contact') !!}

@if ($support)
- {!! __('Support') !!}: [{!! $support !!}](mailto:{!! $support !!})
@endif
- {!! __('Create a trial account') !!}: [{!! $home !!}#crear]({!! $home !!}#crear)

## Optional

- [{!! __('Full description') !!}]({!! url('llms-full.txt') !!}): {!! __('features in detail, step-by-step guides and answers to frequently asked questions.') !!}
