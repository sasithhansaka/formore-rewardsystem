<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WalletPass extends Model
{
    use BelongsToTenant;

    public const STATUSES = [
        'pending' => 'Pending',
        'issued' => 'Issued',
        'failed' => 'Error',
        'revoked' => 'Voided',
        'pending_credentials' => 'Missing credentials',
    ];

    protected $fillable = ['tenant_id', 'loyalty_card_id', 'platform', 'status', 'external_id', 'auth_token', 'content_hash', 'content_updated_at', 'last_synced_at', 'last_error'];

    protected $hidden = ['auth_token'];

    protected function casts(): array
    {
        return ['auth_token' => 'encrypted', 'content_updated_at' => 'datetime', 'last_synced_at' => 'datetime'];
    }

    public function card(): BelongsTo
    {
        return $this->belongsTo(LoyaltyCard::class, 'loyalty_card_id');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(ApplePassRegistration::class);
    }

    public function syncJobs(): HasMany
    {
        return $this->hasMany(WalletSyncJob::class);
    }

    public function statusLabel(): string
    {
        return __(self::STATUSES[$this->status] ?? $this->status);
    }
}
