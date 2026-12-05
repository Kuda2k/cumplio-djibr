<?php

namespace App\Djibr\Data;

use App\Djibr\Calc\CargasVigentes;
use App\Djibr\Core\CurrentEntidad;
use App\Models\Carga;
use App\Models\Registro;

/**
 * Conteo F43: replica la seleccion de identidad mas reciente usada en F41A.
 * No usa el total acumulado, ni el numero historico del directorio OyUO.
 * Solo lee cargas vigentes por anio y registros asociados a la entidad activa.
 */
final class SujetosHabilitadosKpi
{
    public function contar(int $entidadId): int
    {
        return CurrentEntidad::usar($entidadId, function () use ($entidadId): int {
            $anios = Carga::query()->distinct()->pluck('anio')
                ->map(fn ($valor) => (int) $valor)->all();
            $vigentes = CargasVigentes::deEntidad($entidadId, $anios);
            if ($vigentes === []) {
                return 0;
            }

            $prioridad = [];
            krsort($vigentes, SORT_NUMERIC);
            foreach (array_values($vigentes) as $indice => $carga) {
                $prioridad[(int) $carga->id] = $indice;
            }

            // Misma precedencia F41A: carga vigente del anio mas reciente;
            // a igualdad de anio, registros sin cese y despues ultimo ID.
            $registros = Registro::query()
                ->where('entidad_id', $entidadId)
                ->whereIn('carga_id', array_keys($prioridad))
                ->whereNotNull('dni')
                ->get()
                ->all();

            // Precalcular las claves una sola vez: misma precedencia F41A,
            // evitando acceso Eloquent reiterado durante miles de comparaciones.
            $rangoOrden = [];
            $ceseOrden = [];
            $idOrden = [];
            foreach ($registros as $registro) {
                $rangoOrden[] = $prioridad[$registro->carga_id] ?? PHP_INT_MAX;
                $ceseOrden[] = $registro->fecha_cese === null ? 1 : 0;
                $idOrden[] = -(int) $registro->id;
            }

            if (count($registros) > 1) {
                array_multisort(
                    $rangoOrden, SORT_ASC, SORT_NUMERIC,
                    $ceseOrden, SORT_ASC, SORT_NUMERIC,
                    $idOrden, SORT_ASC, SORT_NUMERIC,
                    $registros
                );
            }

            $ultimoPorDni = [];
            foreach ($registros as $registro) {
                $dni = trim((string) $registro->dni);
                if ($dni !== '' && !isset($ultimoPorDni[$dni])) {
                    $ultimoPorDni[$dni] = $registro;
                }
            }

            $habilitados = [];
            foreach ($ultimoPorDni as $registro) {
                // El estado DJIBR (presentado/tardia/no presentado) NO es estado laboral.
                $tipoCese = trim((string) ($registro->tipo_cese ?? ''));
                if ($registro->fecha_cese !== null || $tipoCese !== '') {
                    continue;
                }
                $dni = trim((string) $registro->dni);
                $cargo = trim((string) ($registro->cargo ?? ''));
                $cargoClave = mb_strtolower(preg_replace('/\s+/u', ' ', $cargo) ?? $cargo, 'UTF-8');
                if ($cargoClave === '') {
                    continue;
                }
                $habilitados[$entidadId.'|'.$dni.'|'.$cargoClave] = true;
            }

            return count($habilitados);
        });
    }
}
