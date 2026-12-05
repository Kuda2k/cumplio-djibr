<?php

namespace App\Djibr\Data;

use App\Djibr\Panel\PermisosVM;

final readonly class DataVM
{
    /**
     * @param  list<int>  $anios
     * @param  list<array{mes: int, carga: ?CargaVM}>  $meses  12 filas fijas, Enero…Diciembre
     * @param  list<int>  $mesesConCarga  para que el modal pida confirmar el reemplazo
     * @param  list<FeriadoVM>  $feriados
     */
    public function __construct(
        public int $anio,
        public array $anios,
        public string $tab,
        public PermisosVM $puede,
        public array $meses,
        public ?CargaVM $ultima,
        public array $mesesConCarga,
        public ?AcumuladaVM $acumulada,
        public array $feriados,
        public ?ResultadoCargaVM $resultado,
    ) {}
}
