<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Application Name
    |--------------------------------------------------------------------------
    |
    | This value is the name of your application, which will be used when the
    | framework needs to place the application's name in a notification or
    | other UI elements where an application name needs to be displayed.
    |
    */

    'name' => env('APP_NAME', 'Laravel'),

    // Demo pública (APP_DEMO=true): superadmin de solo lectura, cuentas de prueba protegidas y credenciales en el login.
    'demo' => (bool) env('APP_DEMO', false),

    // Enlace al ítem de la app Fidelia Business en Codester: si está, los tableros muestran el banner (solo en el sitio del vendedor).
    'business_app_url' => env('BUSINESS_APP_URL'),

    /*
    |--------------------------------------------------------------------------
    | Application Environment
    |--------------------------------------------------------------------------
    |
    | This value determines the "environment" your application is currently
    | running in. This may determine how you prefer to configure various
    | services the application utilizes. Set this in your ".env" file.
    |
    */

    'env' => env('APP_ENV', 'production'),

    /*
    |--------------------------------------------------------------------------
    | Application Debug Mode
    |--------------------------------------------------------------------------
    |
    | When your application is in debug mode, detailed error messages with
    | stack traces will be shown on every error that occurs within your
    | application. If disabled, a simple generic error page is shown.
    |
    */

    'debug' => (bool) env('APP_DEBUG', false),

    /*
    |--------------------------------------------------------------------------
    | Application URL
    |--------------------------------------------------------------------------
    |
    | This URL is used by the console to properly generate URLs when using
    | the Artisan command line tool. You should set this to the root of
    | the application so that it's available within Artisan commands.
    |
    */

    'url' => env('APP_URL', 'http://localhost'),

    /*
    |--------------------------------------------------------------------------
    | Application Timezone
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default timezone for your application, which
    | will be used by the PHP date and date-time functions. The timezone
    | is set to "UTC" by default as it is suitable for most use cases.
    |
    */

    // Se almacena en UTC; cada empresa ve las fechas en su zona (tenants.timezone, por defecto America/Tegucigalpa).
    'timezone' => 'UTC',

    // Proxies de confianza (Cloudflare, balanceador): "*" o lista de IP/rangos separados por comas. Vacío = ninguno.
    // Sin esto, detrás de un proxy la IP de todos los visitantes sería la del proxy (límites y analítica).
    'trusted_proxies' => env('TRUSTED_PROXIES'),

    'audit_retention_days' => (int) env('AUDIT_RETENTION_DAYS', 730),

    // PHP de consola para el cron que se muestra en Superadmin › Colas y trabajos (cPanel/HostGator: /usr/local/bin/php).
    'cron_php_binary' => env('CRON_PHP_BINARY', '/usr/local/bin/php'),

    /*
    |--------------------------------------------------------------------------
    | Application Locale Configuration
    |--------------------------------------------------------------------------
    |
    | The application locale determines the default locale that will be used
    | by Laravel's translation / localization methods. This option can be
    | set to any locale for which you plan to have translation strings.
    |
    */

    'locale' => env('APP_LOCALE', 'en'),

    // Idioma por defecto de la plataforma (app.locale cambia en cada petición con el idioma elegido).
    'platform_locale' => env('APP_LOCALE', 'en'),

    // Carpeta donde Superadmin › Actualizaciones aplica los paquetes update_X.Y.Z.zip (las pruebas usan una temporal).
    // null = la carpeta desde la que corre el sitio, resuelta en cada petición: con base_path() aquí, un `optimize`
    // hecho antes de mover la instalación dejaba la ruta vieja en la caché y la actualización se escribía en otra carpeta.
    'update_root' => null,

    // Siempre inglés: los textos del código están en inglés (lang/es.json los traduce). Con otro valor, trans_choice()
    // devolvería el plural del idioma de respaldo en las páginas en inglés.
    'fallback_locale' => 'en',

    'faker_locale' => env('APP_FAKER_LOCALE', 'en_US'),

    /*
    |--------------------------------------------------------------------------
    | Encryption Key
    |--------------------------------------------------------------------------
    |
    | This key is utilized by Laravel's encryption services and should be set
    | to a random, 32 character string to ensure that all encrypted values
    | are secure. You should do this prior to deploying the application.
    |
    */

    'cipher' => 'AES-256-CBC',

    'key' => env('APP_KEY'),

    'previous_keys' => [
        ...array_filter(
            explode(',', env('APP_PREVIOUS_KEYS', ''))
        ),
    ],

    /*
    |--------------------------------------------------------------------------
    | Maintenance Mode Driver
    |--------------------------------------------------------------------------
    |
    | These configuration options determine the driver used to determine and
    | manage Laravel's "maintenance mode" status. The "cache" driver will
    | allow maintenance mode to be controlled across multiple machines.
    |
    | Supported drivers: "file", "cache"
    |
    */

    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'database'),
    ],

];
