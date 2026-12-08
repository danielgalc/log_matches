<?php

namespace App\Http\Controllers;

use App\Models\Escudo;
use App\Models\Partido;
use App\Support\PartidoVista;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PartidoController extends Controller
{
    private const POR_PAGINA = 15;

    /**
     * Listado con filtros y paginación.
     *
     * Los filtros viajan en la URL (?q=xerez&comp[]=Copa del Rey&page=2), así
     * se pueden guardar en favoritos y el botón «atrás» del navegador funciona.
     */
    public function index(Request $request): Response
    {
        $filtros = $request->validate([
            'seccion' => ['nullable', 'in:masculino,femenino'],
            'q' => ['nullable', 'string', 'max:80'],
            'comp' => ['nullable', 'array'],
            'comp.*' => ['string', 'max:120'],
            'donde' => ['nullable', 'string', 'max:40'],
            'mes' => ['nullable', 'regex:/^\d{4}-\d{2}$/'],
            'orden' => ['nullable', 'in:recientes,antiguos'],
        ]);
        $filtros['seccion'] ??= 'masculino';
        $filtros['orden'] ??= 'recientes';

        $escudos = Escudo::mapa();
        $direccion = $filtros['orden'] === 'antiguos' ? 'asc' : 'desc';

        $partidos = Partido::filtrar($filtros)
            // El log va por el día en que viste cada partido, no por el día en que se jugó.
            ->orderBy('fecha_visto', $direccion)
            ->orderBy('fecha_partido', $direccion)
            ->orderBy('fila', $direccion)
            ->paginate(self::POR_PAGINA)
            ->withQueryString()
            ->through(fn (Partido $p) => PartidoVista::de($p, $escudos));

        $seccion = fn () => Partido::where('seccion', $filtros['seccion']);

        return Inertia::render('Partidos/Index', [
            'partidos' => $partidos,
            'filtros' => $filtros,
            'opciones' => [
                'competiciones' => $seccion()
                    ->selectRaw('competicion as nombre, count(*) as total')
                    ->groupBy('competicion')
                    ->orderByDesc('total')
                    ->get()
                    ->map(fn ($c) => [
                        'nombre' => $c->nombre,
                        'total' => (int) $c->total,
                        'abreviatura' => PartidoVista::abreviatura($c->nombre),
                        'escudo' => $escudos[Escudo::COMPETICION.':'.Escudo::slugDe($c->nombre)] ?? null,
                    ]),
                'donde' => $seccion()
                    ->whereNotNull('donde')
                    ->selectRaw('donde as nombre, count(*) as total')
                    ->groupBy('donde')
                    ->orderByDesc('total')
                    ->get(),
                'meses' => $seccion()
                    ->pluck('fecha_visto')
                    ->map(fn ($f) => substr((string) $f, 0, 7))
                    ->unique()
                    ->sortDesc()
                    ->values(),
            ],
            'resumen' => $this->resumen($seccion()),
            'secciones' => [
                'masculino' => Partido::where('seccion', 'masculino')->count(),
                'femenino' => Partido::where('seccion', 'femenino')->count(),
            ],
        ]);
    }

    /**
     * Ficha de un partido: datos, notas, cara a cara y últimos partidos de cada equipo.
     */
    public function show(Partido $partido): Response
    {
        $escudos = Escudo::mapa();
        $vista = fn (Partido $p) => PartidoVista::de($p, $escudos);

        $caraACara = Partido::where('seccion', $partido->seccion)
            ->whereKeyNot($partido->id)
            ->where(fn (Builder $q) => $q
                ->where(fn (Builder $w) => $w->where('local', $partido->local)->where('visitante', $partido->visitante))
                ->orWhere(fn (Builder $w) => $w->where('local', $partido->visitante)->where('visitante', $partido->local)))
            ->orderByDesc('fecha_partido')
            ->get()
            ->map($vista);

        $ultimos = fn (string $equipo) => Partido::where('seccion', $partido->seccion)
            ->whereKeyNot($partido->id)
            ->where(fn (Builder $q) => $q->where('local', $equipo)->orWhere('visitante', $equipo))
            ->orderByDesc('fecha_partido')
            ->limit(5)
            ->get()
            ->map($vista);

        return Inertia::render('Partidos/Show', [
            'partido' => $vista($partido),
            'caraACara' => $caraACara,
            'ultimosLocal' => $ultimos($partido->local),
            'ultimosVisitante' => $ultimos($partido->visitante),
            'vistasEquipo' => [
                'local' => Partido::where('seccion', $partido->seccion)->where(fn ($q) => $q->where('local', $partido->local)->orWhere('visitante', $partido->local))->count(),
                'visitante' => Partido::where('seccion', $partido->seccion)->where(fn ($q) => $q->where('local', $partido->visitante)->orWhere('visitante', $partido->visitante))->count(),
            ],
        ]);
    }

    /**
     * Cifras de la línea de resumen de arriba.
     *
     * @return array<string, int|string|null>
     */
    private function resumen(Builder $q): array
    {
        $todos = (clone $q)->get(['local', 'visitante', 'competicion', 'donde', 'goles_local', 'goles_visitante', 'fecha_partido']);

        $equipos = $todos->flatMap(fn ($p) => [$p->local, $p->visitante])->countBy()->sortDesc();

        return [
            'partidos' => $todos->count(),
            'estadio' => $todos->where('donde', 'Estadio')->count(),
            'goles' => (int) $todos->sum(fn ($p) => ($p->goles_local ?? 0) + ($p->goles_visitante ?? 0)),
            'competiciones' => $todos->pluck('competicion')->unique()->count(),
            'equipoMasVisto' => $equipos->keys()->first(),
            'vecesEquipoMasVisto' => $equipos->first(),
        ];
    }
}
