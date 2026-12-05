<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * GET /salud (PLAN §10): público, sin detalle. 200 si todo está bien; 503 si algo falla.
 */
class SaludController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $estado = [
            'app' => 'ok',
            'db' => $this->comprobar(fn () => DB::select('select 1')),
            'gotenberg' => $this->comprobar(
                fn () => Http::timeout(2)->get(rtrim(config('djibr.gotenberg_url'), '/').'/health')->throw()
            ),
        ];

        return response()->json($estado, in_array('error', $estado, true) ? 503 : 200);
    }

    private function comprobar(callable $prueba): string
    {
        try {
            $prueba();

            return 'ok';
        } catch (Throwable) {
            return 'error';
        }
    }
}
