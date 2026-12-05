<?php

namespace App\Djibr\Calc;

/** Resultado del indicador de una oportunidad (PLAN §6.6). Sin denominador: `pct` y `gauge` nulos. */
final readonly class Indicador
{
    public function __construct(
        public int $dentro,
        public int $fuera,
        public ?float $pct,
        public ?int $gauge,
    ) {}
}
