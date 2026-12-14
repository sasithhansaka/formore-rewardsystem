<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Juego de premios (ruleta o rasca y gana) con sus fechas: puede haber varios, por temporada (App\Marketing\PrizeGames). */
class PrizeGame extends Model
{
    use BelongsToTenant;

    public const STYLES = ['wheel' => 'Spin the wheel', 'scratch' => 'Scratch card'];

    public const STATUSES = ['running' => 'Running', 'scheduled' => 'Scheduled', 'ended' => 'Ended', 'paused' => 'Paused'];

    protected $attributes = ['is_active' => true, 'style' => 'wheel', 'every_visits' => 3, 'coupon_days' => 30];

    protected $fillable = ['name', 'style', 'every_visits', 'coupon_days', 'message', 'starts_at', 'ends_at', 'is_active'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'is_active' => 'boolean'];
    }

    public function prizes(): HasMany
    {
        return $this->hasMany(PrizeGamePrize::class)->orderBy('sort')->orderBy('id');
    }

    public function plays(): HasMany
    {
        return $this->hasMany(PrizePlay::class);
    }

    /** Activos y dentro de sus fechas. */
    public function scopeRunning(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()));
    }

    public function status(): string
    {
        return match (true) {
            ! $this->is_active => 'paused',
            $this->ends_at?->isPast() ?? false => 'ended',
            $this->starts_at?->isFuture() ?? false => 'scheduled',
            default => 'running',
        };
    }
}
