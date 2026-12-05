<?php

namespace App\Djibr\Import;

use App\Djibr\Calc\Estado;
use App\Djibr\Calc\Oportunidad;
use Carbon\CarbonImmutable;

/** Una fila ya leída y normalizada del reporte (datos personales: no se registra en logs ni auditoría). */
final readonly class FilaImportada
{
    /** @param array<string, string> $original las 16 celdas como texto, con la cabecera original como clave */
    public function __construct(
        public int $numeral,
        public string $tipoDoc,
        public string $dni,
        public string $nombre,
        public ?string $cargo,
        public ?string $tipoFirma,
        public Oportunidad $oportunidad,
        public string $oportunidadRaw,
        public int $anio,
        public ?CarbonImmutable $fechaInicio,
        public ?CarbonImmutable $fechaCese,
        public ?CarbonImmutable $fechaPresentacion,
        public ?CarbonImmutable $fechaObservacion,
        public Estado $estado,
        public string $estadoRaw,
        public ?string $rol,
        public ?string $diasPresentacion,
        public ?string $tipoCese,
        public array $original,
    ) {}
}
