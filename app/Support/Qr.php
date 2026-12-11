<?php

namespace App\Support;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/** Códigos QR en SVG con bacon/bacon-qr-code (dependencia ya incluida por Fortify). */
class Qr
{
    public static function svg(string $text, int $size = 220, int $margin = 1): string
    {
        $svg = (new Writer(new ImageRenderer(new RendererStyle($size, $margin), new SvgImageBackEnd)))->writeString($text);

        return trim(preg_replace('/^<\?xml.*?\?>/', '', $svg));
    }
}
