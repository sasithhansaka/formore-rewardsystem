<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\App;
use App\Http\Controllers\OAuthController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Public;
use App\Http\Controllers\Staff\ScannerController;
use App\Http\Controllers\Wallet\AppleWebServiceController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'public.marketing')
    ->withoutMiddleware([
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
    ])
    ->name('landing');
// Standalone public card creator. It reuses the same DB-backed onboarding flow as before.
Route::view('/tool', 'public.tool')->name('tool');
Route::get('/home', fn () => redirect(auth()->user()->homeUrl()))->middleware('auth')->name('home');
// Selector de idioma: cookie de un año y, con sesión, preferencia del usuario (también para sus correos).
// El código se valida dentro (no con whereIn): los idiomas agregados en Superadmin › Idiomas viven en la base de datos.
Route::get('/language/{locale}', function (\Illuminate\Http\Request $request, string $locale) {
    abort_unless(isset(available_locales()[$locale]), 404);
    $request->user()?->forceFill(['locale' => $locale])->save();

    return back()->withCookie(cookie()->forever('locale', $locale));
})->where('locale', '[a-z]{2,3}(_[A-Z]{2})?')->name('locale');

// Logos, favicon e imágenes de tarjetas (disco public). Con el enlace public/storage las entrega el servidor web; si el
// hosting no permite symlink() (storage:link falla en el instalador) o no sigue enlaces, llegan aquí y Laravel las sirve.
// Los nombres llevan un sufijo aleatorio, así que se pueden guardar en caché.
Route::get('storage/{path}', function (string $path) {
    try {
        abort_unless(\Illuminate\Support\Facades\Storage::disk('public')->exists($path), 404);
    } catch (\League\Flysystem\PathTraversalDetected) {
        abort(404);
    }

    return \Illuminate\Support\Facades\Storage::disk('public')->response($path, headers: [
        'Cache-Control' => 'public, max-age=604800',
        'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; sandbox",
    ]);
})->where('path', '.*')->withoutMiddleware('web')->name('storage.public');

/*
| Sitio público: agencias, documentación (guías paso a paso), tutoriales, API, páginas legales y creador de tarjetas.
*/
Route::get('/agencias', fn () => redirect()->route('landing', [], 301))->name('agency');
Route::get('/docs/api', fn () => redirect()->route('landing', [], 301))->name('docs.api');
// Skill para asistentes de IA (Claude Code, Codex, claude.ai…): se arma al descargarla con la URL y las herramientas vigentes.
// ZIP para subir o descomprimir, e índice well-known para `npx skills add https://<dominio>`. Sin sesión ni cookies.
Route::withoutMiddleware('web')->middleware('throttle:60,1,skills')->controller(Public\McpSkillController::class)->group(function () {
    Route::get('/docs/skills/mcp.zip', '__invoke')->name('docs.mcp-skill');
    Route::get('/.well-known/skills/index.json', 'index')->name('skills.index');
    Route::get('/.well-known/skills/{skill}/{path}', 'file')->where('path', '.+')->name('skills.file');
});
Route::get('/documentacion', fn () => redirect()->route('landing', [], 301))->name('guides');
Route::get('/documentacion/{slug}', fn (string $slug) => redirect()->route('landing', [], 301))->name('guides.show');
Route::get('/tutoriales', fn () => redirect()->route('landing', [], 301))->name('tutorials');
Route::get('/changelog', fn () => redirect()->route('landing', [], 301))->name('changelog');
// App móvil del equipo → panel web con la misma sesión (enlace de un solo uso). Ver Api\StaffAppController::webLink.
Route::get('/app-login/{token}', \App\Http\Controllers\Auth\AppLoginController::class)->middleware('throttle:20,1')->where('token', '[A-Za-z0-9]{48}')->name('app-login');
// Direcciones anteriores de las guías (enlazadas desde fuera): redirección permanente.
Route::permanentRedirect('/guias', '/documentacion');
Route::get('/guias/{slug}', fn (string $slug) => redirect()->route('guides.show', $slug, 301));
Route::get('/legal/{page}', fn (string $page) => view('legal.'.$page))
    ->whereIn('page', ['terminos', 'privacidad', 'cookies', 'reembolsos'])->name('legal');
