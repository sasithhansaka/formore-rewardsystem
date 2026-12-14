<?php

namespace App\Modules;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use ParseError;
use Throwable;
use ZipArchive;

/**
 * Módulos: funciones que se agregan a Fidelia sin tocar su código. Cada uno vive en Modules/<Nombre>/ con su module.json
 * (guía: Modules/README.md) y se instala subiendo su .zip en Superadmin › Módulos. Cuáles están encendidos se guarda en
 * storage/app/modules.json, que una actualización de Fidelia no toca. Sus clases van en Modules/<Nombre>/app/ con el
 * namespace Modules\<Nombre>\ y las carga este mismo cargador (sin Composer: un módulo subido funciona tal cual).
 */
class ModuleManager
{
    public const MANIFEST = 'module.json';

    public const NAME = '/^[A-Z][A-Za-z0-9]{1,39}$/';

    /** Imagen del módulo (module.json "image"): ruta dentro de su carpeta, sin «..». */
    public const IMAGE = '#^[A-Za-z0-9_\-]+(/[A-Za-z0-9_\-]+)*\.(png|jpe?g|webp)$#i';

    /** Tope de un .zip sin comprimir (evita los «zip bomb»). */
    private const MAX_FILES = 3000;

    private const MAX_MB = 100;

    /** Módulos que fallaron al cargar en esta petición: nombre => mensaje. */
    private array $failed = [];

    private ?array $modules = null;

    public function __construct(private string $path, private string $statusFile)
    {
        spl_autoload_register(function (string $class): void {
            if (preg_match('/^Modules\\\\([A-Z][A-Za-z0-9]*)\\\\([A-Za-z0-9_\\\\]+)$/', $class, $m)
                && is_file($file = "{$this->path}/{$m[1]}/app/".str_replace('\\', '/', $m[2]).'.php')) {
                require $file;
            }
        });
    }

    public function path(string $name = ''): string
    {
        return rtrim($this->path.'/'.$name, '/');
    }

    /** Los módulos instalados, por nombre. Uno con module.json inválido aparece con su error (para poder eliminarlo). */
    public function all(): array
    {
        if ($this->modules !== null) {
            return $this->modules;
        }
        $status = (array) json_decode((string) @file_get_contents($this->statusFile), true);
        $modules = [];
        foreach (glob($this->path.'/*/'.self::MANIFEST) ?: [] as $file) {
            $folder = basename(dirname($file));
            if (! preg_match(self::NAME, $folder)) {
                continue; // p. ej. la carpeta temporal de una instalación en curso
            }
            try {
                $module = $this->validate((array) json_decode((string) file_get_contents($file), true), $folder);
                $error = null;
            } catch (ModuleException $e) {
                $module = ['name' => $folder, 'title' => $folder, 'description' => '', 'version' => '?', 'requires' => null, 'author' => null, 'image' => null, 'providers' => [], 'menu' => [], 'abilities' => [], 'features' => []];
                $error = $e->getMessage();
            }
            $modules[$folder] = $module + ['path' => dirname($file), 'alias' => Str::kebab($folder), 'enabled' => ! $error && ($status[$folder] ?? false) === true, 'error' => $error];
        }
        ksort($modules);

        return $this->modules = $modules;
    }

    /** Los que se cargan: encendidos y sin errores al cargar. */
    public function enabled(): array
    {
        return array_filter($this->all(), fn (array $m) => $m['enabled'] && ! isset($this->failed[$m['name']]));
    }

    public function find(string $name): array
    {
        return $this->all()[$name] ?? throw new ModuleException(__('The module :name is not installed.', ['name' => $name]));
    }

    /** Por qué no cargó un módulo encendido en esta petición (null si cargó bien). */
    public function failure(string $name): ?string
    {
        return $this->failed[$name] ?? null;
    }

    /** Un módulo que falla no tumba el sitio: se anota, se registra en el log y se sigue sin él. */
    public function fail(string $name, Throwable $e): void
    {
        report($e);
        $this->failed[$name] = $e->getMessage();
    }

