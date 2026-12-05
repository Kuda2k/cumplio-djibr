<?php

namespace App\Djibr\Import;

use RuntimeException;

/** El reporte no se puede cargar. Trae TODOS los errores encontrados, no solo el primero. */
final class InvalidReportException extends RuntimeException
{
    /** @param list<ErrorCarga> $errores */
    public function __construct(public readonly array $errores)
    {
        // El mensaje solo lleva códigos: el detalle (fila, columna) es para el usuario, no para los logs.
        parent::__construct('Reporte inválido: '.implode(', ', array_unique(array_map(fn (ErrorCarga $e) => $e->codigo, $errores))));
    }

    /** @return list<string> */
    public function codigos(): array
    {
        return array_values(array_unique(array_map(fn (ErrorCarga $e) => $e->codigo, $this->errores)));
    }

    /** @return list<string> */
    public function mensajes(): array
    {
        return array_map(fn (ErrorCarga $e) => $e->mensaje, $this->errores);
    }
}
