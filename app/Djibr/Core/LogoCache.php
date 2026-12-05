<?php

namespace App\Djibr\Core;

use App\Models\Entidad;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Psr\Http\Message\StreamInterface;

/**
 * Copia local del logo de la entidad (PLAN §8.5): el navegador solo puede cargar imágenes del propio sitio (CSP) y el
 * Chromium de Gotenberg no tiene sesión. Descarga `entidad_logo_url` (timeout 3 s, máx. 1 MB, png/jpeg/svg/webp, solo
 * https —o http en local—, sin seguir redirecciones) a `storage/app/private/logos/{entidad}.{ext}` y la refresca a las 24 h.
 * Si algo falla se conserva la copia anterior o, si no hay, se usa el escudo genérico: nunca bloquea el ingreso.
 */
final class LogoCache
{
    public const MAX_BYTES = 1048576;

    private const HORAS = 24;

    /** @var array<string, string> tipo MIME → extensión */
    private const TIPOS = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/svg+xml' => 'svg', 'image/webp' => 'webp'];

    public function asegurar(Entidad $entidad): void
    {
        $url = trim((string) $entidad->logo_url);

        if ($url === '' || ! $this->urlPermitida($url) || $this->vigente($entidad)) {
            return;
        }

        $motivo = $this->descargar($entidad, $url);

        if ($motivo !== null) {
            Log::warning('Logo de la entidad no disponible', ['entidad' => $entidad->id, 'motivo' => $motivo]);
        }
    }

    /** @return ?array{ruta: string, mime: string} la copia local, si existe */
    public function archivo(int $entidadId): ?array
    {
        $relativa = Entidad::whereKey($entidadId)->value('logo_cache_path');

        if (! is_string($relativa) || $relativa === '' || ! Storage::disk('local')->exists($relativa)) {
            return null;
        }

        $mime = array_search(pathinfo($relativa, PATHINFO_EXTENSION), self::TIPOS, true);

        return $mime === false ? null : ['ruta' => Storage::disk('local')->path($relativa), 'mime' => $mime];
    }

    /** Solo https (o http en local/pruebas), sin usuario ni contraseña y sin IP privada fuera de local. */
    private function urlPermitida(string $url): bool
    {
        $partes = parse_url($url);
        $esquema = strtolower((string) ($partes['scheme'] ?? ''));
        $host = (string) ($partes['host'] ?? '');
        $local = app()->environment(['local', 'testing']);

        if ($host === '' || isset($partes['user']) || isset($partes['pass']) || ! in_array($esquema, $local ? ['http', 'https'] : ['https'], true)) {
            return false;
        }

        return $local || $this->resuelveSoloAIpsPublicas(trim($host, '[]'));
    }

    /**
     * Fuera de local, el nombre (o la IP) debe resolver SOLO a direcciones públicas: así `localhost`, `db`, `gotenberg`,
     * `https://2130706433/` o un dominio que apunte a una IP interna no sirven para que DJIBR pida cosas de la red interna.
     */
    private function resuelveSoloAIpsPublicas(string $host): bool
    {
        $ips = filter_var($host, FILTER_VALIDATE_IP) !== false
            ? [$host]
            : array_merge(
                gethostbynamel($host) ?: [],
                array_column(@dns_get_record($host, DNS_AAAA) ?: [], 'ipv6'),
            );

        if ($ips === [] && preg_match('/^\d+$/', $host) === 1) {
            $ips = [long2ip((int) $host) ?: ''];
        }

        foreach ($ips as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                return false;
            }
        }

        return $ips !== [];
    }

    /** Lee a lo sumo MAX_BYTES + 1 bytes (el +1 permite saber que se pasó sin bajar el resto). */
    private function leerHastaElTope(StreamInterface $flujo): string
    {
        $cuerpo = '';

        while (! $flujo->eof() && strlen($cuerpo) <= self::MAX_BYTES) {
            $cuerpo .= $flujo->read(8192);
        }

        return $cuerpo;
    }

    private function vigente(Entidad $entidad): bool
    {
        $relativa = $entidad->logo_cache_path;
        $disco = Storage::disk('local');

        return is_string($relativa) && $disco->exists($relativa)
            && $disco->lastModified($relativa) > time() - self::HORAS * 3600;
    }

    /** @return ?string null si se guardó; si no, el motivo (sin la URL) */
    private function descargar(Entidad $entidad, string $url): ?string
    {
        try {
            // `stream`: el cuerpo no se baja entero; se lee hasta MAX_BYTES + 1 y se corta.
            $respuesta = Http::timeout(3)->withoutRedirecting()->withOptions(['stream' => true])->accept('image/*')->get($url);
        } catch (ConnectionException) {
            return 'sin_conexion';
        }

        $mime = strtolower(trim(explode(';', (string) $respuesta->header('Content-Type'))[0]));
        if (! $respuesta->successful()) {
            return 'http_'.$respuesta->status();
        }

        if (! isset(self::TIPOS[$mime])) {
            return 'tipo';
        }

        $cuerpo = $this->leerHastaElTope($respuesta->toPsrResponse()->getBody());

        if ($cuerpo === '' || strlen($cuerpo) > self::MAX_BYTES) {
            return 'tamano';
        }

        $valido = $mime === 'image/svg+xml' ? str_contains($cuerpo, '<svg') : @getimagesizefromstring($cuerpo) !== false;

        if (! $valido) {
            return 'contenido';
        }

        $disco = Storage::disk('local');
        $relativa = "logos/{$entidad->id}.".self::TIPOS[$mime];

        foreach (self::TIPOS as $extension) {
            if ("logos/{$entidad->id}.{$extension}" !== $relativa) {
                $disco->delete("logos/{$entidad->id}.{$extension}");
            }
        }

        $disco->put($relativa, $cuerpo);
        $entidad->forceFill(['logo_cache_path' => $relativa])->save();

        return null;
    }
}