    /** Registra los proveedores y los permisos de los módulos encendidos (lo llama ModuleServiceProvider). */
    public function register(Application $app): void
    {
        foreach ($this->enabled() as $module) {
            try {
                foreach ($module['providers'] as $provider) {
                    $app->register($provider);
                }
            } catch (Throwable $e) {
                $this->fail($module['name'], $e);

                continue;
            }
            $this->grant($module);
        }
    }

    /**
     * Los permisos del módulo (module.json "abilities") se suman al catálogo de config/roles.php: aparecen en Equipo
     * (panel y app) y los reciben los roles que indica; el propietario los tiene todos. Nunca reemplazan uno existente.
     */
    private function grant(array $module): void
    {
        $abilities = config('roles.abilities');
        foreach ($module['abilities'] as $key => $ability) {
            if (isset($abilities[$key])) {
                continue;
            }
            $abilities[$key] = $ability['label'];
            foreach ($ability['roles'] as $role) {
                config(["roles.roles.{$role}.abilities" => [...config("roles.roles.{$role}.abilities", []), $key]]);
            }
        }
        config(['roles.abilities' => $abilities]);
    }

    /** Funciones de plan de los módulos encendidos (module.json "features"): clave => etiqueta en inglés. */
    public function features(): array
    {
        return collect($this->enabled())->flatMap(fn (array $m) => $m['features'])->all();
    }

    /** Ítems de menú de los módulos encendidos para un panel ('admin' o 'merchant'): sección => [[etiqueta, ruta, ícono, permiso, activo]]. */
    public function menu(string $panel): array
    {
        $sections = [];
        foreach ($this->enabled() as $module) {
            foreach ($module['menu'] as $item) {
                if ($item['panel'] === $panel && Route::has($item['route'])) {
                    $sections[$item['section']][] = [$item['label'], $item['route'], $item['icon'], $item['ability'], $item['active']];
                }
            }
        }

        return $sections;
    }

    /** Texto de module.json en el idioma actual: un texto o {"en": "…", "es": "…"}. */
    public static function text(string|array|null $value): string
    {
        return is_array($value) ? (string) ($value[app()->getLocale()] ?? $value['en'] ?? reset($value)) : (string) $value;
    }

