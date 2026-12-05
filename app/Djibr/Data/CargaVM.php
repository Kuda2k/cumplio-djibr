<?php

namespace App\Djibr\Data;

use DateTimeImmutable;

final readonly class CargaVM
{
    public function __construct(
        public int $id,
        public int $anio,
        public int $mes,
        public DateTimeImmutable $corte,
        public int $registros,
        public string $archivo,
        public string $usuario,
        public DateTimeImmutable $fechaCarga,
        public array $resumen = [],
    ) {}
}
