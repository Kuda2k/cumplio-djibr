<?php

namespace App\Djibr\Reportes;

use RuntimeException;

/** Gotenberg no respondió o devolvió algo que no es un PDF. El mensaje es el que ve el usuario. */
final class ReporteNoDisponibleException extends RuntimeException
{
    public const MENSAJE = 'No se pudo generar el PDF. Intenta en unos minutos.';

    public function __construct(?\Throwable $anterior = null)
    {
        parent::__construct(self::MENSAJE, 0, $anterior);
    }
}
