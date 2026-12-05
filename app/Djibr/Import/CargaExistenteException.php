<?php

namespace App\Djibr\Import;

use App\Djibr\Support\FechaEs;
use RuntimeException;

/** El mes ya tiene una carga y no llegó la confirmación de reemplazo (HTTP 409, PLAN §7.4 paso 3). */
final class CargaExistenteException extends RuntimeException
{
    public function __construct(public readonly int $anio, public readonly int $mes)
    {
        parent::__construct('Ya existe una carga para '.FechaEs::mes($mes).'. Vuelve a subir el archivo y confirma el reemplazo.');
    }
}
