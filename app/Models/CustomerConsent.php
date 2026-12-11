<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/** Registro de solo inserción: el estado vigente es el último registro por tipo. */
class CustomerConsent extends Model
{
    use BelongsToTenant;

    public const UPDATED_AT = null;

    public const TYPES = [
        'terms' => 'Program terms',
        'privacy' => 'Personal data processing',
        'marketing_email' => 'Email promotions',
        'marketing_whatsapp' => 'WhatsApp promotions',
    ];

    protected $fillable = ['tenant_id', 'customer_id', 'type', 'granted', 'source', 'policy_version', 'ip'];

    protected function casts(): array
    {
        return ['granted' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Los consentimientos son de solo inserción.'));
    }
}
