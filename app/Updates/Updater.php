<?php

namespace App\Updates;

use Illuminate\Support\Facades\Artisan;
use Throwable;
use ZipArchive;

/**
 * Aplica un paquete de actualización (updates/update_X.Y.Z.zip que genera release:package): trae solo los archivos
 * nuevos o modificados respecto a la versión anterior, más fidelia-update.json con la versión, la versión requerida y
 * los archivos eliminados. Guarda un respaldo de lo que reemplaza, copia, migra y limpia cachés; si la copia falla,
 * restaura el respaldo.
 */
class Updater
{
    public const MANIFEST = 'fidelia-update.json';

    /** Lo único que una actualización puede escribir o borrar (nunca .env, storage/, las cachés de bootstrap/ ni los módulos). */
    private const ALLOWED = ['app/', 'config/', 'database/', 'install/', 'lang/', 'public/', 'resources/', 'routes/', 'vendor/',
        'bootstrap/app.php', 'bootstrap/providers.php', 'Modules/README.md', 'VERSION', 'artisan', 'index.php', '.htaccess', '.env.example',
        'composer.json', 'composer.lock', 'package.json', 'package-lock.json', 'vite.config.js', '.editorconfig', '.gitattributes', '.gitignore'];

    private const BLOCKED = ['public/storage/', 'public/hot'];

    public function __construct(private string $root) {}

    /** Manifiesto validado del paquete (lanza UpdateException con un mensaje para el superadministrador). */
    public function inspect(string $zipPath): array
    {
        $zip = $this->open($zipPath);
        try {
            return $this->manifest($zip);
        } finally {
            $zip->close();
        }
    }

    /** @return array{from: string, to: string, files: int, deleted: int, backup: string, migrations: string} */
    public function apply(string $zipPath): array
    {
        $zip = $this->open($zipPath);
        $from = platform_version($this->root);
        $manifest = $this->manifest($zip);
        $files = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = (string) $zip->getNameIndex($i);
            if ($name === self::MANIFEST || str_ends_with($name, '/')) {
                continue;
            }
            $files[$i] = $this->safePath($name);
        }
        $deleted = array_values(array_filter(array_map(fn ($p) => $this->safePath((string) $p), $manifest['deleted'] ?? []),
            fn ($p) => is_file($this->path($p))));

        $backup = $this->backup($manifest['version'], $from, [...array_values($files), ...$deleted]);
        $created = array_values(array_filter($files, fn ($p) => ! file_exists($this->path($p))));
        try {
            foreach ($files as $index => $path) {
                $target = $this->path($path);
                if (! is_dir(dirname($target)) && ! @mkdir(dirname($target), 0755, true) && ! is_dir(dirname($target))) {
                    throw new UpdateException(__('Could not create the folder :path: check the write permissions.', ['path' => dirname($path)]));
                }
                $stream = $zip->getStream($zip->getNameIndex($index));
                if ($stream === false || @file_put_contents($target, $stream) === false) {
                    throw new UpdateException(__('Could not write :path: check the write permissions.', ['path' => $path]));
                }
                fclose($stream);
            }
            foreach ($deleted as $path) {
                @unlink($this->path($path));
            }
        } catch (Throwable $e) {
            $this->restore($backup, $created);
            throw $e instanceof UpdateException ? $e : new UpdateException($e->getMessage(), previous: $e);
        } finally {
            $zip->close();
        }

        if (function_exists('opcache_reset')) {
            @opcache_reset(); // que PHP use ya los archivos nuevos
        }
        Artisan::call('migrate', ['--force' => true]);
        $migrations = trim(Artisan::output());
        Artisan::call('optimize:clear');

        return ['from' => $from, 'to' => platform_version($this->root), 'files' => count($files), 'deleted' => count($deleted),
            'backup' => $backup, 'migrations' => $migrations];
    }

    private function open(string $zipPath): ZipArchive
    {
        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            throw new UpdateException(__('The file is not a valid .zip.'));
        }

        return $zip;
    }

    private function manifest(ZipArchive $zip): array
    {
        $manifest = json_decode((string) $zip->getFromName(self::MANIFEST), true);
        if (! is_array($manifest) || ($manifest['product'] ?? null) !== 'fidelia' || ! preg_match('/^\d+\.\d+\.\d+$/', (string) ($manifest['version'] ?? ''))) {
            throw new UpdateException(__('This is not a Fidelia update package (fidelia-update.json is missing). Upload the update_X.Y.Z.zip file from the updates folder of the download.'));
        }
        $current = platform_version($this->root);
        if (version_compare($manifest['version'], $current, '<=')) {
            throw new UpdateException(__('Version :version is already installed or is older than the installed one (:current).', ['version' => $manifest['version'], 'current' => $current]));
        }
        $requires = (string) ($manifest['requires'] ?? '0.0.0');
        if (version_compare($current, $requires, '<')) {
            throw new UpdateException(__('This update requires version :requires or later; :current is installed. Install the previous updates first.', ['requires' => $requires, 'current' => $current]));
        }

        return $manifest;
    }

    /** ¿Una actualización puede escribir o borrar esta ruta relativa? (También lo usa release:package al armar el paquete.) */
    public static function allows(string $path): bool
    {
        return $path !== '' && ! preg_match('#(^|/)\.\.(/|$)|^[a-zA-Z]:|\x00#', $path)
            && collect(self::ALLOWED)->contains(fn ($p) => str_ends_with($p, '/') ? str_starts_with($path, $p) : $path === $p)
            && ! collect(self::BLOCKED)->contains(fn ($p) => str_starts_with($path, $p))
            && ! preg_match('#^database/[^/]*\.sqlite#i', $path); // una base SQLite es del sitio: nunca se escribe ni se borra
    }

    /** Ruta relativa a la raíz, normalizada; rechaza rutas absolutas, «..» y lo que no está permitido. */
    private function safePath(string $name): string
    {
        $path = ltrim(str_replace('\\', '/', $name), '/');
        if (! self::allows($path)) {
            throw new UpdateException(__('The package contains a file that cannot be updated: :path', ['path' => $name]));
        }

        return $path;
    }

    private function path(string $relative): string
    {
        return rtrim($this->root, '/\\').'/'.$relative;
    }

    /** Copia de los archivos que se van a reemplazar o borrar: storage/app/updates/backup-<de>-a-<a>-<fecha>.zip. */
    private function backup(string $to, string $from, array $paths): string
    {
        $dir = $this->path('storage/app/updates');
        if (! is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $file = $dir.'/backup-'.$from.'-to-'.$to.'-'.date('Ymd-His').'.zip';
        $zip = new ZipArchive;
        if ($zip->open($file, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new UpdateException(__('Could not create the backup in storage/app/updates: check the write permissions.'));
        }
        foreach (array_unique($paths) as $path) {
            if (is_file($this->path($path))) {
                $zip->addFile($this->path($path), $path);
            }
        }
        $zip->addFromString('.keep', '');
        if (! $zip->close()) {
            throw new UpdateException(__('Could not create the backup in storage/app/updates: check the write permissions.'));
        }

        return $file;
    }

    private function restore(string $backup, array $created): void
    {
        $zip = new ZipArchive;
        if ($zip->open($backup) === true) {
            $zip->extractTo($this->root);
            $zip->close();
            @unlink($this->path('.keep'));
        }
        foreach ($created as $path) {
            @unlink($this->path($path));
        }
    }
}
