<?php

namespace App\Services\Partidos;

use DateTimeImmutable;

/**
 * Convierte una fila de la hoja (columnas A a Z) en los atributos de un Partido.
 *
 * Es una clase sin dependencias de Laravel a propósito: así se puede probar sola
 * y deja claro qué columna de la hoja va a cada campo.
 */
final class FilaHoja
{
    /** Columna de la hoja => campo de la tabla "partidos". */
    public const COLUMNAS = [
        0 => 'fecha_visto',      // A Fecha visto
        1 => 'fecha_partido',    // B Fecha partido
        2 => 'temporada',        // C Temporada (fórmula)
        3 => 'categoria',        // D
        4 => 'competicion',      // E
        5 => 'grupo',            // F
        6 => 'fase',             // G
        7 => 'ronda',            // H Ronda / Jornada
        8 => 'ida_vuelta',       // I
        9 => 'local',            // J
        10 => 'goles_local',     // K GL
        11 => 'goles_visitante', // L GV
        12 => 'visitante',       // M
        // 13 N Resultado: fórmula, se calcula aquí
        14 => 'desenlace',       // O
        15 => 'penaltis',        // P
        16 => 'ganador',         // Q (fórmula)
        17 => 'tipo',            // R (fórmula)
        18 => 'donde',           // S Dónde lo vi
        19 => 'medio',           // T
        20 => 'estadio',         // U
        21 => 'visionado',       // V (fórmula)
        22 => 'veces_visto',     // W (fórmula)
        23 => 'valoracion',      // X
        24 => 'observaciones',   // Y
        25 => 'informe',         // Z
    ];

    private const ENTEROS = ['goles_local', 'goles_visitante', 'visionado', 'veces_visto', 'valoracion'];

    private const FECHAS = ['fecha_visto', 'fecha_partido'];

    /**
     * @param  array<int, mixed>  $fila  valores de la fila tal como los devuelve la API
     * @return array<string, mixed>|null  null si la fila está vacía o es la de ejemplo
     */
    public static function aAtributos(array $fila, string $seccion, int $numeroFila): ?array
    {
        $a = ['seccion' => $seccion, 'fila' => $numeroFila];

        foreach (self::COLUMNAS as $i => $campo) {
            $valor = $fila[$i] ?? null;
            $valor = is_string($valor) ? trim($valor) : $valor;
            if ($valor === '' || $valor === '—') {
                $valor = null;
            }

            if (in_array($campo, self::FECHAS, true)) {
                $valor = self::fecha($valor);
            } elseif (in_array($campo, self::ENTEROS, true)) {
                $valor = is_numeric($valor) ? (int) $valor : null;
            } elseif ($valor !== null) {
                $valor = (string) $valor;
            }

            $a[$campo] = $valor;
        }

        $vacia = empty($a['local']) || empty($a['visitante']) || empty($a['competicion']);
        $ejemplo = str_contains(mb_strtoupper((string) $a['observaciones']), 'FILA DE EJEMPLO');

        if ($vacia || $ejemplo || ($a['fecha_partido'] === null && $a['fecha_visto'] === null)) {
            return null;
        }

        $a['fecha_partido'] ??= $a['fecha_visto'];
        // El log se ordena por el día en que viste el partido; si falta, se usa el del partido.
        $a['fecha_visto'] ??= $a['fecha_partido'];

        return $a;
    }

    /**
     * Acepta "dd/mm/aaaa" (valor formateado) o un número de serie de hoja de cálculo.
     */
    public static function fecha(mixed $valor): ?string
    {
        if ($valor === null || $valor === '') {
            return null;
        }
        if (is_numeric($valor)) {
            return (new DateTimeImmutable('1899-12-30'))->modify('+'.(int) $valor.' days')->format('Y-m-d');
        }
        if (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})$#', (string) $valor, $m)) {
            return checkdate((int) $m[2], (int) $m[1], (int) $m[3])
                ? sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1])
                : null;
        }
        if (preg_match('#^\d{4}-\d{2}-\d{2}$#', (string) $valor)) {
            return (string) $valor;
        }

        return null;
    }
}
