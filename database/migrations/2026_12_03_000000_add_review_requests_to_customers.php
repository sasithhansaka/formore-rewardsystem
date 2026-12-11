<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Reseñas de Google: cuándo se le pidió la reseña a cada cliente (una sola vez) y cuándo tocó el enlace. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->timestamp('review_requested_at')->nullable()->after('marketing_whatsapp');
            $table->timestamp('review_clicked_at')->nullable()->after('review_requested_at');
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(['review_requested_at', 'review_clicked_at']);
        });
    }
};
