<?php

namespace App\Djibr\Panel;

use App\Djibr\Calc\Estado;

/**
 * Porciones de la torta "DJIBR por estado" (PLAN §9.2.3): sentido horario desde las 12,
 * NO PRESENTADO → PRESENTACION TARDIA → PRESENTADO → otros (gris).
 */
final class PieEstado
{
    public const LADO = 161;

    public const RADIO = 80;

    private const CENTRO = 80.5;

    /** El PNG pone los % a la mitad del radio (PLAN §9.2.3 decía 0,62). */
    private const RADIO_ETIQUETA = 0.5;

    private const COLOR_OTROS = '#9aa3ab';

    /** Etiquetas de la leyenda del PDF (los mismos nombres de estado de la leyenda del Anexo B.1). */
    private const NOMBRES = [
        'NO_PRESENTADO' => 'NO PRESENTADO',
        'PRESENTACION_TARDIA' => 'PRESENTACIÓN TARDIA',
        'PRESENTADO' => 'PRESENTADO',
        'OTROS' => 'OTROS',
    ];

    /** @var array<string, string> */
    private const COLORES = [
        'NO_PRESENTADO' => '#ff0606',
        'PRESENTACION_TARDIA' => '#f2750f',
        'PRESENTADO' => '#05bc57',
    ];

    /**
     * @param  int  $etiquetaDesde  % mínimo para escribir la etiqueta dentro de la porción (Panel: 3; PDF: 10, con leyenda aparte)
     * @return list<array{estado: string, nombre: string, n: int, pct: int, color: string, borde: string, completa: bool, d: string, dBorde: string, etiqueta: ?array{x: float, y: float, texto: string}}>
     */
    public static function porciones(EstadoResumenVM $resumen, int $etiquetaDesde = 3): array
    {
        $total = $resumen->total();

        if ($total === 0) {
            return [];
        }

        $orden = [
            ['NO_PRESENTADO', $resumen->n(Estado::NO_PRESENTADO), self::COLORES['NO_PRESENTADO']],
            ['PRESENTACION_TARDIA', $resumen->n(Estado::PRESENTACION_TARDIA), self::COLORES['PRESENTACION_TARDIA']],
            ['PRESENTADO', $resumen->n(Estado::PRESENTADO), self::COLORES['PRESENTADO']],
            ['OTROS', $resumen->otros(), self::COLOR_OTROS],
        ];

        $porciones = [];
        $desde = 0.0;

        foreach ($orden as [$estado, $n, $color]) {
            if ($n <= 0) {
                continue;
            }

            $barrido = 360 * $n / $total;
            $hasta = $desde + $barrido;
            $porcentaje = (int) round(100 * $n / $total);
            $completa = $barrido >= 359.99;
            $etiquetaR = self::RADIO * self::RADIO_ETIQUETA;
            $medio = deg2rad(($desde + $hasta) / 2);

            $porciones[] = [
                'estado' => $estado,
                'nombre' => self::NOMBRES[$estado],
                'n' => $n,
                'pct' => $porcentaje,
                'color' => $color,
                'borde' => self::oscurecer($color),
                'completa' => $completa,
                'd' => $completa ? '' : self::sector($desde, $hasta),
                'dBorde' => $completa ? '' : self::arco($desde, $hasta, self::RADIO - 1.5),
                'etiqueta' => $porcentaje >= $etiquetaDesde ? [
                    'x' => round(self::CENTRO + $etiquetaR * sin($medio), 2),
                    'y' => round(self::CENTRO - $etiquetaR * cos($medio), 2),
                    'texto' => $porcentaje.'%',
                ] : null,
            ];

            $desde = $hasta;
        }

        return $porciones;
    }

    private static function punto(float $grados, float $radio): array
    {
        return [
            self::CENTRO + $radio * sin(deg2rad($grados)),
            self::CENTRO - $radio * cos(deg2rad($grados)),
        ];
    }

    private static function sector(float $desde, float $hasta): string
    {
        [$x0, $y0] = self::punto($desde, self::RADIO);
        [$x1, $y1] = self::punto($hasta, self::RADIO);

        return sprintf(
            'M%.2f %.2f L%.2f %.2f A%d %d 0 %d 1 %.2f %.2f Z',
            self::CENTRO, self::CENTRO, $x0, $y0, self::RADIO, self::RADIO, ($hasta - $desde) > 180 ? 1 : 0, $x1, $y1,
        );
    }

    private static function arco(float $desde, float $hasta, float $radio): string
    {
        [$x0, $y0] = self::punto($desde, $radio);
        [$x1, $y1] = self::punto($hasta, $radio);

        return sprintf('M%.2f %.2f A%.1f %.1f 0 %d 1 %.2f %.2f', $x0, $y0, $radio, $radio, ($hasta - $desde) > 180 ? 1 : 0, $x1, $y1);
    }

    /** Mismo color al 70 % de luminosidad (anillo exterior más oscuro). */
    private static function oscurecer(string $hex): string
    {
        [$r, $g, $b] = sscanf($hex, '#%02x%02x%02x');

        return sprintf('#%02x%02x%02x', (int) round($r * 0.7), (int) round($g * 0.7), (int) round($b * 0.7));
    }
}
