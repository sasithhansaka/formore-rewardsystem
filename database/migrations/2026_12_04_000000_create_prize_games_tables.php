<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Juegos de premios (Marketing › Juegos de premios): varios por negocio, cada uno con sus fechas (temporadas), sus premios
 * y cada oportunidad de jugar que ganó un cliente. Un juego con jugadas o un premio que alguien ganó no se pueden borrar
 * (restrictOnDelete). Los planes que ya incluían campañas reciben también el juego.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prize_games', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('style', 10)->default('wheel'); // wheel | scratch
            $table->unsignedTinyInteger('every_visits')->default(3);
            $table->unsignedSmallInteger('coupon_days')->default(30);
            $table->string('message', 150)->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['tenant_id', 'is_active']);
        });

        Schema::create('prize_game_prizes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('prize_game_id')->constrained()->cascadeOnDelete();
            $table->string('label', 40);
            $table->string('type', 10); // percent | fixed | product | bonus
            $table->decimal('value', 12, 2)->nullable();
            $table->unsignedTinyInteger('chance'); // % (0 = ya no sale)
            $table->unsignedInteger('stock')->nullable();
            $table->unsignedTinyInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('prize_plays', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('prize_game_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('loyalty_card_id')->constrained()->cascadeOnDelete();
            $table->foreignId('loyalty_transaction_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('played_at')->nullable();
            $table->foreignId('prize_id')->nullable()->constrained('prize_game_prizes')->restrictOnDelete(); // null al jugar = sin premio
            $table->string('prize_label', 60)->nullable(); // el nombre del premio cuando salió
            $table->foreignId('coupon_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index(['loyalty_card_id', 'played_at']);
            $table->index(['prize_game_id', 'played_at']);
        });

        foreach (DB::table('subscription_plans')->get(['id', 'features']) as $plan) {
            $features = json_decode((string) $plan->features, true) ?: [];
            if (in_array('campaigns', $features, true) && ! in_array('games', $features, true)) {
                DB::table('subscription_plans')->where('id', $plan->id)->update(['features' => json_encode([...$features, 'games'])]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('prize_plays');
        Schema::dropIfExists('prize_game_prizes');
        Schema::dropIfExists('prize_games');
    }
};
