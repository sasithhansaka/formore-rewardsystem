<?php

use App\Http\Controllers\Api\V1;
use Illuminate\Support\Facades\Route;

/*
| API REST v1. Autenticación: Authorization: Bearer <clave>. Importes en unidades menores (centavos).
| POST admite Idempotency-Key. Especificación (fuente única): public/docs/openapi.json — toda ruta nueva se documenta
| ahí (ApiParityTest lo verifica).
*/
Route::prefix('v1')->name('api.')->middleware(['throttle:api'])->group(function () {
    // Clientes
    Route::middleware('api.key:customers:read')->group(function () {
        Route::get('customers', [V1\CustomerController::class, 'index']);
        Route::get('customers/{customer}', [V1\CustomerController::class, 'show']);
    });
    Route::middleware(['api.key:customers:write', 'idempotent'])->group(function () {
        Route::post('customers', [V1\CustomerController::class, 'store']);
        Route::patch('customers/{customer}', [V1\CustomerController::class, 'update']);
        Route::delete('customers/{customer}', [V1\CustomerController::class, 'destroy']);
    });

    // Tarjetas y operaciones
    Route::middleware('api.key:cards:read')->group(function () {
        Route::get('programs', [V1\CardController::class, 'programs']);
        Route::get('cards', [V1\CardController::class, 'index']);
        Route::get('cards/{serial}', [V1\CardController::class, 'show']);
        Route::get('cards/{serial}/rewards', [V1\CardController::class, 'rewards']);
        Route::get('cards/{serial}/transactions', [V1\CardController::class, 'transactions']);
        Route::get('operations', [V1\ReportController::class, 'operations']);
    });
    Route::middleware(['api.key:cards:write', 'idempotent'])->group(function () {
        Route::post('cards', [V1\CardController::class, 'store']);
        Route::patch('cards/{serial}', [V1\CardController::class, 'update']);
        Route::delete('cards/{serial}', [V1\CardController::class, 'destroy']);
        Route::post('purchases', [V1\OperationController::class, 'purchase']);
        Route::post('cards/{serial}/credit', [V1\OperationController::class, 'credit']);
        Route::post('cards/{serial}/debit', [V1\OperationController::class, 'debit']);
        Route::post('cards/{serial}/redemptions', [V1\OperationController::class, 'redeem']);
        Route::post('cards/{serial}/rewards/receive', [V1\OperationController::class, 'redeem']);
        foreach (['stamps', 'points', 'amount', 'visits'] as $unit) {
            Route::post("cards/{serial}/{$unit}", [V1\CardActionController::class, 'add'])->defaults('unit', $unit);
            Route::post("cards/{serial}/{$unit}/subtract", [V1\CardActionController::class, 'subtract'])->defaults('unit', $unit);
        }
        Route::post('cards/{serial}/coupon/redeem', [V1\CardActionController::class, 'redeemCoupon']);
        Route::post('cards/{serial}/expiration', [V1\CardActionController::class, 'expiration']);
        Route::post('cards/{serial}/membership/tier', [V1\CardActionController::class, 'tier']);
        Route::post('cards/{serial}/membership/renew', [V1\CardActionController::class, 'renew']);
        Route::post('cards/{serial}/membership/restore-uses', [V1\CardActionController::class, 'restoreUses']);
    });
    Route::post('transactions/{transaction}/reverse', [V1\OperationController::class, 'reverse'])->middleware(['api.key:transactions:reverse', 'idempotent']);

    // Programas (plantillas de tarjeta), niveles y recompensas
    Route::middleware('api.key:programs:read')->group(function () {
        Route::get('programs/{program}', [V1\ProgramController::class, 'show']);
        Route::get('programs/{program}/tiers', [V1\ProgramController::class, 'tiers']);
        Route::get('programs/{program}/rewards', [V1\ProgramController::class, 'rewards']);
        Route::get('programs/{program}/enrollment-links', [V1\ProgramController::class, 'enrollmentLinks']);
    });
    Route::middleware(['api.key:programs:write', 'idempotent'])->scopeBindings()->group(function () {
        Route::patch('programs/{program}', [V1\ProgramController::class, 'update']);
        Route::post('programs/{program}/tiers', [V1\ProgramController::class, 'storeTier']);
        Route::patch('programs/{program}/tiers/{tier}', [V1\ProgramController::class, 'updateTier']);
        Route::delete('programs/{program}/tiers/{tier}', [V1\ProgramController::class, 'destroyTier']);
        Route::post('programs/{program}/rewards', [V1\ProgramController::class, 'storeReward']);
        Route::patch('programs/{program}/rewards/{reward}', [V1\ProgramController::class, 'updateReward']);
        Route::delete('programs/{program}/rewards/{reward}', [V1\ProgramController::class, 'destroyReward']);
    });

    // Segmentos y mensajes al pase Wallet
    Route::get('segments', [V1\PushController::class, 'segments'])->middleware('api.key:segments:read');
    Route::middleware('api.key:pushes:write')->group(function () {
        Route::get('pushes', [V1\PushController::class, 'index']);
        Route::post('pushes', [V1\PushController::class, 'store'])->middleware('idempotent');
        Route::get('pushes/{push}', [V1\PushController::class, 'show']);
    });

    // Webhooks (POST sin 'idempotent': la respuesta contiene el secreto y no debe guardarse)
    Route::middleware('api.key:webhooks:manage')->group(function () {
        Route::get('webhooks', [V1\WebhookController::class, 'index']);
        Route::post('webhooks', [V1\WebhookController::class, 'store']);
        Route::delete('webhooks/{webhook}', [V1\WebhookController::class, 'destroy']);
    });

    // Sucursales
    Route::middleware('api.key:locations:read')->group(function () {
        Route::get('locations', [V1\LocationController::class, 'index']);
        Route::get('locations/{location}', [V1\LocationController::class, 'show']);
    });
    Route::middleware(['api.key:locations:write', 'idempotent'])->group(function () {
        Route::post('locations', [V1\LocationController::class, 'store']);
        Route::patch('locations/{location}', [V1\LocationController::class, 'update']);
        Route::delete('locations/{location}', [V1\LocationController::class, 'destroy']);
    });

    // Usuarios del equipo
    Route::middleware('api.key:managers:read')->group(function () {
        Route::get('managers/permissions', [V1\ManagerController::class, 'permissions']);
        Route::get('managers', [V1\ManagerController::class, 'index']);
        Route::get('managers/{manager}', [V1\ManagerController::class, 'show'])->whereNumber('manager');
    });
    Route::middleware(['api.key:managers:write', 'idempotent'])->group(function () {
        Route::post('managers', [V1\ManagerController::class, 'store']);
        Route::patch('managers/{manager}', [V1\ManagerController::class, 'update']);
        Route::delete('managers/{manager}', [V1\ManagerController::class, 'destroy']);
    });

    // Cupones
    Route::middleware('api.key:coupons:read')->group(function () {
        Route::get('coupons', [V1\CouponController::class, 'index']);
        Route::get('coupons/{coupon}', [V1\CouponController::class, 'show']);
    });
    Route::middleware(['api.key:coupons:write', 'idempotent'])->group(function () {
        Route::post('coupons', [V1\CouponController::class, 'store']);
        Route::patch('coupons/{coupon}', [V1\CouponController::class, 'update']);
        Route::delete('coupons/{coupon}', [V1\CouponController::class, 'destroy']);
    });

    // Estadísticas
    Route::middleware('api.key:statistics:read')->group(function () {
        Route::get('statistics/revenue', [V1\ReportController::class, 'revenue']);
        Route::get('programs/{program}/statistics/rewards', [V1\ReportController::class, 'rewards']);
        Route::get('programs/{program}/statistics/sources', [V1\ReportController::class, 'sources']);
    });

    // Solo lectura: las automatizaciones y las subcuentas se crean desde el panel
    Route::get('automations', [V1\AutomationController::class, 'index'])->middleware('api.key:automations:read');
    Route::get('subaccounts', [V1\SubaccountController::class, 'index'])->middleware('api.key:subaccounts:read');
});

