<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Un premio de un juego. Si algún cliente ya lo ganó no se borra: se le pone probabilidad 0 para que no salga más. */
class PrizeGamePrize extends Model
{
    use BelongsToTenant;

    public const TYPES = ['percent' => 'Percentage discount', 'fixed' => 'Discount amount', 'product' => 'Free product', 'bonus' => 'Extra stamps or points'];

    protected $fillable = ['tenant_id', 'label', 'type', 'value', 'chance', 'stock', 'sort'];

    protected function casts(): array
    {
        return ['value' => 'float', 'chance' => 'integer', 'stock' => 'integer'];
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(PrizeGame::class, 'prize_game_id');
    }

    /** Veces que salió (cada jugada que lo ganó). */
    public function wins(): HasMany
    {
        return $this->hasMany(PrizePlay::class, 'prize_id');
    }
}