    /** module.json validado y completo (lanza ModuleException con el motivo). */
    public function validate(array $manifest, ?string $folder = null): array
    {
        $name = $manifest['name'] ?? null;
        $invalid = fn (string $why) => new ModuleException(__('Invalid module.json: :why', ['why' => $why]));
        if (! is_string($name) || ! preg_match(self::NAME, $name)) {
            throw $invalid(__('"name" must start with a capital letter and have only letters and numbers, for example Reservations.'));
        }
        if ($folder !== null && $folder !== $name) {
            throw $invalid(__('its folder must be called :name, like its "name".', ['name' => $name]));
        }
        foreach (['version' => true, 'requires' => false] as $key => $required) {
            if (($required || isset($manifest[$key])) && ! preg_match('/^\d+\.\d+\.\d+$/', (string) ($manifest[$key] ?? ''))) {
                throw $invalid(__('":key" must be a version like 1.0.0.', ['key' => $key]));
            }
        }
        $texts = fn ($v) => is_string($v) || (is_array($v) && $v !== [] && collect($v)->every(fn ($t) => is_string($t)));
        foreach (['title', 'description'] as $key) {
            if (isset($manifest[$key]) && ! $texts($manifest[$key])) {
                throw $invalid(__('":key" must be a text or a text per language, like {"en": "…", "es": "…"}.', ['key' => $key]));
            }
        }
        if (isset($manifest['image']) && ! (is_string($manifest['image']) && preg_match(self::IMAGE, $manifest['image']))) {
            throw $invalid(__('"image" must be a PNG, JPG or WebP file inside the module, for example cover.png.'));
        }
        $providers = $manifest['providers'] ?? [];
        if (! is_array($providers) || collect($providers)->contains(fn ($p) => ! is_string($p) || ! str_starts_with($p, "Modules\\{$name}\\"))) {
            throw $invalid(__('each class in "providers" must be in the namespace Modules\:name\.', ['name' => $name]));
        }
        $menu = [];
        foreach ((array) ($manifest['menu'] ?? []) as $item) {
            if (! is_array($item) || ! is_string($item['label'] ?? null) || ! is_string($item['route'] ?? null)
                || ! in_array($item['panel'] ?? 'admin', ['admin', 'merchant'], true)) {
                throw $invalid(__('each item in "menu" needs a "label", a "route" and a "panel" (admin or merchant).'));
            }
            $menu[] = ['panel' => $item['panel'] ?? 'admin', 'section' => (string) ($item['section'] ?? 'Modules'), 'label' => $item['label'],
                'route' => $item['route'], 'icon' => (string) ($item['icon'] ?? 'puzzle'), 'ability' => $item['ability'] ?? null,
                'active' => (string) ($item['active'] ?? $item['route'])];
        }
        // Permisos y funciones de plan propios: llevan el nombre del módulo delante (inventory.view, inventory) para no chocar.
        $prefix = Str::snake($name);
        $roles = array_diff(array_keys(config('roles.roles')), ['owner']);
        $abilities = [];
        foreach ((array) ($manifest['abilities'] ?? []) as $key => $ability) {
            if (! is_string($key) || ! preg_match('/^'.$prefix.'\.[a-z][a-z0-9_]*$/', $key) || ! is_array($ability) || ! is_string($ability['label'] ?? null)
                || ! is_array($ability['roles'] ?? []) || array_diff($ability['roles'] ?? [], $roles)) {
                throw $invalid(__('each item in "abilities" needs a key like :prefix.view, a "label" and, optionally, "roles" (:roles).', ['prefix' => $prefix, 'roles' => implode(', ', $roles)]));
            }
            $abilities[$key] = ['label' => $ability['label'], 'roles' => array_values($ability['roles'] ?? [])];
        }
        $features = (array) ($manifest['features'] ?? []);
        foreach ($features as $key => $label) {
            if (! is_string($key) || ! preg_match('/^'.$prefix.'(_[a-z0-9_]+)?$/', $key) || ! is_string($label)) {
                throw $invalid(__('each item in "features" needs a key like :prefix and a label.', ['prefix' => $prefix]));
            }
        }

        return ['name' => $name, 'title' => $manifest['title'] ?? $name, 'description' => $manifest['description'] ?? '',
            'version' => $manifest['version'], 'requires' => $manifest['requires'] ?? null, 'author' => is_string($manifest['author'] ?? null) ? $manifest['author'] : null,
            'image' => $manifest['image'] ?? null, 'providers' => array_values($providers), 'menu' => $menu, 'abilities' => $abilities, 'features' => $features];
    }

    /**
     * Instala o actualiza un módulo desde su .zip (module.json en la raíz o en una sola carpeta). Revisa las rutas y la
     * sintaxis de cada .php antes de copiar nada; la versión anterior queda en storage/app/module-backups.
     *
     * @return array{module: array, from: ?string}
     */
    public function install(string $zipPath): array
    {
        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            throw new ModuleException(__('The file is not a valid .zip.'));
        }
        $tmp = $this->path('.install-'.Str::lower(Str::random(10)));
        try {
            $names = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entry = str_replace('\\', '/', (string) $zip->getNameIndex($i));
                if (! str_starts_with($entry, '__MACOSX/')) {
                    $names[$i] = $entry;
                }
            }
            $manifests = array_filter($names, fn ($n) => preg_match('#^([^/]+/)?module\.json$#', $n));
            $root = array_search(self::MANIFEST, $manifests, true);
            if ($root === false && count($manifests) !== 1) {
                throw new ModuleException(__('This is not a Fidelia module: the .zip must have its module.json at the top or inside the module folder.'));
            }
            $index = $root === false ? array_key_first($manifests) : $root;
            $prefix = $root === false ? dirname($manifests[$index]).'/' : '';
            $module = $this->validate((array) json_decode((string) $zip->getFromIndex($index), true));
            $this->checkRequires($module);
            $current = $this->all()[$module['name']] ?? null;
            if ($current && ! $current['error'] && version_compare($module['version'], $current['version'], '<')) {
                throw new ModuleException(__('Version :version of :name is older than the installed one (:current).', [
                    'version' => $module['version'], 'name' => $module['name'], 'current' => $current['version'],
                ]));
            }

