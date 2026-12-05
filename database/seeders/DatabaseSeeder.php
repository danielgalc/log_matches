<?php

namespace Database\Seeders;

use App\Services\Partidos\Sincronizador;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Carga la copia del log para que la web tenga datos desde el primer momento.
     */
    public function run(Sincronizador $sincronizador): void
    {
        $s = $sincronizador->desdeCopia();
        $this->command?->info("Copia del log importada: {$s->partidos} partidos.");
    }
}
