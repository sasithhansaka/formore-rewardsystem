<?php

namespace App\Jobs;

use App\Marketing\ReviewRequests;
use App\Models\LoyaltyCard;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Pide la reseña de Google en el pase de Wallet del cliente, un rato después de su visita (ReviewRequests). */
class SendReviewRequest implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public int $cardId)
    {
        $this->onQueue('messages');
    }

    public function handle(ReviewRequests $reviews): void
    {
        $card = LoyaltyCard::withoutGlobalScopes()->with(['program' => fn ($q) => $q->withoutGlobalScopes(), 'customer' => fn ($q) => $q->withoutGlobalScopes()])
            ->find($this->cardId);
        if ($card && $card->program && $card->customer) {
            $reviews->send($card);
        }
    }
}
