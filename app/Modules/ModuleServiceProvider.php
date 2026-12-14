<?php

namespace App\Modules;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Throwable;

/**
 * Carga los módulos encendidos (Modules/<Nombre>/). Lo que sigue la estructura se carga solo: routes/web.php (grupo web),
 * resources/views (vistas «<nombre>::»), lang (JSON) y database/migrations. Lo demás, en los proveedores de su module.json.
 */
class ModuleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // En las pruebas no cuenta lo encendido en esta instalación: la suite de Fidelia corre sin módulos, y las pruebas
        // de un módulo lo encienden ellas mismas (Modules/<Nombre>/tests/TestCase.php).
        $status = $this->app->runningUnitTests() ? storage_path('framework/testing/modules.json') : storage_path('app/modules.json');
        $this->app->singleton(ModuleManager::class, fn () => new ModuleManager(base_path('Modules'), $status));
        $this->app->make(ModuleManager::class)->register($this->app);
    }

    public function boot(ModuleManager $modules): void
    {
        foreach ($modules->enabled() as $module) {
            try {
                $this->loadViewsFrom($module['path'].'/resources/views', $module['alias']);
                $this->loadJsonTranslationsFrom($module['path'].'/lang');
                $this->loadMigrationsFrom($module['path'].'/database/migrations');
                if (is_file($routes = $module['path'].'/routes/web.php') && ! $this->app->routesAreCached()) {
                    Route::middleware('web')->group($routes);
                }
            } catch (Throwable $e) {
                $modules->fail($module['name'], $e);
            }
        }
    }
}
