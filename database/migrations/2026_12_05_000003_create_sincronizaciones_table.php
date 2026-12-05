<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Historial de lecturas de la hoja: cuándo, de dónde y cuántos partidos.
     */
    public function up(): void
    {
        Schema::create('sincronizaciones', function (Blueprint $table) {
            $table->id();
            $table->string('origen', 20);      // google | copia
            $table->boolean('correcta');
            $table->unsignedInteger('partidos')->default(0);
            $table->text('mensaje')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sincronizaciones');
    }
};
