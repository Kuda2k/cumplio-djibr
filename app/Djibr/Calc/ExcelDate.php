<?php

namespace App\Djibr\Calc;

use Carbon\CarbonImmutable;

final class ExcelDate
{
    /**
     * Réplica de `DATE(y, m, d)` de Excel: si el día no existe en ese mes, se desborda al mes siguiente
     * (29/02 en un año no bisiesto → 01/03; 31/04 → 01/05).
     */
    public static function date(int $y, int $m, int $d): CarbonImmutable
    {
        $ultimo = CarbonImmutable::create($y, $m, 1)->daysInMonth;

        if ($d <= $ultimo) {
            return CarbonImmutable::create($y, $m, $d);
        }

        return CarbonImmutable::create($y, $m, $ultimo)->addDays($d - $ultimo);
    }
}
