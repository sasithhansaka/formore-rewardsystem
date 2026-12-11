<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            // Agencias / franquicias: una empresa puede administrar subcuentas (otras empresas).
            $table->foreignId('parent_tenant_id')->nullable()->after('id')->constrained('tenants')->nullOnDelete();
            $table->boolean('is_agency')->default(false)->after('parent_tenant_id');
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->string('billing_cycle', 10)->default('month')->after('status'); // month|quarter|year
        });

        Schema::table('customers', function (Blueprint $table) {
            // Respuestas a campos personalizados del formulario de inscripción (loyalty_programs.config.form_fields).
            $table->json('custom_fields')->nullable()->after('tags');
        });
    }

    public function down(): void
    {
        Schema::table('customers', fn (Blueprint $t) => $t->dropColumn('custom_fields'));
        Schema::table('subscriptions', fn (Blueprint $t) => $t->dropColumn('billing_cycle'));
        Schema::table('tenants', function (Blueprint $t) {
            $t->dropForeign(['parent_tenant_id']);
            $t->dropColumn(['parent_tenant_id', 'is_agency']);
        });
    }
};
