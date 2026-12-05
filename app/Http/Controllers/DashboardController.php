<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Djibr\Core\AniosHabilitadosResolver;
use App\Djibr\Core\CurrentEntidad;
use App\Djibr\Panel\PanelService;
use App\Services\Djibr\DashboardReportesService;
use App\Services\Djibr\RankingOrganicoService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Dashboard: acceso de solo lectura al mismo ReporteService de Monitoreo. */
final class DashboardController extends Controller
{
    public function index(
        Request $request,
        AniosHabilitadosResolver $aniosResolver,
        PanelService $panel,
        DashboardReportesService $dashboardService,
        RankingOrganicoService $rankingService,
    ): View {
        // El contexto de entidad es emitido por CORE. Nunca se acepta entidad_id del cliente.
        $entidadId = CurrentEntidad::id();
        $anios = array_values(array_unique(array_map('intval', $aniosResolver->paraEntidadDeSesion($entidadId))));
        rsort($anios, SORT_NUMERIC);
        abort_if($anios === [], 404, 'La entidad no tiene períodos autorizados.');

        $solicitado = $request->query('anio');
        abort_unless($solicitado === null || (is_string($solicitado) && preg_match('/^[0-9]{4}$/D', $solicitado) === 1), 422);
        $anio = $solicitado === null ? $anios[0] : (int) $solicitado;
        abort_unless(in_array($anio, $anios, true), 404);
        // Misma selección de mes que utiliza ReporteController::resolver().
        $mes = (int) $panel->seleccion($entidadId, $anio)[1];
        abort_unless($mes >= 1 && $mes <= 12, 422);

        $vista = $request->query('vista', '01');
        abort_unless(is_string($vista) && in_array($vista, ['01', '02', '03', '04'], true), 404);
        if ($vista === '04') {
            // R107: listado exhaustivo por catálogo CORE, con grupo "Sin asignación".
            // No se cambia el flujo funcional de Dashboard 01, 02 ni 03.
            $ranking = $rankingService->datos($entidadId, $anio);
            if ($ranking['disponible']) {
                // Mismo universo anual que los tres reportes de Monitoreo.
                $fuente = $dashboardService->datos($entidadId, $anio, $mes);
                if ($fuente['completo'] && (int) $fuente['universo'] !== (int) $ranking['totales']['total']) {
                    throw new \DomainException('El ranking orgánico no coincide con el universo anual de Monitoreo.');
                }
            }
            return view('dashboard.analitico', [
                'vistaActiva' => $vista,
                'anio' => $anio,
                'anios' => $anios,
                'detalle' => [],
                'anual' => [],
                'ranking' => $ranking,
                'rankingDisponible' => (bool) $ranking['disponible'],
                'rankingMotivo' => (string) ($ranking['motivo'] ?? ''),
            ]);
        }
        if ($vista === '03') {
            // La unidad orgánica NO consta como dato estructurado en el modelo Registro.
            // Solo se publican resultados respaldados por ReporteService. Un ranking
            // orgánico exige una relación validada; no se infiere del cargo ni del nombre.
            $anual = [];
            $detalle = null;
            foreach (array_reverse($anios) as $periodo) {
                $mesPeriodo = (int) $panel->seleccion($entidadId, $periodo)[1];
                abort_unless($mesPeriodo >= 1 && $mesPeriodo <= 12, 422);
                $datosPeriodo = $dashboardService->datos($entidadId, $periodo, $mesPeriodo);
                $fila = ['anio' => $periodo, 'oportunidades' => []];
                foreach (['inicio', 'periodica', 'cese'] as $clave) {
                    $fuente = $datosPeriodo['fuentes'][$clave] ?? null;
                    $fila['oportunidades'][$clave] = $fuente === null ? null : [
                        'universo' => $fuente['total'],
                        'oportuno' => $fuente['presentado'],
                        'tardio' => $fuente['tardia'],
                        'no_presentado' => $fuente['no_presentado'],
                        'otros' => $fuente['otros'],
                    ];
                }
                $anual[] = $fila;
                if ($periodo === $anio) {
                    $detalle = $fila;
                }
            }
            abort_if($detalle === null, 404);
            return view('dashboard.analitico', [
                'vistaActiva' => $vista,
                'anio' => $anio,
                'anios' => $anios,
                'detalle' => $detalle,
                'anual' => $anual,
                'rankingDisponible' => false,
                'rankingMotivo' => 'No se ha acreditado la relación entre obligaciones DJIBR y órgano o unidad orgánica en la fuente autorizada.',
            ]);
        }
        if ($vista === '02') {
            // Una fuente de datos para todas las oportunidades y años autorizados.
            // No se acepta ninguna entidad desde el navegador.
            $historico = [];
            foreach (array_reverse($anios) as $periodo) {
                $mesPeriodo = (int) $panel->seleccion($entidadId, $periodo)[1];
                abort_unless($mesPeriodo >= 1 && $mesPeriodo <= 12, 422);
                $dato = $dashboardService->datos($entidadId, $periodo, $mesPeriodo);
                // Ambas tendencias usan el MISMO universo que Monitoreo por oportunidad.
                // Se calculan sobre conteos sin redondeo intermedio, no sobre etiquetas gauge.
                $pares = [];
                foreach (['inicio', 'periodica', 'cese'] as $oportunidad) {
                    $fuente = $dato['fuentes'][$oportunidad] ?? null;
                    if (!is_array($fuente)) {
                        $pares[$oportunidad] = ['oportuno' => null, 'total' => null];
                        continue;
                    }
                    $universo = (int) $fuente['total'];
                    $oportunos = (int) $fuente['presentado'];
                    $tardios = (int) $fuente['tardia'];
                    if ($oportunos < 0 || $tardios < 0 || $universo < $oportunos + $tardios) {
                        throw new \DomainException('Conteos inconsistentes en Monitoreo ' . $oportunidad);
                    }
                    $pares[$oportunidad] = $universo === 0
                        ? ['oportuno' => null, 'total' => null]
                        : [
                            'oportuno' => 100.0 * $oportunos / $universo,
                            'total' => 100.0 * ($oportunos + $tardios) / $universo,
                        ];
                }
                $pesos = ['inicio' => 0.34, 'periodica' => 0.33, 'cese' => 0.33];
                $consolidado = ['oportuno' => null, 'total' => null];
                foreach (['oportuno', 'total'] as $serie) {
                    $existenTodos = true;
                    $ponderado = 0.0;
                    foreach ($pesos as $oportunidad => $peso) {
                        if ($pares[$oportunidad][$serie] === null) {
                            $existenTodos = false;
                            break;
                        }
                        $ponderado += $pares[$oportunidad][$serie] * $peso;
                    }
                    if ($existenTodos) {
                        $consolidado[$serie] = $ponderado;
                    }
                }
                $historico[] = [
                    'anio' => $periodo,
                    'cumplimiento' => $consolidado,
                    'inicio' => $pares['inicio'],
                    'periodica' => $pares['periodica'],
                    'cese' => $pares['cese'],
                    'faltantes' => $dato['faltantes'],
                ];
            }
            return view('dashboard.historico', ['historico' => $historico, 'anios' => $anios]);
        }

        return view('dashboard.visual-demo', [
            'anio' => $anio,
            'anios' => $anios,
            'dashboard' => $dashboardService->datos($entidadId, $anio, $mes),
        ]);
    }
}
