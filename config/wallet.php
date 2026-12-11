<?php

// Credenciales de la plataforma (un único emisor para todos los comercios). Nunca se exponen al frontend.
// Ver docs/APPLE_WALLET.md y docs/GOOGLE_WALLET.md.
return [
    'apple' => [
        'pass_type_identifier' => env('APPLE_PASS_TYPE_ID'),          // pass.com.tuempresa.loyalty
        'team_identifier' => env('APPLE_TEAM_ID'),                     // 10 caracteres
        'certificate_path' => env('APPLE_PASS_CERT_PATH'),             // .p12 o .pem (certificado + clave)
        'certificate_password' => env('APPLE_PASS_CERT_PASSWORD'),
        'key_path' => env('APPLE_PASS_KEY_PATH'),                      // solo si el certificado .pem no incluye la clave
        'wwdr_certificate_path' => env('APPLE_WWDR_CERT_PATH'),        // Apple WWDR G4 en PEM
        'web_service_url' => env('APPLE_WEB_SERVICE_URL', rtrim((string) env('APP_URL'), '/').'/wallet/apple'),
        'apns_host' => env('APPLE_APNS_HOST', 'https://api.push.apple.com'),
    ],

    'google' => [
        'issuer_id' => env('GOOGLE_WALLET_ISSUER_ID'),
        'service_account_path' => env('GOOGLE_WALLET_SERVICE_ACCOUNT_PATH'), // JSON de la cuenta de servicio
        // Informativo: Google habilita el modo producción del emisor tras revisar la cuenta. En "demo" solo
        // los usuarios de prueba agregados en la consola de Google Pay & Wallet pueden guardar pases.
        'issuer_mode' => env('GOOGLE_WALLET_ISSUER_MODE', 'demo'),
        // Prefijo de los IDs de clase/objeto. Vacío (null) = automático: ninguno en producción y el host de APP_URL en
        // cualquier otra instalación, para que un XAMPP con el mismo Issuer ID nunca sobrescriba las tarjetas reales.
        'id_prefix' => env('GOOGLE_WALLET_ID_PREFIX'),
        'api_base' => 'https://walletobjects.googleapis.com/walletobjects/v1',
    ],

    'sync' => [
        'max_attempts' => (int) env('WALLET_SYNC_MAX_ATTEMPTS', 6),
    ],
];
