<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Campaign extends Model
{
    use BelongsToTenant;

    public const CHANNELS = ['email' => 'Email message', 'whatsapp' => 'WhatsApp', 'wallet' => 'Wallet pass message'];

    public const STATUSES = ['draft' => 'Draft', 'scheduled' => 'Scheduled', 'sending' => 'Sending', 'sent' => 'Sent', 'canceled' => 'Canceled'];

    protected $attributes = ['status' => 'draft', 'holdout_percent' => 0, 'attribution_days' => 14];

    protected $fillable = ['name', 'channel', 'audience', 'subject', 'message', 'gift_amount', 'whatsapp_template', 'holdout_percent', 'attribution_days', 'scheduled_at'];

    protected function casts(): array
    {
        return ['gift_amount' => 'integer', 'audience' => 'array', 'scheduled_at' => 'datetime', 'sent_at' => 'datetime'];
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(CampaignRecipient::class);
    }

    public function isEditable(): bool
    {
        return in_array($this->status, ['draft', 'scheduled'], true);
    }
}
