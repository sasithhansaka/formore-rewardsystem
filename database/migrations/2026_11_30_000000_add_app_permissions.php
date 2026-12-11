<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Permisos por empleado (null = los del rol) y modo soporte del superadmin en la app móvil
 * (la sesión de la app recuerda qué negocio está viendo).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->json('abilities')->nullable()->after('role');
        });
        Schema::table('staff_tokens', function (Blueprint $table) {
            $table->foreignId('support_tenant_id')->nullable()->after('user_id')->constrained('tenants')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('staff_tokens', function (Blueprint $table) {
            $table->dropConstrainedForeignId('support_tenant_id');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('abilities');
        });
    }
};
