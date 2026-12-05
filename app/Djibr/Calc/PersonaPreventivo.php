<?php

namespace App\Djibr\Calc;

use Carbon\CarbonImmutable;

final readonly class PersonaPreventivo
{
    public function __construct(
        public string $dni,
        public string $nombre,
        public ?string $cargo,
        public CarbonImmutable $fechaInicio,
        public CarbonImmutable $cumple,
        public CarbonImmutable $plazoMaximo,
        public string $estado,
    ) {}
}
