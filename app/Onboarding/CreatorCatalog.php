<?php

namespace App\Onboarding;

use App\Loyalty\Types\ProgramType;
use App\Models\Customer;
use App\Models\SubscriptionPlan;
use App\Support\Marketing;
use App\Support\Qr;
use App\Support\StampIcons;
use App\Wallet\PassContent;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

/**
 * Datos del creador de tarjetas del sitio público: textos y valores de ejemplo por tipo, opciones de cada paso
 * y planes. La vista (landing.sections.creator) los entrega como JSON a resources/js/creator.js; CardCreator los
 * usa para validar lo que llega del navegador.
 */
class CreatorCatalog
{
    /** Tipos que acumulan saldo: horas felices, vencimiento por inactividad, avisos automáticos y referidos. */
    public const EARNING_TYPES = ['stamps', 'points', 'cashback'];

    /** Tipos con recompensas canjeables: nombre del premio, regalos de bienvenida/cumpleaños y aviso de premio. */
    public const REWARD_TYPES = ['stamps', 'points'];

    /** Tipos que reciben niveles iniciales (Bronce, Plata, Oro, Platino). */
    public const TIER_TYPES = ['membership', 'discount'];

    public const COLOR_KEYS = [
        'background_color', 'foreground_color', 'label_color', 'stamp_area_color',
        'stamp_bg_color', 'stamp_border_color', 'stamp_active_color', 'stamp_inactive_color',
    ];

    /** Mismas fuentes y etiquetas por defecto que el pase real y el diseñador del panel. */
    public const FIELD_SOURCES = PassContent::FIELD_SOURCES;

    /** Objetivo de cada tipo (etiqueta en #tipos y en el paso «Tipo» del creador). */
    public const BADGES = ['retain' => 'High retention', 'acquire' => 'To attract customers'];

    public const FORM_TYPES = [
        'first_name' => 'First name', 'last_name' => 'Last name', 'phone' => 'Phone', 'email' => 'Email',
        'birthday' => 'Date of birth', 'text' => 'Text', 'number' => 'Number', 'date' => 'Date', 'url' => 'Link',
    ];

    /** Campos que se guardan en columnas del cliente; el resto va a customers.custom_fields. */
    public const STANDARD_FORM_TYPES = ['first_name', 'last_name', 'phone', 'email', 'birthday'];

    /**
     * Campos que identifican al cliente. La inscripción busca por teléfono o correo y la base de datos no permite
     * repetirlos en una empresa, así que siempre son «únicos» (no es una opción del comercio).
     */
    public const IDENTITY_FORM_TYPES = ['phone', 'email'];

    /** Tipo de premio de sellos y puntos: se guarda como descripción del premio creado. */
    public const REWARD_KINDS = [
        'product' => 'Free product', 'service' => 'Free service', 'discount' => 'Discount', 'other' => 'Other reward',
    ];

    public const COUNTRIES = [
        'HN' => ['name' => 'Honduras', 'currency' => 'HNL', 'timezone' => 'America/Tegucigalpa'],
        'GT' => ['name' => 'Guatemala', 'currency' => 'GTQ', 'timezone' => 'America/Guatemala'],
        'SV' => ['name' => 'El Salvador', 'currency' => 'USD', 'timezone' => 'America/El_Salvador'],
        'NI' => ['name' => 'Nicaragua', 'currency' => 'NIO', 'timezone' => 'America/Managua'],
        'CR' => ['name' => 'Costa Rica', 'currency' => 'CRC', 'timezone' => 'America/Costa_Rica'],
        'PA' => ['name' => 'Panama', 'currency' => 'USD', 'timezone' => 'America/Panama'],
        'MX' => ['name' => 'Mexico', 'currency' => 'MXN', 'timezone' => 'America/Mexico_City'],
        'CO' => ['name' => 'Colombia', 'currency' => 'COP', 'timezone' => 'America/Bogota'],
        'US' => ['name' => 'United States', 'currency' => 'USD', 'timezone' => 'America/New_York'],
        'ES' => ['name' => 'Spain', 'currency' => 'EUR', 'timezone' => 'Europe/Madrid'],
    ];

