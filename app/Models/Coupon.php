<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Coupon extends Model
{
    use BelongsToTenant;

    public const DISCOUNT_TYPES = ['percent' => 'Percentage', 'fixed' => 'Fixed amount', 'product' => 'Free product'];

    protected $attributes = ['is_active' => true, 'uses_count' => 0, 'max_uses_per_customer' => 1, 'min_purchase' => 0, 'value' => 0];

    protected $fillable = ['code', 'name', 'discount_type', 'value', 'min_purchase', 'max_uses', 'max_uses_per_customer', 'customer_id', 'starts_at', 'ends_at', 'is_active'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'is_active' => 'boolean'];
    }

    public function redemptions(): HasMany
    {
        return $this->hasMany(CouponRedemption::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** Descuento en centavos para un importe dado. `value` es % x100 (1500 = 15 %) o centavos. */
    public function discountFor(int $amount): int
    {
        return match ($this->discount_type) {
            'percent' => intdiv($amount * $this->value, 10000),
            'fixed' => min($amount, $this->value),
            default => 0,
        };
    }

    public function describe(): string
    {
        return match ($this->discount_type) {
            'percent' => rtrim(rtrim(number_format($this->value / 100, 2), '0'), '.').' %',
            'fixed' => money($this->value),
            default => __('Free product'),
        };
    }
}
