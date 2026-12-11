<?php

use App\Loyalty\Types\CashbackType;
use App\Loyalty\Types\CouponType;
use App\Loyalty\Types\DiscountType;
use App\Loyalty\Types\GiftCardType;
use App\Loyalty\Types\MembershipType;
use App\Loyalty\Types\PointsType;
use App\Loyalty\Types\StampsType;
use App\Loyalty\Types\VisitsType;

return [
    // Motor por tipo de programa. Cada clase define reglas, validación de configuración y campos de wallet.
    'types' => [
        'stamps' => StampsType::class,
        'points' => PointsType::class,
        'cashback' => CashbackType::class,
        'discount' => DiscountType::class,
        'coupon' => CouponType::class,
        'gift_card' => GiftCardType::class,
        'membership' => MembershipType::class,
        'visits' => VisitsType::class,
    ],

    // Valores por defecto de tenants.settings (cada empresa puede sobrescribirlos desde Configuración).
    'tenant_defaults' => [
        'rfm' => [
            'period_days' => 365,          // ventana para frecuencia y valor monetario
            'recent_days' => 30,           // compró hace <= 30 días = reciente
            'at_risk_days' => 60,          // sin comprar > 60 días = en riesgo
            'lost_days' => 120,            // sin comprar > 120 días = perdido
            'loyal_min_purchases' => 4,
            'champion_min_purchases' => 8,
            'champion_min_spend' => 500000, // centavos (L 5,000.00)
        ],
        'messaging' => [
            'max_marketing_per_week' => 2, // tope de mensajes de marketing por cliente (campañas + automatizaciones)
        ],
        'operations' => [
            'scan_cooldown_seconds' => 60,     // impide acreditar dos veces la misma tarjeta por escaneo repetido
            'max_earn_operations_per_day' => 10,
        ],
        'privacy_policy_url' => null,
        // Reseñas de Google: después de una visita (sello, puntos o compra) se le pide al cliente, una sola vez, que deje
        // una reseña. Aviso en su pase de Wallet + botón en el reverso del pase y en la página de su tarjeta.
        'reviews' => [
            'enabled' => false,
            'url' => null,           // enlace de reseñas de Google (Perfil de Empresa › Pedir reseñas)
            'after_visits' => 2,     // se pide desde esta visita
            'delay_minutes' => 60,   // espera después de la visita (que ya haya salido del local)
            'message' => null,       // texto del aviso; vacío = el predeterminado traducido
        ],
    ],

    'policy_version' => env('PRIVACY_POLICY_VERSION', '2026-10'),

    'rfm_segments' => [
        'champions' => 'Champions',
        'loyal' => 'Loyal customers',
        'potential' => 'Potential loyalists',
        'new' => 'Recent customers',
        'at_risk' => 'At risk',
        'lost' => 'Lost customers',
        'no_purchases' => 'No purchases yet',
    ],
];
