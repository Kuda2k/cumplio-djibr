<?php

namespace App\Djibr\Panel;

final readonly class BloqueVM
{
    /** @param list<FilaVM> $filas una por oportunidad: Inicio, Periódica, Cese */
    public function __construct(
        public int $anio,
        public int $total,
        public ?string $fechaCorte,
        public array $filas,
        public bool $sinCarga,
    ) {}
}
