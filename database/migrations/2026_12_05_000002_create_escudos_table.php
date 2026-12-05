<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Escudos de equipos y logos de competiciones subidos desde la web.
     */
    public function up(): void
    {
        Schema::create('escudos', function (Blueprint $table) {
            $table->id();
            $table->string('tipo', 12);       // equipo | competicion
            $table->string('nombre');
            $table->string('slug');
            $table->string('ruta');           // ruta en el disco "public"
            $table->timestamps();

            $table->unique(['tipo', 'slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('escudos');
    }
};
