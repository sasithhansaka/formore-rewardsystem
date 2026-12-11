<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Documentación pública (/documentacion/{slug}) y tutoriales (/tutoriales). Cada paso describe el flujo real del panel:
 * si cambia una pantalla, actualiza aquí su guía. Las 8 primeras guías son las de las tarjetas de «Funciones» de la
 * portada (misma clave). 'feature' (opcional) es la clave de subscription_plans.features para mostrar qué planes la incluyen.
 */
class Guides
{
    /** Categorías en el orden del índice. */
    public static function categories(): array
    {
        return [
            'empezar' => ['title' => __('Get started'), 'intro' => __('Get your account ready on day one'), 'icon' => 'home'],
            'crear-tarjeta' => ['title' => __('Create a card'), 'intro' => __('From the program type to the QR on your counter'), 'icon' => 'card'],
            'tipos' => ['title' => __('Card types'), 'intro' => __('How each program works and how to run it at the register'), 'icon' => 'ticket'],
            'dia-a-dia' => ['title' => __('Day to day'), 'intro' => __('Register, customers, messages and promotions'), 'icon' => 'qr'],
            'cuenta' => ['title' => __('Your account'), 'intro' => __('Plan, payments, settings and security'), 'icon' => 'cog'],
            'clientes' => ['title' => __('For your customers'), 'intro' => __('Steps to share with the people who use your card'), 'icon' => 'wallet'],
            'agencias' => ['title' => __('Agencies and franchises'), 'intro' => __('Several businesses or locations from a single account'), 'icon' => 'building'],
        ];
    }

    public static function all(): array
    {
        return array_map(static function (array $g) {
            $g['title'] = __($g['title']);
            $g['intro'] = __($g['intro']);
            $g['steps'] = array_map('__', $g['steps']);
            if (isset($g['note'])) {
                $g['note'] = __($g['note']);
            }
            if (isset($g['more'])) {
                $g['more'][0] = __($g['more'][0]);
            }

            return $g;
        }, self::featureGuides() + self::moreGuides());
    }

    /** Orden de lectura dentro de cada categoría; las guías que no estén aquí van al final, en el orden en que están escritas. */
    private const ORDER = [
        'crear-tu-tarjeta', 'nuevo-programa', 'elegir-el-tipo', 'reglas-del-programa', 'horas-felices', 'regalos',
        'formulario-de-inscripcion', 'diseno-de-la-tarjeta', 'recompensas', 'activar-y-compartir',
        'app-de-escaneo', 'escaner', 'registrar-en-caja', 'canjear-recompensa', 'revertir-movimiento', 'qr-del-cliente', 'crm', 'asistente-ia',
        'equipo-y-permisos', 'movimientos-y-reportes', 'mensajes', 'campanas-whatsapp', 'automatizaciones', 'cupones', 'referidos', 'ubicacion',
        'plan-y-pagos', 'cuenta-en-solo-lectura', 'comunicaciones-y-proteccion', 'conectar-whatsapp', 'remitente-propio', 'verificacion-en-dos-pasos',
        'tu-contrasena', 'datos-de-clientes', 'api',
    ];

    /** Categorías con sus guías en orden de lectura. Las categorías vacías no aparecen. */
    public static function grouped(): array
    {
        $guides = self::all();
        $rank = array_flip(self::ORDER);
        $position = array_flip(array_keys($guides));
        uksort($guides, fn ($a, $b) => [$rank[$a] ?? PHP_INT_MAX, $position[$a]] <=> [$rank[$b] ?? PHP_INT_MAX, $position[$b]]);
        $out = [];
        foreach (self::categories() as $key => $cat) {
            $cat['guides'] = array_filter($guides, fn ($g) => $g['category'] === $key);
            if ($cat['guides']) {
                $out[$key] = $cat;
            }
        }

        return $out;
    }

    /** Texto en minúsculas y sin tildes para el buscador del índice. */
    public static function searchText(array $guide): string
    {
        return Str::lower(Str::ascii($guide['title'].' '.$guide['intro'].' '.implode(' ', $guide['steps'])));
    }

