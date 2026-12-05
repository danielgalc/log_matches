<?php

namespace App\Support;

use App\Models\Escudo;
use App\Models\Partido;
use Illuminate\Support\Str;

/**
 * Prepara un Partido para enviarlo a React como "prop".
 *
 * Inertia convierte en JSON lo que le pasamos; aquí decidimos qué campos
 * viajan y con qué forma, para no mandar la fila entera de la base de datos.
 */
final class PartidoVista
{
    /** Abreviaturas cortas para las insignias de competición. */
    private const ABREVIATURAS = [
        'Segunda Federación' => '2ªF',
        'Primera Federación' => '1ªF',
        'Tercera Federación' => '3ªF',
        'Primera Andaluza' => '1ªA',
        'División de Honor Andaluza' => 'DH',
        'Copa del Rey' => 'Copa',
        'LaLiga Hypermotion' => 'LL2',
        'LaLiga EA Sports' => 'LL1',
        'Premier League' => 'PL',
        'Serie A' => 'SA',
        'Lliga Comunitat Juvenil' => 'LCJ',
        'Amistoso (clubes)' => 'Am',
        'Amistoso (selecciones)' => 'Am',
    ];

    public static function abreviatura(string $competicion): string
    {
        return self::ABREVIATURAS[$competicion]
            ?? Str::of($competicion)->explode(' ')->filter()->map(fn ($p) => mb_substr($p, 0, 1))->take(3)->implode('');
    }

    /**
     * @param  array<string, string>  $escudos  mapa de Escudo::mapa()
     * @return array<string, mixed>
     */
    public static function de(Partido $p, array $escudos): array
    {
        $escudo = fn (string $tipo, ?string $nombre) => $nombre ? ($escudos["{$tipo}:".Escudo::slugDe($nombre)] ?? null) : null;

        return [
            'id' => $p->id,
            'fecha' => $p->fecha_partido?->toDateString(),
            'fechaVisto' => $p->fecha_visto?->toDateString(),
            'competicion' => $p->competicion,
            'abreviatura' => self::abreviatura($p->competicion),
            'escudoCompeticion' => $escudo(Escudo::COMPETICION, $p->competicion),
            'categoria' => $p->categoria,
            'grupo' => $p->grupo,
            'fase' => $p->fase,
            'ronda' => $p->ronda,
            'local' => $p->local,
            'visitante' => $p->visitante,
            'escudoLocal' => $escudo(Escudo::EQUIPO, $p->local),
            'escudoVisitante' => $escudo(Escudo::EQUIPO, $p->visitante),
            'golesLocal' => $p->goles_local,
            'golesVisitante' => $p->goles_visitante,
            'resultado' => $p->resultado(),
            'desenlace' => $p->desenlace,
            'penaltis' => $p->penaltis,
            'donde' => $p->donde,
            'medio' => $p->medio,
            'diferido' => $p->esDiferido(),
            'estadio' => $p->estadio,
            'valoracion' => $p->valoracion,
            'observaciones' => $p->observaciones,
            'informe' => $p->informe,
        ];
    }
}
