<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Seo\LlmsGenerator;
use App\Seo\SitemapGenerator;
use Throwable;

/** Sitemap XML y llms.txt / llms-full.txt: se muestran y se regeneran juntos. */
class SitemapController extends Controller
{
    public function show(SitemapGenerator $sitemap, LlmsGenerator $llms)
    {
        $exists = is_file($sitemap->path);
        $published = $sitemap->read();

        return view('admin.sitemap', [
            'exists' => $exists,
            'valid' => $published !== null,
            // Sin archivo publicado se muestra lo que se generaría.
            'urls' => $published ?? $sitemap->urls(),
            'bytes' => $exists ? filesize($sitemap->path) : null,
            'generatedAt' => $exists ? (platform_setting('sitemap_generated_at') ?? date(DATE_ATOM, filemtime($sitemap->path))) : null,
            'llms' => $llms->status(),
            'llmsGeneratedAt' => platform_setting('llms_generated_at'),
        ]);
    }

    public function regenerate(SitemapGenerator $sitemap, LlmsGenerator $llms)
    {
        try {
            $result = $sitemap->write();
            $sizes = $llms->write();
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', __('The files could not be generated.').' '.$e->getMessage());
        }
        audit('platform.sitemap_regenerated', null, ['urls' => $result['urls'], 'bytes' => $result['bytes'], 'llms' => $sizes]);

        return back()->with('success', __('Sitemap regenerated with :count URLs, along with llms.txt and llms-full.txt.', ['count' => $result['urls']]));
    }
}
