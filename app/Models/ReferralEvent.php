<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReferralEvent extends Model
{
    use BelongsToTenant;

    public const STATUSES = ['pending' => 'Awaiting purchase', 'rewarded' => 'Rewarded', 'rejected' => 'Rejected'];

    protected $fillable = ['tenant_id', 'referral_code_id', 'referrer_customer_id', 'referred_customer_id', 'status', 'reject_reason', 'qualifying_purchase_id', 'ip_hash', 'rewarded_at'];

    protected function casts(): array
    {
        return ['rewarded_at' => 'datetime'];
    }

    public function code(): BelongsTo
    {
        return $this->belongsTo(ReferralCode::class, 'referral_code_id');
    }

    public function referrer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'referrer_customer_id');
    }

    public function referred(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'referred_customer_id');
    }
}
