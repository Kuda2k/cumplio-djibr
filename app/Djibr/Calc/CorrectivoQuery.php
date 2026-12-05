<?php

namespace App\Djibr\Calc;

use App\Djibr\Core\AniosHabilitadosResolver;
use App\Djibr\Core\CurrentEntidad;
use App\Models\Registro;
use Illuminate\Support\Collection;

/**
 * Registros en Correctivo (NO_PRESENTADO + PENDIENTE) de la carga vigente del año, con su plazo y sus días de
 * retraso o restantes. REGLA UNICA VIGENTE F12: la fecha de corte de la carga NO se usa para plazos ni retrasos.
 * Se calcula contra el dia actual de America/Lima, con feriados globales y los de la entidad vigentes en BD.
 */
final class CorrectivoQuery
{
    public function __construct(private readonly AniosHabilitadosResolver $anios) {}

    /** @return Collection<int, array{registro: Registro, dias: DiasPlazo}> */
    public function filas(int $entidadId, int $anio, Oportunidad $op): Collection
    {
        return CurrentEntidad::usar($entidadId, function () use ($entidadId, $anio, $op) {
            $carga = CargasVigentes::deEntidad($entidadId, $this->anios->paraEntidadDeSesion($entidadId))[$anio] ?? null;

            if ($carga === null) {
                return collect();
            }

            $plazos = new PlazoCalculator(CalendarioHabil::paraEntidad($entidadId));
            // REGLA UNICA DJIBR F12 (obligatoria para INICIO, PERIODICA y CESE):
            // El Excel conserva su fecha de corte únicamente como metadato de la carga.
            // Días restantes y días de retraso se recalculan en CADA consulta contra la fecha
            // ACTUAL institucional (America/Lima), considerando los feriados nacionales y
            // particulares de esta entidad vigentes al consultar. NO cachear este resultado.
            $ref = \Carbon\CarbonImmutable::now('America/Lima')->startOfDay();

            return Registro::where('carga_id', $carga->id)
                ->where('oportunidad', $op->value)
                ->whereIn('estado', [Estado::NO_PRESENTADO->value, Estado::PENDIENTE->value])
                ->orderBy('fecha_inicio')->orderBy('nombre')
                ->get()
                ->map(fn (Registro $r) => ['registro' => $r, 'dias' => $plazos->dias($r, $ref, $anio)]);
        });
    }
}
