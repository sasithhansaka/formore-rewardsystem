<?php

namespace App\Http\Controllers\WebAnalytics;

use App\Http\Controllers\Controller;
use App\Models\AnalyticsClick;
use App\Models\AnalyticsEvent;
use App\Models\AnalyticsPageView;
use App\WebAnalytics\Visit;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Throwable;

/**
 * Beacons del sitio público (resources/views/partials/analytics.blade.php). Llegan como text/plain (sin preflight),
 * sin sesión, cookies ni CSRF, y SIEMPRE responden 204: un dato inválido se descarta y un error nunca llega al sitio.
 */
class TrackController extends Controller
{
    private const MAX_BYTES = 32768;

    private const MAX_CLICKS_PER_VIEW = 200;

    public function track(Request $request): Response
    {
        return $this->beacon($request, function (array $d) use ($request) {
            if (! ($path = Visit::path($d['path'] ?? null))) {
                return;
            }
            $ua = (string) $request->userAgent();

            AnalyticsPageView::create([
                'uid' => $this->uid($d['uid'] ?? null),
                'path' => $path,
                'title' => Visit::title($path), // del servidor: un título enviado por el navegador no se guarda
                'referrer' => $this->referrer($d['referrer'] ?? null, $request->getHost()),
                'device' => Visit::device($ua),
                'country' => Visit::country($request),
                'browser' => Visit::browser($ua),
                'os' => Visit::os($ua),
                'lang' => is_string($d['lang'] ?? null) && preg_match('/^[a-zA-Z]{2,3}(-[a-zA-Z0-9]{2,4})?$/', $d['lang']) ? $d['lang'] : null,
                'utm_source' => $this->text($d['utm_source'] ?? null, 60),
                'utm_medium' => $this->text($d['utm_medium'] ?? null, 60),
                'utm_campaign' => $this->text($d['utm_campaign'] ?? null, 80),
                'visitor' => Visit::visitor($request),
            ]);
        });
    }

    /** Cierra la visita (tiempo y lectura, una sola vez) y guarda los clics del mapa de calor de cada envío. */
    public function end(Request $request): Response
    {
        return $this->beacon($request, function (array $d) use ($request) {
            $uid = $this->uid($d['uid'] ?? null);
            // Solo la visita de este mismo visitante y reciente (la duración se corta a 30 min): no se puede «cerrar» o
            // llenar de clics una visita ajena ni una vieja.
            $view = $uid ? AnalyticsPageView::where('uid', $uid)->where('visitor', Visit::visitor($request))
                ->where('created_at', '>=', now()->subMinutes(35))->first() : null;
            if (! $view) {
                return;
            }
            if ($view->duration === null) {
                $view->duration = max(0, min(1800, (int) ($d['seconds'] ?? 0)));
                $view->scroll = max(0, min(100, (int) ($d['scroll'] ?? 0)));
            }
            $rows = array_slice($this->clicks($d['clicks'] ?? null, $view), 0, max(0, self::MAX_CLICKS_PER_VIEW - $view->clicks));
            if ($rows) {
                AnalyticsClick::insert($rows);
                $view->clicks += count($rows);
            }
            $view->save();
        });
    }

    public function event(Request $request): Response
    {
        return $this->beacon($request, function (array $d) use ($request) {
            $name = $d['name'] ?? null;
            if (! is_string($name) || ! isset(AnalyticsEvent::NAMES[$name]) || ! ($path = Visit::path($d['path'] ?? null))) {
                return;
            }

            AnalyticsEvent::create([
                'name' => $name,
                'label' => $this->text($d['label'] ?? null, 160),
                'path' => $path,
                'visitor' => Visit::visitor($request),
            ]);
        });
    }

    private function beacon(Request $request, Closure $store): Response
    {
        try {
            $raw = $request->getContent();
            if (strlen($raw) <= self::MAX_BYTES && Visit::sameOrigin($request) && ! Visit::ignored($request)) {
                $data = json_decode($raw, true, 8);
                if (is_array($data)) {
                    $store($data);
                }
            }
        } catch (Throwable $e) {
            report($e);
        }

        return response()->noContent();
    }

    /** Hasta 50 clics válidos por envío, con la página y el dispositivo de la visita. */
    private function clicks(mixed $clicks, AnalyticsPageView $view): array
    {
        $rows = [];
        foreach (array_slice(is_array($clicks) ? $clicks : [], 0, 50) as $c) {
            if (! is_array($c) || ! is_numeric($c['x'] ?? null) || ! is_numeric($c['y'] ?? null)) {
                continue;
            }
            $selector = is_string($c['s'] ?? null) && preg_match('/^[A-Za-z0-9_\-#>:().\\\\]{1,255}$/', $c['s']) ? $c['s'] : null;
            $relative = $selector && is_numeric($c['ox'] ?? null) && is_numeric($c['oy'] ?? null);

            $rows[] = [
                'path' => $view->path,
                'device' => $view->device,
                'selector' => $selector,
                'label' => $this->text($c['t'] ?? null, 80),
                'ox' => $relative ? max(0, min(1000, (int) $c['ox'])) : null,
                'oy' => $relative ? max(0, min(1000, (int) $c['oy'])) : null,
                'x' => max(0, min(1000, (int) $c['x'])),
                'y' => max(0, min(100000, (int) $c['y'])),
                'created_at' => now(),
            ];
        }

        return $rows;
    }

    private function uid(mixed $uid): ?string
    {
        return is_string($uid) && preg_match('/^[a-f0-9]{16}$/', $uid) ? $uid : null;
    }

    private function text(mixed $value, int $max): ?string
    {
        if (! is_string($value)) {
            return null;
        }
        $value = trim(preg_replace('/\s+/u', ' ', strip_tags($value)) ?? '');

        return $value === '' ? null : mb_substr($value, 0, $max);
    }

    /** Dominio de donde llegó, sin www; null si es directo o el propio sitio. */
    private function referrer(mixed $referrer, string $host): ?string
    {
        $domain = is_string($referrer) ? strtolower((string) parse_url($referrer, PHP_URL_HOST)) : '';
        $domain = preg_replace('/^www\./', '', $domain);

        return $domain === '' || $domain === preg_replace('/^www\./', '', strtolower($host)) || ! preg_match('/^[a-z0-9.\-]{1,120}$/', $domain)
            ? null : $domain;
    }
}
