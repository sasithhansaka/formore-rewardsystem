<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pagos en línea (PayPal): qué plan y ciclo compra cada pago, su clave aleatoria ante PayPal (custom_id, invoice_id e
 * idempotencia) y la captura que lo pagó (única: una captura paga un solo pago). Y por qué se suspendió una suscripción
 * (una suspensión de soporte no se levanta pagando).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_payments', function (Blueprint $table) {
            $table->foreignId('subscription_plan_id')->nullable()->after('subscription_id')->constrained()->nullOnDelete();
            $table->string('billing_cycle', 10)->nullable()->after('subscription_plan_id');
            $table->string('provider_key', 26)->nullable()->unique()->after('reference');
            $table->string('provider_capture_id', 64)->nullable()->unique()->after('provider_key');
        });
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->string('suspended_reason', 20)->nullable()->after('suspended_at');
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropColumn('suspended_reason');
        });
        Schema::table('subscription_payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('subscription_plan_id');
            $table->dropUnique(['provider_key']);
            $table->dropUnique(['provider_capture_id']);
            $table->dropColumn(['billing_cycle', 'provider_key', 'provider_capture_id']);
        });
    }
};
