<?php

namespace App\Djibr\Panel;

use App\Djibr\Calc\Estado;

/** "DJIBR por estado": cuántos registros hay en cada estado del año seleccionado. */
final readonly class EstadoResumenVM
{
    /** @param array<string, int> $conteos clave = valor de {@see Estado} */
    public function __construct(public array $conteos) {}

    public function n(Estado $estado): int
    {
        return $this->conteos[$estado->value] ?? 0;
    }

    public function total(): int
    {
        return array_sum($this->conteos);
    }

    /** Registros en estados distintos de los tres que muestra el Panel. */
    public function otros(): int
    {
        return $this->total()
            - $this->n(Estado::PRESENTADO)
            - $this->n(Estado::PRESENTACION_TARDIA)
            - $this->n(Estado::NO_PRESENTADO);
    }

    /**
     * Desglose de los estados que el Panel no dibuja como barra, solo los que tienen registros. Es la línea
     * «Otros estados: N (Observado x, Pendiente y, Enviado por presentar z)» de debajo de las barras (PLAN §9.2.9).
     *
     * @return array<string, int> rótulo => cantidad
     */
    public function otrosDetalle(): array
    {
        $detalle = [];

        foreach (['Observado' => Estado::OBSERVADO, 'Pendiente' => Estado::PENDIENTE, 'Enviado por presentar' => Estado::ENVIADO_POR_PRESENTAR] as $rotulo => $estado) {
            if ($this->n($estado) > 0) {
                $detalle[$rotulo] = $this->n($estado);
            }
        }

        return $detalle;
    }
}
