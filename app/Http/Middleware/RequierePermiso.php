<?php

namespace App\Http\Middleware;

use App\Djibr\Core\ContextoSesion;
use App\Djibr\Core\DjibrPermissions;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * `->middleware('permiso:consultar')`: exige en el SERVIDOR el permiso que PLAN §10 indica para la ruta (ocultar el
 * botón no basta). Va después de EnsureCoreSession, que ya garantizó la sesión.
 */
class RequierePermiso
{
    public function handle(Request $request, Closure $next, string $permiso): Response
    {
        abort_unless(DjibrPermissions::desde(ContextoSesion::ctx())->puede($permiso), 403);

        return $next($request);
    }
}