    /** Guías de las tarjetas de «Funciones» de la portada. */
    private static function featureGuides(): array
    {
        return [
            'mensajes' => [
                'category' => 'dia-a-dia',
                'title' => 'Messages on the pass', 'feature' => 'campaigns',
                'intro' => 'Send a notice to the people who saved your card in Apple Wallet or Google Wallet.',
                'steps' => [
                    'In the dashboard, go to Marketing › Campaigns and click "New campaign".',
                    'Give it an internal name, choose the "Wallet pass message" channel and write the notice’s title and text.',
                    'Under "Audience", decide who receives it: RFM segments, tags, a program or a branch. If you don’t select any segments, it goes to everyone.',
                    'Under "Measurement", keep a control group (we suggest 10 %) to compare with those who don’t receive it. If you like, set a send date and time.',
                    'Click "Save draft", check how many customers it will reach and confirm with "Send now" or "Schedule". On that same page you’ll see sent, conversion and the result against the control group.',
                ],
                'note' => 'Anyone who didn’t give consent or has already reached the weekly message cap shows as skipped. Each Wallet decides how to display the notice.',
            ],
            'ubicacion' => [
                'category' => 'dia-a-dia',
                'title' => 'Pass location',
                'intro' => 'Record where your locations are so the pass carries those coordinates.',
                'steps' => [
                    'Go to Business › Branches and click "New branch", or edit an existing one.',
                    'Fill in the name, the short code and the address.',
                    'Enter the location’s latitude and longitude; you can copy them from a maps app.',
                    'Leave "Active branch" checked and save. The pass includes up to 10 active branches with coordinates, with the text "You’re near" and the location’s name.',
                ],
                'note' => 'The coordinates go into the pass when it’s generated or updated, for example when a transaction is recorded. On iPhone, Apple Wallet may suggest the pass on the lock screen near the location; it’s not a guaranteed notification.',
            ],
            'automatizaciones' => [
                'category' => 'dia-a-dia',
                'title' => 'Automations', 'feature' => 'automations',
                'intro' => 'Set up once the messages or bonuses that go out on their own when something happens with a customer.',
                'steps' => [
                    'Go to Marketing › Automations and click "New automation", or start from a template like "Happy birthday" or "We miss you".',
                    'Under "1. When", choose the trigger: getting the card, earning points or stamps, having a reward available, their birthday, N days without buying, balance about to expire, moving up a tier or a referral who completed their purchase.',
                    'Under "2. Only if", limit it to certain RFM segments, a program or a minimum balance. If you leave it empty, it applies to anyone.',
                    'Under "3. Do", choose "Send message" (email, WhatsApp or Wallet pass, with variables like {name} or {balance}) or "Grant bonus" with its amount.',
                    'Under "Limits", set a delay, the minimum days between runs and a maximum per customer. Save with "Active" checked; from the list you can pause it and review the latest runs.',
                ],
                'note' => 'Channel consent is checked on every send. Promotional messages respect the weekly per-customer cap from Settings; notices about points, rewards, balance about to expire, tier or referrals don’t count toward that cap.',
            ],
            'regalos' => [
                'category' => 'crear-tarjeta',
                'title' => 'Automatic gifts',
                'intro' => 'Credit stamps, points or credit without anyone on the team having to do it.',
                'steps' => [
                    'Go to Loyalty › Programs & cards and open the program.',
                    'Click "Rules" and, in the "Automatic gifts" box, enter the amount of the welcome gift and of the birthday gift. With 0 it isn’t given.',
                    'Save with "Save changes". The welcome gift is credited as soon as the customer gets their card.',
                    'The birthday gift is credited once a year, on that day, to anyone with an active card. The date is requested as optional in the sign-up form and you can correct it on the customer’s profile.',
                ],
                'note' => 'It works on stamp, points and cashback cards; with cashback the amount is in cents of credit. You can also set both gifts when you create your card.',
                'more' => ['Go to the card builder', route('landing').'#crear'],
            ],
            'escaner' => [
                'category' => 'dia-a-dia',
                'title' => 'Web scanner for your team',
                'intro' => 'The register screen opens in the browser on a phone or computer. There’s nothing to install.',
                'steps' => [
                    'Give your team access in Business › Team › "New user": name, email, role (for example, Cashier) and branches. If you don’t set a password, they receive an email to create one.',
                    'When they log in, the cashier goes straight to the scanner; everyone else opens it from "Cashier scanner" in the menu. The branch where they are is chosen at the top.',
                    'Tap "Scan QR" and point at the pass’s code. Without the pass at hand, search by card code or full phone number; if it’s someone new, register them right there.',
                    'On the customer’s card, record the purchase with its amount, add a stamp per visit or redeem a reward, depending on the program type. The calculation follows the program’s rules.',
                    'Below are the transactions with time, user and branch. Admins and managers can reverse one by giving the reason.',
                ],
                'note' => null,
            ],
            'crm' => [
                'category' => 'dia-a-dia',
                'title' => 'Customers and RFM segments', 'feature' => 'rfm',
                'intro' => 'Everyone who gets your card is added to your customer base, with their history.',
                'steps' => [
                    'Go to Customers › Customers (CRM): you’ll see each customer’s segment, purchases, total spent, last purchase and consents.',
                    'Filter by name, email or phone, segment, program, tag or whether they accept promotions, and sort by spending or by last purchase.',
                    'Open a customer’s profile to see their cards and transactions, correct their details, add tags and leave internal notes.',
                    'Segments (Champions, Loyal, Potential loyalists, Recent, At risk and Lost) are recalculated every day. Adjust the thresholds in Business › Settings, "RFM segmentation" section.',
                    'Download the filtered list with the CSV or Excel buttons, or use those segments as a campaign audience.',
                ],
                'note' => 'The customer base and export come with every plan; RFM segments depend on the plan.',
            ],
            'referidos' => [
                'category' => 'dia-a-dia',
                'title' => 'Referral program', 'feature' => 'referrals',
                'intro' => 'Your customers invite others with their own link and both get a reward.',
                'steps' => [
                    'Go to Loyalty › Programs & cards and open a stamp, points or cashback program.',
                    'Under "Referral program", check "Enable referrals" and set the reward for the referrer, the one for the invitee, the maximum number of invitees and the minimum purchase. Save with "Save referrals".',
                    'Each customer sees "Invite a friend" on their card page (it opens with "View my card" on the back of the pass) and shares their link by WhatsApp or copies it.',
                    'When the invitee signs up and makes their first valid purchase, both get their reward without you having to step in.',
                    'Track the results in Customers › Referrals: invitations, pending, rewarded, rejected and your best ambassadors.',
                ],
                'note' => 'Self-referrals, people who were already customers, anyone beyond the maximum number of invitees and bursts from the same IP are rejected.',
            ],
            'api' => [
                'category' => 'cuenta',
                'title' => 'API and webhooks', 'feature' => 'api',
                'intro' => 'Connect your POS system, your online store or another tool.',
                'steps' => [
                    'Go to Business › Developers.',
                    'Under "API keys", enter the integration’s name, check only the permissions it needs and, if you like, an expiration date. Click "Create key".',
                    'Copy the key right then: it’s shown only once. Give it to your developer or provider and revoke it from the same list if it’s no longer used.',
                    'To receive notifications in your system, under "Webhooks" enter an HTTPS URL, check the events and click "Create webhook". Save the signing secret that appears.',
                    'Under "Recent deliveries" you see each notification sent with its status and response; failed ones can be retried.',
                ],
                'note' => 'There are no ready-made connectors for specific POS systems: the integration is built with the API.',
                'more' => ['API documentation', route('docs.api')],
            ],
        ];
    }

