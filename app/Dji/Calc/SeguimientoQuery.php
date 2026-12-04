<?php

namespace App\Dji\Calc;

use App\Dji\Core\AniosHabilitadosResolver;
use App\Dji\Core\CurrentEntidad;
use App\Models\Registro;
use Illuminate\Support\Collection;

/** Listado de seguimiento para Periódica y Cese por oportunidad y año habilitado. */
final class SeguimientoQuery
{
    public function __construct(private readonly AniosHabilitadosResolver $anios) {}

    /** @return Collection<int,Registro> */
    public function registros(int $entidadId, int $anio, Oportunidad $op): Collection
    {
        return CurrentEntidad::usar($entidadId, function () use ($entidadId, $anio, $op) {
            $carga = CargasVigentes::deEntidad($entidadId, $this->anios->paraEntidadDeSesion($entidadId))[$anio] ?? null;
            if ($carga === null) {
                return collect();
            }
            return Registro::query()->where('carga_id', $carga->id)
                ->where('oportunidad', $op->value)
                ->orderBy('nombre')->orderBy('id')->get();
        });
    }
}
