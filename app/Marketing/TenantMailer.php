<?php

namespace App\Marketing;

use App\Models\Integration;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Support\Facades\Mail;

/**
 * Correo con el remitente propio del comercio (su servidor SMTP, Configuración › Correo). Sin integración activa
 * se usa el correo de la plataforma. Solo para mensajes a clientes (campañas y automatizaciones).
 */
class TenantMailer
{
    public const PROVIDER = 'smtp';

    public function for(int $tenantId): Mailer
    {
        $smtp = Integration::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('provider', self::PROVIDER)->where('is_active', true)->first();

        return $smtp ? $this->fromCredentials($smtp->credentials ?? [], 'tenant-'.$tenantId) : Mail::mailer();
    }

    public function fromCredentials(array $c, string $name): Mailer
    {
        config(["mail.mailers.{$name}" => [
            'transport' => 'smtp', 'host' => $c['host'], 'port' => (int) $c['port'],
            'scheme' => ($c['encryption'] ?? 'tls') === 'ssl' ? 'smtps' : 'smtp',
            'username' => $c['username'] ?? null, 'password' => $c['password'] ?? null, 'timeout' => 15,
            'from' => ['address' => $c['from_address'], 'name' => $c['from_name'] ?? null],
        ]]);
        Mail::purge($name); // un worker de cola largo no conserva credenciales viejas

        return Mail::mailer($name);
    }
}