            $files = [];
            $bytes = 0;
            foreach ($names as $i => $entry) {
                if (! str_starts_with($entry, $prefix) || str_ends_with($entry, '/')) {
                    continue;
                }
                $relative = substr($entry, strlen($prefix));
                if (preg_match('#(^|/)\.\.(/|$)|^/|^[a-zA-Z]:|\x00#', $relative)) {
                    throw new ModuleException(__('The module has a file with a path that is not allowed: :path', ['path' => $entry]));
                }
                $files[$i] = $relative;
                $bytes += (int) $zip->statIndex($i)['size'];
            }
            if (count($files) > self::MAX_FILES || $bytes > self::MAX_MB * 1048576) {
                throw new ModuleException(__('The module is too big: up to :files files and :mb MB unzipped.', ['files' => self::MAX_FILES, 'mb' => self::MAX_MB]));
            }
            foreach ($files as $i => $relative) {
                $content = (string) $zip->getFromIndex($i);
                if (str_ends_with($relative, '.php') && ! str_ends_with($relative, '.blade.php')) {
                    try {
                        token_get_all($content, TOKEN_PARSE); // revisa la sintaxis sin ejecutar nada
                    } catch (ParseError $e) {
                        throw new ModuleException(__('The module has a PHP error in :path (line :line): :error', ['path' => $relative, 'line' => $e->getLine(), 'error' => $e->getMessage()]));
                    }
                }
                $target = "{$tmp}/{$relative}";
                if ((! is_dir(dirname($target)) && ! @mkdir(dirname($target), 0755, true)) || @file_put_contents($target, $content) === false) {
                    throw new ModuleException(__('Could not write :path: check the write permissions.', ['path' => 'Modules/']));
                }
            }
        } catch (Throwable $e) {
            File::deleteDirectory($tmp);
            throw $e;
        } finally {
            $zip->close();
        }

        $target = $this->path($module['name']);
        $backup = null;
        if (is_dir($target)) {
            $backup = dirname($this->statusFile).'/module-backups/'.$module['name'].'-'.($current['version'] ?? 'old').'-'.date('Ymd-His');
            File::ensureDirectoryExists(dirname($backup));
            if (! @rename($target, $backup)) {
                File::deleteDirectory($tmp);
                throw new ModuleException(__('Could not replace Modules/:name: check the write permissions.', ['name' => $module['name']]));
            }
        }
        if (! @rename($tmp, $target)) {
            $backup && @rename($backup, $target);
            File::deleteDirectory($tmp);
            throw new ModuleException(__('Could not replace Modules/:name: check the write permissions.', ['name' => $module['name']]));
        }
        $this->modules = null;
        if (function_exists('opcache_reset')) {
            @opcache_reset(); // que PHP use ya los archivos nuevos
        }
        if ($current['enabled'] ?? false) {
            $this->migrate($this->find($module['name']));
        }
        Artisan::call('route:clear');

        return ['module' => $this->find($module['name']), 'from' => $current['version'] ?? null];
    }

    /** Enciende un módulo: revisa que sus clases carguen y aplica sus migraciones. */
    public function enable(string $name): array
    {
        $module = $this->find($name);
        if ($module['error']) {
            throw new ModuleException($module['error']);
        }
        $this->checkRequires($module);
        foreach ($module['providers'] as $provider) {
            try {
                $loads = class_exists($provider) && is_subclass_of($provider, ServiceProvider::class);
            } catch (Throwable $e) {
                $loads = $e->getMessage();
            }
            if ($loads !== true) {
                throw new ModuleException(__('The module :name could not be loaded: :error', ['name' => $name,
                    'error' => is_string($loads) ? $loads : __(':class is not a service provider in its app folder.', ['class' => $provider])]));
            }
        }
        $this->migrate($module);
        $this->status($name, true);

        return $this->find($name);
    }

    public function disable(string $name): array
    {
        $this->find($name);
        $this->status($name, false);

        return $this->find($name);
    }

    /** Borra la carpeta del módulo (apagado). Sus tablas quedan en la base de datos. */
    public function delete(string $name): void
    {
        if ($this->find($name)['enabled']) {
            throw new ModuleException(__('Turn the module off before deleting it.'));
        }
        if (! File::deleteDirectory($this->path($name))) {
            throw new ModuleException(__('Could not delete Modules/:name: check the write permissions.', ['name' => $name]));
        }
        $this->status($name, null);
    }

    /** Crea Modules/<Nombre> con la estructura de un módulo (app/Modules/stubs): una página en el panel del comercio. */
    public function make(string $name): string
    {
        $this->validate(['name' => $name, 'version' => '1.0.0']);
        if (file_exists($dir = $this->path($name))) {
            throw new ModuleException(__('Modules/:name already exists.', ['name' => $name]));
        }
        $vars = ['{{Name}}' => $name, '{{alias}}' => Str::kebab($name), '{{version}}' => platform_version()];
        foreach (File::allFiles(__DIR__.'/stubs', true) as $stub) {
            $target = $dir.'/'.strtr(Str::beforeLast(str_replace('\\', '/', $stub->getRelativePathname()), '.stub'), $vars);
            File::ensureDirectoryExists(dirname($target));
            file_put_contents($target, strtr($stub->getContents(), $vars));
        }
        $this->modules = null;

        return $dir;
    }

    /**
     * Arma Modules/<Nombre> como <Nombre>-<versión>.zip, listo para subir en Superadmin › Módulos. Deja fuera lo que es
     * solo de quien lo programa o lo vende: tests/, docs/, documentation/ (la guía va aparte, en el paquete de la
     * tienda) y los archivos ocultos (.git, .env…).
     */
    public function package(string $name, string $dir): string
    {
        $module = $this->find($name);
        if ($module['error']) {
            throw new ModuleException($module['error']);
        }
        File::ensureDirectoryExists($dir);
        $file = "{$dir}/{$name}-{$module['version']}.zip";
        $zip = new ZipArchive;
        $zip->open($file, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        foreach (File::allFiles($module['path'], true) as $item) {
            $relative = str_replace('\\', '/', $item->getRelativePathname());
            if (! preg_match('#^(tests|docs|documentation)/|(^|/)\.#', $relative)) {
                $zip->addFile($item->getPathname(), "{$name}/{$relative}");
            }
        }
        $zip->close();

        return $file;
    }

    private function checkRequires(array $module): void
    {
        if ($module['requires'] && version_compare(platform_version(), $module['requires'], '<')) {
            throw new ModuleException(__('The module :name requires Fidelia :requires or later; :current is installed. Update Fidelia first.', [
                'name' => $module['name'], 'requires' => $module['requires'], 'current' => platform_version(),
            ]));
        }
    }

    private function migrate(array $module): void
    {
        if (! is_dir($dir = $module['path'].'/database/migrations')) {
            return;
        }
        try {
            Artisan::call('migrate', ['--path' => $dir, '--realpath' => true, '--force' => true]);
        } catch (Throwable $e) {
            throw new ModuleException(__('The migrations of :name failed: :error', ['name' => $module['name'], 'error' => $e->getMessage()]), previous: $e);
        }
    }

    /** Encendido (true), apagado (false) o sin registro (null) en storage/app/modules.json. */
    private function status(string $name, ?bool $enabled): void
    {
        $status = (array) json_decode((string) @file_get_contents($this->statusFile), true);
        if ($enabled === null) {
            unset($status[$name]);
        } else {
            $status[$name] = $enabled;
        }
        File::ensureDirectoryExists(dirname($this->statusFile));
        if (@file_put_contents($this->statusFile, json_encode($status, JSON_PRETTY_PRINT), LOCK_EX) === false) {
            throw new ModuleException(__('Could not write :path: check the write permissions.', ['path' => 'storage/app/modules.json']));
        }
        $this->modules = null;
        Artisan::call('route:clear'); // con las rutas en caché, el módulo aparecería o desaparecería hasta limpiarla
    }
}
