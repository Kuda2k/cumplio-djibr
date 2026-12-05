<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cabeceras de seguridad de todas las respuestas (PLAN §12). La CSP va como `Content-Security-Policy-Report-Only` solo
 * en `local` (Vite HMR inyecta estilos); en cualquier otro entorno se aplica. Solo a respuestas HTML: en un PDF o en una
 * imagen no significa nada, y el visor de PDF del navegador no debe heredarla. Lo que una ruta ya fijó (p. ej. la CSP
 * propia de /logo o el `no-referrer` de la entrada con ticket) no se pisa.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $cabeceras = $response->headers;

        if (str_starts_with((string) $cabeceras->get('Content-Type'), 'text/html')) {
            $nombre = app()->environment('local') ? 'Content-Security-Policy-Report-Only' : 'Content-Security-Policy';

            if (! $cabeceras->has($nombre) && ! $cabeceras->has('Content-Security-Policy')) {
                $cabeceras->set($nombre, self::csp());
            }
        }

        foreach ([
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
        ] as $clave => $valor) {
            if (! $cabeceras->has($clave)) {
                $cabeceras->set($clave, $valor);
            }
        }

        if (app()->environment('production')) {
            $cabeceras->set('Strict-Transport-Security', 'max-age='.(365 * 24 * 3600));
        }

        return $response;
    }

    /** La política exacta de PLAN §12; `frame-ancestors` sale de DJIBR_FRAME_ANCESTORS. */
    public static function csp(): string
    {
        return "default-src 'self'; img-src ".self::origenesImagen()."; style-src 'self'; script-src 'self'; font-src 'self'; connect-src 'self'; "
            .'frame-ancestors '.self::ancestros((string) config('djibr.frame_ancestors'))."; base-uri 'none'; form-action 'self'";
    }

    /**
     * Lista minima de origenes para imagenes institucionales.
     * DJIBR ya dispone de /logo local; mientras existan vistas legadas que
     * consumen la URL absoluta de CORE, autorizamos solo el origen HTTPS
     * institucional configurado. Nunca se usa wildcard ni unsafe-inline.
     * En local, CORE utiliza el host conocido core.test.
     */
    private static function origenesImagen(): string
    {
        $permitidos = ["'self'", 'data:'];

        if (app()->environment('local')) {
            $permitidos[] = 'https://core.test';
        }

        $portal = (string) config('djibr.core.portal_url', '');
        $partes = parse_url($portal);
        if (is_array($partes) && ($partes['scheme'] ?? '') === 'https') {
            $host = (string) ($partes['host'] ?? '');
            $puerto = $partes['port'] ?? null;
            if (preg_match('/^[a-z0-9.-]+$/i', $host) === 1 && $host !== '' &&
                ($puerto === null || (is_int($puerto) && $puerto >= 1 && $puerto <= 65535))) {
                $permitidos[] = 'https://'.$host.($puerto === null ? '' : ':'.$puerto);
            }
        }

        return implode(' ', array_unique($permitidos));
    }

    /**
     * Valor de `frame-ancestors`. `env()` de Laravel quita las comillas externas de `"'self'"`, y CSP exige las palabras
     * clave entre comillas simples: se restauran. Solo se aceptan orígenes simples (sin `;`, comas ni comillas sueltas),
     * para que un valor mal escrito no pueda agregar directivas ni partir la cabecera.
     */
    public static function ancestros(string $valor): string
    {
        $aceptados = [];

        foreach (preg_split('/\s+/', trim($valor), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $origen) {
            $origen = trim($origen, "'");

            if (in_array($origen, ['self', 'none'], true)) {
                $aceptados[] = "'{$origen}'";
            } elseif (preg_match('#^(https?://)?(\*\.)?[A-Za-z0-9-]+(\.[A-Za-z0-9-]+)+(:[0-9]+)?$#', $origen) || preg_match('#^https?://localhost(:[0-9]+)?$#', $origen)) {
                $aceptados[] = $origen;
            }
        }

        return $aceptados === [] ? "'self'" : implode(' ', array_unique($aceptados));
    }
}
