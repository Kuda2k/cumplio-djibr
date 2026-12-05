<?php

namespace App\Http\Middleware;

use App\Djibr\Core\AuditoriaService;
use App\Djibr\Core\CoreContextVerifier;
use App\Djibr\Core\EntidadSync;
use App\Djibr\Core\LogoCache;
use App\Djibr\Core\TicketInvalidoException;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Entrada desde el CORE (PLAN §8.2): una petición GET con `?core_context=<ticket>` abre la sesión propia de DJIBR y
 * redirige a la misma ruta SIN el ticket (así no queda en el historial, en logs ni en el Referer). Va al final del grupo
 * `web` —después de StartSession— porque necesita `session()->invalidate()`, y antes de EnsureCoreSession.
 * Un ticket inválido, vencido o reutilizado responde 403 con un mensaje genérico; el motivo técnico solo va a la auditoría.
 */
class CoreContextEntry
{
    public function __construct(
        private readonly CoreContextVerifier $verificador,
        private readonly AuditoriaService $auditoria,
        private readonly LogoCache $logos,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('administracion/ingreso') || ! $request->isMethod('GET') || ! $request->query->has('core_context')) {
            return $next($request);
        }

        $ticket = $request->query('core_context');
        $this->ocultarTicket($request);

        // Fuerza bruta o inundación contra el ingreso: un límite por IP (un ticket válido solo se usa una vez).
        if (RateLimiter::tooManyAttempts($clave = 'ingreso:'.$request->ip(), 30)) {
            abort(429);
        }
        RateLimiter::hit($clave, 60);

        try {
            if (! is_string($ticket)) {
                throw new TicketInvalidoException(TicketInvalidoException::MALFORMADO);
            }

            // El jti y el upsert de la entidad van juntos: si la base falla a mitad, el ticket no queda gastado.
            [$contexto, $entidad] = DB::transaction(function () use ($ticket) {
                $contexto = $this->verificador->verify($ticket);

                return [$contexto, EntidadSync::asegurar($contexto)];
            });
        } catch (TicketInvalidoException $e) {
            $this->auditoria->registrar('ACCESO_DENEGADO', null, null, ['motivo' => $e->motivo]);

            return response()->view('errors.acceso', [], 403)->withHeaders($this->cabeceras());
        }

        // Sesión nueva: el id anterior no sirve (fijación de sesión) y no se arrastra nada de otra entidad.
        $sesion = $request->session();
        $sesion->invalidate();
        $sesion->regenerate();
        $sesion->put('djibr.ctx', $contexto->aArreglo());
        $sesion->put('djibr.login_at', time());
        // Solo un ticket CORE autentico puede activar modo embebido; no se acepta por una URL suelta.
        $sesion->put('djibr.embedded', $request->query('embed') === 'entidad');

        $entidad->forceFill(['ultimo_ingreso_at' => now()])->save();

        try {
            $this->logos->asegurar($entidad);
        } catch (Throwable $e) {
            report($e); // el logo nunca impide entrar
        }

        $this->auditoria->registrar('INGRESO', $contexto->entidadId, $contexto->usuarioId, [
            'sistema_id' => $contexto->sistemaId,
            'perfil' => $contexto->ctx['perfil_codigo'] ?? null,
            'rol' => $contexto->ctx['rol_codigo'] ?? null,
        ]);

        return response('', 302, ['Location' => $this->sinTicket($request)] + $this->cabeceras());
    }

    /**
     * Saca el ticket de la petición ANTES de que algo más la mire: StartSession guarda `fullUrl()` como «URL anterior»
     * en la sesión (tabla `sessions`) y los logs y excepciones suelen citar la URL. Así el ticket completo no queda en
     * ningún lado de DJIBR; solo su `jti` en djibr_tickets_usados.
     */
    private function ocultarTicket(Request $request): void
    {
        $request->query->remove('core_context');
        $request->server->set('QUERY_STRING', http_build_query($request->query->all(), '', '&', PHP_QUERY_RFC3986));
        $request->server->set('REQUEST_URI', $request->getPathInfo().($request->query->count() > 0 ? '?'.$request->server->get('QUERY_STRING') : ''));
    }

    /** La misma ruta y el resto de la consulta, sin `core_context`. Relativa: no depende del Host recibido. */
    private function sinTicket(Request $request): string
    {
        $resto = $request->query->all();
        $ruta = $request->getPathInfo();
        $ruta = str_starts_with($ruta, '//') ? '/' : $ruta; // nunca una URL «sin esquema» hacia otro sitio

        return $ruta.($resto === [] ? '' : '?'.http_build_query($resto, '', '&', PHP_QUERY_RFC3986));
    }

    /** @return array<string, string> */
    private function cabeceras(): array
    {
        return ['Referrer-Policy' => 'no-referrer', 'Cache-Control' => 'no-store, private'];
    }
}
