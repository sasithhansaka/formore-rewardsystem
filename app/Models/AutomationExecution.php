<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AutomationExecution extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'automation_rule_id', 'customer_id', 'loyalty_card_id', 'dedupe_key', 'status', 'channel', 'result', 'scheduled_for', 'executed_at'];

    protected function casts(): array
    {
        return ['scheduled_for' => 'datetime', 'executed_at' => 'datetime'];
    }

    public function rule(): BelongsTo
    {
        return $this->belongsTo(AutomationRule::class, 'automation_rule_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function card(): BelongsTo
    {
        return $this->belongsTo(LoyaltyCard::class, 'loyalty_card_id');
    }
}
