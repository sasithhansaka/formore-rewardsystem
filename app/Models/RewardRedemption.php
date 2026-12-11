<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RewardRedemption extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'loyalty_card_id', 'reward_id', 'loyalty_transaction_id', 'code', 'status', 'branch_id', 'user_id'];

    protected function casts(): array
    {
        return ['delivered_at' => 'datetime'];
    }

    /** «Entregado», «Revertido» o «Pendiente de entrega». */
    public function statusLabel(): string
    {
        return match (true) {
            $this->status === 'reversed' => __('Reversed'),
            $this->delivered_at !== null => __('Delivered'),
            default => __('Pending delivery'),
        };
    }

    public function deliveredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delivered_by');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function reward(): BelongsTo
    {
        return $this->belongsTo(Reward::class);
    }

    public function card(): BelongsTo
    {
        return $this->belongsTo(LoyaltyCard::class, 'loyalty_card_id');
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(LoyaltyTransaction::class, 'loyalty_transaction_id');
    }
}
