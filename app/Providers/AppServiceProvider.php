<?php

namespace App\Providers;

use App\Listeners\DomainEventSubscriber;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(TenantContext::class);    }

    public function boot(): void
    {
        // Detecta consultas N+1 en desarrollo y pruebas.
        Model::preventLazyLoading(! $this->app->isProduction());
        // Credenciales de Wallet guardadas desde el panel (Superadmin › Apple / Google Wallet): prioridad sobre el .env.
        \App\Wallet\WalletSettings::apply();
        // Idiomas agregados en Superadmin › Idiomas: sus traducciones viven en storage/app/lang/{código}.json.
        $this->app['translator']->addJsonPath(\App\Localization\Languages::directory());
        if ($proxies = config('app.trusted_proxies')) {
            \Illuminate\Http\Middleware\TrustProxies::at($proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
            // Del proxy solo se cree la IP real, el esquema y el puerto: nunca X-Forwarded-Host ni -Prefix (envenenarían enlaces y caché).
            \Illuminate\Http\Middleware\TrustProxies::withHeaders(\Illuminate\Http\Request::HEADER_X_FORWARDED_FOR | \Illuminate\Http\Request::HEADER_X_FORWARDED_PROTO | \Illuminate\Http\Request::HEADER_X_FORWARDED_PORT);
        }

        // Cada permiso de config/roles.php (los de Fidelia y los que suman los módulos encendidos) decide por sí mismo;
        // lo que no está en el catálogo sigue a sus políticas.
        Gate::before(fn (User $user, string $ability) => array_key_exists($ability, config('roles.abilities')) ? $user->hasAbility($ability) : null);

        Event::subscribe(DomainEventSubscriber::class);
        // El autologin del superadmin no cuenta como acceso del usuario.
        Event::listen(Login::class, fn (Login $e) => session()->has('impersonator') || $e->user->forceFill(['last_login_at' => now()])->saveQuietly());

        RateLimiter::for('enroll', fn (Request $r) => Limit::perMinute(10)->by($r->ip()));
        RateLimiter::for('recover', fn (Request $r) => Limit::perMinute(5)->by($r->ip()));
        RateLimiter::for('scanner', fn (Request $r) => Limit::perMinute(60)->by($r->user()?->id ?: $r->ip()));
        RateLimiter::for('wallet', fn (Request $r) => Limit::perMinute(120)->by($r->ip()));
        $byKey = fn (Request $r) => $r->bearerToken() ? substr(hash('sha256', $r->bearerToken()), 0, 16) : $r->ip();
        RateLimiter::for('api', fn (Request $r) => Limit::perMinute(120)->by($byKey($r)));
        RateLimiter::for('mcp', fn (Request $r) => Limit::perMinute(60)->by($byKey($r))); // y cada herramienta cuenta también en 'api'

        // En producción Artisan no puede vaciar ni recrear la base (migrate:fresh/refresh/reset/rollback, db:wipe).
        DB::prohibitDestructiveCommands($this->app->isProduction());
    }
}
