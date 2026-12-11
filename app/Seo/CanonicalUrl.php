<?php

namespace App\Seo;

use Illuminate\Support\Facades\URL;

/**
 * Los archivos para buscadores (sitemap.xml, llms.txt, robots.txt) se arman siempre con APP_URL, nunca con el host de
 * la petición: así un Host falsificado (o entrar al admin por IP o por otro dominio) no queda grabado en ellos.
 */
class CanonicalUrl
{
    /** @template T @param callable(): T $build @return T */
    public static function run(callable $build): mixed
    {
        URL::forceRootUrl(rtrim((string) config('app.url'), '/'));
        try {
            return $build();
        } finally {
            URL::forceRootUrl(null);
        }
    }
}
