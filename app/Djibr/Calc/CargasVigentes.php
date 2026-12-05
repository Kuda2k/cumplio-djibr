<?php

namespace App\Djibr\Calc;

use App\Djibr\Core\CurrentEntidad;
use App\Models\Carga;

/**
 * REGLA UNICA DJIBR - CARGA VIGENTE (F21):
 * Para cada entidad y anio habilitado se selecciona SOLO la carga del mayor mes;
 * entre cargas del mismo mes, la de fecha_corte mas reciente; si hay empate,
 * la ultima importada (created_at) y finalmente el id mayor.
 * fecha_corte se usa AQUI exclusivamente para ordenar versiones del Excel:
 * NUNCA sustituye fecha_inicio, fecha_cese ni la fecha actual para calcular plazos.
 * Los datos visibles proceden del Excel de la carga elegida, sin modificar registros.
 */
final class CargasVigentes
{
    /**
     * @param  list<int>  $anios  años habilitados
     * @return array<int, Carga> año → su carga vigente (los años sin carga no aparecen)
     */
    public static function deEntidad(int $entidadId, array $anios): array
    {
        if ($anios === []) {
            return [];
        }

        return CurrentEntidad::usar($entidadId, function () use ($anios) {
            $vigentes = [];

            foreach (Carga::whereIn('anio', $anios)
                ->orderBy('anio')
                ->orderByDesc('mes')
                ->orderByDesc('fecha_corte')
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->get() as $carga) {
                $vigentes[$carga->anio] ??= $carga;
            }

            return $vigentes;
        });
    }

    /**
     * El año a mostrar: el pedido si es uno de los `$habilitados`; si no, el más reciente con carga vigente; si ninguno
     * tiene, el más reciente habilitado (PLAN §9.2). Una sola regla para el Panel, Data y el Dashboard.
     *
     * @param  list<int>  $habilitados
     * @param  array<int, Carga>  $vigentes  lo que devuelve {@see deEntidad()}
     */
    public static function anioPorDefecto(array $habilitados, array $vigentes, ?int $pedido): int
    {
        if (in_array($pedido, $habilitados, true)) {
            return $pedido;
        }

        $conCarga = array_values(array_intersect(array_keys($vigentes), $habilitados));

        return $conCarga !== [] ? max($conCarga) : ($habilitados === [] ? (int) now()->year : max($habilitados));
    }
}
