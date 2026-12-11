<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campaigns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('channel', 20); // email|whatsapp|wallet
            $table->json('audience');      // segments[], tags[], loyalty_program_id, branch_id
            $table->string('subject')->nullable();
            $table->text('message');
            $table->string('whatsapp_template', 100)->nullable();
            $table->string('status', 20)->default('draft'); // draft|scheduled|sending|sent|canceled
            $table->unsignedTinyInteger('holdout_percent')->default(0); // grupo de control
            $table->unsignedSmallInteger('attribution_days')->default(14);
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['status', 'scheduled_at']);
        });

        Schema::create('campaign_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_control')->default(false);
            $table->string('status', 20)->default('pending'); // pending|sent|failed|skipped|control
            $table->string('skip_reason', 40)->nullable();
            $table->text('error')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
            $table->unique(['campaign_id', 'customer_id']);
            $table->index(['customer_id', 'sent_at']);
        });

        Schema::create('automation_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('trigger', 30); // enrolled|earned|reward_available|birthday|inactive|points_expiring|tier_upgraded
            $table->json('trigger_config')->nullable(); // {days: 30}
            $table->json('conditions')->nullable();     // {segments: [], loyalty_program_id, min_balance}
            $table->string('action', 20);               // send_message|grant_bonus
            $table->json('action_config');              // {channel, subject, message} | {amount}
            $table->unsignedSmallInteger('delay_minutes')->default(0);
            $table->unsignedSmallInteger('cooldown_days')->default(0);
            $table->unsignedInteger('max_per_customer')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['tenant_id', 'trigger', 'is_active']);
        });

        Schema::create('automation_executions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->foreignId('automation_rule_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('loyalty_card_id')->nullable()->constrained()->nullOnDelete();
            $table->string('dedupe_key', 100); // evita ejecutar dos veces el mismo disparo
            $table->string('status', 20)->default('scheduled'); // scheduled|done|skipped|failed
            $table->string('channel', 20)->nullable();
            $table->string('result')->nullable();
            $table->timestamp('scheduled_for');
            $table->timestamp('executed_at')->nullable();
            $table->timestamps();
            $table->unique(['automation_rule_id', 'customer_id', 'dedupe_key'], 'automation_exec_dedupe');
            $table->index(['status', 'scheduled_for']);
            $table->index(['customer_id', 'executed_at']);
        });

        Schema::create('referral_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('loyalty_program_id')->constrained()->cascadeOnDelete();
            $table->string('code', 16);
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['tenant_id', 'code']);
            $table->unique(['customer_id', 'loyalty_program_id']);
        });

        Schema::create('referral_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->foreignId('referral_code_id')->constrained()->cascadeOnDelete();
            $table->foreignId('referrer_customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('referred_customer_id')->constrained('customers')->cascadeOnDelete();
            $table->string('status', 20)->default('pending'); // pending|rewarded|rejected
            $table->string('reject_reason', 40)->nullable();
            $table->foreignId('qualifying_purchase_id')->nullable()->constrained('purchases')->nullOnDelete();
            $table->char('ip_hash', 64)->nullable();
            $table->timestamp('rewarded_at')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'referred_customer_id']); // un cliente solo puede ser referido una vez
            $table->index(['referrer_customer_id', 'status']);
        });
    }

    public function down(): void
    {
        foreach (['referral_events', 'referral_codes', 'automation_executions', 'automation_rules', 'campaign_recipients', 'campaigns'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
