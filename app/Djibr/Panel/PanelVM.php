<?php

namespace App\Djibr\Panel;

final readonly class PanelVM
{
    /**
     * @param  list<int>  $anios  años habilitados, ascendente
     * @param  list<BloqueVM>  $bloques  un bloque por año, ascendente
     */
    public function __construct(
        public EntidadVM $entidad,
        public int $anio,
        public int $mes,
        public array $anios,
        public EstadoResumenVM $porEstado,
        public int $totalRegistros,
        public array $bloques,
        public PermisosVM $puede,
    ) {}

    /** Zoom del contenedor de bloques con 4 o 5 años (PLAN §9.2.7); null con 3 o menos. */
    public function zoomBloques(): ?float
    {
        $n = count($this->bloques);

        return $n > 3 ? round(1151 / (354 * ($n - 1) + 344), 4) : null;
    }
}