    public const CURRENCIES = [
        'HNL' => 'Lempira (HNL)', 'GTQ' => 'Quetzal (GTQ)', 'NIO' => 'Córdoba (NIO)', 'CRC' => 'Colón (CRC)',
        'MXN' => 'Mexican peso (MXN)', 'COP' => 'Colombian peso (COP)', 'USD' => 'US dollar (USD)', 'EUR' => 'Euro (EUR)',
    ];

    /**
     * Países incluidos más los que agrega o edita el superadministrador (Superadmin › Países y monedas, platform_settings
     * extra_countries: código => name, currency, timezone, dial, digits). Un código incluido editado reemplaza al original.
     */
    public static function countries(): array
    {
        return array_diff_key(array_replace(self::COUNTRIES, (array) platform_setting('extra_countries', [])), array_flip(self::hidden('country')));
    }

    /** Monedas incluidas más las agregadas o editadas (extra_currencies: código ISO => «Nombre (COD)»). */
    public static function currencies(): array
    {
        return array_diff_key(array_replace(self::CURRENCIES, (array) platform_setting('extra_currencies', [])), array_flip(self::hidden('currency')));
    }

    /** Códigos incluidos que el superadministrador quitó de la lista (hidden_countries / hidden_currencies); se pueden restablecer. */
    public static function hidden(string $type): array
    {
        return array_values((array) platform_setting($type === 'country' ? 'hidden_countries' : 'hidden_currencies', []));
    }

    /** País sugerido al crear una tarjeta: Honduras si sigue en la lista; si no, el primero disponible. */
    public static function defaultCountry(): string
    {
        $countries = self::countries();

        return isset($countries['HN']) ? 'HN' : (string) array_key_first($countries);
    }

    /** Ejemplo de teléfono local con los dígitos del país: 8 → «9999 9999», 10 → «999 999 9999», 9 → «999 999 999». */
    public static function phonePlaceholder(?string $country): string
    {
        $digits = self::callingCode((string) $country)[1] ?? 8;
        if ($digits % 4 === 0) {
            return implode(' ', str_split(str_repeat('9', $digits), 4));
        }
        $groups = str_split(str_repeat('9', $digits - $digits % 3), 3);
        $groups[count($groups) - 1] .= str_repeat('9', $digits % 3);

        return implode(' ', $groups);
    }

    /** [código de llamada, dígitos del número nacional] del país; null si no se conoce. */
    public static function callingCode(string $country): ?array
    {
        $data = self::countries()[$country] ?? [];

        return isset($data['dial']) ? [(string) $data['dial'], (int) $data['digits']] : (Customer::CALLING_CODES[$country] ?? null);
    }

    /** Campos del motor de cada tipo que se piden en el paso «Programa» (el resto conserva su valor por defecto). */
    public const WIZARD_FIELDS = [
        'stamps' => ['stamps_per_purchase', 'amount_per_stamp'],
        'points' => ['points_per_unit', 'unit_amount'],
        'cashback' => ['percent', 'max_redeem_percent'],
        'discount' => ['base_percent'],
        'coupon' => ['offer_title', 'discount_type', 'discount_percent', 'discount_amount', 'valid_days'],
        'gift_card' => ['max_balance', 'allow_reload', 'valid_days'],
        'membership' => ['uses_label', 'default_uses', 'period_days'],
        'visits' => ['service_label', 'package_size', 'valid_days'],
    ];

