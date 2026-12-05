<?php

namespace App\Djibr\Support;

final class Numero
{
    /** Separador de miles con coma, como el badge del PNG: 1300 → "1,300". */
    public static function miles(int $n): string
    {
        return number_format($n, 0, '.', ',');
    }

    /** Coma decimal, como pide el Dashboard (es-PE en el plano): 58.06 → "58,1". */
    public static function decimal(float $n, int $decimales = 1): string
    {
        return number_format($n, $decimales, ',', '');
    }

    /** "58,1 %"; sin dato, "—". */
    public static function porcentaje(?float $n, int $decimales = 1): string
    {
        return $n === null ? '—' : self::decimal($n, $decimales).' %';
    }
}
