<?php

namespace App\Djibr\Dashboard;

use App\Djibr\Calc\CargasVigentes;
use App\Djibr\Calc\CalendarioHabil;
use App\Djibr\Calc\ProgramacionMensualQuery;
use App\Djibr\Calc\ConteosCarga;
use App\Djibr\Calc\IndicadorCalculator;
use App\Djibr\Calc\IsciQuery;
use App\Djibr\Calc\MensualQuery;
use App\Djibr\Calc\Oportunidad;
use App\Djibr\Calc\TendenciaQuery;
use App\Djibr\Core\AniosHabilitadosResolver;
use App\Djibr\Core\CurrentEntidad;
use App\Djibr\Support\FechaEs;
use App\Models\Carga;

/**
 * Dashboard del año (PLAN §9.4 y §6.11) sobre la carga vigente del año, desde la base de datos y con los mismos
 * servicios del Panel: indicador por oportunidad, Observatorio (0,34 / 0,33 / 0,33), ISCI P.13, series mensual y tendencia.
 */
final class DashboardService
{
    private const PESOS = ['INICIO' => 0.34, 'PERIODICA' => 0.33, 'CESE' => 0.33];

    private const COLOR_ESTADO = [
        'PRESENTADO' => '#05bc57',
        'PRESENTACION_TARDIA' => '#f2750f',
        'NO_PRESENTADO' => '#e00000',
    ];

    private const COLOR_OPORTUNIDAD = ['INICIO' => '#0070c0', 'PERIODICA' => '#f47600', 'CESE' => '#e00000'];

    private const ETIQUETAS_OP = ['INICIO' => 'Inicio', 'PERIODICA' => 'Periódica', 'CESE' => 'Cese'];

    private const ETIQUETAS_ESTADO = ['PRESENTADO' => 'Presentado', 'PRESENTACION_TARDIA' => 'Presentación tardía', 'NO_PRESENTADO' => 'No presentado'];

    public function __construct(
        private readonly AniosHabilitadosResolver $anios,
        private readonly IndicadorCalculator $indicador,
        private readonly IsciQuery $isci,
        private readonly MensualQuery $mensual,
        private readonly TendenciaQuery $tendencia,
    ) {}

    public function build(int $entidadId, ?int $anio = null): DashboardVM
    {
        return CurrentEntidad::usar($entidadId, function () use ($entidadId, $anio) {
            $habilitados = $this->anios->paraEntidadDeSesion($entidadId);
            $vigentes = CargasVigentes::deEntidad($entidadId, $habilitados);

            $anio = CargasVigentes::anioPorDefecto($habilitados, $vigentes, $anio);

            $carga = $vigentes[$anio] ?? null;
            $conteo = $carga === null ? [] : ConteosCarga::porOportunidadEstado($carga);
            $universo = array_sum(array_map('array_sum', $conteo));
            $indicadores = [];
            foreach (array_keys(self::PESOS) as $op) {
                $indicadores[$op] = $this->indicador->desdeConteos($conteo[$op] ?? [])->pct;
            }

            return new DashboardVM(
                anio: $anio,
                anios: $habilitados,
                corte: $carga?->fecha_corte->toDateTimeImmutable(),
                kpis: $this->kpis($conteo, $universo),
                consolidado: $this->consolidado($conteo, $universo),
                observatorio: $this->observatorio($indicadores),
                isci: [
                    'registros' => $this->isci->cantidad($entidadId, $anio),
                    'pct' => $indicadores['INICIO'],
                    'texto' => IsciQuery::evaluacion($indicadores['INICIO']),
                ],
                graficos: $this->graficos($entidadId, $anio, $carga, $conteo),
                unSoloCorte: Carga::where('anio', $anio)->count() < 2,
            );
        });
    }

    /**
     * @param  array<string, array<string, int>>  $conteo
     * @return list<array{titulo: string, n: int, pct: ?float, color: string}>
     */
    private function kpis(array $conteo, int $universo): array
    {
        $total = fn (string $estado) => array_sum(array_column($conteo, $estado));
        $pct = fn (int $n) => $universo === 0 ? null : 100 * $n / $universo;

        return [
            ['titulo' => 'Universo', 'n' => $universo, 'pct' => $universo === 0 ? null : 100.0, 'color' => '#0070c0'],
            ['titulo' => 'Presentado', 'n' => $total('PRESENTADO'), 'pct' => $pct($total('PRESENTADO')), 'color' => self::COLOR_ESTADO['PRESENTADO']],
            ['titulo' => 'Presentación tardía', 'n' => $total('PRESENTACION_TARDIA'), 'pct' => $pct($total('PRESENTACION_TARDIA')), 'color' => self::COLOR_ESTADO['PRESENTACION_TARDIA']],
            ['titulo' => 'No presentado', 'n' => $total('NO_PRESENTADO'), 'pct' => $pct($total('NO_PRESENTADO')), 'color' => self::COLOR_ESTADO['NO_PRESENTADO']],
        ];
    }

