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

    public function url(): string
    {
        // Ruta relativa: funciona igual con log-partidos.test que con `php artisan serve`.
        return '/storage/'.$this->ruta.'?v='.$this->updated_at?->timestamp;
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
            ->all();
    }
}
