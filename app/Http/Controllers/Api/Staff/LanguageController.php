<?php

namespace App\Http\Controllers\Api\Staff;

use App\Http\Controllers\Controller;
use App\Localization\Languages;
use Illuminate\Http\JsonResponse;

/**
 * Idiomas para la app Fidelia Business (sin sesión: el selector del inicio de sesión también los muestra). La app trae
 * inglés y español; los que agrega el superadmin en Superadmin › Idiomas los descarga de aquí con sus traducciones.
 */
class LanguageController extends Controller
{
    /** Idiomas visibles: código, nombre, si viene en la app y la versión de sus traducciones (para no volver a bajarlas). */
    public function index(): JsonResponse
    {
        return response()->json(['data' => [
            'languages' => collect(available_locales())->map(fn ($name, $code) => [
                'code' => (string) $code,
                'name' => $name,
                'built_in' => isset(Languages::BUILT_IN[$code]),
                'version' => isset(Languages::BUILT_IN[$code]) ? null : $this->version((string) $code),
            ])->values(),
        ]]);
    }

    /** Traducciones de los textos de la app a un idioma agregado y visible (lo que falta se ve en inglés). */
    public function show(string $code): JsonResponse
    {
        abort_unless(isset(Languages::active()[$code]), 404);

        return response()->json(['data' => [
            'code' => $code,
            'name' => Languages::active()[$code],
            'version' => $this->version($code),
            'texts' => (object) Languages::appTranslations($code),
        ]]);
    }

    private function version(string $code): string
    {
        return substr(md5(json_encode(Languages::appTranslations($code))), 0, 12);
    }
}
