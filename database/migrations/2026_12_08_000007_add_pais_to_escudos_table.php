<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * País (columna G de la pestaña Escudos) y posición de la fila en la hoja,
     * para ordenar las ligas como están en la hoja.
     */
    public function up(): void
    {
        Schema::table('escudos', function (Blueprint $table) {
            $table->string('pais', 80)->nullable()->after('competiciones');
            $table->unsignedInteger('orden')->nullable()->after('pais');
        });
    }

    public function down(): void
    {
        Schema::table('escudos', function (Blueprint $table) {
            $table->dropColumn(['pais', 'orden']);
        });
    }
};
