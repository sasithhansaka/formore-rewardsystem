<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;

class IdempotencyKey extends Model
{
    use BelongsToTenant, MassPrunable;

    /** Las claves de idempotencia se conservan 24 h. */
    public function prunable(): Builder
    {
        return static::withoutGlobalScopes()->where('created_at', '<', now()->subDay());
    }

    public const UPDATED_AT = null;

    protected $fillable = ['api_key_id', 'key', 'request_hash', 'response_status', 'response_body'];
}
