<?php

namespace App\Djibr\Panel;

use App\Djibr\Calc\Oportunidad;

/**
 * Anillo del gauge: 16 segmentos de r = 27 y grosor 8 en un SVG de 64 × 64 (PLAN §9.2.6).
 * Es el mismo dibujo del Panel y de los PDF.
 */
final class GaugeSegmentos
{
    public const SEGMENTOS = 16;

    public const LADO = 64;

    public const RADIO = 27;

    public const GROSOR = 8;

    private const SEPARACION = 4.0;

    /** Colores del tema (primer → último segmento lleno). */
    private const TEMAS = [
        'INICIO' => ['#196996', '#397c7f'],
        'PERIODICA' => ['#ae5d1b', '#ca7304'],
        'CESE' => ['#af1017', '#c12400'],
    ];

    /** Color de un segmento vacío según su ángulo medio (límite superior exclusivo). */
    private const COLORES_VACIO = [
        [60, '#ed420a'],
        [120, '#ff7200'],
        [160, '#ffa600'],
        [190, '#ffcf00'],
        [230, '#ffe900'],
        [260, '#e0fb00'],
        [290, '#a0ed00'],
        [330, '#00c719'],
        [360, '#00a65d'],
    ];

    /**
     * @param  ?float  $pct  porcentaje 0–100; null = sin dato (todos vacíos)
     * @return list<array{indice: int, lleno: bool, color: string, d: string}>
     */
    public static function calcular(?float $pct, Oportunidad $op): array
    {
        $llenos = [];
        for ($i = 0; $i < self::SEGMENTOS; $i++) {
            $llenos[$i] = $pct !== null && ($i + 0.5) / self::SEGMENTOS < $pct / 100;
        }

        $cuantosLlenos = count(array_filter($llenos));
        [$desde, $hasta] = self::TEMAS[$op->value];
        $ancho = 360 / self::SEGMENTOS;
        $segmentos = [];
        $rangoLleno = 0;

        for ($i = 0; $i < self::SEGMENTOS; $i++) {
            if ($llenos[$i]) {
                $t = $cuantosLlenos > 1 ? $rangoLleno / ($cuantosLlenos - 1) : 0.0;
                $color = self::mezclar($desde, $hasta, $t);
                $rangoLleno++;
            } else {
                $color = self::colorVacio(($i + 0.5) * $ancho);
            }

            $segmentos[] = [
                'indice' => $i,
                'lleno' => $llenos[$i],
                'color' => $color,
                'd' => self::arco($i * $ancho + self::SEPARACION / 2, ($i + 1) * $ancho - self::SEPARACION / 2),
            ];
        }

        return $segmentos;
    }

    public static function colorVacio(float $anguloMedio): string
    {
        foreach (self::COLORES_VACIO as [$limite, $color]) {
            if ($anguloMedio < $limite) {
                return $color;
            }
        }

        return self::COLORES_VACIO[count(self::COLORES_VACIO) - 1][1];
    }

    /** Arco desde las 12 en sentido horario, ángulos en grados. */
    private static function arco(float $desde, float $hasta): string
    {
        $c = self::LADO / 2;
        $r = self::RADIO;

        return sprintf(
            'M%.2f %.2f A%d %d 0 0 1 %.2f %.2f',
            $c + $r * sin(deg2rad($desde)),
            $c - $r * cos(deg2rad($desde)),
            $r,
            $r,
            $c + $r * sin(deg2rad($hasta)),
            $c - $r * cos(deg2rad($hasta)),
        );
    }

    private static function mezclar(string $desde, string $hasta, float $t): string
    {
        $a = sscanf($desde, '#%02x%02x%02x');
        $b = sscanf($hasta, '#%02x%02x%02x');

        return sprintf(
            '#%02x%02x%02x',
            (int) round($a[0] + ($b[0] - $a[0]) * $t),
            (int) round($a[1] + ($b[1] - $a[1]) * $t),
            (int) round($a[2] + ($b[2] - $a[2]) * $t),
        );
    }
}
