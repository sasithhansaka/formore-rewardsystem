<?php

namespace App\Models;

use App\Loyalty\Types\ProgramType;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class LoyaltyCard extends Model
{
    use BelongsToTenant;

    public const STATUSES = ['active' => 'Active', 'suspended' => 'Suspended', 'revoked' => 'Revoked', 'expired' => 'Expired', 'used' => 'Used up'];

    protected $attributes = ['status' => 'active', 'balance' => 0, 'lifetime_earned' => 0, 'lifetime_spend' => 0];

    // balance, lifetime_* y program_tier_id solo los modifica LoyaltyService dentro de una transacción.
    protected $fillable = ['loyalty_program_id', 'customer_id', 'serial', 'public_token', 'status', 'branch_id', 'expires_at'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'last_activity_at' => 'datetime', 'expiry_warned_at' => 'datetime'];
    }

    /** 20 caracteres hexadecimales (80 bits): opaco, no adivinable, sin datos personales. */
    public static function newSerial(): string
    {
        return strtoupper(bin2hex(random_bytes(10)));
    }

    public static function newPublicToken(): string
    {
        return Str::random(48);
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(LoyaltyProgram::class, 'loyalty_program_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function tier(): BelongsTo
    {
        return $this->belongsTo(ProgramTier::class, 'program_tier_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(LoyaltyTransaction::class);
    }

    public function walletPasses(): HasMany
    {
        return $this->hasMany(WalletPass::class);
    }

    public function redemptions(): HasMany
    {
        return $this->hasMany(RewardRedemption::class);
    }

    public function engine(): ProgramType
    {
        return $this->program->engine();
    }

    public function isUsable(): bool
    {
        return $this->status === 'active' && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    public function publicUrl(): string
    {
        return route('public.card', $this->public_token);
    }

    public function statusLabel(): string
    {
        return __(self::STATUSES[$this->status] ?? $this->status);
    }
}
