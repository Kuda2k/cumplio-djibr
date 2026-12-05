<?php

namespace App\Djibr\Core;

use RuntimeException;

/** Se consultó una tabla con aislamiento sin saber a qué entidad pertenece la petición. */
final class SinEntidadActivaException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct(
            'No hay entidad activa. En web sale de la sesión (djibr.ctx); en comandos, seeders, jobs y pruebas '
            .'se fija con CurrentEntidad::usar($id, fn) o CurrentEntidad::fijar($id).'
        );
    }
}