/*
| Servidor MCP para asistentes de IA (JSON-RPC por POST, sin sesión). Herramientas fijas sobre las rutas de arriba:
| App\Http\Controllers\Api\McpController::TOOLS. Fuera de openapi.json; documentado en /docs/api#mcp.
*/
Route::post('mcp', App\Http\Controllers\Api\McpController::class)->middleware(['throttle:mcp', 'api.key:mcp:use'])->name('api.mcp');
// OAuth 2.1 para MCP: registro dinámico y tokens (los llaman servidores de terceros, sin sesión ni CSRF). Ver OAuthController.
Route::post('oauth/register', [App\Http\Controllers\OAuthController::class, 'register'])->middleware('throttle:30,1,oauth-register')->name('api.oauth.register');
Route::post('oauth/token', [App\Http\Controllers\OAuthController::class, 'token'])->middleware('throttle:60,1,oauth-token')->name('api.oauth.token');

/*
| App de escaneo para el equipo (Flutter). Sesión por empleado: POST login → Bearer fs_... Uso interno, fuera de openapi.json.
*/
Route::prefix('staff/v1')->name('api.staff.')->group(function () {
    Route::post('login', [App\Http\Controllers\Api\StaffAppController::class, 'login'])->middleware('throttle:login')->name('login');
    // Idiomas agregados en Superadmin › Idiomas y sus traducciones para la app (sin sesión: también en el inicio de sesión).
    Route::get('languages', [App\Http\Controllers\Api\Staff\LanguageController::class, 'index'])->middleware('throttle:60,1')->name('languages');
    Route::get('languages/{code}', [App\Http\Controllers\Api\Staff\LanguageController::class, 'show'])->where('code', '[a-z]{2,3}(_[A-Z]{2})?')->middleware('throttle:60,1')->name('languages.show');

    Route::middleware(['staff.token', 'throttle:scanner'])->group(function () {
        // Sesión: quién es, qué negocio ve, qué puede hacer y qué pantallas del panel web puede abrir.
        Route::controller(App\Http\Controllers\Api\StaffAppController::class)->group(function () {
            Route::get('me', 'me')->name('me');
            Route::post('logout', 'logout')->name('logout');
            Route::post('web-link', 'webLink')->middleware('throttle:20,1')->name('web-link');
        });

        // Caja: escanear, acumular, canjear, registrar clientes y entregar premios (cards.operate).
        Route::controller(App\Http\Controllers\Api\StaffAppController::class)->middleware('staff.can:cards.operate')->group(function () {
            Route::get('lookup', 'lookup')->name('lookup');
            Route::get('cards/{serial}', 'card')->name('card');
            Route::post('cards/{serial}/{operation}', 'operate')->middleware('subscribed')
                ->whereIn('operation', App\Http\Controllers\Api\StaffAppController::OPERATIONS)->name('operate');
            Route::post('enroll', 'enroll')->middleware('subscribed')->name('enroll');
            Route::get('redemptions/{code}', 'redemption')->name('redemption');
            Route::post('redemptions/{code}/deliver', 'deliver')->middleware('subscribed')->name('deliver');
        });
        Route::post('transactions/{transaction}/reverse', [App\Http\Controllers\Api\StaffAppController::class, 'reverse'])
            ->middleware(['staff.can:cards.reverse', 'subscribed'])->whereNumber('transaction')->name('reverse');

        // Módulos del negocio, cada uno con su permiso (los mismos del panel).
        Route::controller(App\Http\Controllers\Api\Staff\BusinessController::class)->middleware('subscribed')->group(function () {
            Route::get('dashboard', 'dashboard')->middleware('staff.can:dashboard.view')->name('dashboard');
            Route::get('today', 'today')->middleware('staff.can:cards.operate')->name('today');
            Route::get('customers', 'customers')->middleware('staff.can:customers.view')->name('customers');
            Route::get('customers/{id}', 'customer')->middleware('staff.can:customers.view')->whereNumber('id')->name('customer');
            Route::put('customers/{id}', 'updateCustomer')->middleware(['staff.can:customers.view', 'staff.can:customers.manage'])->whereNumber('id')->name('customer.update');
            Route::post('customers/{id}/notes', 'storeNote')->middleware(['staff.can:customers.view', 'staff.can:customers.notes'])->whereNumber('id')->name('customer.notes');
            Route::get('transactions', 'transactions')->middleware('staff.can:reports.view')->name('transactions');
            Route::get('programs', 'programs')->middleware('staff.can:programs.manage')->name('programs');
            Route::get('coupons', 'coupons')->middleware('staff.can:coupons.manage')->name('coupons');
            Route::post('coupons', 'storeCoupon')->middleware('staff.can:coupons.manage')->name('coupons.store');
            Route::post('coupons/{id}/toggle', 'toggleCoupon')->middleware('staff.can:coupons.manage')->whereNumber('id')->name('coupons.toggle');
            Route::get('campaigns', 'campaigns')->middleware('staff.can:campaigns.view')->name('campaigns');
            Route::get('branches', 'branches')->middleware('staff.can:branches.manage')->name('branches');
            Route::post('branches', 'storeBranch')->middleware('staff.can:branches.manage')->name('branches.store');
            Route::put('branches/{id}', 'updateBranch')->middleware('staff.can:branches.manage')->whereNumber('id')->name('branches.update');
            Route::get('team', 'team')->middleware('staff.can:staff.manage')->name('team');
            Route::post('team', 'storeMember')->middleware('staff.can:staff.manage')->name('team.store');
            Route::put('team/{id}', 'updateMember')->middleware('staff.can:staff.manage')->whereNumber('id')->name('team.update');
            Route::get('audit', 'audit')->middleware('staff.can:audit.view')->name('audit');
        });

        // Juegos de premios: los mismos permisos que en el panel.
        Route::controller(App\Http\Controllers\Api\Staff\PrizeGameController::class)->prefix('games')->name('games.')
            ->middleware(['subscribed', 'staff.can:campaigns.view'])->whereNumber('id')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('{id}', 'show')->name('show');
                Route::middleware('staff.can:campaigns.manage')->group(function () {
                    Route::post('/', 'store')->name('store');
                    Route::put('{id}', 'update')->name('update');
                    Route::delete('{id}', 'destroy')->name('destroy');
                });
            });

        // Reseñas de Google: mismo permiso que Configuración en el panel.
        Route::controller(App\Http\Controllers\Api\Staff\ReviewSettingsController::class)->prefix('settings/reviews')->name('reviews.')
            ->middleware('staff.can:settings.manage')->group(function () {
                Route::get('/', 'show')->name('show');
                Route::put('/', 'update')->middleware('subscribed')->name('update');
            });

        // Asistente con IA (Claude u OpenAI): mismo permiso que en el panel («Ver tablero»).
        Route::controller(App\Http\Controllers\Api\Staff\AssistantController::class)->prefix('assistant')->name('assistant.')
            ->middleware('staff.can:dashboard.view')->group(function () {
                Route::get('/', 'show')->name('show');
                Route::post('/', 'ask')->middleware(['subscribed', 'throttle:20,1'])->name('ask');
                Route::delete('/', 'reset')->name('reset');
            });

        // Superadmin: plataforma y modo soporte (ver un negocio en solo lectura, con motivo y auditoría).
        Route::prefix('admin')->name('admin.')->middleware('superadmin')->controller(App\Http\Controllers\Api\Staff\PlatformController::class)->group(function () {
            Route::get('overview', 'overview')->name('overview');
            Route::get('tenants', 'tenants')->name('tenants');
            Route::get('tenants/{id}', 'tenant')->whereNumber('id')->name('tenant');
            Route::get('users', 'users')->name('users');
            Route::get('plans', 'plans')->name('plans');
            Route::post('support', 'startSupport')->name('support.start');
            Route::delete('support', 'endSupport')->name('support.end');
        });
    });
});
