<?php

declare(strict_types=1);

namespace App\Services\Djibr;

use App\Djibr\Reportes\ReporteService;
use App\Djibr\Reportes\ReporteSinCargaException;
use App\Djibr\Reportes\ReporteTipo;
use DomainException;
use UnexpectedValueException;

/**
 * Adaptador de solo lectura sobre los reportes MONITOREO, no sobre filas crudas de PostgreSQL.
 * Contrato de origen acreditado por las tres vistas de Monitoreo: cuadros[0], indicador, mensual.
 * No recalcula vencimientos, estados CGR ni el avance individual de cada oportunidad.
 */
final class DashboardReportesService
{
    private const OPORTUNIDADES = [
        'inicio' => ReporteTipo::INICIO_MONITOREO,
        'periodica' => ReporteTipo::PERIODICA_MONITOREO,
        'cese' => ReporteTipo::CESE_MONITOREO,
    ];

    private const MESES = ['Ene','Feb','Mar','Abr','May','Jun','Jul','Ago','Set','Oct','Nov','Dic'];

    public function __construct(private readonly ReporteService $reportes)
    {
    }

    /** @return array<string,mixed> */
    public function datos(int $entidadId, int $anio, int $mes): array
    {
        $fuentes = [];
        $faltantes = [];
        foreach (self::OPORTUNIDADES as $clave => $tipo) {
            try {
                // Argumentos idénticos a ReporteController::resolver para Monitoreo sin filtros.
                $reporte = $this->reportes->datos($tipo, $entidadId, $anio, $mes, null, null, [], false);
                $fuentes[$clave] = $this->normalizar($reporte, $clave);
            } catch (ReporteSinCargaException) {
                $fuentes[$clave] = null;
                $faltantes[] = $clave;
            }
        }

        // Sin las 3 oportunidades no se publica un consolidado numérico incompleto.
        $completo = $faltantes === [];
        $total = null;
        $estados = null;
        $tendencia = null;
        $observatorio = null;
        if ($completo) {
            $total = array_sum(array_column($fuentes, 'total'));
            $estados = [
                'presentado' => array_sum(array_column($fuentes, 'presentado')),
                'tardia' => array_sum(array_column($fuentes, 'tardia')),
                'no_presentado' => array_sum(array_column($fuentes, 'no_presentado')),
                'otros' => array_sum(array_column($fuentes, 'otros')),
            ];
            if (array_sum($estados) !== $total) {
                throw new DomainException('La suma de estados DJIBR no coincide con el universo de obligaciones.');
            }
            $tendencia = [];
            foreach (['programado','presentado','tardia'] as $serie) {
                $tendencia[$serie] = [];
                for ($i=0; $i<12; $i++) {
                    $tendencia[$serie][] = array_sum(array_map(
                        static fn (array $f): int => $f['mensual'][$serie][$i],
                        array_values($fuentes)
                    ));
                }
            }
            $pcts = array_map(static fn (array $f) => $f['pct'], $fuentes);
            if (!in_array(null, $pcts, true)) {
                $observatorio = ObservatorioAnticorrupcionCalculator::calcular(
                    (float) $pcts['inicio'], (float) $pcts['periodica'], (float) $pcts['cese']
                );
            }
        }
        return [
            'anio' => $anio,
            'meses' => self::MESES,
            'fuentes' => $fuentes,
            'faltantes' => $faltantes,
            'completo' => $completo,
            'universo' => $total,
            'estados' => $estados,
            'tendencia' => $tendencia,
            'observatorio' => $observatorio,
            'alcance' => 'Obligaciones de las tres oportunidades; no equivale necesariamente a personas únicas.',
        ];
    }

    /** @return array<string,mixed> */
    private function normalizar(array $datos, string $oportunidad): array
    {
        $universo = $datos['cuadros'][0] ?? null;
        if (!is_array($universo) || !isset($universo['total']) || !is_array($universo['filas'] ?? null)) {
            throw new UnexpectedValueException("El reporte {$oportunidad} no entregó cuadros[0] con total y filas.");
        }
        $total = $this->entero($universo['total'], 'total');
        $conteos = ['PRESENTADO'=>0, 'PRESENTACION TARDIA'=>0, 'NO PRESENTADO'=>0];
        foreach ($universo['filas'] as $fila) {
            if (!is_array($fila)) { throw new UnexpectedValueException('Fila de estado DJIBR inválida.'); }
            $estado = mb_strtoupper(trim((string) ($fila['estado'] ?? '')), 'UTF-8');
            $estado = strtr($estado, ['Á'=>'A','É'=>'E','Í'=>'I','Ó'=>'O','Ú'=>'U']);
            if (array_key_exists($estado, $conteos)) {
                $conteos[$estado] += $this->entero($fila['n'] ?? null, 'estado n');
            }
        }
        // Misma regla que la vista Monitoreo: otros = total - 3 estados principales.
        $otros = $total - array_sum($conteos);
        if ($otros < 0) {
            throw new DomainException("Estados CGR exceden el universo de {$oportunidad}.");
        }
        $indicador = $datos['indicador'] ?? null;
        if (!is_object($indicador) || !property_exists($indicador, 'pct') || !property_exists($indicador, 'gauge')) {
            throw new UnexpectedValueException("El reporte {$oportunidad} no entregó indicador->pct/gauge.");
        }
        $pct = $indicador->pct === null ? null : (float) $indicador->pct;
        $gauge = $indicador->gauge === null ? null : $this->entero($indicador->gauge, 'gauge');
        if ($pct !== null && (!is_finite($pct) || $pct < 0 || $pct > 100)) {
            throw new DomainException("Porcentaje de {$oportunidad} fuera de [0,100].");
        }
        $mensual = $datos['mensual'] ?? null;
        if (!is_array($mensual)) { throw new UnexpectedValueException("Mensual ausente: {$oportunidad}."); }
        $series = [];
        foreach (['programado','presentado','tardia'] as $nombre) {
            $lista = $mensual[$nombre] ?? null;
            if (!is_array($lista) || count($lista) !== 12) {
                throw new UnexpectedValueException("Serie {$nombre} debe incluir doce meses: {$oportunidad}.");
            }
            $series[$nombre] = array_map(fn ($n) => $this->entero($n, "mensual {$nombre}"), array_values($lista));
        }
        return [
            'total'=>$total,
            'presentado'=>$conteos['PRESENTADO'],
            'tardia'=>$conteos['PRESENTACION TARDIA'],
            'no_presentado'=>$conteos['NO PRESENTADO'],
            'otros'=>$otros,
            'pct'=>$pct,
            'gauge'=>$gauge,
            'mensual'=>$series,
        ];
    }

    private function entero(mixed $valor, string $campo): int
    {
        if ((is_int($valor) && $valor >= 0)
            || (is_string($valor) && ctype_digit($valor) && strlen($valor) < 12)) {
            return (int) $valor;
        }
        throw new UnexpectedValueException("El campo {$campo} debe ser un entero no negativo.");
    }
}