    /** Objetivo, textos y valores de ejemplo de cada tipo (todo editable en el creador). El nombre es el del motor. */
    private const TYPES = [
        'stamps' => [
            'goal' => 'retain', 'unit' => 'stamps',
            'blurb' => 'One stamp per purchase or visit and a reward when the card is full. Ideal for car washes, barbershops and coffee shops.',
            'notice' => '',
            'sample' => [
                'business_name' => 'Bubble Car Wash', 'card_name' => 'Bubble Club', 'reward_name' => 'Free full wash', 'reward_kind' => 'service',
                'description' => 'Every wash earns a stamp. When the card is full, the next one is on us.',
                'how_to_earn' => 'Show your card when you pay for any wash and we add a stamp.',
                'reward_text' => 'A free full wash when you fill all the stamps.',
                'messages' => ['earned' => '{name}, you just earned another stamp. {missing} more to your free wash.', 'reward' => '{name}, your free wash is ready.'],
                'colors' => ['#0369A1', '#FFFFFF', '#BAE6FD', '#E0F2FE', '#FFFFFF', '#7DD3FC', '#0284C7', '#BAE6FD'],
                'field_1' => ['source' => 'progress', 'label' => 'Stamps'],
                'field_2' => ['source' => 'rewards', 'label' => 'Prizes'],
            ],
        ],
        'points' => [
            'goal' => 'retain', 'unit' => 'points',
            'blurb' => 'Every purchase earns points that customers exchange for rewards of different values.',
            'notice' => '',
            'sample' => [
                'business_name' => 'Wheatfield Bakery', 'card_name' => 'Wheatfield Club', 'reward_name' => 'Free sweet bread', 'reward_kind' => 'product',
                'description' => 'Every purchase earns points you can exchange for bread, coffee and more.',
                'how_to_earn' => 'You earn points based on the amount of each purchase.',
                'reward_text' => 'Exchange your points for rewards from the catalog.',
                'messages' => ['earned' => 'You earned points! {missing} to go until your next reward.', 'reward' => '{name}, you can now redeem a reward!'],
                'colors' => ['#3B2416', '#FFF7ED', '#F6C08B', '#F5E6D3', '#FFFFFF', '#E7C9A3', '#C2410C', '#D6C1A6'],
                'field_1' => ['source' => 'balance', 'label' => 'Points'],
                'field_2' => ['source' => 'default', 'label' => 'Until your reward'], // «Te faltan N pts» del tipo
            ],
        ],
        'cashback' => [
            'goal' => 'retain', 'unit' => 'balance',
            'blurb' => 'Gives back a percentage of every purchase as balance for the next visit.',
            'notice' => '',
            'sample' => [
                'business_name' => 'Alma Boutique', 'card_name' => 'Alma Balance', 'reward_name' => '',
                'description' => 'Get part of every purchase back as balance for your next visit.',
                'how_to_earn' => 'Every purchase gives you a percentage back as credit.',
                'reward_text' => 'Use your balance to pay for part of your next purchase.',
                'messages' => ['earned' => '{name}, you received credit! Use it on your next visit.', 'reward' => ''],
                'colors' => ['#1F1D2B', '#FAF7F2', '#C8B6E2', '#EDE7F6', '#FFFFFF', '#C8B6E2', '#6D28D9', '#C4B5FD'],
                'field_1' => ['source' => 'balance', 'label' => 'Your balance'],
                'field_2' => ['source' => 'name', 'label' => 'Customer'],
            ],
        ],
        'discount' => [
            'goal' => 'retain', 'unit' => 'discount',
            'blurb' => 'A fixed discount on every purchase that moves up a tier based on what the customer spends.',
            'notice' => 'You moved up a tier: your discount is now bigger.',
            'sample' => [
                'business_name' => 'Lumen Optics', 'card_name' => 'Lumen Club', 'reward_name' => '',
                'description' => 'A discount on lenses, frames and accessories that grows with your purchases.',
                'how_to_earn' => 'Show your card before paying and we apply your tier discount.',
                'reward_text' => 'The more you buy, the higher your tier and your discount.',
                'messages' => ['earned' => '', 'reward' => ''],
                'colors' => ['#B45309', '#FFFBEB', '#FDE68A', '#FEF3C7', '#FFFFFF', '#FCD34D', '#B45309', '#FDE68A'],
                'field_1' => ['source' => 'default', 'label' => 'Tier'], // nivel del tipo («Cliente» sin nivel); el descuento ya es el principal
                'field_2' => ['source' => 'none', 'label' => ''],
            ],
        ],
        'coupon' => [
            'goal' => 'acquire', 'unit' => 'uses',
            'blurb' => 'A one-time offer so a new customer visits you for the first time.',
            'notice' => 'Your coupon is still available. We look forward to seeing you!',
            'sample' => [
                'business_name' => 'La Milpa Taquería', 'card_name' => 'First visit', 'reward_name' => '',
                'description' => 'A treat so you can get to know our kitchen.',
                'how_to_earn' => 'Add it to your phone and show it at the register before paying.',
                'reward_text' => 'It applies only once, on the purchase you choose.',
                'messages' => ['earned' => '', 'reward' => ''],
                'colors' => ['#FDE047', '#1C1917', '#713F12', '#FEF9C3', '#FFFFFF', '#FACC15', '#A16207', '#FEF08A'],
                'field_1' => ['source' => 'default', 'label' => 'Expires'], // la oferta ya es el campo principal
                'field_2' => ['source' => 'none', 'label' => ''],
            ],
        ],
        'gift_card' => [
            'goal' => 'acquire', 'unit' => 'balance',
            'blurb' => 'Prepaid balance to give as a gift or to spend at your business.',
            'notice' => 'Your gift balance is ready to use.',
            'sample' => [
                'business_name' => 'Petal Flower Shop', 'card_name' => 'Gift card', 'reward_name' => '',
                'description' => 'Give flowers with a balance to use whenever you want.',
                'how_to_earn' => 'Load a balance at the register and use it on any purchase.',
                'reward_text' => 'Pay in full or in part with your balance.',
                'messages' => ['earned' => '', 'reward' => ''],
                'colors' => ['#7C2252', '#FDF2F8', '#F9A8D4', '#FCE7F3', '#FFFFFF', '#F9A8D4', '#BE185D', '#FBCFE8'],
                'field_1' => ['source' => 'balance', 'label' => 'Balance'],
                'field_2' => ['source' => 'none', 'label' => ''],
            ],
        ],
        'membership' => [
            'goal' => 'retain', 'unit' => 'uses',
            'blurb' => 'Tiers with perks, a discount and uses included in each period.',
            'notice' => 'Your period has renewed: your classes are now available.',
            'sample' => [
                'business_name' => 'Root Yoga Studio', 'card_name' => 'Root Members', 'reward_name' => '',
                'description' => 'Classes included every period and perks that grow with your tier.',
                'how_to_earn' => 'Your classes are loaded when you renew your period at the front desk.',
                'reward_text' => 'Higher tiers add classes and a better discount.',
                'messages' => ['earned' => '', 'reward' => ''],
                'colors' => ['#3F6212', '#F7FEE7', '#D9F99D', '#ECFCCB', '#FFFFFF', '#BEF264', '#4D7C0F', '#D9F99D'],
                'field_1' => ['source' => 'name', 'label' => 'Member'],
                'field_2' => ['source' => 'tier', 'label' => 'Tier'],
            ],
        ],
        'visits' => [
            'goal' => 'retain', 'unit' => 'visits',
            'blurb' => 'A prepaid pack of sessions: each visit uses one.',
            'notice' => 'You still have sessions in your pack. Book the next one!',
            'sample' => [
                'business_name' => 'Serene Spa', 'card_name' => 'Session pack', 'reward_name' => '',
                'description' => 'Your prepaid pack of spa sessions.',
                'how_to_earn' => 'Each visit uses one session from your pack.',
                'reward_text' => 'Book your sessions whenever you like while the pack is valid.',
                'messages' => ['earned' => '', 'reward' => ''],
                'colors' => ['#134E4A', '#F0FDFA', '#99F6E4', '#CCFBF1', '#FFFFFF', '#99F6E4', '#0F766E', '#A7F3D0'],
                'field_1' => ['source' => 'balance', 'label' => 'Sessions'],
                'field_2' => ['source' => 'none', 'label' => ''],
            ],
        ],
    ];

