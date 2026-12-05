<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Un escudo puede venir de dos sitios: un archivo subido desde la web (ruta)
     * o un enlace apuntado en la pestaña Escudos de la hoja (url_externa).
     * Si hay los dos, manda el archivo subido.
     */
    public function up(): void
    {
        Schema::table('escudos', function (Blueprint $table) {
            $table->string('ruta')->nullable()->change();
            $table->string('url_externa', 1000)->nullable()->after('ruta');
        });
    }

    public function down(): void
    {
        Schema::table('escudos', function (Blueprint $table) {
            $table->dropColumn('url_externa');
        });
    }
};
