<?php

use App\Models\AuditLog;
use App\Models\PlatformSetting;
use App\Models\Tenant;
use App\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Number;

if (! function_exists('tenant')) {
    function tenant(): ?Tenant
    {
        return app(TenantContext::class)->get();
    }
}

if (! function_exists('money')) {
    /** Formatea un importe en centavos. */
    function money(int|float|null $minor, ?string $currency = null): string
    {
        $currency ??= tenant()?->currency ?? 'HNL';

        // Dólares como "$9.90" (con es_HN saldría "USD 9.90"); el resto con el formato local.
        return Number::currency(($minor ?? 0) / 100, in: $currency, locale: $currency === 'USD' ? 'en_US' : 'es_HN');
    }
}

if (! function_exists('audit')) {
    function audit(string $action, ?Model $subject = null, array $data = [], ?int $tenantId = null): AuditLog
    {
        $request = app()->runningInConsole() ? null : request();
        $user = auth()->user();
        $apiKey = $request?->attributes->get('api_key');
        // Autologin: lo que se hace como el comercio también registra qué superadmin lo hizo.
        $impersonator = session()->isStarted() ? session('impersonator.id') : null;

        return AuditLog::create([
            'tenant_id' => $tenantId ?? $subject?->tenant_id ?? tenant()?->id,
            'user_id' => $user?->id,
            'actor_type' => match (true) {
                $apiKey !== null => 'api_key',
                $user?->is_superadmin === true => 'superadmin',
                $user !== null => 'user',
                default => 'system',
            },
            'action' => $action,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'ip' => $request?->ip(),
            'user_agent' => $request ? substr((string) $request->userAgent(), 0, 255) : null,
            'data' => $data + ($apiKey ? ['api_key_id' => $apiKey->id] : []) + ($impersonator ? ['impersonated_by' => $impersonator] : []),
        ]);
    }
}

if (! function_exists('platform_setting')) {
    function platform_setting(string $key, mixed $default = null): mixed
    {
        return PlatformSetting::get($key, $default);
    }
}

if (! function_exists('platform_name')) {
    function platform_name(): string
    {
        return (string) platform_setting('platform_name', config('app.name'));
    }
}

if (! function_exists('platform_version')) {
    /** Versión instalada: el archivo VERSION de la raíz. Sin Laravel (instalador) se pasa la ruta. */
    function platform_version(?string $basePath = null): string
    {
        return trim((string) @file_get_contents(($basePath ?? base_path()).'/VERSION')) ?: '1.0.0';
    }
}

if (! function_exists('upload_limit_mb')) {
    /** Lo que PHP deja subir (upload_max_filesize y post_max_size), en MB: Actualizaciones y Módulos. */
    function upload_limit_mb(): int
    {
        $bytes = fn (string $v) => (int) $v * (['k' => 1024, 'm' => 1048576, 'g' => 1073741824][strtolower(substr(trim($v), -1))] ?? 1);

        return max(1, intdiv(min($bytes((string) ini_get('upload_max_filesize')), $bytes((string) ini_get('post_max_size'))), 1048576));
    }
}

if (! function_exists('available_locales')) {
    /** Idiomas de la interfaz. Los textos del código están en inglés; lang/es.json los traduce al español. */
    function available_locales(): array
    {
        // Incluidos más los agregados y visibles en Superadmin › Idiomas (App\Localization\Languages).
        return \App\Localization\Languages::BUILT_IN + \App\Localization\Languages::active();
    }
}

if (! function_exists('default_locale')) {
    /** Idioma por defecto de la plataforma: Superadmin › Configuración, si no APP_LOCALE (en). */
    function default_locale(): string
    {
        $locale = platform_setting('default_locale') ?: config('app.platform_locale');

        return isset(available_locales()[$locale]) ? $locale : 'en';
    }
}

if (! function_exists('with_locale')) {
    /** Ejecuta $callback en otro idioma (pases de Wallet y mensajes a clientes van en el idioma de la empresa). */
    function with_locale(?string $locale, callable $callback): mixed
    {
        $previous = app()->getLocale();
        app()->setLocale(isset(available_locales()[$locale]) ? $locale : default_locale());
        try {
            return $callback();
        } finally {
            app()->setLocale($previous);
        }
    }
}

if (! function_exists('js_translations')) {
    /** Textos de resources/js traducidos al idioma actual (lang/js/{locale}.json), para el bloque JSON #i18n de partials/head. */
    function js_translations(): array
    {
        static $cache = [];
        $locale = app()->getLocale();

        return $cache[$locale] ??= match (true) {
            $locale === 'en' => [],
            is_file(lang_path("js/{$locale}.json")) => json_decode((string) file_get_contents(lang_path("js/{$locale}.json")), true) ?: [],
            // Idioma agregado: de sus traducciones, solo las de los textos del JavaScript.
            default => array_intersect_key(\App\Localization\Languages::translations($locale), array_flip(\App\Localization\Languages::jsKeys())),
        };
    }
}
