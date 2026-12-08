<?php

namespace App\Http\Controllers;

use App\Models\Escudo;
use App\Models\Partido;
use App\Support\DescargaImagen;
use App\Support\PartidoVista;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

class EscudoController extends Controller
{
    /** Valor de la columna País para las competiciones europeas. */
    private const EUROPA = 'Europa';

    /**
     * Equipos y competiciones del log y de la pestaña Escudos de la hoja,
     * con su escudo si ya lo tienen, y el árbol de países y ligas del menú.
     */
    public function index(): Response
    {
        // "tipo:slug" => Escudo
        $escudos = Escudo::all()->keyBy(fn (Escudo $e) => "{$e->tipo}:{$e->slug}");
        $de = fn (string $tipo, string $nombre) => $escudos->get($tipo.':'.Escudo::slugDe($nombre));

        // País y fila de cada competición de la hoja, por su nombre base:
        // «Segunda Federación (Grupo IV)» cuenta como «Segunda Federación».
        $compsHoja = $escudos->where('tipo', Escudo::COMPETICION);
        $paisComp = $compsHoja->mapWithKeys(fn (Escudo $e) => [self::claveBase($e->nombre) => (string) $e->pais]);
        $ordenComp = $compsHoja->mapWithKeys(fn (Escudo $e) => [self::claveBase($e->nombre) => $e->orden]);
        // null = la competición no está en la hoja; '' = está, pero sin país (amistosos).
        $paisDe = fn (string $comp) => $paisComp->get(self::claveBase($comp));

        // Cuántas veces aparece cada equipo en el log y en qué competiciones.
        $partidos = Partido::query()->get(['local', 'visitante', 'competicion']);
        $veces = $partidos->flatMap(fn ($p) => [$p->local, $p->visitante])->countBy();
        $vecesPorSlug = $veces->groupBy(fn ($v, $n) => Escudo::slugDe($n), preserveKeys: true)->map->sum();
        $compsLog = $partidos
            ->flatMap(fn ($p) => [[$p->local, $p->competicion], [$p->visitante, $p->competicion]])
            ->groupBy(fn ($par) => Escudo::slugDe($par[0]))
            ->map(fn ($pares) => $pares->pluck(1)->filter()->unique()->values()->all());

        // Nombres del log + nombres de la pestaña Escudos (sin repetir el mismo equipo).
        $nombres = $veces->keys()
            ->merge($escudos->where('tipo', Escudo::EQUIPO)->pluck('nombre'))
            ->unique(fn ($n) => Escudo::slugDe($n));

        $equipos = $nombres
            ->map(function (string $nombre) use ($de, $vecesPorSlug, $paisDe, $compsLog) {
                $e = $de(Escudo::EQUIPO, $nombre);
                $slug = Escudo::slugDe($nombre);
                $competiciones = $e?->competiciones ? array_values(array_filter(array_map('trim', explode(';', $e->competiciones)))) : [];

                // Ligas: competiciones de la columna F que no son europeas ni de país vacío.
                $ligas = array_values(array_filter($competiciones, fn ($c) => ! in_array($paisDe($c), [self::EUROPA, ''], true)));
                $europeas = array_values(array_filter($competiciones, fn ($c) => $paisDe($c) === self::EUROPA));

                // País: el de la columna G; si está vacía, el de su liga; si no, el de
                // alguna competición en la que lo hayas visto.
                $pais = $e?->pais;
                foreach ([...$ligas, ...($compsLog->get($slug) ?? [])] as $c) {
                    if ($pais) {
                        break;
                    }
                    $candidato = $paisDe($c);
                    $pais = $candidato !== self::EUROPA ? ($candidato ?: null) : null;
                }

                return [
                    'nombre' => $nombre,
                    'veces' => (int) $vecesPorSlug->get($slug, 0),
                    'competiciones' => $competiciones,
                    'pais' => $pais,
                    'ligas' => $ligas,
                    'europeas' => $europeas,
                    'escudo' => $e?->url(),
                    'origen' => $e?->origen(),
                    'escudoId' => $e?->id,
                    // Enlace que se muestra en «Pegar enlace»: el que pegaste aquí o, si no, el de la hoja.
                    'enlace' => $e?->url_origen ?? $e?->url_externa,
                ];
            })
            ->sortBy(fn ($e) => self::ordenTexto($e['nombre']))
            ->values();

        $vecesComp = $partidos->countBy('competicion');

        $competiciones = $vecesComp->keys()
            ->merge($compsHoja->pluck('nombre'))
            ->filter(fn ($n) => $n !== '')
            ->unique(fn ($n) => Escudo::slugDe($n))
            ->map(function (string $nombre) use ($de, $vecesComp) {
                $e = $de(Escudo::COMPETICION, $nombre);

                return [
                    'nombre' => $nombre,
                    'veces' => (int) $vecesComp->get($nombre, 0),
                    'abreviatura' => PartidoVista::abreviatura($nombre),
                    'escudo' => $e?->url(),
                    'origen' => $e?->origen(),
                    'escudoId' => $e?->id,
                    'enlace' => $e?->url_origen ?? $e?->url_externa,
                    'orden' => $e?->orden,
                ];
            })
            // Primero en el orden de la hoja; las que solo están en el log, al final.
            ->sortBy(fn ($c) => [$c['orden'] ?? PHP_INT_MAX, self::ordenTexto($c['nombre'])])
            ->values();

        // Una liga del menú, con el escudo de su competición base.
        $liga = function (string $nombre) use ($de, $ordenComp) {
            $base = self::base($nombre);

            return [
                'nombre' => $nombre,
                'competicion' => $base,
                'abreviatura' => PartidoVista::abreviatura($base),
                'escudo' => $de(Escudo::COMPETICION, $base)?->url(),
                'orden' => [$ordenComp->get(self::claveBase($nombre)) ?? PHP_INT_MAX, self::ordenTexto($nombre)],
            ];
        };
        $ordenar = fn ($ligas) => collect($ligas)->unique()->map($liga)->sortBy('orden')->map(fn ($l) => Arr::except($l, 'orden'))->values();

        // España primero; luego por orden alfabético; los equipos sin país, al final.
        $paises = $equipos->groupBy(fn ($e) => $e['pais'] ?? '')
            ->map(fn ($grupo, $pais) => [
                'nombre' => $pais !== '' ? $pais : null,
                'ligas' => $ordenar($grupo->pluck('ligas')->flatten()),
                'hayOtros' => $grupo->contains(fn ($e) => $e['ligas'] === []),
            ])
            ->sortBy(fn ($p) => match ($p['nombre']) {
                'España' => '0',
                null => '2',
                default => '1'.self::ordenTexto($p['nombre']),
            })
            ->values();

        return Inertia::render('Escudos/Index', [
            'equipos' => $equipos,
            'competiciones' => $competiciones,
            'paises' => $paises,
            'europa' => $ordenar($equipos->pluck('europeas')->flatten()),
        ]);
    }

