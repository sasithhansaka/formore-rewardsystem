<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class AuditLog extends Model
{
    use BelongsToTenant, Prunable;

    public const UPDATED_AT = null;

    protected $fillable = ['tenant_id', 'user_id', 'actor_type', 'action', 'subject_type', 'subject_id', 'ip', 'user_agent', 'data'];

    protected function casts(): array
    {
        return ['data' => 'array'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('La auditoría es de solo inserción.'));
    }

    /** Política de conservación: `php artisan model:prune` (programado a diario). */
    public function prunable(): Builder
    {
        return static::withoutGlobalScopes()->where('created_at', '<', now()->subDays((int) config('app.audit_retention_days', 730)));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withoutGlobalScopes();
    }
}
