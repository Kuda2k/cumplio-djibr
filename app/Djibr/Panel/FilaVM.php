<?php

namespace App\Djibr\Panel;

use App\Djibr\Calc\Oportunidad;

final readonly class FilaVM
{
    /**
     * @param  list<BotonVM>  $botones
     * @param  ?float  $pct  porcentaje exacto del indicador (rellena el gauge)
     * @param  ?int  $gauge  número que se muestra dentro del gauge; null = sin dato ("—")
     */
    public function __construct(
        public Oportunidad $op,
        public array $botones,
        public ?float $pct,
        public ?int $gauge,
    ) {}
}
