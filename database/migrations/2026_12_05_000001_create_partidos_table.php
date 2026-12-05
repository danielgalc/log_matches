<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Una fila por visionado, igual que en la hoja (columnas A a Z).
     */
    public function up(): void
    {
        Schema::create('partidos', function (Blueprint $table) {
            $table->id();
            $table->string('seccion', 12)->index();          // masculino | femenino
            $table->unsignedInteger('fila');                  // fila de la hoja, para localizarlo
            $table->date('fecha_visto')->nullable();
            $table->date('fecha_partido')->nullable()->index();
            $table->string('temporada', 9)->nullable();
            $table->string('categoria')->nullable();
            $table->string('competicion')->index();
            $table->string('grupo')->nullable();
            $table->string('fase')->nullable();
            $table->string('ronda')->nullable();
            $table->string('ida_vuelta')->nullable();
            $table->string('local');
            $table->unsignedTinyInteger('goles_local')->nullable();
            $table->unsignedTinyInteger('goles_visitante')->nullable();
            $table->string('visitante');
            $table->string('desenlace')->nullable();
            $table->string('penaltis')->nullable();
            $table->string('ganador')->nullable();
            $table->string('tipo')->nullable();
            $table->string('donde')->nullable();
            $table->string('medio')->nullable();
            $table->string('estadio')->nullable();
            $table->unsignedSmallInteger('visionado')->nullable();
            $table->unsignedSmallInteger('veces_visto')->nullable();
            $table->unsignedTinyInteger('valoracion')->nullable();
            $table->text('observaciones')->nullable();
            $table->string('informe', 1000)->nullable();
            $table->timestamps();

            $table->unique(['seccion', 'fila']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partidos');
    }
};
