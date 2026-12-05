<?php

use App\Http\Controllers\EscudoController;
use App\Http\Controllers\PartidoController;
use App\Http\Controllers\SincronizacionController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PartidoController::class, 'index'])->name('partidos.index');
Route::get('/partidos/{partido}', [PartidoController::class, 'show'])->name('partidos.show');

Route::get('/escudos', [EscudoController::class, 'index'])->name('escudos.index');
Route::post('/escudos', [EscudoController::class, 'store'])->name('escudos.store');
Route::delete('/escudos/{escudo}', [EscudoController::class, 'destroy'])->name('escudos.destroy');

Route::post('/sincronizar', [SincronizacionController::class, 'store'])->name('sincronizar');
