<?php

namespace App\Djibr\Calc;

use App\Models\Registro;

/** Serie anual por oportunidad: vencimientos (15 hábiles) y presentaciones reales. */
final class ProgramacionMensualQuery
{
    public function __construct(private readonly CalendarioHabil $calendario) {}

    /** @return array{programado:list<int>,presentado:list<int>,tardia:list<int>} */
    public function serie(int $cargaId, int $anio, Oportunidad $op): array
    {
        $plazos = new PlazoCalculator($this->calendario);
        $resultado = ['programado' => array_fill(0, 12, 0), 'presentado' => array_fill(0, 12, 0), 'tardia' => array_fill(0, 12, 0)];

        Registro::query()->where('carga_id', $cargaId)->where('oportunidad', $op->value)->chunkById(500, function ($registros) use ($anio, &$resultado, $plazos): void {
            foreach ($registros as $r) {
                $plazo = $plazos->plazo($r, $anio);
                if ($plazo !== null && $plazo->year === $anio) {
                    $resultado['programado'][$plazo->month - 1]++;
                }
                $presentada = $r->fecha_presentacion;
                if ($presentada === null || $presentada->year !== $anio) {
                    continue;
                }
                if ($r->estado === Estado::PRESENTADO) {
                    $resultado['presentado'][$presentada->month - 1]++;
                } elseif ($r->estado === Estado::PRESENTACION_TARDIA) {
                    $resultado['tardia'][$presentada->month - 1]++;
                }
            }
        });

        return $resultado;
    }
}
