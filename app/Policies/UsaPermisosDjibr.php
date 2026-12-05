<?php

namespace App\Policies;

use App\Djibr\Core\ContextoSesion;
use App\Djibr\Core\DjibrPermissions;

/** No hay usuarios de Laravel: los permisos de una Policy salen del ctx de la sesión del CORE (PLAN §8.6). */
trait UsaPermisosDjibr
{
    private function puede(string $accion): bool
    {
        return DjibrPermissions::desde(ContextoSesion::ctx())->puede($accion);
    }
}
