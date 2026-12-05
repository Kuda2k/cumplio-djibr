<?php

declare(strict_types=1);

namespace App\Services\Djibr;

use InvalidArgumentException;

/**
 * Referencia NO instalada: cálculo anual del Observatorio Anticorrupción CGR.
 *
 * Recibe los porcentajes reales de los reportes de Inicio, Periódica y Cese
 * para UNA MISMA entidad y año; NO consulta BD ni calcula cada reporte.
 * La precisión recibida se conserva hasta el redondeo de presentación.
 */
final class ObservatorioAnticorrupcionCalculator
{
    private const PESO_INICIO = 0.34;
    private const PESO_PERIODICA = 0.33;
    private const PESO_CESE = 0.33;

    /**
     * @return array{avance_exacto: float, avance_mostrado: int, por_avanzar_exacto: float, por_avanzar_mostrado: int, ponderaciones: array{inicio: float, periodica: float, cese: float}}
     */
    public static function calcular(float $inicio, float $periodica, float $cese): array
    {
        self::validar('inicio', $inicio);
        self::validar('periodica', $periodica);
        self::validar('cese', $cese);

        $avance = ($inicio * self::PESO_INICIO)
            + ($periodica * self::PESO_PERIODICA)
            + ($cese * self::PESO_CESE);
        $mostrado = (int) round($avance, 0, PHP_ROUND_HALF_UP);

        return [
            'avance_exacto' => $avance,
            'avance_mostrado' => $mostrado,
            'por_avanzar_exacto' => 100.0 - $avance,
            'por_avanzar_mostrado' => 100 - $mostrado,
            'ponderaciones' => [
                'inicio' => self::PESO_INICIO,
                'periodica' => self::PESO_PERIODICA,
                'cese' => self::PESO_CESE,
            ],
        ];
    }

    private static function validar(string $nombre, float $valor): void
    {
        if (!is_finite($valor) || $valor < 0.0 || $valor > 100.0) {
            throw new InvalidArgumentException(
                sprintf('El avance %s debe ser un porcentaje finito entre 0 y 100.', $nombre)
            );
        }
    }
}
