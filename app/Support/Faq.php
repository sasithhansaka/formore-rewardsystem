<?php

namespace App\Support;

use App\Billing\PayPal;

/**
 * Preguntas frecuentes de la portada (landing.sections.faq, JSON-LD FAQPage y llms-full.txt).
 * Las respuestas que dependen de los planes se arman con los datos de subscription_plans.
 */
class Faq
{
    /**
     * [pregunta, respuesta, enlace opcional [texto, url]]; con clave de texto, la pregunta lleva id="pregunta-{clave}"
     * (destino de las tarjetas de funciones).
     */
    public static function all(): array
    {
        $plans = Marketing::plans();
        $trial = Marketing::trialDays();
        $paypal = PayPal::enabled(); // los textos de pago solo prometen PayPal si está activo
        $perPlan = fn (string $limit) => $plans->map(fn ($p) => $p->name.': '.mb_strtolower(Marketing::limitText($limit, $p->limit($limit))))->join('; ');

        return [
            [__('Do my customers need to install anything on their phone?'), __('No. The card is saved in Apple Wallet (iPhone) or Google Wallet (Android), which come with the phone or can be downloaded for free. Anyone who doesn’t use Wallet can open their card from a link in the browser.')],
            'tecnologia' => [__('Do I need to be tech-savvy?'), __('No. You create the card with a step-by-step wizard, print or share the sign-up QR and your team adds stamps from the phone’s browser.')],
            [__('Is there a cap on signed-up customers?'), $plans->isEmpty() ? __('It depends on the plan you choose.') : __('It depends on the plan. :limits.', ['limits' => $perPlan('customers')])],
            [__('What does the trial period include?'), $paypal
                ? __('You have :days days to use the platform with the plan you choose, without giving any credit card details. Before it ends, you pay for your plan from the dashboard with PayPal if you want to continue.', ['days' => $trial])
                : __('You have :days days to use the platform with the plan you choose, without giving any credit card details. Before it ends, you arrange payment with our team if you want to continue.', ['days' => $trial])],
            [__('What if the trial ends and I don’t pay?'), __('The account goes into read-only mode: you can log in and see your data, but you can’t add stamps, redeem or sign up new customers until you activate a plan. Your data is kept.')],
            [__('Can I tweak the card once it’s in use?'), __('Yes. When you change colors, logo, images or text, the passes your customers already saved are updated in their Wallet; it may take a few minutes.')],
            [__('Do I get my money back if I’m not convinced?'), __('Since the :days-day trial is free and requires no card, you can evaluate everything before paying. The refund conditions are in our policy.', ['days' => $trial]), [__('See the refund policy'), route('legal', 'reembolsos')]],
            [__('What payment methods do you accept and in what currency do you charge?'), $paypal
                ? __('Prices are in US dollars (USD). You pay from your dashboard (Plan & billing) with PayPal: with your PayPal account or with a debit or credit card, without needing to create an account. The payment is processed by PayPal. The platform doesn’t store bank card details.')
                : __('Prices are in US dollars (USD). Payment is arranged with our support team through the methods we agree on with you, and we record it in your account. The platform doesn’t store bank card details.')],
            [__('Can I use it outside Honduras?'), __('We operate from Honduras and the platform is available in Spanish and English. You can set your business’s country, currency and time zone. Apple Wallet and Google Wallet work in many countries, but not all; anyone who can’t save it uses their card’s web link.')],
            'cercania' => [__('Does the card notify customers when they’re near the store?'), __('We save your branches’ location in the pass. On iPhone, Apple Wallet may suggest the card on the lock screen when the customer is nearby, but it’s not a guaranteed notification. Android doesn’t show that notice.')],
            'mensajes' => [__('How much does it cost to send messages?'), __('Notices through the Wallet pass have no per-message cost, but Google shows at most 3 per pass every 24 hours. WhatsApp messages are sent with your WhatsApp Business account and Meta charges for them at its rates.')],
            [__('Does it work with my point of sale?'), __('Yes, through our REST API and webhooks: your system can add stamps or points and receive notifications for each transaction. We don’t have ready-made connectors for specific POS brands; your provider or developer builds the integration.'), [__('See the API documentation'), route('docs.api')]],
            'datos' => [__('Who owns my customers’ information?'), __('You do. We only use it to run your program. You can export it to CSV or Excel and handle your customers’ access or anonymization requests from the dashboard.')],
            [__('How do I choose between stamps, points and the other types?'), __('If your customers buy often and spend about the same each time, stamps. If the ticket varies, points or cashback. For customers who pay to belong, membership. To attract new customers, a coupon or gift card.'), [__('See the eight types'), '#tipos']],
            [__('Can I have more than one program?'), $plans->isEmpty() ? __('Yes, depending on the plan you choose.') : __('Yes, depending on the plan. :limits.', ['limits' => $perPlan('programs')])],
            [__('Are there options for agencies or franchises?'), __('Yes. Agencies and franchises manage several sub-accounts from a single dashboard.'), [__('See agency plans'), route('agency')]],
        ];
    }
}
