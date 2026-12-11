<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Idioma elegido con el selector (null = el de la plataforma).
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->string('locale', 10)->nullable()->after('email'));
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('locale'));
    }
};
