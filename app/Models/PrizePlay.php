<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Una oportunidad de un juego de premios: pendiente mientras played_at es null (App\Marketing\PrizeGames). */
class PrizePlay extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'prize_game_id', 'customer_id', 'loyalty_card_id', 'loyalty_transaction_id', 'played_at', 'prize_id', 'prize_label', 'coupon_id'];

    protected function casts(): array
    {
        return ['played_at' => 'datetime'];
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(PrizeGame::class, 'prize_game_id');
    }

    public function prize(): BelongsTo
    {
        return $this->belongsTo(PrizeGamePrize::class, 'prize_id');
    }

    public function card(): BelongsTo
    {
        return $this->belongsTo(LoyaltyCard::class, 'loyalty_card_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }
}
