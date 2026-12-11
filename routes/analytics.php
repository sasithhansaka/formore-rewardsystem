<?php

use App\Http\Controllers\Admin\WebAnalyticsController;
use App\Http\Controllers\WebAnalytics\TrackController;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/*
| Analítica web propia del sitio público (lo carga routes/web.php).
| Beacons: los manda navigator.sendBeacon como text/plain, sin sesión, cookies ni CSRF; siempre 204.
*/
Route::prefix('analytics')->name('analytics.')->controller(TrackController::class)
    ->withoutMiddleware([
        EncryptCookies::class,
        AddQueuedCookiesToResponse::class,
        StartSession::class,
        ShareErrorsFromSession::class,
        ValidateCsrfToken::class,
    ])
    ->group(function () {
        Route::post('track', 'track')->middleware('throttle:60,1,wa-track')->name('track');
        Route::post('track/end', 'end')->middleware('throttle:30,1,wa-end')->name('track.end');
        Route::post('event', 'event')->middleware('throttle:60,1,wa-event')->name('event');
    });

/*
| Panel de superadministración: Analítica web.
*/
Route::middleware(['auth', 'superadmin'])->prefix('admin/analytics')->name('admin.analytics.')->controller(WebAnalyticsController::class)->group(function () {
    Route::get('/', 'overview')->name('overview');
    Route::get('heatmap', 'heatmap')->name('heatmap');
    Route::get('settings', 'settings')->name('settings');
    Route::put('settings', 'saveSettings')->name('settings.save');
    Route::get('export', 'export')->middleware('throttle:10,1,wa-export')->name('export');
});
