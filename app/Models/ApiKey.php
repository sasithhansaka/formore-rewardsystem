<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ApiKey extends Model
{
    use BelongsToTenant;

    public const ABILITIES = [
        'customers:read' => 'Read customers',
        'customers:write' => 'Create and update customers',
        'cards:read' => 'View cards, balances and rewards',
        'cards:write' => 'Issue cards, record purchases, credit and redeem',
        'transactions:reverse' => 'Reverse transactions',
        'programs:read' => 'View programs, tiers, rewards and sign-up links',
        'programs:write' => 'Edit programs, tiers and rewards',
        'segments:read' => 'View customer segments',
        'pushes:write' => 'Send messages to the Wallet pass and check their status',
        'webhooks:manage' => 'Create, list and delete webhooks',
        'locations:read' => 'View branches',
        'locations:write' => 'Create, edit and delete branches',
        'managers:read' => 'View team users and roles',
        'managers:write' => 'Create, edit and deactivate team users',
        'statistics:read' => 'View statistics',
        'coupons:read' => 'View coupons',
        'coupons:write' => 'Create, edit and delete coupons',
        'automations:read' => 'View automations',
        'subaccounts:read' => 'View sub-accounts (agencies only)',
        'mcp:use' => 'Connect AI assistants via MCP (only the tools the other scopes allow; never deletes)',
    ];

    protected $fillable = ['name', 'prefix', 'key_hash', 'abilities', 'expires_at', 'created_by'];

    protected $hidden = ['key_hash', 'refresh_hash', 'previous_refresh_hash'];

    protected function casts(): array
    {
        return ['abilities' => 'array', 'last_used_at' => 'datetime', 'expires_at' => 'datetime', 'revoked_at' => 'datetime', 'access_expires_at' => 'datetime'];
    }

    /**
     * Conexión OAuth (MCP): emite un token de acceso de 1 h y uno de renovación nuevos; los anteriores dejan de servir.
     *
     * @return array{0: string, 1: string}
     */
    public function rotateOAuthTokens(): array
    {
        $access = 'fk_'.Str::random(8).'_'.Str::random(40);
        $refresh = 'fr_'.Str::random(64);
        $this->forceFill([
            'prefix' => substr($access, 0, 11),
            'key_hash' => hash('sha256', $access),
            'access_expires_at' => now()->addHour(),
            'previous_refresh_hash' => $this->refresh_hash,
            'refresh_hash' => hash('sha256', $refresh),
        ])->save();

        return [$access, $refresh];
    }

    /** @return array{0: ApiKey, 1: string} La clave en texto plano solo existe en este momento. */
    public static function issue(string $name, array $abilities, ?int $userId = null): array
    {
        $plain = 'fk_'.Str::random(8).'_'.Str::random(40);
        $key = static::create([
            'name' => $name,
            'prefix' => substr($plain, 0, 11),
            'key_hash' => hash('sha256', $plain),
            'abilities' => array_values(array_intersect($abilities, array_keys(self::ABILITIES))),
            'created_by' => $userId,
        ]);

        return [$key, $plain];
    }

    public function isUsable(): bool
    {
        return $this->revoked_at === null && ($this->expires_at === null || $this->expires_at->isFuture())
            && ($this->access_expires_at === null || $this->access_expires_at->isFuture());
    }

    public function allows(string $ability): bool
    {
        return in_array($ability, $this->abilities ?? [], true);
    }
}