    private const TERMS = "• Each customer can have only one card.\n"
        ."• Benefits are recorded at checkout when the card is shown.\n"
        ."• Rewards have no cash value.\n"
        .'• The business may update these terms; changes are posted on this card.';

    /** Textos del catálogo en el idioma actual (los vacíos y los que no son texto quedan igual). */
    public static function tr(array $texts): array
    {
        return array_map(fn ($t) => is_string($t) && $t !== '' ? __($t) : $t, $texts);
    }

    /**
     * Nombre (el del motor, igual que en el panel), objetivo y etiqueta de cada tipo: misma fuente para la sección
     * #tipos y el paso «Tipo» del creador.
     *
     * @return array<string, array{name: string, goal: string, badge: string}>
     */
    public static function types(): array
    {
        return collect(config('loyalty.types'))->map(fn (string $class, string $key) => [
            'name' => app($class)->label(), 'goal' => self::TYPES[$key]['goal'], 'badge' => __(self::BADGES[self::TYPES[$key]['goal']]),
        ])->all();
    }

    /** Claves de `config` que el creador acepta para un tipo (además de los valores por defecto del motor). */
    public static function configKeys(string $type): array
    {
        return array_merge(
            self::WIZARD_FIELDS[$type] ?? [],
            $type === 'stamps' ? ['stamps_target'] : [],
            in_array($type, self::EARNING_TYPES, true) ? ['expiration_days'] : [],
        );
    }

