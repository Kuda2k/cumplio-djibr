<?php

namespace App\Djibr\Reportes;

use RuntimeException;

/** El año no tiene ninguna carga: no hay nada que reportar. */
final class ReporteSinCargaException extends RuntimeException
{
    public function __construct(public readonly int $anio)
    {
        parent::__construct("No hay una carga para {$anio}.");
    }
}
