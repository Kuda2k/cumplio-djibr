<?php

namespace App\Djibr\Calc;

use Carbon\CarbonImmutable;

/** Columnas de los reportes Correctivo (PLAN §6.5). Un registro tiene restantes o retraso, nunca los dos. */
final readonly class DiasPlazo
{
    public function __construct(
        public ?CarbonImmutable $plazo,
        public ?int $restantes,
        public ?int $retraso,
    ) {}
}
