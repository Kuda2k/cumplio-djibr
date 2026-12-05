<?php

namespace App\Djibr\Calc;

use App\Djibr\Core\AniosHabilitadosResolver;
use App\Djibr\Core\CurrentEntidad;
use App\Models\Registro;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * F25: proyeccion anual de obligaciones periodicas, no solo declaraciones existentes.
 * Una carga vigente POR AÑO segun F21; nunca se usa fecha_corte para calcular.
 * Identidad: DNI + entidad; se toma el registro mas reciente conocido para cese.
 * Presentacion: unicamente PERIODICA del año de la obligacion, nunca la de otro año.
 */
final class PreventivoQuery
{
    public function __construct(private readonly AniosHabilitadosResolver $anios) {}

    /**
     * Meses nulos = todos; filtros independientes y combinables.
     * @return Collection<int, PersonaPreventivo>
     */
    public function personas(int $entidadId, int $anio, ?int $mesCumple = null, ?int $mesPresenta = null): Collection
    {
        return CurrentEntidad::usar($entidadId, function () use ($entidadId, $anio, $mesCumple, $mesPresenta) {
            if (($mesCumple !== null && ($mesCumple < 1 || $mesCumple > 12))
                || ($mesPresenta !== null && ($mesPresenta < 1 || $mesPresenta > 12))) {
                return collect();
            }

            $cargas = CargasVigentes::deEntidad($entidadId, $this->anios->paraEntidadDeSesion($entidadId));
            if (!isset($cargas[$anio])) {
                return collect();
            }

            // Version mas nueva por DNI. Permite detectar ceses incorporados en cargas posteriores.
            // No excluimos los registros de INICIO ni CESE: son fuentes validas de situacion laboral.
            $cargasOrdenadas = array_values($cargas);
            usort($cargasOrdenadas, fn ($a, $b) => $b->anio <=> $a->anio);
            $ids = array_map(fn ($c) => $c->id, $cargasOrdenadas);
            $registros = Registro::query()
                ->whereIn('carga_id', $ids)
                ->whereNotNull('dni')
                ->orderByDesc('id')->get();
            $rango = [];
            foreach ($cargasOrdenadas as $pos => $carga) {
                $rango[$carga->id] = $pos;
            }
            // F65.3: mismas tres claves de precedencia, calculadas una vez por fila.
            // Evita comparar reiteradamente atributos Eloquent durante Collection::sort().
            $filas = $registros->all();
            $prioridades = [];
            $ceses = [];
            $idsOrden = [];
            foreach ($filas as $registro) {
                $prioridades[] = $rango[$registro->carga_id] ?? PHP_INT_MAX;
                $ceses[] = $registro->fecha_cese === null ? 1 : 0;
                $idsOrden[] = -(int) $registro->id;
            }
            if (count($filas) > 1) {
                array_multisort(
                    $prioridades, SORT_ASC, SORT_NUMERIC,
                    $ceses, SORT_ASC, SORT_NUMERIC,
                    $idsOrden, SORT_ASC, SORT_NUMERIC,
                    $filas
                );
            }
            $registros = collect($filas);

            $actuales = [];
            $inicios = [];
            $periodicas = [];
            foreach ($registros as $r) {
                $dni = trim((string) $r->dni);
                if ($dni === '') {
                    continue;
                }
                $actuales[$dni] ??= $r;
                if ($r->fecha_inicio !== null) {
                    $inicios[$dni] ??= $r->fecha_inicio;
                }
                if ((int) $r->carga_id === (int) $cargas[$anio]->id
                    && $r->oportunidad === Oportunidad::PERIODICA) {
                    $periodicas[$dni] ??= $r;
                }
            }

            $calendario = CalendarioHabil::paraEntidad($entidadId);
            $hoy = CarbonImmutable::now('America/Lima')->startOfDay();
            $personas = [];
            foreach ($actuales as $dni => $r) {
                $inicio = $r->fecha_inicio ?? ($inicios[$dni] ?? null);
                if ($inicio === null || $inicio->year >= $anio || $r->fecha_cese !== null) {
                    continue;
                }
                if ($mesCumple !== null && $inicio->month !== $mesCumple) {
                    continue;
                }
                $cumple = ExcelDate::date($anio, $inicio->month, $inicio->day);
                $plazo = $calendario->workday($cumple, PlazoCalculator::DIAS_HABILES);
                if ($mesPresenta !== null && $plazo->month !== $mesPresenta) {
                    continue;
                }
                $presentacion = $periodicas[$dni] ?? null;
                $estado = $presentacion?->estado;
                if ($estado === Estado::PRESENTADO) {
                    $situacion = 'PRESENTADO';
                } elseif ($estado === Estado::PRESENTACION_TARDIA) {
                    $situacion = 'PRESENTACION_TARDIA';
                } elseif ($presentacion?->fecha_presentacion !== null) {
                    $situacion = $presentacion->fecha_presentacion->startOfDay() <= $plazo
                        ? 'PRESENTADO' : 'PRESENTACION_TARDIA';
                } else {
                    $situacion = $hoy <= $plazo ? 'DENTRO_DEL_PLAZO' : 'NO_PRESENTADO';
                }
                $personas[] = new PersonaPreventivo($dni, (string) $r->nombre, $r->cargo, $inicio,
                    $cumple, $plazo, $situacion);
            }
            return collect($personas)
                ->sort(fn (PersonaPreventivo $a, PersonaPreventivo $b) => [
                    $a->cumple->toDateString(), $a->nombre, $a->dni,
                ] <=> [$b->cumple->toDateString(), $b->nombre, $b->dni])->values();
        });
    }
}
