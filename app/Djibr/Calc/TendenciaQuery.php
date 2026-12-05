<?php

namespace App\Djibr\Calc;

use App\Djibr\Core\CurrentEntidad;
use App\Models\Carga;
use App\Models\Registro;

/**
 * Tendencia por cortes (PLAN §6.11, réplica de GD2/D2/D3): un punto por carga del año, ordenado por mes, con la
 * etiqueta `dd/mm` de la fecha de corte y el % de PRESENTADO, PRESENTACION_TARDIA y NO_PRESENTADO sobre el total
 * de la oportunidad en ese corte.
 */
final class TendenciaQuery
{
    /**
     * @return array{labels: list<string>, cargas: list<int>, presentado: list<float>, tardia: list<float>, noPresentado: list<float>}
     */
    public function serie(int $entidadId, int $anio, Oportunidad $op): array
    {
        return CurrentEntidad::usar($entidadId, function () use ($anio, $op) {
            $serie = ['labels' => [], 'cargas' => [], 'presentado' => [], 'tardia' => [], 'noPresentado' => []];

            foreach (Carga::where('anio', $anio)->orderBy('mes')->get() as $carga) {
                $conteos = Registro::where('carga_id', $carga->id)
                    ->where('oportunidad', $op->value)
                    ->toBase()
                    ->selectRaw('estado, count(*) AS n')
                    ->groupBy('estado')
                    ->pluck('n', 'estado')
                    ->all();

                $total = array_sum($conteos);
                $pct = fn (Estado $e) => $total === 0 ? 0.0 : round(100 * ($conteos[$e->value] ?? 0) / $total, 2);

                $serie['labels'][] = $carga->fecha_corte->format('d/m');
                $serie['cargas'][] = $carga->id;
                $serie['presentado'][] = $pct(Estado::PRESENTADO);
                $serie['tardia'][] = $pct(Estado::PRESENTACION_TARDIA);
                $serie['noPresentado'][] = $pct(Estado::NO_PRESENTADO);
            }

            return $serie;
        });
    }
}
