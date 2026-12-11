<?php

namespace App\WebAnalytics;

use App\Support\Guides;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Throwable;

/**
 * Datos del visitante para la analítica propia del sitio público: sin cookies y sin guardar la IP
 * (el visitante es un hash que cambia cada día, en hora de Honduras).
 */
class Visit
{
    public const TZ = 'America/Tegucigalpa';

    public const ENABLED = 'web_analytics_enabled';

    public const RETENTION = 'web_analytics_retention_days';

    public const DEFAULT_RETENTION = 400;

    /**
     * Únicas páginas que se miden: el sitio de marketing. Nunca las que llevan un secreto en la URL
     * (tarjetas /card/{token}, bajas firmadas, restablecer contraseña...). Una página nueva del sitio se agrega aquí.
     */
    public const ROUTES = ['landing', 'agency', 'docs.api', 'guides', 'guides.show', 'tutorials', 'legal'];

    private const BOTS = '/bot|crawl|spider|slurp|headless|lighthouse|preview|externalhit|whatsapp|curl|wget|python|http-client|monitor/i';

    /** Interruptor de Analítica web > Ajustes. Activa si nunca se guardó. */
    public static function enabled(): bool
    {
        return (bool) platform_setting(self::ENABLED, true);
    }

    public static function retentionDays(): int
    {
        return max(30, min(1095, (int) platform_setting(self::RETENTION, self::DEFAULT_RETENTION)));
    }

    /** ¿La página actual lleva el medidor? No para quien inició sesión (equipo del comercio o superadmin: no son visitas). */
    public static function tracksCurrentPage(): bool
    {
        return self::enabled() && request()->routeIs(...self::ROUTES) && ! auth()->check();
    }

    /**
     * La baliza viene de una página de este mismo sitio. Un sitio ajeno no puede hacer que sus visitantes envíen visitas
     * falsas: los navegadores mandan Sec-Fetch-Site y Origin en los POST (sendBeacon incluido).
     */
    public static function sameOrigin(Request $request): bool
    {
        $site = $request->header('Sec-Fetch-Site');
        if ($site !== null && $site !== 'same-origin') {
            return false;
        }
        $origin = $request->header('Origin');

        return $origin === null || strcasecmp(rtrim($origin, '/'), $request->getSchemeAndHttpHost()) === 0;
    }

    /** Título de la página medida, armado en el servidor (nunca el que manda el navegador). */
    public static function title(string $path): ?string
    {
        try {
            $route = Route::getRoutes()->match(Request::create($path));
        } catch (Throwable) {
            return null;
        }

        $title = match ($route->getName()) {
            'landing' => 'Home',
            'agency' => 'Plans for agencies',
            'docs.api' => 'API documentation',
            'guides' => 'Documentation',
            'tutorials' => 'Tutorials',
            'guides.show' => Guides::all()[$route->parameter('slug')]['title'] ?? null,
            'legal' => ['terminos' => 'Terms and conditions', 'privacidad' => 'Privacy policy', 'cookies' => 'Cookie policy', 'reembolsos' => 'Refund policy'][$route->parameter('page')] ?? null,
            default => null,
        };

        return $title === null ? null : __($title);
    }

    /** Apagada, robot, sin navegador o con «No rastrear» / Global Privacy Control: no se guarda nada. */
    public static function ignored(Request $request): bool
    {
        $ua = (string) $request->userAgent();

        return ! self::enabled() || $ua === '' || preg_match(self::BOTS, $ua) === 1
            || $request->header('DNT') === '1' || $request->header('Sec-GPC') === '1';
    }

    public static function visitor(Request $request): string
    {
        return substr(hash('sha256', now(self::TZ)->toDateString().'|'.$request->ip().'|'.$request->userAgent().'|'.config('app.key')), 0, 16);
    }

    public static function device(string $ua): string
    {
        return match (true) {
            (bool) preg_match('/iPad|Tablet/i', $ua) => 'tablet',
            (bool) preg_match('/Mobi|Android|iPhone/i', $ua) => 'mobile',
            default => 'desktop',
        };
    }

    public static function browser(string $ua): string
    {
        return match (true) {
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'OPR/') || str_contains($ua, 'Opera') => 'Opera',
            str_contains($ua, 'SamsungBrowser') => 'Samsung Internet',
            str_contains($ua, 'Firefox/') || str_contains($ua, 'FxiOS') => 'Firefox',
            str_contains($ua, 'Chrome/') || str_contains($ua, 'CriOS') => 'Chrome',
            str_contains($ua, 'Safari/') => 'Safari',
            default => 'Otro',
        };
    }

    public static function os(string $ua): string
    {
        return match (true) {
            (bool) preg_match('/iPhone|iPad|iPod/', $ua) => 'iOS',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Mac OS X') => 'macOS',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'Otro',
        };
    }

    /** País que informa Cloudflare en el sitio publicado (no se consulta ni guarda la IP). */
    public static function country(Request $request): ?string
    {
        $code = strtoupper((string) $request->header('CF-IPCountry'));

        return preg_match('/^[A-Z]{2}$/', $code) && ! in_array($code, ['XX', 'T1'], true) ? $code : null;
    }

    /**
     * Ruta de la página relativa a la aplicación (sin la subcarpeta de XAMPP, sin consulta ni barra final),
     * o null si no es una página medible del sitio (ver ROUTES).
     */
    public static function path(mixed $url): ?string
    {
        if (! is_string($url) || $url === '' || strlen($url) > 2000) {
            return null;
        }
        $path = (string) parse_url($url, PHP_URL_PATH);
        $base = request()->getBasePath();
        if ($base !== '' && ($path === $base || str_starts_with($path, $base.'/'))) {
            $path = substr($path, strlen($base));
        }
        $path = '/'.trim($path, '/');
        if (strlen($path) > 255 || ! preg_match('#^/[A-Za-z0-9/_.\-]*$#', $path)) {
            return null;
        }

        try {
            $route = Route::getRoutes()->match(Request::create($path));
        } catch (Throwable) {
            return null; // 404 o método no permitido
        }

        if (! in_array($route->getName(), self::ROUTES, true)) {
            return null;
        }
        // /documentacion/{slug} acepta cualquier texto: solo cuentan las guías que existen.
        if ($route->getName() === 'guides.show' && ! isset(Guides::all()[$route->parameter('slug')])) {
            return null;
        }

        return $path;
    }
}
