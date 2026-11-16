<?php

namespace App\Http\Middleware;

use App\Dji\Core\AdminSession;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Administracion central DJI: sesion SUPER valida, renovada solo por actividad. */
final class AdminDjiAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(AdminSession::validarYRenovar($request), 403);

        return $next($request);
    }
}
