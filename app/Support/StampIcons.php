<?php

namespace App\Support;

use GdImage;

/**
 * Íconos de sello definidos con primitivas geométricas en una cuadrícula de 24×24, para dibujarlos
 * igual en SVG (vista previa, página pública) y en GD (imagen de sellos del pase). Debe mantenerse
 * sincronizado con resources/js/stamp-icons.js (mismas claves y primitivas).
 *
 * Primitivas: ['polygon', [x1,y1,x2,y2,...]] · ['circle', cx, cy, r] · ['rect', x, y, w, h]
 * · ['ring', cx, cy, r, grosor] (círculo sin relleno).
 */
class StampIcons
{
    public const ICONS = [
        'star' => [['polygon', [12, 2.5, 14.9, 8.6, 21.5, 9.4, 16.6, 14, 17.9, 20.6, 12, 17.3, 6.1, 20.6, 7.4, 14, 2.5, 9.4, 9.1, 8.6]]],
        'check' => [['polygon', [3.5, 12.5, 6, 10, 10, 14, 18, 6, 20.5, 8.5, 10, 19]]],
        'coffee' => [['polygon', [5, 9, 17, 9, 16, 18, 6, 18]], ['ring', 17.5, 12.5, 2.2, 1.6], ['rect', 4, 19, 14, 1.6], ['rect', 8, 4, 1.4, 3.5], ['rect', 11.3, 3, 1.4, 4.5], ['rect', 14.6, 4, 1.4, 3.5]],
        'heart' => [['circle', 8.2, 9, 4.3], ['circle', 15.8, 9, 4.3], ['polygon', [4.1, 10.5, 19.9, 10.5, 12, 20.5]]],
        'scissors' => [['ring', 7, 17, 2.8, 1.6], ['ring', 17, 17, 2.8, 1.6], ['polygon', [8.2, 14.4, 10.2, 15.4, 16.4, 3.2]], ['polygon', [15.8, 14.4, 13.8, 15.4, 7.6, 3.2]]],
        'paw' => [['circle', 12, 16, 4.3], ['circle', 5.5, 10, 2.1], ['circle', 9.2, 6, 2.2], ['circle', 14.8, 6, 2.2], ['circle', 18.5, 10, 2.1]],
        'leaf' => [['polygon', [4.5, 19.5, 5, 13, 7.5, 8.5, 12, 5.5, 20, 4, 18.5, 12, 15.5, 16.5, 11, 19]], ['polygon', [2.6, 20.6, 3.4, 21.4, 7, 17.8, 6.2, 17]]],
        'pizza' => [['polygon', [3, 6.5, 5, 4.6, 8.5, 3.4, 12, 3, 15.5, 3.4, 19, 4.6, 21, 6.5, 19.8, 8, 16, 6.4, 12, 6, 8, 6.4, 4.2, 8]], ['polygon', [4.9, 9.3, 8.4, 7.9, 12, 7.5, 15.6, 7.9, 19.1, 9.3, 12, 21.5]]],
        'burger' => [['polygon', [3, 11, 3.6, 8, 6, 5.5, 9, 4.3, 12, 4, 15, 4.3, 18, 5.5, 20.4, 8, 21, 11]], ['rect', 2.5, 12.5, 19, 3], ['polygon', [3, 17, 21, 17, 20, 20.5, 4, 20.5]]],
        'dumbbell' => [['rect', 6, 11, 12, 2], ['rect', 3, 7, 3, 10], ['rect', 18, 7, 3, 10], ['rect', 1, 9.5, 2, 5], ['rect', 21, 9.5, 2, 5]],
        'gift' => [['rect', 4, 11, 7, 10], ['rect', 13, 11, 7, 10], ['rect', 3, 7.5, 8, 2.8], ['rect', 13, 7.5, 8, 2.8], ['ring', 9.5, 5.3, 2.2, 1.4], ['ring', 14.5, 5.3, 2.2, 1.4]],
        'smile' => [['ring', 12, 12, 9, 2], ['circle', 9, 10, 1.5], ['circle', 15, 10, 1.5], ['polygon', [7.5, 14, 9, 14, 10.5, 15.6, 12, 16, 13.5, 15.6, 15, 14, 16.5, 14, 15, 16.6, 12, 18, 9, 16.6]]],
        'crown' => [['polygon', [3, 18, 3, 8, 7.5, 12, 12, 5, 16.5, 12, 21, 8, 21, 18]], ['rect', 3, 19.2, 18, 1.8], ['circle', 3, 7, 1.3], ['circle', 12, 4.2, 1.3], ['circle', 21, 7, 1.3]],
        'flower' => [['circle', 12, 5.3, 2.8], ['circle', 16.95, 8.89, 2.8], ['circle', 15.06, 14.71, 2.8], ['circle', 8.94, 14.71, 2.8], ['circle', 7.05, 8.89, 2.8], ['circle', 12, 10.5, 1.9], ['rect', 11.25, 15.5, 1.5, 6.5]],
        'car' => [['polygon', [5.5, 10.8, 8, 6.5, 16, 6.5, 18.5, 10.8]], ['polygon', [2, 16, 2, 13, 3.5, 12, 20.5, 12, 22, 13, 22, 16]], ['circle', 7, 17.5, 2.4], ['circle', 17, 17.5, 2.4]],
        'tooth' => [['polygon', [6, 4, 9, 3.6, 12, 5, 15, 3.6, 18, 4, 19.5, 6.5, 19, 10, 17.5, 13, 16.5, 19.5, 15, 20.5, 13.8, 19.5, 12.8, 15, 12, 14.5, 11.2, 15, 10.2, 19.5, 9, 20.5, 7.5, 19.5, 6.5, 13, 5, 10, 4.5, 6.5]]],
        'bag' => [['polygon', [4, 8, 20, 8, 21, 21, 3, 21]], ['ring', 12, 8, 4, 1.6]],
        'drop' => [['circle', 12, 15, 6], ['polygon', [6.73, 12.12, 12, 2.5, 17.27, 12.12, 12, 15]]],
        'diamond' => [['polygon', [3, 9, 7, 4, 17, 4, 21, 9]], ['polygon', [3, 10.5, 21, 10.5, 12, 21]]],
        'bolt' => [['polygon', [13, 2, 5, 13.5, 11, 13.5, 9.5, 22, 19, 10, 13.2, 10, 17, 2]]],
    ];

