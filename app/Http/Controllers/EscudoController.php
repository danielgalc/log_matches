<?php

namespace App\Http\Controllers;

use App\Models\Escudo;
use App\Models\Partido;
use App\Support\PartidoVista;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class EscudoController extends Controller
{
    /**
     * Todos los equipos y competiciones que aparecen en el log, con su escudo si ya lo tiene.
     */
    public function index(): Response
    {
        // "tipo:slug" => Escudo, para saber qué equipos y competiciones ya tienen el suyo.
        $escudos = Escudo::all()->keyBy(fn (Escudo $e) => "{$e->tipo}:{$e->slug}");
        $de = fn (string $tipo, string $nombre) => $escudos->get($tipo.':'.Escudo::slugDe($nombre));

        $equipos = Partido::query()->get(['local', 'visitante'])
            ->flatMap(fn ($p) => [$p->local, $p->visitante])
            ->countBy()
            ->sortKeys()
            ->map(fn ($veces, $nombre) => [
                'nombre' => $nombre,
                'veces' => $veces,
                'escudo' => $de(Escudo::EQUIPO, $nombre)?->url(),
                'origen' => $de(Escudo::EQUIPO, $nombre)?->origen(),
                'escudoId' => $de(Escudo::EQUIPO, $nombre)?->id,
            ])
            ->values();

        $competiciones = Partido::query()
            ->selectRaw('competicion as nombre, count(*) as veces')
            ->groupBy('competicion')
            ->orderBy('competicion')
            ->get()
            ->map(fn ($c) => [
                'nombre' => $c->nombre,
                'veces' => (int) $c->veces,
                'abreviatura' => PartidoVista::abreviatura($c->nombre),
                'escudo' => $de(Escudo::COMPETICION, $c->nombre)?->url(),
                'origen' => $de(Escudo::COMPETICION, $c->nombre)?->origen(),
                'escudoId' => $de(Escudo::COMPETICION, $c->nombre)?->id,
            ]);

        return Inertia::render('Escudos/Index', [
            'equipos' => $equipos,
            'competiciones' => $competiciones,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'tipo' => ['required', 'in:'.Escudo::EQUIPO.','.Escudo::COMPETICION],
            'nombre' => ['required', 'string', 'max:120'],
            'archivo' => ['required', 'file', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
        ], [
            'archivo.mimes' => 'El escudo tiene que ser PNG, JPG, WebP o SVG.',
            'archivo.max' => 'El escudo no puede pasar de 2 MB.',
        ]);

        $slug = Escudo::slugDe($datos['nombre']);
        $anterior = Escudo::where('tipo', $datos['tipo'])->where('slug', $slug)->first();

        $extension = strtolower($request->file('archivo')->getClientOriginalExtension());
        $ruta = $request->file('archivo')->storeAs(
            "escudos/{$datos['tipo']}",
            "{$slug}-".now()->format('YmdHis').".{$extension}",
            'public',
        );

        if ($anterior?->ruta && $anterior->ruta !== $ruta) {
            Storage::disk('public')->delete($anterior->ruta);
        }

        Escudo::updateOrCreate(
            ['tipo' => $datos['tipo'], 'slug' => $slug],
            ['nombre' => $datos['nombre'], 'ruta' => $ruta],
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
