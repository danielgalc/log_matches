<?php

namespace App\Http\Controllers;

use App\Models\Escudo;
use App\Models\Partido;
use App\Support\DescargaImagen;
use App\Support\PartidoVista;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

class EscudoController extends Controller
{
    /**
     * Equipos y competiciones del log y de la pestaña Escudos de la hoja,
     * con su escudo si ya lo tienen.
     */
    public function index(): Response
    {
        // "tipo:slug" => Escudo
        $escudos = Escudo::all()->keyBy(fn (Escudo $e) => "{$e->tipo}:{$e->slug}");
        $de = fn (string $tipo, string $nombre) => $escudos->get($tipo.':'.Escudo::slugDe($nombre));

        // Cuántas veces aparece cada equipo en el log.
        $veces = Partido::query()->get(['local', 'visitante'])
            ->flatMap(fn ($p) => [$p->local, $p->visitante])
            ->countBy();
        $vecesPorSlug = $veces->groupBy(fn ($v, $n) => Escudo::slugDe($n), preserveKeys: true)->map->sum();

        // Nombres del log + nombres de la pestaña Escudos (sin repetir el mismo equipo).
        $nombres = $veces->keys()
            ->merge($escudos->where('tipo', Escudo::EQUIPO)->pluck('nombre'))
            ->unique(fn ($n) => Escudo::slugDe($n));

        $equipos = $nombres
            ->map(function (string $nombre) use ($de, $vecesPorSlug) {
                $e = $de(Escudo::EQUIPO, $nombre);

                return [
                    'nombre' => $nombre,
                    'veces' => (int) $vecesPorSlug->get(Escudo::slugDe($nombre), 0),
                    'competiciones' => $e?->competiciones ? array_map('trim', explode(';', $e->competiciones)) : [],
                    'escudo' => $e?->url(),
                    'origen' => $e?->origen(),
                    'escudoId' => $e?->id,
                    // Enlace que se muestra en «Pegar enlace»: el que pegaste aquí o, si no, el de la hoja.
                    'enlace' => $e?->url_origen ?? $e?->url_externa,
                ];
            })
            ->sortBy(fn ($e) => Str::ascii(mb_strtolower($e['nombre'])))
            ->values();

        $vecesComp = Partido::query()
            ->selectRaw('competicion as nombre, count(*) as veces')
            ->groupBy('competicion')
            ->pluck('veces', 'nombre');

        $competiciones = $vecesComp->keys()
            ->merge($escudos->where('tipo', Escudo::COMPETICION)->pluck('nombre'))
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
                ];
            })
            ->sortBy(fn ($c) => Str::ascii(mb_strtolower($c['nombre'])))
            ->values();

        return Inertia::render('Escudos/Index', [
            'equipos' => $equipos,
            'competiciones' => $competiciones,
            // Opciones del filtro: todas las competiciones que aparecen en la columna F.
            'filtroCompeticiones' => $equipos->pluck('competiciones')->flatten()->unique()
                ->sortBy(fn ($c) => Str::ascii(mb_strtolower($c)))->values(),
        ]);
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
