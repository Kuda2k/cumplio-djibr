<?php

namespace App\Djibr\Calc;

use App\Models\Registro;

/**
 * Presentación por mes de una oportunidad (PLAN §6.11, réplica de GD1): para cada mes Ene–Dic, los registros de la
 * carga cuya `fecha_presentacion` cae en ese mes Y en el mismo año. Programado = total, Presentado = PRESENTADO,
 * Presentación tardía = PRESENTACION_TARDIA. Los no presentados no tienen fecha y no aparecen (igual que el Excel).
 */
final class MensualQuery
{
    /**
     * @return array{programado: list<int>, presentado: list<int>, tardia: list<int>} 12 valores cada uno, enero primero
     */
    public function serie(int $cargaId, int $anio, Oportunidad $op): array
    {
        $serie = ['programado' => array_fill(0, 12, 0), 'presentado' => array_fill(0, 12, 0), 'tardia' => array_fill(0, 12, 0)];

        $filas = Registro::where('carga_id', $cargaId)
            ->where('oportunidad', $op->value)
            ->whereNotNull('fecha_presentacion')
            ->whereRaw('EXTRACT(YEAR FROM fecha_presentacion) = ?', [$anio])
            ->toBase()
            ->selectRaw('EXTRACT(MONTH FROM fecha_presentacion)::int AS mes, estado, count(*) AS n')
            ->groupByRaw('EXTRACT(MONTH FROM fecha_presentacion), estado')
            ->get();

        foreach ($filas as $f) {
            $m = $f->mes - 1;
            $serie['programado'][$m] += $f->n;
            $serie['presentado'][$m] += $f->estado === Estado::PRESENTADO->value ? $f->n : 0;
            $serie['tardia'][$m] += $f->estado === Estado::PRESENTACION_TARDIA->value ? $f->n : 0;
        }

        return $serie;
    }
}
