<?php

namespace App\Http\Middleware;

use App\Djibr\Core\AdminSession;
use App\Djibr\Core\ContextoSesion;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Exige el contexto CORE de Web Usuario para las rutas operativas.
 * Excepcion acotada: rutas /administracion, Modelo Operativo y Feriados Nacionales aceptan la sesion
 * administrativa `djibr.admin` vigente (inactividad maxima de 30 min); los permisos de escritura siguen en AdminDjibrAccess.
 * El Web Usuario conserva su caducidad de 8 h (`djibr.login_at`). /salud queda fuera de `web`.
 */
class EnsureCoreSession
{
    private const HORAS_MAXIMAS = 8;

    public function handle(Request $request, Closure $next): Response
    {
        // El ingreso ADMIN verifica un ticket separado, sin contexto de entidad.
        if ($request->is('administracion/ingreso')) {
            return $next($request);
        }
        // Dashboard y CRUD de Modelo Operativo comparten el mismo ticket SUPER de CORE.
        // No requieren el contexto de entidad del Web Usuario (`djibr.ctx`).
        // Cada ruta CRUD, adicionalmente, aplica AdminDjibrAccess y su throttle.
        if ($request->is('adm', 'administracion', 'administracion/modelo-operativo', 'administracion/modelo-operativo/*', 'administracion/feriados-nacionales', 'administracion/feriados-nacionales/*')) {
            if (AdminSession::validarYRenovar($request)) {
                return $next($request);
            }
            // No aceptar una sesion Web Usuario como sustituto de la credencial administrativa.
            return $this->sinSesionAdmin();
        }

        $session = $request->session();

        if (ContextoSesion::contexto() === null) {
            return $this->sinSesion();
        }

        $loginAt = $session->get('djibr.login_at');

        $ahora = time();

        if (!is_int($loginAt) || $loginAt <= 0 || $loginAt > $ahora
            || $ahora - $loginAt > self::HORAS_MAXIMAS * 3600) {
            $session->invalidate();

            return $this->sinSesion();
        }

        $context = ContextoSesion::contexto();
        app(\App\Services\Core\SaaSSessionGuard::class)->enforce($request, [
            'sub'=>$context->usuarioId, 'entidad_id'=>$context->entidadId,
            'sistema_id'=>$context->sistemaId, 'ctx'=>$context->ctx,
        ], ['djibr.ctx','djibr.login_at']);

        return $next($request);
    }

    /**
     * Sesión ADMIN ausente o vencida: nunca mostrar la página del Web Usuario.
     * El acceso solo se restablece mediante un nuevo ticket SUPER del CORE.
     * No se redirige automáticamente ni se acepta `djibr.ctx` como credencial ADMIN.
     */
    private function sinSesionAdmin(): Response
    {
        return response()->view('errors.admin-sesion', [], 401)
            ->header('Cache-Control', 'no-store, private');
    }

    private function sinSesion(): Response
    {
        // El HTML sin sesión emite el contrato de Web Usuario al iframe CORE.
        // La expiración AJAX se declara como JSON, nunca se inserta HTML en el DOM.
        $request = request();
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'message' => 'Tu sesión ha finalizado.',
                'code' => 'SESSION_EXPIRED',
            ], 401)->header('Cache-Control', 'no-store, private');
        }

        return response()->view('errors.sin-sesion', [], 401)
            ->header('Cache-Control', 'no-store, private');
    }
}
