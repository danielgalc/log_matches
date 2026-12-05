<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Escudo extends Model
{
    protected $table = 'escudos';

    protected $guarded = ['id'];

    public const EQUIPO = 'equipo';

    public const COMPETICION = 'competicion';

    public static function slugDe(string $nombre): string
    {
        return Str::slug($nombre);
    }

    /**
     * Dónde está la imagen: primero el archivo subido, si no el enlace de la hoja.
     */
    public function url(): ?string
    {
        if ($this->ruta) {
            // Ruta relativa: funciona igual con log-partidos.test que con `php artisan serve`.
            return '/storage/'.$this->ruta.'?v='.$this->updated_at?->timestamp;
        }

        return $this->url_externa ?: null;
    }

    public function origen(): ?string
    {
        return $this->ruta ? 'subido' : ($this->url_externa ? 'hoja' : null);
    }

    /**
     * Mapa "tipo:slug" => url, para buscar escudos sin una consulta por partido.
     *
     * @return array<string, string>
     */
    public static function mapa(): array
    {
        return static::all()
            ->mapWithKeys(fn (Escudo $e) => ["{$e->tipo}:{$e->slug}" => $e->url()])
            ->filter()
            ->all();
    }
}
