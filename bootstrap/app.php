<?php

use App\Http\Middleware\CoreContextEntry;
use App\Http\Middleware\DevFakeContext;
use App\Http\Middleware\EnsureCoreSession;
use App\Http\Middleware\RequierePermiso;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        then: function (): void {
            Route::group([], __DIR__.'/../routes/salud.php');
            Route::group([], __DIR__.'/../routes/core_indicadores.php');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Cloudflare: que las URL salgan en https (PLAN §8.3).
        $middleware->trustProxies(at: '*');

        // Cabeceras de seguridad en todas las respuestas, también en las páginas de error (PLAN §12).
        $middleware->append(SecurityHeaders::class);

        // ->middleware('permiso:consultar') en las rutas (PLAN §10).
        $middleware->alias(['permiso' => RequierePermiso::class]);

        // La sesión del CORE se comprueba antes de resolver {carga}/{feriado}: sin ella el binding con
        // EntidadScope no sabe a qué entidad pertenece la petición.
        $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: EnsureCoreSession::class);
        // Orden: StartSession → DevFakeContext (solo local+demo) → CoreContextEntry (ticket) → EnsureCoreSession.
        $middleware->prependToPriorityList(before: EnsureCoreSession::class, prepend: CoreContextEntry::class);
        $middleware->prependToPriorityList(before: CoreContextEntry::class, prepend: DevFakeContext::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // El mensaje de un QueryException trae el SQL con sus valores (nombres y DNI de las filas del reporte).
        // Se registra solo el código SQLSTATE y el lugar; nunca el contenido (PLAN §12).
        $exceptions->report(function (QueryException $e) {
            Log::error('Error de base de datos', [
                'sqlstate' => $e->errorInfo[0] ?? $e->getCode(),
                'en' => basename($e->getFile()).':'.$e->getLine(),
            ]);

            return false;
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
