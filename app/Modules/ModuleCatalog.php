<?php

namespace App\Modules;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Módulos a la venta (Superadmin › Módulos › Disponibles). La lista vive en el servidor del vendedor, así que un módulo
 * nuevo aparece en todas las instalaciones sin actualizar Fidelia. Formato de modules.json:
 *
 * {"modules": [{
 *     "name": "Reservations",                                  nombre de su module.json (para marcarlo como instalado)
 *     "title": {"en": "Reservations", "es": "Reservas"},       texto o texto por idioma
 *     "description": {"en": "…", "es": "…"},
 *     "image": "https://wallet.ceysshn.com/modules/reservations.png",   16:9
 *     "price": "$19",                                          texto tal cual, o un número en dólares
 *     "url": "https://www.codester.com/items/…",               botón Purchase
 *     "preview": "https://wallet.ceysshn.com",                 botón Preview (opcional)
 *     "version": "1.0.0"                                       última versión (opcional: avisa de la actualización)
 * }]}
 *
 * Sin el archivo (404) o con la lista vacía, la pestaña muestra «Próximamente».
 */
class ModuleCatalog
{
    public const URL = 'https://wallet.ceysshn.com/modules.json';

    public const PREVIEW = 'https://wallet.ceysshn.com';

    /** @return array{ok: bool, modules: list<array>} ok=false: no se pudo leer la lista. */
    public function get(): array
    {
        if ($cached = Cache::get('module-catalog')) {
            return $cached;
        }
        try {
            $response = Http::timeout(5)->acceptJson()->get(self::URL);
            $result = match (true) {
                $response->status() === 404 => ['ok' => true, 'modules' => []],
                $response->successful() && is_array($response->json('modules')) => ['ok' => true, 'modules' => $this->clean($response->json('modules'))],
                default => ['ok' => false, 'modules' => []],
            };
        } catch (Throwable $e) {
            report($e);
            $result = ['ok' => false, 'modules' => []];
        }
        // Sin conexión no se repite la espera en cada visita.
        Cache::put('module-catalog', $result, $result['ok'] ? now()->addHour() : now()->addMinutes(10));

        return $result;
    }

    /** Solo lo que se puede mostrar: enlaces http(s) (nunca javascript:) y textos. */
    private function clean(array $items): array
    {
        $url = fn ($v) => is_string($v) && preg_match('#^https?://#i', $v) && filter_var($v, FILTER_VALIDATE_URL) ? $v : null;
        $text = fn ($v) => is_string($v) || (is_array($v) && $v !== [] && collect($v)->every(fn ($t) => is_string($t))) ? $v : null;
        $modules = [];
        foreach (array_slice($items, 0, 100) as $item) {
            if (! is_array($item) || ! ($title = $text($item['title'] ?? null))) {
                continue;
            }
            $price = $item['price'] ?? null;
            $modules[] = [
                'name' => is_string($item['name'] ?? null) && preg_match(ModuleManager::NAME, $item['name']) ? $item['name'] : null,
                'title' => $title,
                'description' => $text($item['description'] ?? null) ?? '',
                'image' => $url($item['image'] ?? null),
                'price' => is_numeric($price) ? '$'.number_format((float) $price, fmod((float) $price, 1) == 0 ? 0 : 2) : (is_string($price) ? $price : null),
                'url' => $url($item['url'] ?? null),
                'preview' => $url($item['preview'] ?? null) ?? self::PREVIEW,
                'version' => is_string($item['version'] ?? null) && preg_match('/^\d+\.\d+\.\d+$/', $item['version']) ? $item['version'] : null,
            ];
        }

        return $modules;
    }
}
