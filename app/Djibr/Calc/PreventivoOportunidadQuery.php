<?php

namespace App\Djibr\Calc;

use App\Djibr\Core\AniosHabilitadosResolver;
use App\Djibr\Core\CurrentEntidad;
use App\Models\Registro;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * F03: plazos preventivos de Inicio/Cese, sin alterar PreventivoQuery de Periódica.
 * Datos de la carga vigente del año solicitado, aislados por entidad y oportunidad.
 * La fecha de corte de la carga NO se utiliza en el cálculo de vencimiento.
 */
final class PreventivoOportunidadQuery
{
    public function __construct(private readonly AniosHabilitadosResolver $anios) {}

    /** @return Collection<int,array{registro:Registro,base:CarbonImmutable,plazo:CarbonImmutable,estado:string}> */
    public function filas(int $entidadId, int $anio, Oportunidad $op): Collection
    {
        if (!in_array($op, [Oportunidad::INICIO, Oportunidad::CESE], true)) {
            throw new \InvalidArgumentException('PreventivoOportunidadQuery solo admite Inicio y Cese');
        }

        return CurrentEntidad::usar($entidadId, function () use ($entidadId, $anio, $op) {
            $carga = CargasVigentes::deEntidad($entidadId, $this->anios->paraEntidadDeSesion($entidadId))[$anio] ?? null;
            if ($carga === null) {
                return collect();
            }
            $campo = $op === Oportunidad::INICIO ? 'fecha_inicio' : 'fecha_cese';
            $calendario = CalendarioHabil::paraEntidad($entidadId);
            $hoy = CarbonImmutable::now('America/Lima')->startOfDay();

            return Registro::query()
                ->where('carga_id', $carga->id)
                ->where('oportunidad', $op->value)
                ->whereNotNull($campo)
                ->whereDate($campo, '>=', sprintf('%04d-01-01', $anio))
                ->whereDate($campo, '<=', sprintf('%04d-12-31', $anio))
                ->orderBy($campo)->orderBy('nombre')->get()
                ->map(function (Registro $r) use ($campo, $calendario, $hoy) {
                    $base = $r->{$campo}->startOfDay();
                    $plazo = $calendario->workday($base, PlazoCalculator::DIAS_HABILES);
                    $estado = $r->estado;
                    if ($estado === Estado::PRESENTADO || $estado === Estado::PRESENTACION_TARDIA) {
                        $situacion = $estado->value;
                    } elseif ($r->fecha_presentacion !== null) {
                        $situacion = $r->fecha_presentacion->startOfDay() <= $plazo
                            ? 'PRESENTADO' : 'PRESENTACION_TARDIA';
                    } else {
                        $situacion = $hoy <= $plazo ? 'DENTRO_DEL_PLAZO' : 'NO_PRESENTADO';
                    }
                    return ['registro' => $r, 'base' => $base, 'plazo' => $plazo, 'estado' => $situacion];
                });
        });
    }
}
