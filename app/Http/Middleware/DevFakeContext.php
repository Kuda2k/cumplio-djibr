<?php

namespace App\Http\Middleware;

use App\Djibr\Core\ContextoDemo;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Inyecta el ctx demo para desarrollar sin el CORE (PLAN §8.2). Solo APP_ENV=local y DJIBR_DEV_CTX=demo;
 * bootstrap/app.php lo registra únicamente si `habilitado()` es verdadero.
 */
class DevFakeContext
{
    public static function habilitado(?string $appEnv, ?string $devCtx): bool
    {
        return $appEnv === 'local' && $devCtx === 'demo';
    }

    public function handle(Request $request, Closure $next): Response
    {
        // Se reinyecta en cada petición: así un cambio de DJIBR_DEV_NIVEL se nota sin vaciar la sesión.
        $request->session()->put('djibr.ctx', ContextoDemo::contexto((string) config('djibr.dev_nivel'))->aArreglo());
        $request->session()->put('djibr.login_at', time());

        return $next($request);
    }
}
