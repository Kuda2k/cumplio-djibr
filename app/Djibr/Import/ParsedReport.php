<?php

namespace App\Djibr\Import;

use Carbon\CarbonImmutable;

final readonly class ParsedReport
{
    /**
     * @param  list<FilaImportada>  $filas
     * @param  list<string>  $advertencias
     * @param  array{total: int, oportunidades: array<string, int>, estados: array<string, int>, oportunidad_estado: array<string, array<string, int>>}  $resumen
     */
    public function __construct(
        public ?CarbonImmutable $fechaEmision,
        public CarbonImmutable $fechaCorte,
        public string $entidadReporte,
        public ?string $periodoReporte,
        public int $anio,
        public array $filas,
        public array $advertencias,
        public array $resumen,
    ) {}
}
