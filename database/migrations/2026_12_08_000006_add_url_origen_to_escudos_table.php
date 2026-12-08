<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Enlace que pegaste en la web para descargar el escudo, para volver
     * a mostrarlo en el campo «Pegar enlace».
     */
    public function up(): void
    {
        Schema::table('escudos', function (Blueprint $table) {
            $table->string('url_origen', 1000)->nullable()->after('ruta');
        });
    }

    public function down(): void
    {
        Schema::table('escudos', function (Blueprint $table) {
            $table->dropColumn('url_origen');
        });
    }
};
