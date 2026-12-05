<?php

namespace App\Services\Partidos;

use App\Models\Partido;
use App\Models\Sincronizacion;
use App\Services\GoogleSheets\ClienteGoogleSheets;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * Copia el log de la hoja a la base de datos local.
 *
 * La hoja es la fuente de verdad: en cada sincronización se reemplazan
 * los partidos de cada sección por lo que haya en la hoja en ese momento.
 */
class Sincronizador
{
    /**
     * Lee Masculino y Femenino de Google Sheets.
     */
    public function desdeGoogle(): Sincronizacion
    {
        try {
            $cliente = ClienteGoogleSheets::desdeConfig();
            $hojas = config('services.google_sheets.hojas');

            $filas = [];
            foreach ($hojas as $seccion => $nombreHoja) {
                $filas[$seccion] = $cliente->valores("{$nombreHoja}!A1:Z2000");
            }

            $sincronizacion = $this->guardar($filas, 'google');

            // La pestaña de escudos es opcional: si no existe, se sigue sin ella.
            try {
                $hojaEscudos = config('services.google_sheets.hoja_escudos');
                $enlaces = EscudosHoja::guardar(EscudosHoja::leer($cliente->valores("{$hojaEscudos}!A1:C1000")));
                $sincronizacion->update(['mensaje' => "{$enlaces} escudos enlazados desde la hoja."]);
            } catch (Throwable $e) {
                $sincronizacion->update(['mensaje' => 'No se ha podido leer la pestaña de escudos: '.$e->getMessage()]);
            }

            return $sincronizacion;
        } catch (Throwable $e) {
            return Sincronizacion::create([
                'origen' => 'google',
                'correcta' => false,
                'mensaje' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Carga la copia que viene con el proyecto (database/data/copia-log.json),
     * para tener datos antes de conectar Google.
     */
    public function desdeCopia(?string $ruta = null): Sincronizacion
    {
        $ruta ??= database_path('data/copia-log.json');
        if (! is_file($ruta)) {
            throw new RuntimeException("No existe la copia en {$ruta}.");
        }
        $datos = json_decode((string) file_get_contents($ruta), true, flags: JSON_THROW_ON_ERROR);

        return $this->guardar($datos['hojas'], 'copia');
    }

    /**
     * @param  array<string, array<int, array<int, mixed>>>  $filasPorSeccion
     */
    private function guardar(array $filasPorSeccion, string $origen): Sincronizacion
    {
        $total = 0;

        DB::transaction(function () use ($filasPorSeccion, &$total) {
            foreach ($filasPorSeccion as $seccion => $filas) {
                Partido::where('seccion', $seccion)->delete();

                $ahora = now();
                $registros = [];
                foreach (array_slice($filas, 1, preserve_keys: true) as $i => $fila) {
                    $atributos = FilaHoja::aAtributos($fila, $seccion, $i + 1);
                    if ($atributos !== null) {
                        $registros[] = $atributos + ['created_at' => $ahora, 'updated_at' => $ahora];
                    }
                }

                foreach (array_chunk($registros, 200) as $lote) {
                    Partido::insert($lote);
                }
                $total += count($registros);
            }
        });

        return Sincronizacion::create([
            'origen' => $origen,
            'correcta' => true,
            'partidos' => $total,
        ]);
    }
}
