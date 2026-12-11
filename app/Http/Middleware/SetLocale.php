<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Idioma de la petición: el elegido con el selector (cookie), el del usuario, el de la empresa en sus páginas públicas
 * (/c/{tenant}/…) y si no el de la plataforma. Va después de SubstituteBindings para leer {tenant} ya resuelto.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = $request->route('tenant');
        static::apply($request, $tenant instanceof Tenant ? $tenant : null);

        return $next($request);
    }

    /** También desde controladores que encuentran la empresa por su cuenta (la tarjeta /card/{token}). */
    public static function apply(Request $request, ?Tenant $tenant = null): void
    {
        // ?preview_locale=fr: vista previa del editor de idiomas (solo superadmin, solo esa petición, no se guarda;
        // también para un idioma oculto, que se está traduciendo).
        $preview = $request->user()?->is_superadmin ? $request->query('preview_locale') : null;
        if (is_string($preview) && \App\Localization\Languages::isCustom($preview)) {
            app()->setLocale($preview);

            return;
        }
        $locale = collect([$request->cookie('locale'), $request->user()?->locale, $tenant?->locale])
            ->first(fn ($l) => is_string($l) && isset(available_locales()[$l]));

        app()->setLocale($locale ?? default_locale());
    }
}
