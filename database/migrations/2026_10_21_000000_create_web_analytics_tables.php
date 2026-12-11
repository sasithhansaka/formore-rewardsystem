<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Analítica propia del sitio público (sin cookies ni terceros). No se guarda la IP: el visitante es un hash que
| cambia cada día. Las fechas se guardan en UTC y se muestran en America/Tegucigalpa.
|  - analytics_page_views: una fila por página vista.
|  - analytics_events:     clics de contacto y enlaces externos (WhatsApp, teléfono, correo, otros sitios).
|  - analytics_clicks:     mapa de calor: selector del elemento + punto relativo (milésimas) y coordenadas de respaldo.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analytics_page_views', function (Blueprint $table) {
            $table->id();
            $table->char('uid', 16)->nullable()->index();          // lo genera el navegador para cerrar la visita
            $table->string('path', 255)->index();
            $table->string('title', 255)->nullable();
            $table->string('referrer', 120)->nullable();            // solo el dominio, sin www
            $table->string('device', 10);                           // desktop|tablet|mobile
            $table->char('country', 2)->nullable();                 // CF-IPCountry
            $table->string('browser', 20)->nullable();
            $table->string('os', 20)->nullable();
            $table->string('lang', 10)->nullable();
            $table->string('utm_source', 60)->nullable();
            $table->string('utm_medium', 60)->nullable();
            $table->string('utm_campaign', 80)->nullable();
            $table->unsignedSmallInteger('duration')->nullable();   // segundos
            $table->unsignedTinyInteger('scroll')->nullable();      // % de la página
            $table->unsignedSmallInteger('clicks')->default(0);     // clics del mapa guardados (tope por visita)
            $table->char('visitor', 16)->index();                   // hash diario, sin IP
            $table->timestamp('created_at')->useCurrent()->index();
        });

        Schema::create('analytics_events', function (Blueprint $table) {
            $table->id();
            $table->string('name', 30);
            $table->string('label', 160)->nullable();
            $table->string('path', 255)->nullable();
            $table->char('visitor', 16);
            $table->timestamp('created_at')->useCurrent()->index();
        });

        Schema::create('analytics_clicks', function (Blueprint $table) {
            $table->id();
            $table->string('path', 255);
            $table->string('device', 10);
            $table->string('selector', 255)->nullable();
            $table->string('label', 80)->nullable();                // texto visible del elemento, nunca lo escrito
            $table->unsignedSmallInteger('ox')->nullable();         // milésimas del ancho del elemento
            $table->unsignedSmallInteger('oy')->nullable();         // milésimas del alto del elemento
            $table->unsignedSmallInteger('x');                      // milésimas del ancho de la página
            $table->unsignedMediumInteger('y');                     // px desde arriba de la página
            $table->timestamp('created_at')->useCurrent()->index();
            $table->index(['path', 'device', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analytics_clicks');
        Schema::dropIfExists('analytics_events');
        Schema::dropIfExists('analytics_page_views');
    }
};
