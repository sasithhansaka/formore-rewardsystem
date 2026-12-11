<?php

namespace App\Tenancy;

use App\Models\Tenant;

/**
 * Empresa activa de la petición, tarea o comando. El scope BelongsToTenant filtra por ella.
 * Sin empresa activa (superadmin, comandos de plataforma) el scope no filtra: esos contextos
 * deben filtrar o fijar la empresa explícitamente con run().
 */
class TenantContext
{
    private ?Tenant $tenant = null;

    public function set(?Tenant $tenant): void
    {
        $this->tenant = $tenant;
    }

    public function get(): ?Tenant
    {
        return $this->tenant;
    }

    public function id(): ?int
    {
        return $this->tenant?->id;
    }

    public function run(Tenant $tenant, callable $callback): mixed
    {
        $previous = $this->tenant;
        $this->tenant = $tenant;

        try {
            return $callback();
        } finally {
            $this->tenant = $previous;
        }
    }
}
