<?php

namespace App\Policies;

use App\Dji\Core\ContextoSesion;
use App\Dji\Core\DjiPermissions;

/** No hay usuarios de Laravel: los permisos de una Policy salen del ctx de la sesión del CORE (PLAN §8.6). */
trait UsaPermisosDji
{
    private function puede(string $accion): bool
    {
        return DjiPermissions::desde(ContextoSesion::ctx())->puede($accion);
    }
}
