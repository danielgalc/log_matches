<?php

namespace App\Services\Partidos;

use App\Models\Escudo;

/**
 * Lee la pestaña Escudos de la hoja (Tipo | Nombre | URL del escudo)
 * y guarda los enlaces en la tabla escudos.
 *
 * Los archivos subidos desde la web no se tocan: si un equipo tiene archivo
 * y enlace, la web usa el archivo.
 */
final class EscudosHoja
{
    /**
     * Convierte las filas en [tipo, nombre, url], descartando las incompletas.
     *
     * @param  array<int, array<int, mixed>>  $filas  incluida la cabecera
     * @return array<int, array{tipo: string, nombre: string, url: string}>
     */
    public static function leer(array $filas): array
    {
        $escudos = [];

        foreach (array_slice($filas, 1) as $fila) {
            $tipo = match (mb_strtolower(trim((string) ($fila[0] ?? '')))) {
                'equipo' => Escudo::EQUIPO,
                'competición', 'competicion' => Escudo::COMPETICION,
                default => null,
            };
            $nombre = trim((string) ($fila[1] ?? ''));
            $url = trim((string) ($fila[2] ?? ''));

            if ($tipo && $nombre !== '' && preg_match('#^https?://\S+$#i', $url)) {
                $escudos[] = ['tipo' => $tipo, 'nombre' => $nombre, 'url' => $url];
            }
        }

        return $escudos;
    }

    /**
     * @param  array<int, array{tipo: string, nombre: string, url: string}>  $escudos
     * @return int escudos con enlace después de guardar
     */
    public static function guardar(array $escudos): int
    {
        $vistos = [];

        foreach ($escudos as $e) {
            $slug = Escudo::slugDe($e['nombre']);
            $vistos[] = "{$e['tipo']}:{$slug}";

            Escudo::updateOrCreate(
                ['tipo' => $e['tipo'], 'slug' => $slug],
                ['nombre' => $e['nombre'], 'url_externa' => $e['url']],
            );
        }

        // Si borras un enlace de la hoja, se quita también aquí.
        Escudo::whereNotNull('url_externa')->get()
            ->reject(fn (Escudo $e) => in_array("{$e->tipo}:{$e->slug}", $vistos, true))
            ->each(fn (Escudo $e) => $e->ruta ? $e->update(['url_externa' => null]) : $e->delete());

        return count($vistos);
    }
}
