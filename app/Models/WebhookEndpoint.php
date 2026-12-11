<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WebhookEndpoint extends Model
{
    use BelongsToTenant;

    public const EVENTS = [
        'customer.created' => 'Customer created',
        'card.issued' => 'Card issued',
        'transaction.created' => 'Transaction recorded (earn, redemption, adjustment)',
        'transaction.reversed' => 'Transaction reversed',
        'reward.redeemed' => 'Reward redeemed',
        'purchase.created' => 'Purchase recorded',
    ];

    protected $attributes = ['is_active' => true];

    protected $fillable = ['url', 'secret', 'events', 'is_active'];

    protected $hidden = ['secret'];

    protected function casts(): array
    {
        return ['secret' => 'encrypted', 'events' => 'array', 'is_active' => 'boolean'];
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(WebhookDelivery::class);
    }
}
