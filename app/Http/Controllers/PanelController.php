<?php

namespace App\Http\Controllers;

use App\Djibr\Core\CurrentEntidad;
use App\Djibr\Panel\PanelService;
use App\Services\Djibr\ObservatorioAnticorrupcionCalculator;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PanelController extends Controller
{
    public function index(Request $request, PanelService $servicio): View
    {
        $entidadId = CurrentEntidad::id();

        [$anio, $mes] = $servicio->seleccion(
            $entidadId,
            filter_var($request->query('anio'), FILTER_VALIDATE_INT) ?: null,
            filter_var($request->query('mes'), FILTER_VALIDATE_INT) ?: null,
        );

        $panel = $servicio->build($entidadId, $anio, $mes);
        $cumplimientoPorAnio = [];

        // Reutiliza los porcentajes ya construidos para el panel y el
        // calculador institucional existente. Sin consultas ni ponderaciones nuevas.
        foreach ($panel->bloques as $bloque) {
            $porOportunidad = [];
            foreach ($bloque->filas as $fila) {
                $porOportunidad[$fila->op->slug()] = $fila->pct;
            }

            $inicio = $porOportunidad['inicio'] ?? null;
            $periodica = $porOportunidad['periodica'] ?? null;
            $cese = $porOportunidad['cese'] ?? null;

            $cumplimientoPorAnio[$bloque->anio] = null;
            if (!$bloque->sinCarga && $inicio !== null && $periodica !== null && $cese !== null) {
                $cumplimientoPorAnio[$bloque->anio] = ObservatorioAnticorrupcionCalculator::calcular(
                    (float) $inicio, (float) $periodica, (float) $cese
                )['avance_mostrado'];
            }
        }

        return view('panel.index', [
            'panel' => $panel,
            'cumplimientoPorAnio' => $cumplimientoPorAnio,
        ]);
    }
}
