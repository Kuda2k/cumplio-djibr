<?php

namespace App\Djibr\Calc;

/**
 * Indicador = dentro × 100 / (dentro + fuera). El gauge es ese porcentaje redondeado half-up a entero.
 * Dentro = PRESENTADO + ENVIADO_POR_PRESENTAR; fuera = PRESENTACION_TARDIA + NO_PRESENTADO + PENDIENTE.
 * OBSERVADO cuenta en el Monitoreo pero no aquí (PLAN §6.1 y §6.6).
 */
final class IndicadorCalculator
{
    /** @param iterable<Estado|string> $estados un elemento por registro */
    public function calcular(iterable $estados): Indicador
    {
        $conteos = [];

        foreach ($estados as $estado) {
            $clave = $estado instanceof Estado ? $estado->value : (string) $estado;
            $conteos[$clave] = ($conteos[$clave] ?? 0) + 1;
        }

        return $this->desdeConteos($conteos);
    }

    /** @param array<string, int> $conteos estado → cantidad (claves = valores de {@see Estado}) */
    public function desdeConteos(array $conteos): Indicador
    {
        $dentro = $fuera = 0;

        foreach ($conteos as $codigo => $n) {
            $estado = Estado::tryFrom((string) $codigo);

            if ($estado?->esDentroDelPlazo()) {
                $dentro += $n;
            } elseif ($estado?->esFueraDelPlazo()) {
                $fuera += $n;
            }
        }

        $denominador = $dentro + $fuera;

        if ($denominador === 0) {
            return new Indicador($dentro, $fuera, null, null);
        }

        $pct = $dentro * 100 / $denominador;

        return new Indicador($dentro, $fuera, $pct, (int) floor($pct + 0.5));
    }
}
