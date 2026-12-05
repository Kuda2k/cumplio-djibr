<?php

namespace App\Djibr\Dashboard;

use DateTimeImmutable;

final readonly class DashboardVM
{
    /**
     * @param  list<int>  $anios
     * @param  list<array{titulo: string, n: int, pct: ?float, color: string}>  $kpis
     * @param  array{filas: list<array{etiqueta: string, inicio: int, periodica: int, cese: int, total: int}>, pct: list<array{etiqueta: string, inicio: ?float, periodica: ?float, cese: ?float, total: ?float}>}  $consolidado
     * @param  array{filas: list<array{etiqueta: string, avance: ?float, porAvanzar: ?float, peso: string}>, total: ?float, faltan: list<string>}  $observatorio
     * @param  array{registros: int, pct: ?float, texto: string}  $isci
     * @param  array<string, mixed>  $graficos  datos para Chart.js (van en un <script type="application/json">)
     */
    public function __construct(
        public int $anio,
        public array $anios,
        public ?DateTimeImmutable $corte,
        public array $kpis,
        public array $consolidado,
        public array $observatorio,
        public array $isci,
        public array $graficos,
        public bool $unSoloCorte,
    ) {}
}