    /** Valores por defecto del motor en unidades de formulario (montos en moneda, no en centavos). */
    public static function formDefaults(ProgramType $engine): array
    {
        return array_map(fn (array $f) => $f['type'] === 'money' ? $f['default'] / 100 : $f['default'], $engine->fields());
    }

    /** Ícono preferido si existe en el catálogo de íconos de sello; si no, la estrella. */
    public static function icon(string $preferred): string
    {
        return StampIcons::has($preferred) ? $preferred : 'star';
    }

    /**
     * Planes que se pueden contratar desde el creador: los de comercio sin subcuentas. Un plan con subcuentas es de
     * agencia (Tenant::isAgency) aunque su código no empiece por «agencia».
     */
    public static function plans(): Collection
    {
        return Marketing::plans()->reject(fn (SubscriptionPlan $plan) => (int) ($plan->limits['subaccounts'] ?? 0) > 0)->values();
    }

    /** Días de prueba que concede TenantProvisioner al elegir ese plan. */
    public static function trialDays(SubscriptionPlan $plan): int
    {
        return (int) platform_setting('trial_days', $plan->trial_days);
    }

    /** Plan sugerido: el de prueba de la plataforma o, si no está a la venta, el primero. */
    public static function defaultPlan(): ?SubscriptionPlan
    {
        $plans = self::plans();

        return $plans->firstWhere('code', platform_setting('trial_plan_code', 'pro')) ?? $plans->first();
    }

    /** Todo lo que necesita la vista: JSON para el módulo JS, planes con precios por ciclo y días de prueba. */
    public static function viewData(): array
    {
        $default = self::defaultPlan();
        $plans = self::plans();
        $trials = $plans->map(fn (SubscriptionPlan $plan) => self::trialDays($plan))->unique();

        return [
            'catalog' => self::catalog($default, $plans),
            'plans' => $plans->map(fn (SubscriptionPlan $plan) => [
                'id' => $plan->id,
                'name' => $plan->name,
                'trial_days' => self::trialDays($plan),
                'prices' => collect(Marketing::CYCLES)->mapWithKeys(fn ($label, $cycle) => [$cycle => [
                    'amount' => money(Marketing::cyclePrice($plan, $cycle), $plan->currency),
                    'period' => Marketing::cycleLabel($cycle),
                ]])->all(),
                'highlights' => self::highlights($plan),
            ])->all(),
            'cycles' => self::tr(Marketing::CYCLES),
            // Solo se anuncia una cifra si todos los planes dan los mismos días; si no, cada plan muestra los suyos.
            'trialDays' => $trials->count() === 1 ? (int) $trials->first() : 0,
            'countries' => collect(self::countries())->map(fn ($c, $code) => ['name' => __($c['name'])] + $c + ['dial' => self::callingCode($code)[0] ?? ''])->all(),
            'currencies' => self::tr(self::currencies()),
            'sources' => self::tr(self::FIELD_SOURCES),
            'qr' => 'data:image/svg+xml;base64,'.base64_encode(Qr::svg(url('/'), 160, 0)),
        ];
    }

