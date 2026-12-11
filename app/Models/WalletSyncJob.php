<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WalletSyncJob extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'wallet_pass_id', 'action', 'payload', 'status', 'attempts', 'last_error', 'available_at', 'completed_at'];

    protected function casts(): array
    {
        return ['payload' => 'array', 'available_at' => 'datetime', 'completed_at' => 'datetime'];
    }

    public function pass(): BelongsTo
    {
        return $this->belongsTo(WalletPass::class, 'wallet_pass_id');
    }
}
