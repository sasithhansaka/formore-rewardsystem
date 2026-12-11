<?php

namespace App\Models;

use App\Http\Controllers\App\PayPalController;
use App\Models\Concerns\BelongsToTenant;
use App\Support\Marketing;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionPayment extends Model
{
    use BelongsToTenant;

    public const STATUSES = ['paid' => 'Paid', 'pending' => 'Pending', 'failed' => 'Failed', 'refunded' => 'Refunded'];

    protected $fillable = ['tenant_id', 'subscription_id', 'subscription_plan_id', 'billing_cycle', 'extra_seats', 'amount', 'currency', 'status', 'method', 'reference', 'provider_key', 'period_start', 'period_end', 'paid_at', 'notes', 'recorded_by'];

    protected function casts(): array
    {
        return ['period_start' => 'date', 'period_end' => 'date', 'paid_at' => 'datetime', 'extra_seats' => 'integer'];
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id');
    }

    /** Qué compró: plan y ciclo (más subcuentas adicionales, si las incluye) o solo subcuentas adicionales. */
    public function concept(): string
    {
        $seats = $this->extra_seats ? PayPalController::seatsLabel($this->extra_seats) : null;
        if ($this->billing_cycle === PayPalController::SEATS) {
            return $seats.' · '.$this->plan?->name;
        }

        return implode(' · ', array_filter([$this->plan?->name, Marketing::cycleName($this->billing_cycle)])).($seats ? ' + '.$seats : '');
    }
}
