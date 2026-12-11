<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Un perfil por empresa: el mismo teléfono en dos comercios son dos clientes distintos (aislamiento estricto).
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('phone', 20)->nullable();   // E.164
            $table->string('email')->nullable();
            $table->date('birthday')->nullable();
            $table->string('locale', 10)->default('es');
            $table->string('source', 30)->default('public_form'); // public_form|api|staff|import
            $table->string('source_detail', 60)->nullable();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            // Caché del último consentimiento (fuente de verdad: customer_consents).
            $table->boolean('marketing_email')->default(false);
            $table->boolean('marketing_whatsapp')->default(false);
            $table->json('tags')->nullable();
            // Instantánea RFM calculada por rfm:calculate.
            $table->string('rfm_segment', 20)->nullable();
            $table->unsignedInteger('rfm_recency_days')->nullable();
            $table->unsignedInteger('rfm_frequency')->nullable();
            $table->unsignedBigInteger('rfm_monetary')->nullable();
            $table->timestamp('rfm_calculated_at')->nullable();
            $table->timestamp('anonymized_at')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'phone']);
            $table->unique(['tenant_id', 'email']);
            $table->index(['tenant_id', 'rfm_segment']);
            $table->index(['tenant_id', 'created_at']);
        });

        Schema::create('customer_consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30); // terms|privacy|marketing_email|marketing_whatsapp
            $table->boolean('granted');
            $table->string('source', 30); // enrollment|portal|unsubscribe_link|staff|api
            $table->string('policy_version', 20)->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['customer_id', 'type']);
        });

        Schema::create('customer_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('loyalty_programs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->string('type', 20); // stamps|points|cashback|discount|coupon|gift_card|membership|visits
            $table->string('name');
            $table->string('slug', 80);
            $table->text('description')->nullable();
            $table->text('terms')->nullable();
            $table->string('status', 20)->default('draft'); // draft|active|paused|archived
            $table->json('config');          // reglas propias del tipo (validadas por App\Loyalty\Types\*)
            $table->json('design')->nullable();
            $table->unsignedInteger('design_version')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->unsignedInteger('welcome_bonus')->default(0);
            $table->unsignedInteger('birthday_bonus')->default(0);
            $table->boolean('enrollment_open')->default(true);
            $table->timestamp('google_class_synced_at')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'slug']);
        });

        Schema::create('program_tiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->foreignId('loyalty_program_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->unsignedBigInteger('threshold');  // gasto acumulado en centavos para alcanzar el nivel
            $table->decimal('discount_percent', 5, 2)->default(0);
            $table->decimal('points_multiplier', 4, 2)->default(1);
            $table->unsignedInteger('included_uses')->nullable(); // membresías: clases/servicios por periodo
            $table->text('benefits')->nullable();
            $table->string('color', 7)->nullable();
            $table->timestamps();
            $table->unique(['loyalty_program_id', 'threshold']);
        });

        Schema::create('loyalty_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->foreignId('loyalty_program_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('kind', 20); // multiplier|bonus
            $table->decimal('value', 8, 2);
            $table->json('conditions')->nullable(); // branch_ids, weekdays, starts_at, ends_at, min_amount
            $table->unsignedSmallInteger('priority')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('loyalty_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->foreignId('loyalty_program_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->string('serial', 32)->unique();       // va en el QR; opaco, sin datos personales
            $table->string('public_token', 64)->unique(); // enlace secreto del cliente
            $table->string('status', 20)->default('active'); // active|suspended|revoked|expired|used
            // Caché del libro mayor: siempre igual al balance_after del último movimiento (loyalty:reconcile).
            $table->bigInteger('balance')->default(0);
            $table->unsignedBigInteger('lifetime_earned')->default(0);
            $table->unsignedBigInteger('lifetime_spend')->default(0);
            $table->foreignId('program_tier_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('last_activity_at')->nullable();
            $table->timestamp('expiry_warned_at')->nullable();
            $table->string('wallet_message', 200)->nullable(); // último aviso mostrado en el pase (campañas Wallet)
            $table->timestamps();
            $table->unique(['loyalty_program_id', 'customer_id']);
            $table->index(['tenant_id', 'status']);
        });

        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('loyalty_card_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('api_key_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('amount'); // centavos
            $table->char('currency', 3);
            $table->unsignedBigInteger('discount_amount')->default(0);
            $table->string('external_reference', 100)->nullable();
            $table->string('channel', 20); // scanner|api|staff
            $table->string('status', 20)->default('completed'); // completed|reversed
            $table->timestamp('purchased_at');
            $table->timestamps();
            $table->unique(['tenant_id', 'external_reference']);
            $table->index(['tenant_id', 'purchased_at']);
            $table->index(['customer_id', 'purchased_at']);
        });

        Schema::create('purchase_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_id')->constrained()->cascadeOnDelete();
            $table->string('sku', 60)->nullable();
            $table->string('name');
            $table->string('category', 60)->nullable();
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('unit_price');
        });

        Schema::create('rewards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->foreignId('loyalty_program_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedInteger('cost'); // en la unidad del programa (sellos, puntos)
            $table->foreignId('min_tier_id')->nullable()->constrained('program_tiers')->nullOnDelete();
            $table->unsignedInteger('stock')->nullable(); // null = ilimitado
            $table->unsignedInteger('max_per_customer')->nullable();
            $table->unsignedBigInteger('estimated_cost')->default(0); // costo para el comercio, centavos
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Libro mayor inmutable. Nunca se actualiza ni se borra: las correcciones son movimientos compensatorios.
        Schema::create('loyalty_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->foreignId('loyalty_card_id')->constrained()->restrictOnDelete();
            $table->string('type', 20); // earn|bonus|redeem|debit|credit|reversal|expiration|adjustment
            $table->bigInteger('amount');        // con signo, en la unidad del programa
            $table->bigInteger('balance_after');
            $table->string('reference', 100);    // clave de idempotencia de la operación de origen
            $table->foreignId('purchase_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('reverses_transaction_id')->nullable()->unique()->constrained('loyalty_transactions')->restrictOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('api_key_id')->nullable()->constrained()->nullOnDelete();
            $table->string('description')->nullable();
            $table->json('rule_snapshot')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['tenant_id', 'reference']);
            $table->index(['loyalty_card_id', 'id']);
            $table->index(['tenant_id', 'type', 'created_at']);
        });

        Schema::create('reward_redemptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->foreignId('loyalty_card_id')->constrained()->restrictOnDelete();
            $table->foreignId('reward_id')->constrained()->restrictOnDelete();
            $table->foreignId('loyalty_transaction_id')->unique()->constrained()->restrictOnDelete();
            $table->string('code', 12)->unique();
            $table->string('status', 20)->default('redeemed'); // redeemed|reversed
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index(['tenant_id', 'created_at']);
        });

        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->string('code', 40);
            $table->string('name');
            $table->string('discount_type', 20); // percent|fixed|product
            $table->unsignedBigInteger('value')->default(0); // % x100 o centavos
            $table->unsignedBigInteger('min_purchase')->default(0);
            $table->unsignedInteger('max_uses')->nullable();
            $table->unsignedInteger('uses_count')->default(0); // contador atómico; verificable con coupon_redemptions
            $table->unsignedInteger('max_uses_per_customer')->default(1);
            $table->foreignId('customer_id')->nullable()->constrained()->cascadeOnDelete(); // cupón nominativo
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['tenant_id', 'code']);
        });

        Schema::create('coupon_redemptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->foreignId('coupon_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reference', 100);
            $table->unsignedBigInteger('purchase_amount')->default(0);
            $table->unsignedBigInteger('discount_amount')->default(0);
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['tenant_id', 'reference']);
        });

        Schema::create('wallet_passes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->foreignId('loyalty_card_id')->constrained()->cascadeOnDelete();
            $table->string('platform', 10); // apple|google
            $table->string('status', 30)->default('pending'); // pending|issued|failed|revoked|pending_credentials
            $table->string('external_id')->nullable(); // Google: issuer.objectId · Apple: serialNumber
            $table->text('auth_token')->nullable();    // Apple authenticationToken (cifrado)
            $table->char('content_hash', 40)->nullable(); // detecta cambios para no empujar actualizaciones vacías
            $table->timestamp('content_updated_at')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();
            $table->unique(['loyalty_card_id', 'platform']);
            $table->index(['platform', 'status']);
        });

        Schema::create('apple_pass_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wallet_pass_id')->constrained()->cascadeOnDelete();
            $table->string('device_library_identifier', 128);
            $table->string('push_token', 128);
            $table->timestamps();
            $table->unique(['device_library_identifier', 'wallet_pass_id'], 'apple_reg_device_pass_unique');
        });

        Schema::create('wallet_sync_jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->foreignId('wallet_pass_id')->constrained()->cascadeOnDelete();
            $table->string('action', 20); // upsert|push|message|revoke
            $table->json('payload')->nullable();
            $table->string('status', 20)->default('pending'); // pending|done|failed
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->timestamp('available_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'available_at']);
        });
    }

    public function down(): void
    {
        foreach (['wallet_sync_jobs', 'apple_pass_registrations', 'wallet_passes', 'coupon_redemptions', 'coupons',
            'reward_redemptions', 'loyalty_transactions', 'rewards', 'purchase_items', 'purchases', 'loyalty_cards',
            'loyalty_rules', 'program_tiers', 'loyalty_programs', 'customer_notes', 'customer_consents', 'customers'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
