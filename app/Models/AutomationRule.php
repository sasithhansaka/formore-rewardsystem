<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AutomationRule extends Model
{
    use BelongsToTenant;

    public const TRIGGERS = [
        'enrolled' => 'Welcome: the customer gets their card',
        'earned' => 'Points or stamps are credited',
        'reward_available' => 'Has a reward available',
        'birthday' => "Customer's birthday",
        'inactive' => "Hasn't purchased in N days",
        'points_expiring' => 'Their balance expires in N days',
        'tier_upgraded' => 'Moves up a VIP tier',
        'referral_rewarded' => 'Their referral made their first purchase',
    ];

    public const ACTIONS = ['send_message' => 'Send message', 'grant_bonus' => 'Grant bonus'];

    // Disparadores de mensajes no promocionales (no cuentan para el tope semanal de marketing).
    public const TRANSACTIONAL = ['earned', 'reward_available', 'points_expiring', 'tier_upgraded', 'referral_rewarded'];

    protected $attributes = ['is_active' => true];

    protected $fillable = ['name', 'trigger', 'trigger_config', 'conditions', 'action', 'action_config', 'delay_minutes', 'cooldown_days', 'max_per_customer', 'is_active'];

    protected function casts(): array
    {
        return ['trigger_config' => 'array', 'conditions' => 'array', 'action_config' => 'array', 'is_active' => 'boolean'];
    }

    public function executions(): HasMany
    {
        return $this->hasMany(AutomationExecution::class);
    }

    public function isMarketing(): bool
    {
        return $this->action === 'send_message' && ! in_array($this->trigger, self::TRANSACTIONAL, true);
    }
}
