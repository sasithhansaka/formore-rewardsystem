<?php

namespace App\Seo;

use App\Models\PlatformSetting;
use App\Support\Guides;
use RuntimeException;
use SimpleXMLElement;
use XMLWriter;

/**
 * Sitemap XML (sitemaps.org 0.9) del sitio público: solo las páginas indexables (inicio, agencias, API, guías y legales).
 * lastmod es la fecha del archivo de vista o de datos más reciente de cada página: fechas reales, no «ahora».
 * Se escribe de forma atómica (temporal + rename) en public/sitemap.xml; la ruta se cambia con config('sitemap.path').
 */
class SitemapGenerator
{
    public const MAX_URLS = 50000;

    public const MAX_BYTES = 52428800; // 50 MB sin comprimir (límite de sitemaps.org)

    public readonly string $path;

    public function __construct(?string $path = null)
    {
        $this->path = $path ?? (string) config('sitemap.path', public_path('sitemap.xml'));
    }

    /** @return list<array{loc: string, lastmod: ?string, changefreq: string, priority: string}> */
    public function urls(): array
    {
        return CanonicalUrl::run(fn () => $this->buildUrls()); // siempre con APP_URL, nunca con el host de la petición
    }

    private function buildUrls(): array
    {
        $views = resource_path('views/');
        $guides = app_path('Support/Guides.php');
        $spec = (string) config('api-docs.spec', public_path('docs/openapi.json'));
        $legalDate = platform_setting('legal_updated_at');

        $pages = [
            [route('landing'), [$views.'welcome.blade.php', ...glob($views.'landing/*/*.blade.php')], 'weekly', '1.0'],
            [route('agency'), [$views.'agency/index.blade.php', ...glob($views.'agency/partials/*.blade.php')], 'monthly', '0.8'],
        ];
        // Sin especificación OpenAPI la página de la API sale con noindex: no se anuncia.
        if (is_file($spec)) {
            $pages[] = [route('docs.api'), [$views.'docs/api.blade.php', ...glob($views.'docs/partials/*.blade.php'), $spec], 'weekly', '0.8'];
        }
        $pages[] = [route('guides'), [$views.'guides/index.blade.php', $guides], 'monthly', '0.7'];
        $pages[] = [route('tutorials'), [$views.'guides/tutorials.blade.php', $guides], 'monthly', '0.7'];
        foreach (array_keys(Guides::all()) as $slug) {
            $pages[] = [route('guides.show', $slug), [$views.'guides/show.blade.php', $guides], 'monthly', '0.7'];
        }
        foreach (['terminos', 'privacidad', 'cookies', 'reembolsos'] as $page) {
            $pages[] = [route('legal', $page), [$views."legal/{$page}.blade.php", $views.'legal/layout.blade.php'], 'yearly', '0.3', $legalDate];
        }

        return array_map(fn (array $p) => [
            'loc' => $p[0],
            'lastmod' => self::lastmod($p[1], $p[4] ?? null),
            'changefreq' => $p[2],
            'priority' => $p[3],
        ], $pages);
    }

    public function xml(array $urls): string
    {
        if (count($urls) > self::MAX_URLS) {
            throw new RuntimeException(__('The sitemap exceeds the :max URLs allowed: it must be split into a sitemap index.', ['max' => self::MAX_URLS]));
        }
        $w = new XMLWriter;
        $w->openMemory();
        $w->setIndent(true);
        $w->startDocument('1.0', 'UTF-8');
        $w->startElement('urlset');
        $w->writeAttribute('xmlns', 'http://www.sitemaps.org/schemas/sitemap/0.9');
        foreach ($urls as $url) {
            $w->startElement('url');
            $w->writeElement('loc', $url['loc']);
            if ($url['lastmod']) {
                $w->writeElement('lastmod', $url['lastmod']);
            }
            $w->writeElement('changefreq', $url['changefreq']);
            $w->writeElement('priority', $url['priority']);
            $w->endElement();
        }
        $w->endElement();
        $w->endDocument();
        $xml = $w->outputMemory();
        if (strlen($xml) > self::MAX_BYTES) {
            throw new RuntimeException(__('The sitemap exceeds the 50 MB allowed: it must be split into a sitemap index.'));
        }

        return $xml;
    }

    /** Genera y publica el archivo. @return array{urls: int, bytes: int, xml: string} */
    public function write(): array
    {
        $urls = $this->urls();
        $xml = $this->xml($urls);
        $tmp = $this->path.'.'.bin2hex(random_bytes(4)).'.tmp';
        if (@file_put_contents($tmp, $xml, LOCK_EX) !== strlen($xml) || ! @rename($tmp, $this->path)) {
            $error = error_get_last()['message'] ?? __('unknown error');
            @unlink($tmp);
            throw new RuntimeException(__('Could not write :path: :error', ['path' => $this->path, 'error' => $error]));
        }
        PlatformSetting::put('sitemap_generated_at', now()->toIso8601String());

        return ['urls' => count($urls), 'bytes' => strlen($xml), 'xml' => $xml];
    }

    /** El sitemap publicado, leído del archivo: null si no existe o no es XML válido. */
    public function read(): ?array
    {
        $xml = is_file($this->path) ? @simplexml_load_file($this->path) : false;
        if (! $xml instanceof SimpleXMLElement) {
            return null;
        }
        $urls = [];
        foreach ($xml->url as $url) {
            $urls[] = ['loc' => (string) $url->loc, 'lastmod' => (string) $url->lastmod ?: null,
                'changefreq' => (string) $url->changefreq, 'priority' => (string) $url->priority];
        }

        return $urls;
    }

    private static function lastmod(array $files, ?string $date): ?string
    {
        $times = array_map('filemtime', array_filter($files, 'is_file'));
        if ($date && ($time = strtotime($date)) !== false) {
            $times[] = $time;
        }

        return $times ? date(DATE_ATOM, max($times)) : null;
    }
}
