<?php

namespace App\Djibr\Panel;

use App\Djibr\Calc\Estado;

/**
 * Barras de "DJIBR por estado" (PLAN §9.2.3): largo = round(91 × n / máximo), mínimo 4 px si n > 0.
 */
final class BarrasEstado
{
    public const LARGO_MAXIMO = 91;

    private const FILAS = [
        ['estado' => Estado::PRESENTADO, 'centro' => 183, 'rotulo' => ['PRESENTADO'], 'color' => 'verde'],
        ['estado' => Estado::PRESENTACION_TARDIA, 'centro' => 221, 'rotulo' => ['PRESENTACION', 'TARDIA'], 'color' => 'naranja'],
        ['estado' => Estado::NO_PRESENTADO, 'centro' => 259, 'rotulo' => ['NO PRESENTADO'], 'color' => 'rojo'],
    ];

    public static function largo(int $n, int $maximo): int
    {
        if ($n <= 0 || $maximo <= 0) {
            return 0;
        }

        return max(4, (int) round(self::LARGO_MAXIMO * $n / $maximo));
    }

    /**
     * @return list<array{estado: string, n: int, largo: int, centro: int, rotulo: list<string>, color: string}>
     */
    public static function filas(EstadoResumenVM $resumen): array
    {
        $maximo = max(
            $resumen->n(Estado::PRESENTADO),
            $resumen->n(Estado::PRESENTACION_TARDIA),
            $resumen->n(Estado::NO_PRESENTADO),
        );

        return array_map(fn (array $fila) => [
            'estado' => $fila['estado']->value,
            'n' => $resumen->n($fila['estado']),
            'largo' => self::largo($resumen->n($fila['estado']), $maximo),
            'centro' => $fila['centro'],
            'rotulo' => $fila['rotulo'],
            'color' => $fila['color'],
        ], self::FILAS);
    }
}
