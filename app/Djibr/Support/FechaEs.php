<?php

namespace App\Djibr\Support;

use DateTimeInterface;

final class FechaEs
{
    /** Perú: "Setiembre" (PLAN Anexo B.3). */
    public const MESES = [
        1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril', 5 => 'Mayo', 6 => 'Junio',
        7 => 'Julio', 8 => 'Agosto', 9 => 'Setiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
    ];

    private const MESES_CORTOS = [
        1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr', 5 => 'May', 6 => 'Jun',
        7 => 'Jul', 8 => 'Ago', 9 => 'Set', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic',
    ];

    private const DIAS_CORTOS = ['dom', 'lun', 'mar', 'mié', 'jue', 'vie', 'sáb'];

    private const DIAS = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];

    public static function mes(int $mes): string
    {
        return self::MESES[$mes] ?? '';
    }

    /** "Oct". */
    public static function mesCorto(int $mes): string
    {
        return self::MESES_CORTOS[$mes] ?? '';
    }

    /** "23/10/2026"; sin fecha, "-" (así se ven los vacíos en las tablas). */
    public static function corta(?DateTimeInterface $d): string
    {
        return $d === null ? '-' : $d->format('d/m/Y');
    }

    /** "23/10/2026 03:00". */
    public static function cortaConHora(?DateTimeInterface $d): string
    {
        return $d === null ? '-' : $d->format('d/m/Y H:i');
    }

    /** "vie, 23.Oct.2026". */
    public static function larga(DateTimeInterface $d): string
    {
        return sprintf(
            '%s, %s.%s.%s',
            self::DIAS_CORTOS[(int) $d->format('w')],
            $d->format('d'),
            self::MESES_CORTOS[(int) $d->format('n')],
            $d->format('Y'),
        );
    }

    /** "viernes". */
    public static function dia(DateTimeInterface $d): string
    {
        return self::DIAS[(int) $d->format('w')];
    }
}
