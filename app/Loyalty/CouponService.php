<?php

namespace App\Loyalty;

use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\Customer;
use Illuminate\Support\Facades\DB;

/** Cupones promocionales (códigos). Canje atómico: bloqueo del cupón, límites globales y por cliente, idempotencia. */
class CouponService
{
    /** @return array{0: CouponRedemption, 1: bool} [canje, repetido] */
    public function redeem(Coupon $coupon, ?Customer $customer, int $purchaseAmount, OperationContext $ctx): array
    {
        return DB::transaction(function () use ($coupon, $customer, $purchaseAmount, $ctx) {
            $coupon = Coupon::withoutGlobalScopes()->whereKey($coupon->id)->lockForUpdate()->firstOrFail();

            if ($existing = CouponRedemption::withoutGlobalScopes()->where('tenant_id', $coupon->tenant_id)->where('reference', $ctx->reference)->first()) {
                return [$existing, true];
            }

            $error = match (true) {
                ! $coupon->is_active => __('The coupon is disabled.'),
                $coupon->starts_at && $coupon->starts_at->isFuture() => __('The coupon is not valid yet.'),
                $coupon->ends_at && $coupon->ends_at->isPast() => __('The coupon has expired.'),
                $purchaseAmount < $coupon->min_purchase => __('The purchase is below the minimum of :amount.', ['amount' => money($coupon->min_purchase)]),
                $coupon->customer_id && $coupon->customer_id !== $customer?->id => __('This coupon is personal and does not belong to this customer.'),
                $coupon->max_uses !== null && $coupon->uses_count >= $coupon->max_uses => __('The coupon has reached its usage limit.'),
                $customer && CouponRedemption::withoutGlobalScopes()->where('coupon_id', $coupon->id)->where('customer_id', $customer->id)->count() >= $coupon->max_uses_per_customer => __('The customer has already used this coupon the maximum number of times allowed.'),
                ! $customer && $coupon->max_uses_per_customer > 0 && $coupon->max_uses === null => __('This coupon requires identifying the customer.'),
                default => null,
            };
            if ($error) {
                throw new LoyaltyException($error, 'coupon_invalid');
            }

            $redemption = CouponRedemption::create([
                'tenant_id' => $coupon->tenant_id,
                'coupon_id' => $coupon->id,
                'customer_id' => $customer?->id,
                'branch_id' => $ctx->branchId,
                'user_id' => $ctx->userId,
                'reference' => $ctx->reference,
                'purchase_amount' => $purchaseAmount,
                'discount_amount' => $coupon->discountFor($purchaseAmount),
            ]);
            $coupon->increment('uses_count');
            audit('coupon.redeemed', $coupon, ['redemption_id' => $redemption->id, 'customer_id' => $customer?->id, 'discount' => $redemption->discount_amount]);

            return [$redemption, false];
        });
    }
}
