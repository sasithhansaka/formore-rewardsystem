<?php

use App\Http\Controllers\Admin\BrandingController;
use App\Support\Brand;
use Illuminate\Support\Facades\Route;

/*
| SEO y buscadores con IA: robots.txt, llms.txt y llms-full.txt (públicos) y la página Marca y SEO del superadmin.
| public/robots.txt no debe existir: Apache sirve primero los archivos estáticos.
| Sin sesión ni cookies (como la imagen de sellos), para que navegadores y proxies puedan guardarlas 10 minutos.
*/
Route::middleware(['throttle:60,1,seo-txt', 'cache.headers:public;max_age=600;etag'])
    ->withoutMiddleware([
        \Illuminate\Cookie\Middleware\EncryptCookies::class,
        \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
    ])
    ->group(function () {
        Route::get('robots.txt', fn () => \App\Seo\CanonicalUrl::run(function () {
            // Rutas relativas a la carpeta de instalación (p. ej. /fidelia en local). Sin barra final en app, admin y staff
            // para cubrir también /app, /admin y /staff.
            $base = rtrim((string) parse_url(url('/'), PHP_URL_PATH), '/');
            $private = collect(['app', 'admin', 'staff', 'api/', 'c/', 'card/', 'cuenta/', 'pase/', 'wallet/', 'user/', 'unsubscribe/', 'analytics/', 'crear', 'home', 'login', 'register', 'forgot-password', 'reset-password', 'two-factor-challenge'])
                ->map(fn (string $path) => "Disallow: {$base}/{$path}")->implode("\n");
            $ai = implode("\n", array_map(fn (string $bot) => "User-agent: {$bot}", Brand::AI_CRAWLERS));
            $aiRules = Brand::allowsAiCrawlers() ? "Allow: {$base}/\n{$private}" : "Disallow: {$base}/";
            $comment = Brand::allowsAiCrawlers()
                ? __('# Search engines and AI models: allowed (superadmin › Branding & SEO).')
                : __('# Search engines and AI models: not allowed (superadmin › Branding & SEO).');
            $sitemap = url('sitemap.xml');

            return response(<<<TXT
                User-agent: *
                Allow: {$base}/
                {$private}

                {$comment}
                {$ai}
                {$aiRules}

                Sitemap: {$sitemap}
                TXT, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }))->name('seo.robots');

        // Apache sirve public/llms.txt y llms-full.txt (se regeneran con el sitemap). Estas rutas solo atienden si aún no
        // existen: arman el contenido y lo sirven sin guardarlo (una visita anónima nunca escribe archivos).
        $llms = function (string $file) {
            $generator = app(\App\Seo\LlmsGenerator::class);
            $content = is_file($generator->path($file)) ? file_get_contents($generator->path($file)) : $generator->render($file);

            return response($content, 200, ['Content-Type' => 'text/markdown; charset=UTF-8']);
        };
        Route::get('llms.txt', fn () => $llms('llms.txt'))->name('seo.llms');
        Route::get('llms-full.txt', fn () => $llms('llms-full.txt'))->name('seo.llms-full');
    });

Route::middleware(['auth', 'superadmin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('branding', [BrandingController::class, 'edit'])->name('branding.edit');
    Route::put('branding', [BrandingController::class, 'update'])->name('branding.update');
});
