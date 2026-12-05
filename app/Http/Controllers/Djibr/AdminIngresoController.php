<?php

namespace App\Http\Controllers\Djibr;

use App\Djibr\Core\AdminTicketVerifier;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/** Puente: consume ticket HMAC una sola vez, crea sesion administrativa y elimina token de URL. */
final class AdminIngresoController extends Controller
{
    public function __invoke(Request $request, AdminTicketVerifier $verifier): Response
    {
        // El contenido del token NO se deja en el objeto Request ni en el Referer.
        $ticket = $request->query('core_context');
        $request->query->remove('core_context');
        $request->server->set('QUERY_STRING', '');
        $request->server->set('REQUEST_URI', $request->getPathInfo());

        if (! is_string($ticket) || $ticket === '') {
            abort(403);
        }
        $clave = 'djibr-admin-ingreso:'.$request->ip();
        if (RateLimiter::tooManyAttempts($clave, 15)) {
            abort(429);
        }
        RateLimiter::hit($clave, 60);
        try {
            $admin = DB::transaction(fn () => $verifier->verificar($ticket));
        } catch (Throwable $e) {
            // Nunca revelar ticket, detalles HMAC ni valores en la respuesta.
            abort(403);
        }
        $request->session()->invalidate();
        $request->session()->regenerate();
        $request->session()->put('djibr.admin', $admin);

        return redirect()->route('djibr.admin.dashboard', [], 302)
            ->header('Referrer-Policy', 'no-referrer')
            ->header('Cache-Control', 'no-store, private');
    }
}
