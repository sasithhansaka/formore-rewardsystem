<?php

namespace App\Http\Controllers\Wallet;

use App\Http\Controllers\Controller;
use App\Models\LoyaltyCard;
use App\Wallet\StampStrip;
use Illuminate\Http\Response;

/**
 * Imagen PNG con el progreso de sellos de una tarjeta (módulo de imagen de Google Wallet). Pública: el serial es
 * opaco y la imagen solo muestra sellos y colores del programa, nunca datos del cliente.
 */
class StampImageController extends Controller
{
    public function __invoke(string $serial): Response
    {
        $card = LoyaltyCard::withoutGlobalScopes()->where('serial', $serial)
            ->with(['program' => fn ($q) => $q->withoutGlobalScopes()])->first();
        abort_unless($card && $card->program?->type === 'stamps' && ($card->isUsable() || $card->status === 'used'), 404);

        // Sin sesión ni cookies (ver routes/web.php). private: la imagen es de una tarjeta concreta; solo el cliente la guarda.
        return response(StampStrip::forCard($card, 1125, 369), 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'private, max-age=300',
            'X-Robots-Tag' => 'noindex, nofollow', // imagen de una tarjeta concreta: nunca en buscadores
        ]);
    }
}
