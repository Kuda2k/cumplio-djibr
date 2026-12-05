<?php

declare(strict_types=1);

namespace App\Http\Controllers\Integraciones;

use App\Djibr\Calc\CargasVigentes;
use App\Djibr\Core\AniosHabilitadosResolver;
use App\Djibr\Core\CurrentEntidad;
use App\Http\Controllers\Controller;
use App\Models\Entidad;
use App\Services\Djibr\DashboardReportesService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Throwable;

/** Consulta autorizada CORE -> DJIBR. No abre sesión web ni consume ticket SSO. */
final class CoreDjibrIndicadoresController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $headers = [
            'Cache-Control' => 'no-store, private',
            'Referrer-Policy' => 'no-referrer',
        ];
        $fail = static fn (int $status): JsonResponse => response()->json(['ok' => false], $status, $headers);

        $secreto = (string) config('core_indicadores.secret', '');
        if (strlen($secreto) < 32) {
            return $fail(503);
        }
        // Solo estos parámetros son admisibles. No se acepta información de usuario ni entidad por cookies.
        $query = $request->query();
        if (array_diff(array_keys($query), ['entidad_id', 'sistema_id', 'modelo', 'anio']) !== []) {
            return $fail(400);
        }
        $entidadRaw = $query['entidad_id'] ?? null;
        $sistemaRaw = $query['sistema_id'] ?? null;
        $modelo = $query['modelo'] ?? null;
        $anioRaw = $query['anio'] ?? null;
        if (!is_string($entidadRaw) || !preg_match('/^[1-9][0-9]{0,9}$/D', $entidadRaw)
            || !is_string($sistemaRaw) || !preg_match('/^[1-9][0-9]{0,9}$/D', $sistemaRaw)
            || !is_string($modelo) || !preg_match('/^djibr:modelo:[1-9][0-9]*$/D', $modelo)
            || !is_string($anioRaw) || !preg_match('/^(0|20[0-9]{2}|2100)$/D', $anioRaw)) {
            return $fail(400);
        }
        $ts = $request->header('X-Core-Timestamp');
        $nonce = $request->header('X-Core-Nonce');
        $signature = $request->header('X-Core-Signature');
        if (!is_string($ts) || !preg_match('/^[0-9]{10}$/D', $ts)
            || abs(time() - (int) $ts) > 60
            || !is_string($nonce) || !preg_match('/^[a-f0-9]{32}$/D', $nonce)
            || !is_string($signature) || !preg_match('/^[a-f0-9]{64}$/D', $signature)) {
            return $fail(403);
        }
        $canonical = implode("\n", [
            'GET', '/internal/core/indicadores-djibr', $ts, $nonce,
            $entidadRaw, $sistemaRaw, $modelo, $anioRaw,
        ]);
        if (!hash_equals(hash_hmac('sha256', $canonical, $secreto), $signature)) {
            return $fail(403);
        }
        // Cache::add es atómico; ante fallo del almacén de nonces, acceso cerrado.
        try {
            if (!Cache::add('djibr:core:kpi:nonce:' . $nonce, 1, 120)) {
                return $fail(403);
            }
        } catch (Throwable) {
            return $fail(503);
        }
        $entidadId = (int) $entidadRaw;
        $sistemaId = (int) $sistemaRaw;
        $solicitado = (int) $anioRaw;

        try {
            // Las dependencias se resuelven SOLO despues de validar HMAC y nonce.
            // Nunca ejecutar consultas institucionales en solicitudes sin firma.
            $aniosResolver = app(AniosHabilitadosResolver::class);
            $reportes = app(DashboardReportesService::class);

            return CurrentEntidad::usar($entidadId, function () use (
                $entidadId, $sistemaId, $modelo, $solicitado, $aniosResolver, $reportes, $headers, $fail
            ): JsonResponse {
                $entidad = Entidad::query()->find($entidadId);
                if ($entidad === null || !is_string($entidad->modelo_operativo)
                    || !hash_equals($entidad->modelo_operativo, $modelo)) {
                    return $fail(403);
                }
                $anios = $aniosResolver->paraEntidad($entidadId, ['modelo_operativo' => $modelo]);
                rsort($anios, SORT_NUMERIC);
                if ($anios === []) {
                    return $fail(404);
                }
                $anio = $solicitado === 0 ? $anios[0] : $solicitado;
                if (!in_array($anio, $anios, true)) {
                    return $fail(404);
                }
                // Misma seleccion efectiva de mes que Dashboard 01:
                // PanelService::seleccion() limita el anio para el calculo
                // del MES a los 5 mas recientes, aunque DashboardController
                // consulta DashboardReportesService para el anio solicitado.
                // No usar PanelService aqui: depende del contexto de sesion web.
                $habilitadosAsc = $anios;
                sort($habilitadosAsc, SORT_NUMERIC);
                $cargas = CargasVigentes::deEntidad($entidadId, $habilitadosAsc);
                $anioMes = CargasVigentes::anioPorDefecto(
                    array_slice($habilitadosAsc, -5), $cargas, $anio
                );
                $ahora = CarbonImmutable::now();
                $mes = $anioMes === $ahora->year
                    ? $ahora->month
                    : (isset($cargas[$anioMes]) ? (int) $cargas[$anioMes]->mes : $ahora->month);
                if ($mes < 1 || $mes > 12) {
                    return $fail(422);
                }
                $dashboard = $reportes->datos($entidadId, $anio, $mes);
                $avance = $dashboard['observatorio']['avance_mostrado'] ?? null;
                if ($avance !== null && (!is_numeric($avance) || !is_finite((float) $avance)
                    || $avance < 0 || $avance > 100)) {
                    return $fail(422);
                }
                $valor = $avance === null ? 0.0 : (float) $avance;
                return response()->json([
                    'ok' => true,
                    'data' => [
                        'entidad_id' => $entidadId,
                        'sistema_id' => $sistemaId,
                        'anio_actual' => $anio,
                        'anios_habilitados' => $anios,
                        'avance_actual' => $valor,
                        'avances_por_anio' => [(string) $anio => $valor],
                    ],
                ], 200, $headers);
            });
        } catch (Throwable $e) {
            report($e);
            return $fail(503);
        }
    }
}
