<?php

namespace App\Djibr\Calc;

use App\Djibr\Core\AniosHabilitadosResolver;
use App\Djibr\Core\CurrentEntidad;
use App\Models\Registro;
use Illuminate\Support\Collection;

/**
 * ISCI, pregunta 13: registro de sujetos obligados (PLAN §6.8). Registros INICIO cuya `fecha_inicio` cae en el año `Y`,
 * tomados de la carga vigente de cada año habilitado, ordenados por fecha de inicio y nombre.
 */
final class IsciQuery
{
    public function __construct(private readonly AniosHabilitadosResolver $anios) {}

    /** @return Collection<int, Registro> */
    public function registros(int $entidadId, int $anio): Collection
    {
        return CurrentEntidad::usar($entidadId, function () use ($entidadId, $anio) {
            $cargas = CargasVigentes::deEntidad($entidadId, $this->anios->paraEntidadDeSesion($entidadId));

            if ($cargas === []) {
                return collect();
            }

            return Registro::query()
                ->whereIn('carga_id', array_map(fn ($c) => $c->id, $cargas))
                ->where('oportunidad', Oportunidad::INICIO->value)
                ->whereRaw('EXTRACT(YEAR FROM fecha_inicio) = ?', [$anio])
                ->orderBy('fecha_inicio')
                ->orderBy('nombre')
                ->get();
        });
    }

    public function cantidad(int $entidadId, int $anio): int
    {
        return $this->registros($entidadId, $anio)->count();
    }

    /** Evaluación del criterio (PLAN §6.8) según el indicador de Inicio. */
    public static function evaluacion(?float $pctInicio): string
    {
        return match (true) {
            $pctInicio === null => 'Sin datos',
            $pctInicio > 80 => 'Cumple: criterio específico 1',
            $pctInicio > 50 => 'Cumple parcialmente: criterio específico 2',
            default => 'No alcanza los criterios específicos',
        };
    }
}
