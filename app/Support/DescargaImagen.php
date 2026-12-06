<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * Descarga una imagen de internet comprobando que de verdad es una imagen
 * y que no pasa de 2 MB.
 */
final class DescargaImagen
{
    private const MAX_BYTES = 2 * 1024 * 1024;

    private const TIPOS = [
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'image/webp' => 'webp',
        'image/svg+xml' => 'svg',
        'image/gif' => 'gif',
    ];

    /**
     * @return array{0: string, 1: string} contenido y extensión
     */
    public static function desde(string $url): array
    {
        try {
            // Algunas webs rechazan peticiones que no parecen de un navegador.
            $respuesta = Http::withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36',
                'Accept' => 'image/avif,image/webp,image/png,image/svg+xml,image/*;q=0.8',
            ])->timeout(15)->get($url);
        } catch (Throwable) {
            throw new RuntimeException('No he podido conectar con esa web. Comprueba el enlace o sube el archivo.');
        }

        if ($respuesta->failed()) {
            throw new RuntimeException("La web respondió con un error ({$respuesta->status()}). Prueba con otro enlace o sube el archivo.");
        }

        $tipo = strtolower(trim(explode(';', (string) $respuesta->header('Content-Type'))[0]));
        $extension = self::TIPOS[$tipo] ?? null;
        $contenido = $respuesta->body();

        if ($extension === null) {
            throw new RuntimeException('Ese enlace no es una imagen, sino una página. Abre la imagen sola (clic derecho → «Abrir imagen en una pestaña nueva») y copia esa dirección.');
        }
        if (strlen($contenido) > self::MAX_BYTES) {
            throw new RuntimeException('La imagen pasa de 2 MB. Busca una versión más pequeña.');
        }

        return [$contenido, $extension];
    }
}
