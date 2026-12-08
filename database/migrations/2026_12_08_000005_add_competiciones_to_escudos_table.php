<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Competiciones en las que juega cada equipo (columna F de la pestaña Escudos),
     * para poder filtrar la página de escudos por competición.
     */
    public function up(): void
    {
        Schema::table('escudos', function (Blueprint $table) {
            $table->string('competiciones', 500)->nullable()->after('url_externa');
        });
    }

    public function down(): void
    {
        Schema::table('escudos', function (Blueprint $table) {
            $table->dropColumn('competiciones');
        });
    }
};
