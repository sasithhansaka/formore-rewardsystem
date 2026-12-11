<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use LogicException;

/** Movimiento del libro mayor. Inmutable: las correcciones se hacen con un movimiento compensatorio. */
class LoyaltyTransaction extends Model
{
    use BelongsToTenant;

    public const UPDATED_AT = null;

    public const TYPES = [
        'earn' => 'Earning',
        'bonus' => 'Bonus',
        'redeem' => 'Redemption',
        'credit' => 'Deposit',
        'debit' => 'Usage',
        'reversal' => 'Reversal',
        'expiration' => 'Expiration',
        'adjustment' => 'Adjustment',
    ];

    protected $fillable = [
        'tenant_id', 'loyalty_card_id', 'type', 'amount', 'balance_after', 'reference', 'purchase_id',
        'reverses_transaction_id', 'branch_id', 'user_id', 'api_key_id', 'description', 'rule_snapshot',
    ];

    protected function casts(): array
    {
        return ['rule_snapshot' => 'array'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Los movimientos de fidelización son inmutables.'));
        static::deleting(fn () => throw new LogicException('Los movimientos de fidelización no se eliminan.'));
    }

    public function card(): BelongsTo
    {
        return $this->belongsTo(LoyaltyCard::class, 'loyalty_card_id');
    }

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function reversal(): HasOne
    {
        return $this->hasOne(self::class, 'reverses_transaction_id');
    }

    public function redemption(): HasOne
    {
        return $this->hasOne(RewardRedemption::class);
    }

    public function typeLabel(): string
    {
        return __(self::TYPES[$this->type] ?? $this->type);
    }

    public function isReversible(): bool
    {
        return ! in_array($this->type, ['reversal', 'expiration'], true);
    }
}
