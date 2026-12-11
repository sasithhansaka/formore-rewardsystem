<?php

namespace App\Localization;

use App\Models\PlatformSetting;
use Illuminate\Support\Facades\File;

/**
 * Idiomas que agrega el superadministrador (Superadmin › Idiomas), además de los incluidos (inglés y español).
 *
 * Los textos de la interfaz se escriben en inglés y la lista completa son las claves de lang/es.json (PHP y Blade) y
 * lang/js/es.json (JavaScript). Las traducciones de cada idioma agregado se guardan en storage/app/lang/{código}.json,
 * que Laravel lee como otra ruta de traducciones (AppServiceProvider). Está en storage/ para que las actualizaciones
 * nunca las reemplacen. Lo que falta por traducir se muestra en inglés.
 */
class Languages
{
    public const BUILT_IN = ['en' => 'English', 'es' => 'Español'];

    /** Idiomas agregados: código => nombre (platform_settings «languages»). */
    public static function custom(): array
    {
        return (array) platform_setting('languages', []);
    }

    public static function isCustom(string $code): bool
    {
        return isset(self::custom()[$code]);
    }

    /** Agregados ocultos (platform_settings «inactive_languages»): se traducen, pero no salen en los selectores. */
    public static function inactive(): array
    {
        return array_values((array) platform_setting('inactive_languages', []));
    }

    /** Agregados visibles: los que ofrecen los selectores, la configuración de cada empresa y la app. */
    public static function active(): array
    {
        return array_diff_key(self::custom(), array_flip(self::inactive()));
    }

    public static function setActive(string $code, bool $active): void
    {
        $inactive = $active ? array_diff(self::inactive(), [$code]) : array_unique([...self::inactive(), $code]);
        PlatformSetting::put('inactive_languages', array_values($inactive));
    }

    public static function rename(string $code, string $name): void
    {
        PlatformSetting::put('languages', array_replace(self::custom(), [$code => $name]));
    }

    public static function directory(): string
    {
        return storage_path('app/lang');
    }

    public static function file(string $code): string
    {
        return self::directory()."/{$code}.json";
    }

    /**
     * Todos los textos: texto en inglés => su traducción al español (referencia para quien traduce). Incluye los de la
     * app Fidelia Business (lang/app/es.json, que genera lang:app-strings), que la app descarga por su API.
     */
    public static function sources(): array
    {
        static $sources;

        return $sources ??= self::read(lang_path('es.json')) + self::read(lang_path('js/es.json')) + self::read(lang_path('app/es.json'));
    }

    /** Textos de la app Fidelia Business (con marcadores {name}). */
    public static function appKeys(): array
    {
        static $keys;

        return $keys ??= array_keys(self::read(lang_path('app/es.json')));
    }

    /** Traducciones que necesita la app para un idioma (solo sus textos ya traducidos). */
    public static function appTranslations(string $code): array
    {
        return array_intersect_key(self::translations($code), array_flip(self::appKeys()));
    }

    /** Textos que usa el JavaScript del panel (van al bloque #i18n de cada página). */
    public static function jsKeys(): array
    {
        static $keys;

        return $keys ??= array_keys(self::read(lang_path('js/es.json')));
    }

    public static function translations(string $code): array
    {
        return self::read(self::file($code));
    }

    /** [traducidos, total, porcentaje] contando solo los textos que la interfaz usa hoy. */
    public static function progress(string $code): array
    {
        $total = count(self::sources());
        $done = count(array_intersect_key(self::translations($code), self::sources()));

        return [$done, $total, $total ? (int) floor($done * 100 / $total) : 0];
    }

    /** Un idioma nuevo empieza oculto, salvo que se pida visible: nadie ve la interfaz a medio traducir. */
    public static function add(string $code, string $name, bool $active = false): void
    {
        File::ensureDirectoryExists(self::directory());
        if (! is_file(self::file($code))) {
            file_put_contents(self::file($code), "{}\n");
        }
        PlatformSetting::put('languages', self::custom() + [$code => $name]);
        self::setActive($code, $active);
    }

    public static function remove(string $code): void
    {
        PlatformSetting::put('languages', array_diff_key(self::custom(), [$code => true]));
        self::setActive($code, true); // sale de la lista de ocultos
        File::delete(self::file($code));
    }

    /**
     * Guarda una traducción; vacía la quita (vuelve a verse en inglés). Bloquea el archivo mientras lee y escribe, para que
     * dos guardados seguidos desde el editor no se pisen. Devuelve las traducciones ya guardadas.
     */
    public static function put(string $code, string $key, string $value): array
    {
        return self::write($code, function (array $data) use ($key, $value) {
            if (trim($value) === '') {
                unset($data[$key]);
            } else {
                $data[$key] = $value;
            }

            return $data;
        });
    }

    /**
     * Archivo para traducir fuera del panel: todos los textos (inglés => traducción actual o vacío), en el orden de la
     * interfaz. Se traduce con cualquier editor o herramienta y se vuelve a subir con import().
     */
    public static function template(string $code): array
    {
        $translations = self::translations($code);
        $keys = array_keys(self::sources());

        return array_combine($keys, array_map(fn ($key) => $translations[$key] ?? '', $keys));
    }

    /**
     * Importa un .json traducido (inglés => traducción). Solo entran los textos que existen, con valor y con sus
     * marcadores; los vacíos se ignoran (no borran lo ya traducido). Devuelve [importados, omitidos: texto => motivo].
     */
    public static function import(string $code, array $values): array
    {
        $accepted = [];
        $skipped = [];
        foreach ($values as $key => $value) {
            $key = (string) $key;
            if (! is_string($value) || trim($value) === '') {
                continue;
            }
            if (! array_key_exists($key, self::sources())) {
                $skipped[$key] = __('It is not a text of this version.');
            } elseif ($problem = self::problem($key, $value)) {
                $skipped[$key] = $problem;
            } else {
                $accepted[$key] = $value;
            }
        }
        if ($accepted) {
            self::write($code, fn (array $data) => array_replace($data, $accepted));
        }

        return [count($accepted), $skipped];
    }

    /** Lee, cambia y escribe el archivo del idioma con bloqueo, para que dos guardados seguidos no se pisen. */
    private static function write(string $code, callable $change): array
    {
        File::ensureDirectoryExists(self::directory());
        $handle = fopen(self::file($code), 'c+');
        flock($handle, LOCK_EX);
        try {
            $data = $change(json_decode((string) stream_get_contents($handle), true) ?: []);
            ftruncate($handle, 0);
            rewind($handle);
            fwrite($handle, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");
            fflush($handle);
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }

        return $data;
    }

    /**
     * Lo que la traducción debe conservar del texto en inglés: los marcadores (:name del panel, {name} de la app y de
     * los mensajes) y las formas de plural (|).
     */
    public static function problem(string $key, string $value): ?string
    {
        preg_match_all('/(?<![\w:]):[A-Za-z_]+|\{[A-Za-z_]+\}/', $key, $matches);
        $missing = array_values(array_filter(array_unique($matches[0]), fn ($placeholder) => ! str_contains($value, $placeholder)));
        if ($missing) {
            return __('Keep these placeholders exactly as they are: :list', ['list' => implode(', ', $missing)]);
        }
        if (substr_count($key, '|') !== substr_count($value, '|')) {
            return __('Keep the same number of “|” separators: the text has one form per number (singular|plural).');
        }

        return null;
    }

    private static function read(string $path): array
    {
        return is_file($path) ? (json_decode((string) file_get_contents($path), true) ?: []) : [];
    }
}
