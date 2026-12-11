<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** Sesión de la app de escaneo. El token en claro se entrega una sola vez al iniciar sesión. */
class StaffToken extends Model
{
    public const DAYS = 90;

    protected $fillable = ['name', 'token_hash', 'expires_at'];

    protected function casts(): array
    {
        return ['last_used_at' => 'datetime', 'expires_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withoutGlobalScopes();
    }

    /** Negocio que el superadmin está viendo en modo soporte desde la app (solo lectura). */
    public function supportTenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'support_tenant_id');
    }

    /** @return array{0: self, 1: string} token guardado y su valor en claro */
    public static function issue(User $user, string $name): array
    {
        $plain = 'fs_'.Str::random(48);
        $token = new self(['name' => mb_substr($name, 0, 100), 'token_hash' => hash('sha256', $plain), 'expires_at' => now()->addDays(self::DAYS)]);
        $token->user()->associate($user)->save();

        return [$token, $plain];
    }

    public static function findValid(string $plain): ?self
    {
        return $plain === '' ? null : self::with('user')->where('token_hash', hash('sha256', $plain))->where('expires_at', '>', now())->first();
    }
}