    /**
     * Consolidado (#): estado × oportunidad. Consolidado (%): cada celda sobre el total del año.
     *
     * @param  array<string, array<string, int>>  $conteo
     */
    private function consolidado(array $conteo, int $universo): array
    {
        $filas = $pct = [];
        $pctDe = fn (int $n) => $universo === 0 ? null : 100 * $n / $universo;

        foreach (self::ETIQUETAS_ESTADO as $estado => $etiqueta) {
            $n = array_map(fn (string $op) => $conteo[$op][$estado] ?? 0, array_keys(self::ETIQUETAS_OP));
            $filas[] = ['etiqueta' => $etiqueta, 'inicio' => $n[0], 'periodica' => $n[1], 'cese' => $n[2], 'total' => array_sum($n)];
            $pct[] = ['etiqueta' => $etiqueta, 'inicio' => $pctDe($n[0]), 'periodica' => $pctDe($n[1]), 'cese' => $pctDe($n[2]), 'total' => $pctDe(array_sum($n))];
        }

        $suma = fn (string $op) => array_sum(array_map(fn (string $e) => $conteo[$op][$e] ?? 0, array_keys(self::ETIQUETAS_ESTADO)));
        $totales = array_map($suma, array_keys(self::ETIQUETAS_OP));
        $filas[] = ['etiqueta' => 'Total', 'inicio' => $totales[0], 'periodica' => $totales[1], 'cese' => $totales[2], 'total' => array_sum($totales)];
        $pct[] = ['etiqueta' => 'Total', 'inicio' => $pctDe($totales[0]), 'periodica' => $pctDe($totales[1]), 'cese' => $pctDe($totales[2]), 'total' => $pctDe(array_sum($totales))];

        return ['filas' => $filas, 'pct' => $pct];
    }

    /** @param array<string, ?float> $indicadores */
    private function observatorio(array $indicadores): array
    {
        $filas = [];
        foreach (self::ETIQUETAS_OP as $op => $etiqueta) {
            $avance = $indicadores[$op];
            $filas[] = [
                'etiqueta' => $etiqueta,
                'avance' => $avance,
                'porAvanzar' => $avance === null ? null : 100 - $avance,
                'peso' => number_format(self::PESOS[$op] * 100, 0).' %',
            ];
        }

        $total = in_array(null, $indicadores, true)
            ? null
            : array_sum(array_map(fn (string $op) => self::PESOS[$op] * $indicadores[$op], array_keys(self::PESOS)));

        // Sin datos de una oportunidad no hay Observatorio: se muestra «—» y se dice cuál falta.
        $faltan = array_values(array_map(fn (string $op) => self::ETIQUETAS_OP[$op], array_filter(array_keys(self::PESOS), fn (string $op) => $indicadores[$op] === null)));

        return ['filas' => $filas, 'total' => $total, 'faltan' => $faltan];
    }

    /**
     * @param  array<string, array<string, int>>  $conteo
     * @return array<string, mixed>
     */
    private function graficos(int $entidadId, int $anio, ?Carga $carga, array $conteo): array
    {
        $apiladas = [];
        foreach (self::ETIQUETAS_ESTADO as $estado => $etiqueta) {
            $apiladas[] = [
                'label' => $etiqueta,
                'color' => self::COLOR_ESTADO[$estado],
                'data' => array_map(fn (string $op) => $conteo[$op][$estado] ?? 0, array_keys(self::ETIQUETAS_OP)),
            ];
        }

        $meses = array_map(fn (int $m) => FechaEs::mesCorto($m), range(1, 12));
        $mensual = $tendencia = [];

        foreach (self::ETIQUETAS_OP as $op => $etiqueta) {
            $serie = $carga === null
                ? ['programado' => array_fill(0, 12, 0), 'presentado' => array_fill(0, 12, 0), 'tardia' => array_fill(0, 12, 0)]
                : $this->mensual->serie($carga->id, $anio, Oportunidad::from($op));

            $mensual[$op] = ['titulo' => $etiqueta, 'labels' => $meses] + $serie;
        }

        foreach (['INICIO', 'PERIODICA'] as $op) {
            $tendencia[$op] = ['titulo' => self::ETIQUETAS_OP[$op]] + $this->tendencia->serie($entidadId, $anio, Oportunidad::from($op));
        }

        return [
            'colores' => ['estado' => self::COLOR_ESTADO, 'oportunidad' => self::COLOR_OPORTUNIDAD],
            'apiladas' => ['labels' => array_values(self::ETIQUETAS_OP), 'datasets' => $apiladas],
            'dona' => [
                'labels' => array_values(self::ETIQUETAS_ESTADO),
                'data' => array_map(fn (string $e) => array_sum(array_column($conteo, $e)), array_keys(self::ETIQUETAS_ESTADO)),
                'colores' => array_values(self::COLOR_ESTADO),
            ],
            'mensual' => $mensual,
            'programacionAnual' => ['labels' => $meses] + ($carga === null ? ['programado' => array_fill(0, 12, 0), 'presentado' => array_fill(0, 12, 0), 'tardia' => array_fill(0, 12, 0)] : (new ProgramacionMensualQuery(CalendarioHabil::paraEntidad($entidadId)))->serie($carga->id, $anio)),
            'tendencia' => $tendencia,
        ];
    }
}
