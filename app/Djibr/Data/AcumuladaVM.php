<?php

namespace App\Djibr\Data;

final readonly class AcumuladaVM
{
    public const POR_PAGINA = 25;

    /**
     * @param  list<list<string>>  $filas  solo la página actual, 16 celdas por fila
     * @param  list<CargaVM>  $cortes  cargas del año para el selector de corte
     */
    public function __construct(
        public ?CargaVM $corte,
        public array $cortes,
        public array $filas,
        public int $totalCorte,
        public int $totalFiltrado,
        public string $q,
        public string $op,
        public string $estado,
        public int $pagina,
        public int $paginas,
        public array $anios = [],
        public array $aniosSeleccionados = [],
        public array $mesInicio = [],
        public array $mesCese = [],
        public array $mesPresentacion = [],
        public array $oportunidades = [],
        public array $estadosSeleccionados = [],
        public array $totalesAnuales = [],
        public int $totalAcumulado = 0,
    ) {}

    public function hayFiltros(): bool
    {
        return $this->q !== '' || $this->aniosSeleccionados !== [] || $this->mesInicio !== [] || $this->mesCese !== [] || $this->mesPresentacion !== [] || $this->oportunidades !== [] || $this->estadosSeleccionados !== [];
    }
}
