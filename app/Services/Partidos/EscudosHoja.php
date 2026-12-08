<?php

namespace App\Services\Partidos;

use App\Models\Escudo;

/**
 * Lee la pestaña Escudos de la hoja
 * (Tipo | Nombre | URL | Vista | Notas | Competiciones | País)
 * y guarda los enlaces en la tabla escudos.
 *
 * Los archivos subidos desde la web no se tocan: si un equipo tiene archivo
 * y enlace, la web usa el archivo.
 */
final class EscudosHoja
{
    /**
     * Convierte las filas (Tipo | Nombre | URL | Vista | Notas | Competiciones | País).
     *
     * Se guardan también los equipos sin enlace: así aparecen en la página
     * Escudos y puedes ponerles uno desde la web. El orden es el número de
     * fila: las ligas de cada país salen en la web en el orden de la hoja.
     *
     * @param  array<int, array<int, mixed>>  $filas  incluida la cabecera
     * @return array<int, array{tipo: string, nombre: string, url: ?string, competiciones: ?string, pais: ?string, orden: int}>
     */
    public static function leer(array $filas): array
    {
        $escudos = [];

        foreach (array_slice($filas, 1) as $i => $fila) {
            $tipo = match (mb_strtolower(trim((string) ($fila[0] ?? '')))) {
                'equipo' => Escudo::EQUIPO,
                'competición', 'competicion' => Escudo::COMPETICION,
                default => null,
            };
            $nombre = trim((string) ($fila[1] ?? ''));
            $url = trim((string) ($fila[2] ?? ''));
            $competiciones = trim((string) ($fila[5] ?? ''));
            $pais = trim((string) ($fila[6] ?? ''));

            if ($tipo && $nombre !== '') {
                $escudos[] = [
                    'tipo' => $tipo,
                    'nombre' => $nombre,
                    'url' => preg_match('#^https?://\S+$#i', $url) ? $url : null,
                    'competiciones' => $competiciones !== '' ? mb_substr($competiciones, 0, 500) : null,
                    'pais' => $pais !== '' ? mb_substr($pais, 0, 80) : null,
                    'orden' => $i + 2, // fila de la hoja (la 1 es la cabecera)
                ];
            }
        }

        return $escudos;
    }

    /**
     * @param  array<int, array{tipo: string, nombre: string, url: ?string, competiciones: ?string, pais: ?string, orden: int}>  $escudos
     * @return int escudos con enlace después de guardar
     */
    public static function guardar(array $escudos): int
    {
        $vistos = [];

        foreach ($escudos as $e) {
            $slug = Escudo::slugDe($e['nombre']);
            $vistos["{$e['tipo']}:{$slug}"] = true;

            Escudo::updateOrCreate(
                ['tipo' => $e['tipo'], 'slug' => $slug],
                [
                    'nombre' => $e['nombre'],
                    'url_externa' => $e['url'],
                    'competiciones' => $e['competiciones'],
                    'pais' => $e['pais'],
                    'orden' => $e['orden'],
                ],
            );
        }

        // Lo que ya no está en la hoja se quita. Si tenía un archivo subido
        // desde la web, se conserva el archivo y se borra solo lo de la hoja.
        Escudo::all()
            ->reject(fn (Escudo $e) => isset($vistos["{$e->tipo}:{$e->slug}"]))
            ->each(fn (Escudo $e) => $e->ruta
                ? $e->update(['url_externa' => null, 'competiciones' => null, 'pais' => null, 'orden' => null])
                : $e->delete());

        return count(array_filter($escudos, fn ($e) => $e['url'] !== null));
    }
}
