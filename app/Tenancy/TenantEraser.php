<?php

namespace App\Tenancy;

use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Borra una empresa con todos sus datos (clientes, tarjetas, movimientos, usuarios, auditoría propia) y sus imágenes.
 * Lee las llaves foráneas de la base: toda tabla con tenant_id, y las que cuelgan de ellas sin tenant_id
 * (branch_user, purchase_items…), se vacían de hijas a madres en una transacción. Un error deja todo como estaba.
 */
class TenantEraser
{
    /** @return array<string, int> filas borradas por tabla */
    public function erase(Tenant $tenant): array
    {
        if (Tenant::where('parent_tenant_id', $tenant->id)->exists()) {
            throw new RuntimeException(__('The agency has sub-accounts: delete them first.'));
        }

        $tables = collect(Schema::getTableListing(schemaQualified: false))->reject(fn ($t) => $t === 'tenants');
        $foreign = $tables->mapWithKeys(fn ($t) => [$t => Schema::getForeignKeys($t)]);
        // Qué filas de cada tabla son de la empresa: por tenant_id, o por la llave hacia una tabla que sí lo tiene.
        $scopes = [];
        foreach ($tables as $table) {
            if (Schema::hasColumn($table, 'tenant_id')) {
                $scopes[$table] = fn ($q) => $q->where('tenant_id', $tenant->id);
            } elseif ($fk = collect($foreign[$table])->first(fn ($fk) => Schema::hasColumn($fk['foreign_table'], 'tenant_id'))) {
                $scopes[$table] = fn ($q) => $q->whereIn($fk['columns'][0], DB::table($fk['foreign_table'])->where('tenant_id', $tenant->id)->select($fk['foreign_columns'][0]));
            }
        }
        // Las sesiones no tienen llave foránea: se cierran las de sus usuarios.
        $scopes['sessions'] ??= fn ($q) => $q->whereIn('user_id', DB::table('users')->where('tenant_id', $tenant->id)->select('id'));

        return DB::transaction(function () use ($tenant, $scopes, $foreign) {
            // Referencias a la misma tabla (una reversión apunta a su movimiento): se sueltan antes de borrar.
            foreach ($foreign as $table => $keys) {
                foreach ($keys as $fk) {
                    if ($fk['foreign_table'] === $table && isset($scopes[$table])) {
                        $scopes[$table](DB::table($table))->update([$fk['columns'][0] => null]);
                    }
                }
            }
            $deleted = [];
            foreach ($this->childrenFirst(array_keys($scopes), $foreign) as $table) {
                $deleted[$table] = $scopes[$table](DB::table($table))->delete();
            }
            $deleted['tenants'] = DB::table('tenants')->where('id', $tenant->id)->delete();

            DB::afterCommit(function () use ($tenant) {
                Storage::disk('public')->deleteDirectory("tenants/{$tenant->id}");
                Storage::disk('public')->deleteDirectory("programs/{$tenant->id}");
            });

            return array_filter($deleted);
        });
    }

    /** Orden de borrado: cada tabla después de todas las que la referencian. */
    private function childrenFirst(array $tables, $foreign): array
    {
        $order = [];
        $visit = function (string $table) use (&$visit, &$order, $tables, $foreign) {
            if (isset($order[$table])) {
                return;
            }
            $order[$table] = false; // en curso: corta ciclos
            foreach ($tables as $other) {
                if ($other !== $table && collect($foreign[$other] ?? [])->contains('foreign_table', $table)) {
                    $visit($other);
                }
            }
            unset($order[$table]);
            $order[$table] = true;
        };
        foreach ($tables as $table) {
            $visit($table);
        }

        return array_keys($order);
    }
}