    /** Nombres para los selectores de íconos (en inglés: se muestran con label()). */
    public const LABELS = [
        'star' => 'Star', 'check' => 'Check mark', 'coffee' => 'Coffee', 'heart' => 'Heart', 'scissors' => 'Scissors',
        'paw' => 'Paw print', 'leaf' => 'Leaf', 'pizza' => 'Pizza', 'burger' => 'Burger', 'dumbbell' => 'Dumbbell',
        'gift' => 'Gift', 'smile' => 'Smile', 'crown' => 'Crown', 'flower' => 'Flower', 'car' => 'Car',
        'tooth' => 'Tooth', 'bag' => 'Bag', 'drop' => 'Drop', 'diamond' => 'Diamond', 'bolt' => 'Lightning bolt',
    ];

    public static function keys(): array
    {
        return array_keys(static::ICONS);
    }

    /** Nombre del ícono en el idioma actual (la clave si no existe). */
    public static function label(string $key): string
    {
        return isset(static::LABELS[$key]) ? __(static::LABELS[$key]) : $key;
    }

    public static function has(string $key): bool
    {
        return isset(static::ICONS[$key]);
    }

    /** SVG inline (sin datos de usuario: claves y colores validados). */
    public static function svg(string $key, string $color = '#000000', int $size = 24): string
    {
        $color = preg_match('/^#[0-9A-Fa-f]{6}$/', $color) ? $color : '#000000';
        $shapes = '';
        foreach (static::ICONS[$key] ?? static::ICONS['star'] as $p) {
            $shapes .= match ($p[0]) {
                'polygon' => '<polygon points="'.implode(' ', $p[1]).'" fill="'.$color.'"/>',
                'circle' => '<circle cx="'.$p[1].'" cy="'.$p[2].'" r="'.$p[3].'" fill="'.$color.'"/>',
                'rect' => '<rect x="'.$p[1].'" y="'.$p[2].'" width="'.$p[3].'" height="'.$p[4].'" fill="'.$color.'"/>',
                'ring' => '<circle cx="'.$p[1].'" cy="'.$p[2].'" r="'.$p[3].'" fill="none" stroke="'.$color.'" stroke-width="'.$p[4].'"/>',
                default => '',
            };
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="'.$size.'" height="'.$size.'" aria-hidden="true">'.$shapes.'</svg>';
    }

    /** Dibuja el ícono con GD en el cuadro (x, y, tamaño). */
    public static function draw(GdImage $img, string $key, int $x, int $y, int $size, int $color): void
    {
        $s = $size / 24;
        foreach (static::ICONS[$key] ?? static::ICONS['star'] as $p) {
            match ($p[0]) {
                'polygon' => imagefilledpolygon($img, array_map(fn ($v, $i) => (int) round(($i % 2 ? $y : $x) + $v * $s), $p[1], array_keys($p[1])), $color),
                'circle' => imagefilledellipse($img, (int) round($x + $p[1] * $s), (int) round($y + $p[2] * $s), (int) round($p[3] * 2 * $s), (int) round($p[3] * 2 * $s), $color),
                'rect' => imagefilledrectangle($img, (int) round($x + $p[1] * $s), (int) round($y + $p[2] * $s), (int) round($x + ($p[1] + $p[3]) * $s), (int) round($y + ($p[2] + $p[4]) * $s), $color),
                'ring' => static::ring($img, $x + $p[1] * $s, $y + $p[2] * $s, $p[3] * $s, max(1, $p[4] * $s), $color),
                default => null,
            };
        }
    }

    /** Anillo como en SVG (trazo centrado en r): corona circular hecha de trapecios, más limpia que imagearc con grosor. */
    private static function ring(GdImage $img, float $cx, float $cy, float $r, float $thickness, int $color): void
    {
        [$in, $out] = [max(0, $r - $thickness / 2), $r + $thickness / 2];
        $n = max(24, (int) ceil($out * 1.5));
        $pt = fn (float $rad, int $i) => [(int) round($cx + $rad * cos(2 * M_PI * $i / $n)), (int) round($cy + $rad * sin(2 * M_PI * $i / $n))];
        for ($i = 0; $i < $n; $i++) {
            imagefilledpolygon($img, [...$pt($out, $i), ...$pt($out, $i + 1), ...$pt($in, $i + 1), ...$pt($in, $i)], $color);
        }
    }
}