    /** «Segunda Federación (Grupo IV)» → «Segunda Federación». */
    private static function base(string $competicion): string
    {
        return trim(preg_replace('/\s*\([^)]*\)\s*$/u', '', $competicion)) ?: $competicion;
    }

    private static function claveBase(string $competicion): string
    {
        return Escudo::slugDe(self::base($competicion));
    }

    /** Para ordenar sin que las tildes manden «Á» al final. */
    private static function ordenTexto(string $texto): string
    {
        return Str::ascii(mb_strtolower($texto));
    }

    /**
     * Guarda un escudo a partir de un archivo subido o de un enlace pegado.
     *
     * Con un enlace, Laravel descarga la imagen y la guarda en local, igual que
     * un archivo subido. Así no depende de que la otra web siga funcionando
     * ni de que permita enlazar sus imágenes.
     */
    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'tipo' => ['required', 'in:'.Escudo::EQUIPO.','.Escudo::COMPETICION],
            'nombre' => ['required', 'string', 'max:120'],
            'archivo' => ['required_without:url', 'nullable', 'file', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
            'url' => ['required_without:archivo', 'nullable', 'url:http,https', 'max:1000'],
        ], [
            'archivo.mimes' => 'El escudo tiene que ser PNG, JPG, WebP o SVG.',
            'archivo.max' => 'El escudo no puede pasar de 2 MB.',
            'url.url' => 'Pega un enlace que empiece por http:// o https://.',
            'archivo.required_without' => 'Elige un archivo o pega un enlace.',
            'url.required_without' => 'Elige un archivo o pega un enlace.',
        ]);

        $slug = Escudo::slugDe($datos['nombre']);
        $carpeta = "escudos/{$datos['tipo']}";
        $base = "{$slug}-".now()->format('YmdHis');

        if ($request->hasFile('archivo')) {
            $extension = strtolower($request->file('archivo')->getClientOriginalExtension());
            $ruta = $request->file('archivo')->storeAs($carpeta, "{$base}.{$extension}", 'public');
        } else {
            try {
                [$contenido, $extension] = DescargaImagen::desde($datos['url']);
            } catch (RuntimeException $e) {
                return back()->withErrors(['url' => $e->getMessage()]);
            }
            $ruta = "{$carpeta}/{$base}.{$extension}";
            Storage::disk('public')->put($ruta, $contenido);
        }

        $anterior = Escudo::where('tipo', $datos['tipo'])->where('slug', $slug)->first();
        if ($anterior?->ruta && $anterior->ruta !== $ruta) {
            Storage::disk('public')->delete($anterior->ruta);
        }

        Escudo::updateOrCreate(
            ['tipo' => $datos['tipo'], 'slug' => $slug],
            // Con archivo no hay enlace que recordar; con enlace, lo guardamos para mostrarlo.
            ['nombre' => $datos['nombre'], 'ruta' => $ruta, 'url_origen' => $request->hasFile('archivo') ? null : $datos['url']],
        );

        return back()->with('ok', "Escudo de {$datos['nombre']} guardado.");
    }

    /**
     * Quita el archivo subido. Si el equipo tiene enlace en la hoja, vuelve a usar ese.
     */
    public function destroy(Escudo $escudo): RedirectResponse
    {
        if ($escudo->ruta) {
            Storage::disk('public')->delete($escudo->ruta);
        }

        if ($escudo->url_externa) {
            $escudo->update(['ruta' => null]);

            return back()->with('ok', "Archivo quitado. {$escudo->nombre} vuelve a usar el enlace de la hoja.");
        }

        $escudo->delete();

        return back()->with('ok', "Escudo de {$escudo->nombre} quitado.");
    }
}
