<?php

namespace App\Http\Controllers;

use App\Services\Partidos\Sincronizador;
use Illuminate\Http\RedirectResponse;

class SincronizacionController extends Controller
{
    /**
     * Botón «Actualizar desde la hoja» de la cabecera.
     */
    public function store(Sincronizador $sincronizador): RedirectResponse
    {
        $s = $sincronizador->desdeGoogle();

        return $s->correcta
            ? back()->with('ok', trim("Log actualizado: {$s->partidos} partidos. {$s->mensaje}"))
            : back()->with('error', "No se ha podido leer la hoja. {$s->mensaje}");
    }
}
