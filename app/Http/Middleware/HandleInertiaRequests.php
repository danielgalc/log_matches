<?php

namespace App\Http\Middleware;

use App\Models\Sincronizacion;
use Illuminate\Http\Request;
use Inertia\Middleware;

/**
 * Middleware de Inertia: decide qué vista Blade envuelve la app (rootView)
 * y qué datos llegan a TODAS las páginas de React (share).
 */
class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'flash' => [
                'ok' => fn () => $request->session()->get('ok'),
                'error' => fn () => $request->session()->get('error'),
            ],
            'ultimaSincronizacion' => function () {
                $s = Sincronizacion::latest()->first();

                return $s ? [
                    'origen' => $s->origen,
                    'correcta' => $s->correcta,
                    'cuando' => $s->created_at->toIso8601String(),
                    'partidos' => $s->partidos,
                ] : null;
            },
        ];
    }
}
