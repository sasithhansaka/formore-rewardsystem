<?php

namespace App\Seo;

use App\Models\PlatformSetting;
use RuntimeException;
use Throwable;

/**
 * llms.txt y llms-full.txt (resumen del producto para buscadores y asistentes con IA) publicados como archivos estáticos
 * en public/, igual que el sitemap: Apache los sirve directo y se regeneran junto con él (admin › Sitemap, tarea diaria
 * sitemap:generate y al guardar marca, planes o configuración). El contenido sale de las vistas partials/seo-llms*.
 */
class LlmsGenerator
{
    /** Archivo publicado → vista que lo arma. */
    public const FILES = ['llms.txt' => 'partials.seo-llms', 'llms-full.txt' => 'partials.seo-llms-full'];

    public readonly string $dir;

    public function __construct(?string $dir = null)
    {
        $this->dir = rtrim($dir ?? (string) config('seo.llms_dir', public_path()), '/\\');
    }

    public function path(string $file): string
    {
        return $this->dir.DIRECTORY_SEPARATOR.$file;
    }

    public function render(string $file): string
    {
        // Enlaces con APP_URL y textos en el idioma por defecto de la plataforma (no en el de quien lo regenera).
        return CanonicalUrl::run(fn () => with_locale(default_locale(), fn () => view(self::FILES[$file])->render()));
    }

    /** Genera y publica los dos archivos (escritura atómica). @return array<string, int> bytes por archivo */
    public function write(): array
    {
        $sizes = [];
        foreach (array_keys(self::FILES) as $file) {
            $content = $this->render($file);
            $target = $this->path($file);
            $tmp = $target.'.'.bin2hex(random_bytes(4)).'.tmp';
            if (@file_put_contents($tmp, $content, LOCK_EX) !== strlen($content) || ! @rename($tmp, $target)) {
                $error = error_get_last()['message'] ?? __('unknown error');
                @unlink($tmp);
                throw new RuntimeException(__('Could not write :path: :error', ['path' => $target, 'error' => $error]));
            }
            $sizes[$file] = strlen($content);
        }
        PlatformSetting::put('llms_generated_at', now()->toIso8601String());

        return $sizes;
    }

    /** Regenera sin interrumpir a quien lo llama (al guardar marca o planes): un fallo de escritura solo se reporta. */
    public static function refreshQuietly(): void
    {
        try {
            app(self::class)->write();
        } catch (Throwable $e) {
            report($e);
        }
    }

    /** @return array<string, array{exists: bool, bytes: ?int, modified: ?int}> */
    public function status(): array
    {
        return collect(array_keys(self::FILES))->mapWithKeys(fn (string $file) => [$file => [
            'exists' => $exists = is_file($this->path($file)),
            'bytes' => $exists ? filesize($this->path($file)) : null,
            'modified' => $exists ? filemtime($this->path($file)) : null,
        ]])->all();
    }
}
