<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Autoservicio de facturación: asientos de subcuenta adicionales pagados (en la suscripción y en el pago que los compró)
 * y qué recordatorios de vencimiento ya se enviaron ({"trial_3": "<fin de la prueba>", ...}: uno por tipo y periodo).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->unsignedSmallInteger('extra_seats')->default(0)->after('billing_cycle');
            $table->json('reminders_sent')->nullable()->after('canceled_at');
        });
        Schema::table('subscription_payments', function (Blueprint $table) {
            $table->unsignedSmallInteger('extra_seats')->default(0)->after('billing_cycle');
        });
    }

    public function down(): void
    {
        Schema::table('subscription_payments', fn (Blueprint $table) => $table->dropColumn('extra_seats'));
        Schema::table('subscriptions', fn (Blueprint $table) => $table->dropColumn(['extra_seats', 'reminders_sent']));
    }
};