    private static function catalog(?SubscriptionPlan $default, Collection $plans): array
    {
        $types = [];
        $names = self::types();
        foreach (config('loyalty.types') as $key => $class) {
            /** @var ProgramType $engine */
            $engine = app($class);
            $copy = self::TYPES[$key];
            $defaults = self::formDefaults($engine);
            $sample = $copy['sample'];
            $sample = array_replace($sample, self::tr(Arr::only($sample, ['business_name', 'card_name', 'reward_name', 'description', 'how_to_earn', 'reward_text'])));
            $sample['messages'] = self::tr($sample['messages']);
            $sample['field_1']['label'] = self::tr([$sample['field_1']['label']])[0];
            $sample['field_2']['label'] = self::tr([$sample['field_2']['label']])[0];
            $sample['colors'] = array_combine(self::COLOR_KEYS, $sample['colors']);
            $sample['config'] = array_intersect_key($defaults, array_flip(self::configKeys($key)));
            if ($key === 'stamps') {
                $sample['stamp_icon_active'] = self::icon('drop');
                $sample['stamp_icon_inactive'] = self::icon('drop');
            }

            $types[$key] = $names[$key] + [
                ...self::tr(Arr::only($copy, ['blurb', 'unit', 'notice'])),
                'fields' => collect(self::WIZARD_FIELDS[$key])->mapWithKeys(fn ($field) => [$field => Arr::only($engine->fields()[$field], ['label', 'type', 'min', 'max', 'options', 'help'])
                    + ['default' => $defaults[$field]]])->all(),
                // Rutas planas («colors.background_color») para aplicar solo lo que el usuario no ha tocado.
                'sample' => Arr::dot($sample),
            ];
        }

        return [
            'types' => $types,
            'earning' => self::EARNING_TYPES,
            'rewards' => self::REWARD_TYPES,
            'icons' => StampIcons::keys(),
            'sources' => self::tr(self::FIELD_SOURCES),
            'formTypes' => self::tr(self::FORM_TYPES),
            'standardFormTypes' => self::STANDARD_FORM_TYPES,
            'identityFormTypes' => self::IDENTITY_FORM_TYPES,
            'countries' => collect(self::countries())->map(fn ($c, $code) => [
                'currency' => $c['currency'], 'dial' => self::callingCode($code)[0] ?? '', 'digits' => self::callingCode($code)[1] ?? 0,
            ])->all(),
            'planIds' => $plans->pluck('id')->all(),
            'defaults' => [
                'type' => 'stamps',
                'barcode_format' => 'qr',
                'images' => ['logo' => null, 'icon' => null, 'strip' => null],
                'member' => ['show' => true, 'label' => __('Member')],
                'earn_mode' => 'purchase',
                'reward_kind' => 'product',
                'happy_hours' => [],
                'country' => $country = self::defaultCountry(),
                'currency' => self::countries()[$country]['currency'] ?? 'USD',
                'location' => ['enabled' => false, 'address' => '', 'lat' => null, 'lng' => null],
                'form_fields' => EnrollmentForm::defaultFields(),
                'welcome_bonus' => 1,
                'birthday_bonus' => 1,
                'daily_limit' => (int) config('loyalty.tenant_defaults.operations.max_earn_operations_per_day'),
                'milestones' => '',
                'links' => [],
                'referral_enabled' => false,
                'terms_enabled' => true,
                'terms' => __(self::TERMS),
                'terms_url' => '',
                'plan_id' => $default?->id,
                'cycle' => 'month',
                'account' => ['name' => '', 'email' => '', 'phone' => '', 'phone_country' => 'HN', 'accept_terms' => false],
            ],
        ];
    }

    /** Resumen honesto del plan: límites y funciones reales de la tabla subscription_plans. */
    private static function highlights(SubscriptionPlan $plan): array
    {
        $limits = collect(SubscriptionPlan::LIMITS)->map(fn ($label, $key) => $plan->limit($key) === null
            ? __($label).': '.__('no limit')
            : __($label).': '.number_format($plan->limit($key)))->values();
        $features = collect($plan->features ?? [])->map(fn ($f) => isset(SubscriptionPlan::features()[$f]) ? __(SubscriptionPlan::features()[$f]) : null)->filter()->values();

        return $limits->merge($features)->all();
    }
}
