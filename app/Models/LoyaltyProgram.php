<?php

namespace App\Models;

use App\Loyalty\Types\ProgramType;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LoyaltyProgram extends Model
{
    use BelongsToTenant;

    public const STATUSES = ['draft' => 'Draft', 'active' => 'Live', 'paused' => 'Paused', 'archived' => 'Archived'];

    public const DEFAULT_DESIGN = [
        'background_color' => '#1E1B4B',
        'foreground_color' => '#FFFFFF',
        'label_color' => '#C7D2FE',
        'logo_text' => null,
        'logo_path' => null,
        'strip_path' => null,
        'header_message' => null,   // mensaje corto visible en el pase
        'back_text' => null,        // reverso del pase
    ];

    protected $attributes = ['status' => 'draft', 'enrollment_open' => true, 'design_version' => 0, 'welcome_bonus' => 0, 'birthday_bonus' => 0];

    protected $fillable = ['type', 'name', 'slug', 'description', 'terms', 'status', 'config', 'design', 'welcome_bonus', 'birthday_bonus', 'enrollment_open'];

    protected function casts(): array
    {
        return [
            'config' => 'array',
            'design' => 'array',
            'published_at' => 'datetime',
            'google_class_synced_at' => 'datetime',
            'enrollment_open' => 'boolean',
        ];
    }

    public function tiers(): HasMany
    {
        return $this->hasMany(ProgramTier::class)->orderBy('threshold');
    }

    public function rules(): HasMany
    {
        return $this->hasMany(LoyaltyRule::class)->orderByDesc('priority');
    }

    public function rewards(): HasMany
    {
        return $this->hasMany(Reward::class)->orderBy('cost');
    }

    public function cards(): HasMany
    {
        return $this->hasMany(LoyaltyCard::class);
    }

    public function engine(): ProgramType
    {
        return app(config("loyalty.types.{$this->type}"));
    }

    public function cfg(string $key, mixed $default = null): mixed
    {
        return data_get($this->config, $key, data_get($this->engine()->defaultConfig(), $key, $default));
    }

    public function designValue(string $key): mixed
    {
        return $this->design[$key] ?? self::DEFAULT_DESIGN[$key] ?? null;
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function typeLabel(): string
    {
        return $this->engine()->label();
    }

    public function enrollmentUrl(array $params = []): string
    {
        return route('public.enroll', ['tenant' => $this->tenant->slug, 'program' => $this->slug] + $params);
    }

    public function assetUrl(?string $path): ?string
    {
        return $path ? asset('storage/'.$path) : null;
    }
}
