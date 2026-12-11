<?php

namespace App\Wallet;

use App\Models\LoyaltyCard;
use App\Models\LoyaltyProgram;
use App\Support\StampIcons;
use GdImage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Imagen PNG del área de sellos (franja de Apple Wallet y módulo de imagen de Google Wallet).
 * Determinista: mismas entradas → mismos bytes. Se guarda en storage/app/private/stamp-cache/{sha1}.png;
 * todo archivo de esa carpeta es regenerable, así que se puede borrar en cualquier momento.
 */
class StampStrip
{
    private const SCALE = 2; // supermuestreo para suavizar bordes (GD no tiene antialias en rellenos)

    /** Franja para el saldo actual de la tarjeta (sellos de la vuelta en curso). */
    public static function forCard(LoyaltyCard $card, int $width, int $height): string
    {
        $progress = $card->engine()->walletFields($card)['progress'] ?? ['current' => 0];

        return static::png($card->program, (int) $progress['current'], $width, $height);
    }

    /** Huella de todo lo que cambia el dibujo salvo el tamaño (sirve de versión de la imagen pública de Google). */
    public static function key(LoyaltyProgram $program, int $filled): string
    {
        return static::inputs($program, $filled)[4];
    }

    public static function png(LoyaltyProgram $program, int $filled, int $width, int $height): string
    {
        [$target, $filled, $style, $strip, $key] = static::inputs($program, $filled);
        $disk = Storage::disk('local');
        $file = 'stamp-cache/'.sha1("{$key}:{$width}x{$height}").'.png';
        // Una sola lectura: el archivo puede borrarse en cualquier momento (exists() + get() no sería seguro).
        if ($png = @file_get_contents($disk->path($file))) {
            return $png;
        }

        $png = static::render($target, $filled, $width, $height, $style, $strip);
        $disk->makeDirectory('stamp-cache');
        $tmp = $disk->path($file).'.'.Str::random(8).'.tmp'; // escritura atómica: nunca se sirve un PNG a medias
        file_put_contents($tmp, $png);
        rename($tmp, $disk->path($file));

        return $png;
    }

    /** @return array{0: int, 1: int, 2: array, 3: ?string, 4: string} [meta, llenos, estilo, ruta de la franja, huella] */
    private static function inputs(LoyaltyProgram $program, int $filled): array
    {
        $target = max(1, min(30, (int) $program->cfg('stamps_target', 10)));
        $filled = max(0, min($target, $filled));
        $style = static::style($program);
        $strip = $program->designValue('strip_path');
        $strip = $strip && Storage::disk('public')->exists($strip) ? Storage::disk('public')->path($strip) : null;
        $key = sha1(json_encode([1, $target, $filled, $style, StampIcons::ICONS[$style['icon_active']],
            StampIcons::ICONS[$style['icon_inactive']], $strip ? sha1_file($strip) : null]));

        return [$target, $filled, $style, $strip, $key];
    }

    /** Colores e íconos del área de sellos con valores por defecto derivados de los colores del pase. */
    public static function style(LoyaltyProgram $program): array
    {
        $hex = fn ($v) => is_string($v) && preg_match('/^#[0-9A-Fa-f]{6}$/', $v) ? strtoupper($v) : null;
        $color = fn (string $key, string $fallback) => $hex($program->designValue($key))
            ?? $hex($program->designValue($fallback)) ?? LoyaltyProgram::DEFAULT_DESIGN[$fallback];
        $icon = fn ($key) => is_string($key) && StampIcons::has($key) ? $key : 'star';

        return [
            'area' => $color('stamp_area_color', 'background_color'),
            'bg' => $color('stamp_bg_color', 'foreground_color'),
            'border' => $color('stamp_border_color', 'label_color'),
            'active' => $color('stamp_active_color', 'background_color'),
            'inactive' => $color('stamp_inactive_color', 'label_color'),
            'icon_active' => $icon($program->designValue('stamp_icon_active')),
            'icon_inactive' => $icon($program->designValue('stamp_icon_inactive')),
        ];
    }

    /** Filas y columnas que dan los círculos más grandes (máx. 3 filas; empate → menos filas). */
    public static function layout(int $target, float $width, float $height): array
    {
        $best = [1, $target, 0.0];
        for ($rows = 1; $rows <= min(3, $target); $rows++) {
            $cols = (int) ceil($target / $rows);
            $cell = min($width / $cols, $height / $rows);
            if ($cell > $best[2] + 0.001) {
                $best = [$rows, $cols, $cell];
            }
        }

        return $best;
    }

    private static function render(int $target, int $filled, int $width, int $height, array $style, ?string $strip): string
    {
        $s = self::SCALE;
        [$w, $h] = [$width * $s, $height * $s];
        $img = imagecreatetruecolor($w, $h);
        $rgb = fn (string $hex) => imagecolorallocate($img, ...sscanf(ltrim($hex, '#'), '%02x%02x%02x'));
        imagefilledrectangle($img, 0, 0, $w - 1, $h - 1, $rgb($style['area']));

        if ($strip && ($src = @imagecreatefromstring((string) file_get_contents($strip))) instanceof GdImage) {
            [$sw, $sh] = [imagesx($src), imagesy($src)];
            $ratio = max($w / $sw, $h / $sh); // cubrir
            [$dw, $dh] = [(int) ceil($sw * $ratio), (int) ceil($sh * $ratio)];
            imagecopyresampled($img, $src, intdiv($w - $dw, 2), intdiv($h - $dh, 2), 0, 0, $dw, $dh, $sw, $sh);
        }

        $pad = $h * 0.08;
        [$rows, $cols, $cell] = static::layout($target, $w - 2 * $pad, $h - 2 * $pad);
        $d = $cell * 0.82;
        $ring = max($s, $d * 0.06);
        $iconSize = (int) round($d * 0.58);
        $top = ($h - $rows * $cell) / 2;

        for ($i = 0; $i < $target; $i++) {
            [$row, $col] = [intdiv($i, $cols), $i % $cols];
            $inRow = min($cols, $target - $row * $cols);
            $cx = (int) round(($w - $inRow * $cell) / 2 + ($col + 0.5) * $cell);
            $cy = (int) round($top + ($row + 0.5) * $cell);
            imagefilledellipse($img, $cx, $cy, (int) round($d), (int) round($d), $rgb($style['border']));
            imagefilledellipse($img, $cx, $cy, (int) round($d - 2 * $ring), (int) round($d - 2 * $ring), $rgb($style['bg']));
            [$key, $color] = $i < $filled ? [$style['icon_active'], $style['active']] : [$style['icon_inactive'], $style['inactive']];
            StampIcons::draw($img, $key, $cx - intdiv($iconSize, 2), $cy - intdiv($iconSize, 2), $iconSize, $rgb($color));
        }

        $out = imagecreatetruecolor($width, $height);
        imagecopyresampled($out, $img, 0, 0, 0, 0, $width, $height, $w, $h);
        ob_start();
        imagepng($out, null, 9);

        return (string) ob_get_clean();
    }
}