Route::post('/crear/verificar', [Public\CreatorController::class, 'check'])->middleware('throttle:recover')->name('creator.check');
Route::post('/crear', [Public\CreatorController::class, 'store'])->middleware('throttle:enroll')->name('creator.store');
// La descargan los servidores de Google Wallet: sin sesión, cookies ni CSRF.
Route::get('/pase/{serial}/sellos.png', \App\Http\Controllers\Wallet\StampImageController::class)->middleware('throttle:wallet')
    ->withoutMiddleware([
        \Illuminate\Cookie\Middleware\EncryptCookies::class,
        \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
    ])
    ->where('serial', '[0-9A-F]{20}')->name('wallet.stamps-image');

/*
| OAuth 2.1 del servidor MCP (conectores de claude.ai, ChatGPT…). Metadatos públicos sin sesión ni cookies; el
| consentimiento exige sesión del panel y el mismo permiso que crear una clave API. Registro y tokens: routes/api.php.
*/
Route::get('/.well-known/oauth-protected-resource/{resource?}', [OAuthController::class, 'resource'])->where('resource', 'api/mcp')->withoutMiddleware('web');
Route::get('/.well-known/oauth-authorization-server', [OAuthController::class, 'server'])->withoutMiddleware('web');
Route::middleware(['auth', 'tenant', 'can:api.manage'])->group(function () {
    Route::get('/oauth/authorize', [OAuthController::class, 'consent'])->name('oauth.consent');
    Route::post('/oauth/authorize', [OAuthController::class, 'approve'])->middleware('throttle:30,1,oauth-approve')->name('oauth.approve');
});

/*
| Cliente final (sin cuenta): inscripción, tarjeta por enlace secreto, Wallet, preferencias y bajas.
*/
Route::name('public.')->group(function () {
    Route::get('/c/{tenant:slug}/recuperar', [Public\RecoverController::class, 'show'])->name('recover');
    Route::post('/c/{tenant:slug}/recuperar', [Public\RecoverController::class, 'send'])->middleware('throttle:recover');
    Route::get('/c/{tenant:slug}/{program:slug}', [Public\EnrollmentController::class, 'show'])->name('enroll');
    Route::post('/c/{tenant:slug}/{program:slug}', [Public\EnrollmentController::class, 'store'])->middleware('throttle:enroll');

    Route::get('/card/{token}', [Public\CardController::class, 'show'])->name('card');
    Route::get('/card/{token}/apple', [Public\CardController::class, 'apple'])->middleware('throttle:wallet')->name('card.apple');
    Route::get('/card/{token}/google', [Public\CardController::class, 'google'])->middleware('throttle:wallet')->name('card.google');
    Route::post('/card/{token}/preferences', [Public\CardController::class, 'preferences'])->middleware('throttle:enroll')->name('card.preferences');
Route::get('/card/{token}/review', [Public\CardController::class, 'review'])->middleware('throttle:wallet')->name('card.review');
    Route::post('/card/{token}/play', [Public\CardController::class, 'play'])->middleware('throttle:enroll')->name('card.play');

    Route::get('/unsubscribe/{customer}/{channel}', Public\UnsubscribeController::class)->middleware('signed')->name('unsubscribe');
});

/*
| Servicio web de Apple Wallet (lo invocan los dispositivos). https://developer.apple.com/documentation/walletpasses
*/
Route::prefix('wallet/apple/v1')->middleware('throttle:wallet')->controller(AppleWebServiceController::class)->group(function () {
    Route::post('devices/{device}/registrations/{passType}/{serial}', 'register');
    Route::delete('devices/{device}/registrations/{passType}/{serial}', 'unregister');
    Route::get('devices/{device}/registrations/{passType}', 'serials');
    Route::get('passes/{passType}/{serial}', 'pass');
    Route::post('log', 'log');
});

