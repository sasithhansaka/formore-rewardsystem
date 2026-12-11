<?php

use App\Http\Middleware\AuthenticateApiKey;
use App\Http\Middleware\EnsureSubscriptionOperational;
use App\Http\Middleware\EnsureSuperadmin;
use App\Http\Middleware\HandleIdempotency;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetTenantContext;
use App\Loyalty\LoyaltyException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->append(SecurityHeaders::class);
        // Demo pública (APP_DEMO=true): superadmin de solo lectura y cuentas de prueba protegidas.
        $middleware->web(append: [\App\Http\Middleware\DemoMode::class, \App\Http\Middleware\SetLocale::class]);
        // Solo el host de APP_URL (y sus subdominios): un Host falsificado no puede colarse en enlaces, sitemap ni llms.txt.
        // Laravel lo desactiva en local y en pruebas.
        $middleware->trustHosts();
        $middleware->alias([
            'tenant' => SetTenantContext::class,
            'superadmin' => EnsureSuperadmin::class,
            'subscribed' => EnsureSubscriptionOperational::class,
            'api.key' => AuthenticateApiKey::class,
            'staff.token' => \App\Http\Middleware\AuthenticateStaffToken::class,
            'staff.can' => \App\Http\Middleware\StaffCan::class,
            'idempotent' => HandleIdempotency::class,
        ]);
        // CRÍTICO para el aislamiento: la empresa debe fijarse ANTES del route model binding, para que
        // {customer}, {program}, etc. se resuelvan con el scope de la empresa (un id ajeno da 404).
        $middleware->prependToPriorityList(SubstituteBindings::class, SetTenantContext::class);
        $middleware->prependToPriorityList(SubstituteBindings::class, AuthenticateApiKey::class);
        // El servicio web de Apple Wallet lo llama el dispositivo, sin cookie de sesión ni token CSRF.
        $middleware->validateCsrfTokens(except: ['wallet/apple/v1/*']);
        $middleware->redirectGuestsTo(fn () => route('login'));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // La API responde siempre JSON (404, 405, 500…), aunque el cliente no envíe Accept: application/json.
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*') || $request->expectsJson());

        // Si un formulario falla la validación, estos campos no se guardan en la sesión (old input).
        $exceptions->dontFlash(['paypal_secret']);

        // Errores de negocio (saldo insuficiente, canje duplicado...) se muestran al usuario, no como 500.
        $exceptions->render(function (LoyaltyException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['error' => ['code' => $e->errorCode, 'message' => $e->getMessage()]], $e->status);
            }

            return back()->withInput()->with('error', $e->getMessage());
        });
    })->create();
