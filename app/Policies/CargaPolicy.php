<?php

namespace App\Policies;

use App\Djibr\Core\CurrentEntidad;
use App\Models\Carga;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Permisos sobre las cargas (PLAN §8.6). No hay usuarios de Laravel: todo sale del ctx de la sesión.
 * Cargar, reemplazar, mover y descargar el original exigen `operar`; eliminar, `eliminar` (o `operar` si el CORE no lo manda).
 */
class CargaPolicy
{
    use UsaPermisosDjibr;

    private function esDeLaEntidad(Carga $carga): bool
    {
        return CurrentEntidad::hayEntidad() && $carga->entidad_id === CurrentEntidad::id();
    }

    public function create(?Authenticatable $user): bool
    {
        return $this->puede('operar');
    }

    public function update(?Authenticatable $user, Carga $carga): bool
    {
        return $this->puede('operar') && $this->esDeLaEntidad($carga);
    }

    public function delete(?Authenticatable $user, Carga $carga): bool
    {
        return $this->puede('eliminar') && $this->esDeLaEntidad($carga);
    }

    public function download(?Authenticatable $user, Carga $carga): bool
    {
        return $this->puede('operar') && $this->esDeLaEntidad($carga);
    }
}
