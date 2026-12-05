<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Partido extends Model
{
    protected $table = 'partidos';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'fecha_visto' => 'date',
            'fecha_partido' => 'date',
            'goles_local' => 'integer',
            'goles_visitante' => 'integer',
            'valoracion' => 'integer',
        ];
    }

    /**
     * Aplica los filtros del listado (llegan por la URL: ?q=...&comp[]=...).
     */
    public function scopeFiltrar(Builder $query, array $f): Builder
    {
        return $query
            ->where('seccion', $f['seccion'] ?? 'masculino')
            ->when($f['q'] ?? null, function (Builder $q, string $texto) {
                $q->where(fn (Builder $w) => $w
                    ->where('local', 'like', "%{$texto}%")
                    ->orWhere('visitante', 'like', "%{$texto}%"));
            })
            ->when($f['comp'] ?? [], fn (Builder $q, array $comps) => $q->whereIn('competicion', $comps))
            ->when($f['donde'] ?? null, fn (Builder $q, string $donde) => $q->where('donde', $donde))
            ->when($f['mes'] ?? null, function (Builder $q, string $mes) {
                [$anio, $m] = explode('-', $mes);
                $q->whereYear('fecha_partido', (int) $anio)->whereMonth('fecha_partido', (int) $m);
            });
    }

    public function tieneResultado(): bool
    {
        return $this->goles_local !== null && $this->goles_visitante !== null;
    }

    /**
     * Quién ganó: 'local', 'visitante', 'empate' o null si aún no hay resultado.
     * Si hubo penaltis, manda la columna Ganador de la hoja.
     */
    public function resultado(): ?string
    {
        if (! $this->tieneResultado()) {
            return null;
        }
        if ($this->goles_local !== $this->goles_visitante) {
            return $this->goles_local > $this->goles_visitante ? 'local' : 'visitante';
        }
        return match ($this->ganador) {
            $this->local => 'local',
            $this->visitante => 'visitante',
            default => 'empate',
        };
    }

    public function esDiferido(): bool
    {
        return $this->medio === 'Grabación / vídeo' || str_contains(mb_strtolower((string) $this->observaciones), 'diferido');
    }
}
