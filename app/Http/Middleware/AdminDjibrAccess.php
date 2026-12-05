<?php

namespace App\Http\Middleware;

use App\Djibr\Core\AdminSession;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Administracion central DJIBR: sesion SUPER valida, renovada solo por actividad. */
final class AdminDjibrAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(AdminSession::validarYRenovar($request), 403);

        return $next($request);
    }
}
