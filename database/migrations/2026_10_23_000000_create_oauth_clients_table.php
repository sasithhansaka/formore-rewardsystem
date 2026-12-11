<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * OAuth 2.1 para el servidor MCP. Cada aprobación del comercio es una fila de api_keys (misma autenticación, alcances,
 * aislamiento y revocación): key_hash es el token de acceso vigente (1 h) y refresh_hash el de renovación; ambos rotan.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Aplicaciones registradas por registro dinámico (RFC 7591). Sin empresa: el comercio elige al aprobar.
        Schema::create('oauth_clients', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name', 100);
            $table->json('redirect_uris');
            $table->char('secret_hash', 64)->nullable(); // solo clientes confidenciales
            $table->timestamps();
        });

        Schema::table('api_keys', function (Blueprint $table) {
            $table->uuid('oauth_client_id')->nullable()->index();
            $table->char('refresh_hash', 64)->nullable()->unique();
            $table->char('previous_refresh_hash', 64)->nullable()->index(); // detecta un token de renovación reutilizado
            $table->timestamp('access_expires_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('api_keys', function (Blueprint $table) {
            $table->dropIndex(['oauth_client_id']);
            $table->dropUnique(['refresh_hash']);
            $table->dropIndex(['previous_refresh_hash']);
            $table->dropColumn(['oauth_client_id', 'refresh_hash', 'previous_refresh_hash', 'access_expires_at']);
        });
        Schema::dropIfExists('oauth_clients');
    }
};
