<?php

use App\Http\Controllers\Admin\SitemapController;
use App\Seo\SitemapGenerator;
use Illuminate\Support\Facades\Route;

/*
| Sitemap XML. Apache sirve public/sitemap.xml directamente; esta ruta solo atiende si el archivo aún no existe y lo genera.
*/
// Una visita anónima nunca escribe el archivo (solo el admin y la tarea diaria): aquí se arma y se sirve sin guardarlo.
Route::get('sitemap.xml', function (SitemapGenerator $sitemap) {
    $xml = is_file($sitemap->path) ? file_get_contents($sitemap->path) : $sitemap->xml($sitemap->urls());

    return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
})->middleware('throttle:30,1,sitemap-xml')->name('sitemap');

Route::middleware(['auth', 'superadmin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('sitemap', [SitemapController::class, 'show'])->name('sitemap');
    Route::post('sitemap/regenerate', [SitemapController::class, 'regenerate'])->middleware('throttle:6,1,sitemap-regenerate')->name('sitemap.regenerate');
});