Route::middleware('auth')->group(function () {
    Route::get('/cuenta/seguridad', [ProfileController::class, 'security'])->name('profile.security');
    Route::post('/cuenta/foto', [ProfileController::class, 'photo'])->name('profile.photo');
    Route::delete('/cuenta/foto', [ProfileController::class, 'removePhoto'])->name('profile.photo.remove');
});

/*
| Panel del comercio (propietario, administradores y gerentes).
*/
Route::middleware(['auth', 'tenant', 'subscribed'])->prefix('app')->name('app.')->group(function () {
    Route::get('/', App\DashboardController::class)->middleware('can:dashboard.view')->name('dashboard');
    Route::middleware('can:dashboard.view')->controller(App\AssistantController::class)->group(function () {
        Route::get('assistant', 'index')->name('assistant');
        Route::post('assistant', 'ask')->middleware('throttle:10,1')->name('assistant.ask');
        Route::post('assistant/reset', 'reset')->name('assistant.reset');
    });

    Route::middleware('can:programs.manage')->group(function () {
        Route::resource('programs', App\ProgramController::class)->except(['destroy']);
        Route::get('programs/{program}/design', [App\ProgramController::class, 'design'])->name('programs.design');
        Route::put('programs/{program}/design', [App\ProgramController::class, 'updateDesign']);
        Route::post('programs/{program}/status', [App\ProgramController::class, 'status'])->name('programs.status');
        Route::post('programs/{program}/duplicate', [App\ProgramController::class, 'duplicate'])->name('programs.duplicate');
        Route::get('programs/{program}/share', [App\ProgramController::class, 'share'])->name('programs.share');
        Route::get('programs/{program}/qr.svg', [App\ProgramController::class, 'qr'])->name('programs.qr');
        Route::post('programs/{program}/rewards', [App\ProgramItemsController::class, 'storeReward'])->name('programs.rewards.store');
        Route::put('programs/{program}/rewards/{reward}', [App\ProgramItemsController::class, 'updateReward'])->name('programs.rewards.update');
        Route::delete('programs/{program}/rewards/{reward}', [App\ProgramItemsController::class, 'destroyReward'])->name('programs.rewards.destroy');
        Route::post('programs/{program}/tiers', [App\ProgramItemsController::class, 'storeTier'])->name('programs.tiers.store');
        Route::put('programs/{program}/tiers/{tier}', [App\ProgramItemsController::class, 'updateTier'])->name('programs.tiers.update');
        Route::delete('programs/{program}/tiers/{tier}', [App\ProgramItemsController::class, 'destroyTier'])->name('programs.tiers.destroy');
        Route::post('programs/{program}/rules', [App\ProgramItemsController::class, 'storeRule'])->name('programs.rules.store');
        Route::put('programs/{program}/rules/{rule}', [App\ProgramItemsController::class, 'updateRule'])->name('programs.rules.update');
        Route::delete('programs/{program}/rules/{rule}', [App\ProgramItemsController::class, 'destroyRule'])->name('programs.rules.destroy');
        Route::post('programs/{program}/rules/{rule}/toggle', [App\ProgramItemsController::class, 'toggleRule'])->name('programs.rules.toggle');
        Route::put('programs/{program}/referral', [App\ProgramItemsController::class, 'updateReferral'])->name('programs.referral');
        Route::get('cards/{card}/apple-preview', [App\ProgramController::class, 'applePreview'])->name('cards.apple-preview');
    });

    Route::middleware('can:customers.view')->group(function () {
        Route::get('customers', [App\CustomerController::class, 'index'])->name('customers.index');
        Route::get('customers/export', [App\CustomerController::class, 'export'])->middleware('can:customers.export')->name('customers.export');
        Route::get('customers/import', [App\CustomerController::class, 'importForm'])->middleware('can:customers.manage')->name('customers.import');
        Route::post('customers/import', [App\CustomerController::class, 'import'])->middleware('can:customers.manage')->name('customers.import.store');
        Route::get('customers/{customer}', [App\CustomerController::class, 'show'])->name('customers.show');
        Route::get('cards/{card:serial}/qr.svg', [App\CustomerController::class, 'cardQr'])->name('cards.qr');
        Route::put('customers/{customer}', [App\CustomerController::class, 'update'])->middleware('can:customers.manage')->name('customers.update');
        Route::post('cards/{card}/tier', [App\CustomerController::class, 'setTier'])->middleware('can:customers.manage')->name('cards.tier');
        Route::post('cards/{card}/restore-uses', [App\CustomerController::class, 'restoreUses'])->middleware('can:customers.manage')->name('cards.restore-uses');
        Route::post('customers/{customer}/notes', [App\CustomerController::class, 'storeNote'])->middleware('can:customers.notes')->name('customers.notes.store');
        Route::get('customers/{customer}/data', [App\CustomerController::class, 'exportData'])->middleware('can:customers.privacy')->name('customers.data');
        // Derecho de supresión: se atiende aunque la cuenta esté en solo lectura.
        Route::post('customers/{customer}/anonymize', [App\CustomerController::class, 'anonymize'])->middleware(['can:customers.privacy', 'password.confirm'])->withoutMiddleware('subscribed')->name('customers.anonymize');
        Route::get('referrals', App\ReferralController::class)->name('referrals.index');
    });

    Route::get('transactions', [App\TransactionController::class, 'index'])->middleware('can:reports.view')->name('transactions.index');
    Route::get('transactions/export', [App\TransactionController::class, 'export'])->middleware('can:reports.view')->name('transactions.export');
    Route::post('transactions/{transaction}/reverse', [App\TransactionController::class, 'reverse'])->middleware('can:cards.reverse')->name('transactions.reverse');
    Route::post('cards/{card}/adjust', [App\TransactionController::class, 'adjust'])->middleware('can:cards.reverse')->name('cards.adjust');

    Route::resource('coupons', App\CouponController::class)->except(['show', 'destroy'])->middleware('can:coupons.manage');

    Route::get('campaigns', [App\CampaignController::class, 'index'])->middleware('can:campaigns.view')->name('campaigns.index');
    Route::middleware('can:campaigns.manage')->group(function () {
        Route::get('campaigns/create', [App\CampaignController::class, 'create'])->name('campaigns.create');
        Route::post('campaigns', [App\CampaignController::class, 'store'])->name('campaigns.store');
        Route::get('campaigns/{campaign}/edit', [App\CampaignController::class, 'edit'])->name('campaigns.edit');
        Route::put('campaigns/{campaign}', [App\CampaignController::class, 'update'])->name('campaigns.update');
        Route::post('campaigns/{campaign}/launch', [App\CampaignController::class, 'launch'])->name('campaigns.launch');
        Route::post('campaigns/{campaign}/cancel', [App\CampaignController::class, 'cancel'])->name('campaigns.cancel');
        Route::resource('automations', App\AutomationController::class)->except(['show']);
        Route::post('automations/{automation}/toggle', [App\AutomationController::class, 'toggle'])->name('automations.toggle');
        Route::resource('games', App\PrizeGameController::class)->except(['index', 'show']);
    });
    Route::get('campaigns/{campaign}', [App\CampaignController::class, 'show'])->middleware('can:campaigns.view')->name('campaigns.show');
    Route::middleware('can:campaigns.view')->group(function () {
        Route::get('games', [App\PrizeGameController::class, 'index'])->name('games.index');
        Route::get('games/{game}', [App\PrizeGameController::class, 'show'])->name('games.show');
        Route::get('games/{game}/export', [App\PrizeGameController::class, 'export'])->name('games.export');
    });

    Route::resource('branches', App\BranchController::class)->except(['show', 'destroy'])->middleware('can:branches.manage');
    Route::resource('staff', App\StaffController::class)->except(['show', 'destroy'])->middleware('can:staff.manage')->parameters(['staff' => 'user']);

    Route::middleware('can:settings.manage')->group(function () {
        Route::get('settings', [App\SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('settings/business', [App\SettingsController::class, 'business'])->name('settings.business');
        Route::put('settings/rules', [App\SettingsController::class, 'rules'])->name('settings.rules');
        Route::put('settings/reviews', [App\SettingsController::class, 'reviews'])->name('settings.reviews');
        Route::put('settings/whatsapp', [App\SettingsController::class, 'whatsapp'])->name('settings.whatsapp');
        Route::post('settings/whatsapp/test', [App\SettingsController::class, 'whatsappTest'])->middleware('throttle:5,1')->name('settings.whatsapp.test');
        Route::put('settings/smtp', [App\SettingsController::class, 'smtp'])->middleware('throttle:10,1')->name('settings.smtp');
    });

    Route::middleware('can:api.manage')->group(function () {
        Route::get('developers', [App\DeveloperController::class, 'index'])->name('developers.index');
        Route::post('developers/keys', [App\DeveloperController::class, 'storeKey'])->name('developers.keys.store');
        Route::post('developers/keys/{apiKey}/revoke', [App\DeveloperController::class, 'revokeKey'])->name('developers.keys.revoke');
        Route::post('developers/webhooks', [App\DeveloperController::class, 'storeWebhook'])->name('developers.webhooks.store');
        Route::post('developers/webhooks/{webhook}/toggle', [App\DeveloperController::class, 'toggleWebhook'])->name('developers.webhooks.toggle');
        Route::post('developers/deliveries/{delivery}/retry', [App\DeveloperController::class, 'retryDelivery'])->name('developers.deliveries.retry');
    });

    Route::get('billing', App\BillingController::class)->middleware('can:billing.manage')->name('billing');
    // Pago del plan con PayPal: sin 'subscribed' para que una cuenta en solo lectura pueda pagar y reactivarse.
    Route::post('billing/paypal/checkout', [App\PayPalController::class, 'checkout'])->middleware(['can:billing.manage', 'throttle:30,1,pp-checkout'])->withoutMiddleware('subscribed')->name('billing.paypal.checkout');
    Route::post('billing/paypal/orders', [App\PayPalController::class, 'create'])->middleware(['can:billing.manage', 'throttle:20,1,pp-create'])->withoutMiddleware('subscribed')->name('billing.paypal.create');
    Route::post('billing/paypal/orders/{paypalId}/capture', [App\PayPalController::class, 'capture'])->where('paypalId', '[A-Z0-9]{5,40}')
        ->middleware(['can:billing.manage', 'throttle:40,1,pp-capture'])->withoutMiddleware('subscribed')->name('billing.paypal.capture');
    // Autoservicio: subcuentas adicionales (agencia, sigue en billing.paypal.create), cancelar/reanudar el plan y recibos.
    Route::middleware('can:billing.manage')->group(function () {
        Route::post('billing/paypal/seats', [App\PayPalController::class, 'seats'])->middleware('throttle:30,1,pp-checkout')->name('billing.paypal.seats');
        Route::post('billing/cancel', [App\BillingController::class, 'cancel'])->name('billing.cancel');
        Route::post('billing/resume', [App\BillingController::class, 'resume'])->name('billing.resume');
        Route::get('billing/payments/{payment}/receipt', [App\BillingController::class, 'receipt'])->whereNumber('payment')->name('billing.receipt');
    });
    Route::get('audit', App\AuditController::class)->middleware('can:audit.view')->name('audit');

    // Panel de agencia / franquicia (subcuentas). Definido en routes/agency.php.
    if (is_file(__DIR__.'/agency.php')) {
        require __DIR__.'/agency.php';
    }
});

/*
| Operación en caja (cajeros y todo rol con cards.operate). Optimizada para teléfono.
*/
Route::middleware(['auth', 'tenant', 'subscribed', 'can:cards.operate'])->prefix('staff')->name('staff.')->controller(ScannerController::class)->group(function () {
    Route::get('/', 'scan')->name('scan');
    Route::post('branch', 'branch')->name('branch');
    Route::get('lookup', 'lookup')->middleware('throttle:scanner')->name('lookup');
    Route::post('enroll', 'enroll')->middleware('throttle:scanner')->name('enroll');
    Route::get('cards/{serial}', 'card')->name('card');
    Route::post('cards/{serial}/{operation}', 'operate')->middleware('throttle:scanner')
        ->whereIn('operation', ScannerController::OPERATIONS)->name('operate');
    Route::post('transactions/{transaction}/reverse', 'reverse')->middleware('can:cards.reverse')->name('reverse');
    Route::get('redemptions', 'redemption')->middleware('throttle:scanner')->name('redemption');
    Route::post('redemptions/{code}/deliver', 'deliver')->middleware('throttle:scanner')->name('redemption.deliver');
});

/*
| Superadministración de la plataforma.
*/
Route::middleware(['auth', 'superadmin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');
    Route::get('tenants', [Admin\TenantController::class, 'index'])->name('tenants.index');
    Route::get('tenants/{tenant}', [Admin\TenantController::class, 'show'])->name('tenants.show');
    Route::put('tenants/{tenant}/subscription', [Admin\TenantController::class, 'updateSubscription'])->name('tenants.subscription');
    Route::post('tenants/{tenant}/payments', [Admin\TenantController::class, 'storePayment'])->name('tenants.payments');
    Route::post('tenants/{tenant}/support', [Admin\TenantController::class, 'startSupport'])->name('tenants.support');
    Route::delete('tenants/{tenant}', [Admin\TenantController::class, 'destroy'])->middleware(['password.confirm', 'throttle:5,1'])->name('tenants.destroy');
    Route::post('support/end', [Admin\TenantController::class, 'endSupport'])->name('support.end');
    Route::resource('plans', Admin\PlanController::class)->except(['show']);
    Route::get('users', [Admin\UserController::class, 'index'])->name('users.index');
    Route::post('users/{user}/toggle', [Admin\UserController::class, 'toggle'])->name('users.toggle');
    Route::post('users/{user}/impersonate', [Admin\UserController::class, 'impersonate'])->middleware('throttle:10,1')->name('users.impersonate');
    Route::get('wallet', [Admin\OperationsController::class, 'wallet'])->name('wallet');
    Route::post('wallet/jobs/{job}/retry', [Admin\OperationsController::class, 'retryWallet'])->name('wallet.retry');
    Route::put('wallet/credentials', [Admin\OperationsController::class, 'saveWallet'])->middleware('throttle:10,1')->name('wallet.credentials');
    Route::get('jobs', [Admin\OperationsController::class, 'jobs'])->name('jobs');
    Route::post('jobs/{uuid}/retry', [Admin\OperationsController::class, 'retryJob'])->name('jobs.retry');
    Route::post('jobs/{uuid}/forget', [Admin\OperationsController::class, 'forgetJob'])->name('jobs.forget');
    Route::get('audit', [Admin\OperationsController::class, 'audit'])->name('audit');
    // Terminal: lista cerrada de comandos de Artisan; pide la contraseña reciente.
    Route::middleware('password.confirm')->controller(Admin\TerminalController::class)->group(function () {
        Route::get('terminal', 'index')->name('terminal');
        Route::post('terminal', 'run')->middleware('throttle:20,1')->name('terminal.run');
    });
    Route::get('settings', [Admin\SettingsController::class, 'edit'])->name('settings.edit');
    Route::put('settings', [Admin\SettingsController::class, 'update'])->name('settings.update');
    // Actualizaciones: reemplazan archivos y migran la base, piden la contraseña reciente.
    Route::middleware('password.confirm')->controller(Admin\UpdateController::class)->group(function () {
        Route::get('updates', 'index')->name('updates');
        Route::post('updates/upload', 'upload')->middleware('throttle:5,1')->name('updates.upload');
    });
    // Módulos (Modules/): subir uno es instalar código, así que también piden la contraseña reciente.
    Route::middleware('password.confirm')->controller(Admin\ModuleController::class)->where(['name' => '[A-Z][A-Za-z0-9]{1,39}'])->group(function () {
        Route::get('modules', 'index')->name('modules');
        Route::get('modules/install', 'install')->name('modules.install');
        Route::post('modules', 'upload')->middleware('throttle:5,1')->name('modules.upload');
        Route::get('modules/{name}/image', 'image')->name('modules.image');
        Route::put('modules/{name}/status', 'status')->name('modules.status');
        Route::delete('modules/{name}', 'destroy')->name('modules.destroy');
    });
    Route::get('locations', [Admin\LocationController::class, 'index'])->name('locations.index');
    Route::post('locations/currencies', [Admin\LocationController::class, 'storeCurrency'])->name('locations.currencies.store');
    Route::post('locations/countries', [Admin\LocationController::class, 'storeCountry'])->name('locations.countries.store');
    Route::get('locations/{type}/{code}/edit', [Admin\LocationController::class, 'edit'])->whereIn('type', ['country', 'currency'])->name('locations.edit');
    Route::put('locations/{type}/{code}', [Admin\LocationController::class, 'update'])->whereIn('type', ['country', 'currency'])->name('locations.update');
    Route::delete('locations/{type}/{code}', [Admin\LocationController::class, 'destroy'])->whereIn('type', ['country', 'currency'])->name('locations.destroy');
    Route::post('locations/{type}/{code}/hide', [Admin\LocationController::class, 'hide'])->whereIn('type', ['country', 'currency'])->name('locations.hide');
    Route::post('locations/{type}/{code}/restore', [Admin\LocationController::class, 'restore'])->whereIn('type', ['country', 'currency'])->name('locations.restore');
    // Idiomas agregados y su editor de traducciones (AJAX).
    Route::get('languages', [Admin\LanguageController::class, 'index'])->name('languages.index');
    Route::get('languages/create', [Admin\LanguageController::class, 'create'])->name('languages.create');
    Route::post('languages', [Admin\LanguageController::class, 'store'])->name('languages.store');
    Route::get('languages/{code}', [Admin\LanguageController::class, 'edit'])->name('languages.edit');
    Route::get('languages/{code}/strings', [Admin\LanguageController::class, 'strings'])->name('languages.strings');
    Route::put('languages/{code}/strings', [Admin\LanguageController::class, 'updateString'])->name('languages.strings.update');
    Route::get('languages/{code}/download', [Admin\LanguageController::class, 'download'])->name('languages.download');
    Route::post('languages/{code}/upload', [Admin\LanguageController::class, 'upload'])->name('languages.upload');
    Route::get('languages/{code}/rename', [Admin\LanguageController::class, 'rename'])->name('languages.rename');
    Route::put('languages/{code}', [Admin\LanguageController::class, 'update'])->name('languages.update');
    Route::post('languages/{code}/status', [Admin\LanguageController::class, 'status'])->name('languages.status');
    Route::post('languages/{code}/default', [Admin\LanguageController::class, 'makeDefault'])->name('languages.default');
    Route::post('languages/{code}/auto-translate', [Admin\LanguageController::class, 'autoTranslate'])->name('languages.auto');
    Route::post('languages/{code}/auto-translate-all', [Admin\LanguageController::class, 'autoTranslateAll'])->name('languages.auto-all');
    Route::delete('languages/{code}', [Admin\LanguageController::class, 'destroy'])->name('languages.destroy');
});

// Fin del autologin: la sesión es la del comercio, así que va fuera del grupo admin.
Route::post('impersonate/leave', [Admin\UserController::class, 'leaveImpersonation'])->middleware('auth')->name('impersonate.leave');

// Rutas por módulo (cada archivo define su grupo y middleware): SEO público (robots, llms), sitemap y analítica web.
foreach (['seo', 'sitemap', 'analytics'] as $module) {
    if (is_file(__DIR__."/{$module}.php")) {
        require __DIR__."/{$module}.php";
    }
}
