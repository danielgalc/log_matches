<?php

namespace App\Services\GoogleSheets;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Lee valores de una hoja de Google con una cuenta de servicio.
 *
 * Cómo funciona, sin librerías externas:
 *  1. Firmamos un JWT con la clave privada de la cuenta de servicio (RS256).
 *  2. Lo cambiamos en oauth2.googleapis.com por un token de acceso de una hora.
 *  3. Pedimos los valores a la API de Sheets con ese token.
 */
class ClienteGoogleSheets
{
    private const SCOPE = 'https://www.googleapis.com/auth/spreadsheets.readonly';

    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    public function __construct(
        private readonly string $rutaCredenciales,
        private readonly string $spreadsheetId,
    ) {}

    public static function desdeConfig(): self
    {
        $ruta = (string) config('services.google_sheets.credentials');
        $id = (string) config('services.google_sheets.spreadsheet_id');

        if ($id === '') {
            throw new RuntimeException('Falta GOOGLE_SHEETS_SPREADSHEET_ID en el archivo .env.');
        }
        if (! is_file($ruta)) {
            throw new RuntimeException("No encuentro el JSON de la cuenta de servicio en {$ruta}. Mira el README, apartado «Conectar con Google Sheets».");
        }

        return new self($ruta, $id);
    }

    /**
     * @return array<int, array<int, mixed>> filas de la hoja (la primera es la cabecera)
     */
    public function valores(string $rango): array
    {
        $url = 'https://sheets.googleapis.com/v4/spreadsheets/'.$this->spreadsheetId.'/values/'.rawurlencode($rango);

        $respuesta = Http::withToken($this->token())
            ->acceptJson()
            ->timeout(20)
            ->get($url, [
                'valueRenderOption' => 'FORMATTED_VALUE',
                'majorDimension' => 'ROWS',
            ]);

        if ($respuesta->failed()) {
            $detalle = $respuesta->json('error.message') ?? $respuesta->body();
            throw new RuntimeException("Google Sheets respondió {$respuesta->status()}: {$detalle}");
        }

        return $respuesta->json('values', []);
    }

    private function token(): string
    {
        return Cache::remember('google-sheets-token:'.md5($this->rutaCredenciales), now()->addMinutes(50), function () {
            $cred = json_decode((string) file_get_contents($this->rutaCredenciales), true);
            if (! is_array($cred) || empty($cred['client_email']) || empty($cred['private_key'])) {
                throw new RuntimeException('El JSON de la cuenta de servicio no tiene client_email o private_key.');
            }

            $ahora = time();
            $jwt = $this->firmar(
                ['alg' => 'RS256', 'typ' => 'JWT'],
                [
                    'iss' => $cred['client_email'],
                    'scope' => self::SCOPE,
                    'aud' => self::TOKEN_URL,
                    'iat' => $ahora,
                    'exp' => $ahora + 3600,
                ],
                $cred['private_key'],
            );

            $r = Http::asForm()->timeout(20)->post(self::TOKEN_URL, [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]);

            if ($r->failed() || ! $r->json('access_token')) {
                throw new RuntimeException('Google no ha aceptado la cuenta de servicio: '.($r->json('error_description') ?? $r->body()));
            }

            return $r->json('access_token');
        });
    }

    private function firmar(array $cabecera, array $datos, string $clavePrivada): string
    {
        $b64 = fn (string $s) => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
        $entrada = $b64(json_encode($cabecera)).'.'.$b64(json_encode($datos));

        $clave = openssl_pkey_get_private($clavePrivada);
        if ($clave === false || ! openssl_sign($entrada, $firma, $clave, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('No se ha podido firmar con la clave privada de la cuenta de servicio.');
        }

        return $entrada.'.'.$b64($firma);
    }
}
