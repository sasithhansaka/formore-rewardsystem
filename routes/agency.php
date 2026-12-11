<?php

use App\Http\Controllers\App\AgencyController;
use Illuminate\Support\Facades\Route;

/*
| Panel de agencia / franquicia. Se incluye dentro del grupo /app de routes/web.php (nombres app.agency.*).
| AgencyController además exige que la empresa sea agencia.
*/
Route::prefix('franquicia')->name('agency.')->middleware('can:agency.manage')->controller(AgencyController::class)->group(function () {
    Route::get('/', 'dashboard')->name('dashboard');
    Route::get('subcuentas', 'subaccounts')->name('subaccounts');
    Route::post('subcuentas', 'storeSubaccount')->name('subaccounts.store');
    Route::post('subcuentas/{child}/entrar', 'enter')->whereNumber('child')->name('subaccounts.enter');
    // Salir solo cambia la sesión: debe funcionar aunque la agencia o la subcuenta estén en solo lectura.
    Route::post('salir', 'leave')->withoutMiddleware('subscribed')->name('leave');
    Route::get('clasificacion', 'leaderboard')->name('leaderboard');
    Route::get('tarjetas', 'cards')->name('cards');
    Route::post('tarjetas/{program}/asignar', 'assign')->name('cards.assign');
});
