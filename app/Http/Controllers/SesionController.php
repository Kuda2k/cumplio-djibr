<?php

namespace App\Http\Controllers;

use App\Djibr\Core\AuditoriaService;
use App\Djibr\Core\ContextoSesion;
use App\Djibr\Core\CurrentEntidad;
use App\Djibr\Core\LogoCache;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Logo de la entidad y cierre de sesión (PLAN §10). */
class SesionController extends Controller
{
    /** GET /logo: la copia local del logo de la entidad de la sesión, o el escudo genérico. */
    public function logo(LogoCache $logos): BinaryFileResponse
    {
        $copia = $logos->archivo(CurrentEntidad::id());

        // El SVG se abre solo como imagen; si alguien navega directo al /logo, la CSP no le deja ejecutar nada.
        // La URL es la misma para todas las entidades: con `max-age` un usuario que cambia de entidad en el mismo navegador
        // vería el logo de la anterior. `no-cache` + ETag: el navegador revalida siempre y solo reutiliza si es el mismo archivo.
        return response()->file($copia['ruta'] ?? public_path('demo/logo-demo.svg'), [
            'Content-Type' => $copia['mime'] ?? 'image/svg+xml',
            'Cache-Control' => 'private, no-cache',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; sandbox",
        ])->setPrivate()->setAutoEtag(); // BinaryFileResponse es «public» por defecto: un logo por entidad nunca puede ir a una caché compartida
    }

    /** POST /salir: cierra la sesión de DJIBR (no la del CORE) y ofrece volver a Cumplio. */
    public function salir(Request $request, AuditoriaService $auditoria): Response
    {
        $contexto = ContextoSesion::contexto();

        if ($contexto !== null) {
            $auditoria->registrar('SALIDA', $contexto->entidadId, $contexto->usuarioId);
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->view('errors.sesion-cerrada')->withHeaders(['Cache-Control' => 'no-store, private']);
    }
}