    /** El resto de la documentación, por área, en resources/guides/*.php (mismo formato que las de arriba). */
    private static function moreGuides(): array
    {
        $guides = [];
        foreach (['empezar-y-crear-tarjeta', 'tipos-de-tarjeta', 'dia-a-dia', 'cuenta-clientes-agencias'] as $file) {
            $path = resource_path("guides/{$file}.php");
            if (is_file($path)) {
                $guides += require $path;
            }
        }
        if (isset($guides['crear-tu-tarjeta'])) {
            $guides['crear-tu-tarjeta']['more'] = ['Go to the card builder', route('landing').'#crear'];
        }

        return $guides;
    }

    /** Tutoriales por tema. 'guides' = guías con sus pasos escritos; 'video' = enlace embed (YouTube/Vimeo) o .mp4, o null. */
    public static function tutorials(): array
    {
        $t = fn (string $title, string $summary, array $guides, ?string $video = null) => ['title' => __($title), 'summary' => __($summary)] + compact('guides', 'video');

        return [
            ['title' => __('First steps'), 'intro' => __('Your account, your first card and the QR on your counter.'), 'items' => [
                $t('Set up your business', 'Name, logo, country, currency and time zone before you start.', ['configura-tu-negocio', 'conoce-el-panel']),
                $t('Create your card', 'Choose the program type and build your first card in minutes.', ['crear-tu-tarjeta', 'elegir-el-tipo', 'nuevo-programa']),
                $t('Design your card', 'Colors, logo, images and the details shown in the Wallet.', ['diseno-de-la-tarjeta']),
                $t('Activate and share your QR', 'Publish the program, print the QR and share the link.', ['activar-y-compartir', 'tu-primer-dia']),
            ]],
            ['title' => __('Card types'), 'intro' => __('Each program from start to finish: how to set it up and how to run it at the register.'), 'items' => [
                $t('Stamp card', 'One stamp per purchase or visit and a reward when it’s full.', ['tarjeta-de-sellos', 'recompensas']),
                $t('Points card', 'Points based on what they spend, to exchange for rewards.', ['tarjeta-de-puntos']),
                $t('Cashback', 'A percentage of each purchase comes back as credit.', ['tarjeta-de-cashback']),
                $t('Discount card', 'A fixed discount that grows with the customer’s tier.', ['tarjeta-de-descuento']),
                $t('VIP membership', 'Periods with included uses and benefits by tier.', ['tarjeta-membresia-vip']),
                $t('Subscription / visit pack', 'Prepaid sessions: each visit uses one.', ['tarjeta-paquete-de-visitas']),
                $t('Gift card', 'A prepaid balance to spend at your business.', ['tarjeta-de-regalo']),
                $t('Coupon', 'A single-use offer to attract new customers.', ['tarjeta-cupon']),
                $t('VIP tiers', 'Bronze, Silver, Gold: benefits that rise with spending.', ['tarjeta-niveles-vip']),
            ]],
            ['title' => __('Register and team'), 'intro' => __('The Fidelia Business app on Android and iPhone, the web scanner and your team’s access.'), 'items' => [
                $t('Fidelia Business app', 'The register, customers and the dashboard on your team’s phones, with each person’s permissions.', ['app-de-escaneo', 'asistente-ia']),
                $t('Web scanner and new customers at the register', 'Work from the browser and sign up customers at the counter.', ['escaner', 'registrar-en-caja']),
                $t('Redeem and correct', 'Give rewards and reverse a transaction recorded by mistake.', ['canjear-recompensa', 'revertir-movimiento']),
                $t('Your team and their permissions', 'Users, roles, permissions and each person’s branches.', ['equipo-y-permisos']),
            ]],
            ['title' => __('Customers'), 'intro' => __('How they get their card and how to get to know them better.'), 'items' => [
                $t('Your customer gets their card', 'From the store’s QR to their Apple Wallet or Google Wallet.', ['obtener-tu-tarjeta', 'guardar-en-iphone', 'guardar-en-android']),
                $t('Customers and RFM segments', 'Their history, their segments and each card’s QR.', ['crm', 'qr-del-cliente']),
                $t('Referral program', 'Your customers invite others and both win.', ['referidos']),
            ]],
            ['title' => __('Messages and promotions'), 'intro' => __('Pass notices, campaigns, automations and coupons.'), 'items' => [
                $t('Messages on the pass', 'A notice that reaches your customers’ Wallet.', ['mensajes']),
                $t('WhatsApp and email campaigns', 'Connect WhatsApp Business and send promotions.', ['campanas-whatsapp', 'conectar-whatsapp']),
                $t('Automations and gifts', 'Messages and bonuses that go out on their own: welcome, birthday, inactivity.', ['automatizaciones', 'regalos']),
                $t('Promo coupons', 'Codes with validity and usage limits, validated at the register.', ['cupones']),
                $t('Location and happy hours', 'The pass near your store and more benefits at certain times.', ['ubicacion', 'horas-felices']),
            ]],
            ['title' => __('Account and billing'), 'intro' => __('Your plan, your payments and the security of your access.'), 'items' => [
                $t('Pay for your plan', 'Choose the cycle, pay online and what happens if it expires.', ['plan-y-pagos', 'cuenta-en-solo-lectura']),
                $t('Your account security', 'Two-step verification and password change.', ['verificacion-en-dos-pasos', 'tu-contrasena']),
            ]],
            ['title' => __('Agencies and franchises'), 'intro' => __('Several businesses from a single account.'), 'items' => [
                $t('Your agency and its sub-accounts', 'Activate the agency plan, create businesses and manage them.', ['plan-de-agencia', 'crear-subcuenta', 'entrar-a-subcuenta']),
                $t('Templates for your businesses', 'Design a card and distribute it to your sub-accounts.', ['copiar-plantilla', 'resultados-de-franquicia']),
            ]],
        ];
    }
}
