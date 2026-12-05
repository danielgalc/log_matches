<?php

use App\Services\Partidos\Sincronizador;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('partidos:sincronizar', function (Sincronizador $sincronizador) {
    $s = $sincronizador->desdeGoogle();

    if (! $s->correcta) {
        $this->error($s->mensaje);

        return 1;
    }
    $this->info("Sincronizado: {$s->partidos} partidos desde Google Sheets.");

    return 0;
})->purpose('Copia el log de Google Sheets a la base de datos local');

Artisan::command('partidos:importar-copia', function (Sincronizador $sincronizador) {
    $s = $sincronizador->desdeCopia();
    $this->info("Importados {$s->partidos} partidos desde database/data/copia-log.json.");
})->purpose('Carga la copia del log incluida en el proyecto');

// Con `php artisan schedule:work` abierto, la web se actualiza sola cada 15 minutos.
Schedule::command('partidos:sincronizar')->everyFifteenMinutes()->withoutOverlapping();
