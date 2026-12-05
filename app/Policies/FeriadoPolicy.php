<?php

namespace App\Policies;

use App\Djibr\Core\CurrentEntidad;
use App\Models\Feriado;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Feriados (PLAN §8.6): los de la entidad los administra quien puede `operar`; los globales (`entidad_id` nulo)
 * solo un rol del CORE SUPER o ADMIN_CORE.
 */
class FeriadoPolicy
{
    use UsaPermisosDjibr;

    public function create(?Authenticatable $user): bool
    {
        return $this->puede('operar');
    }

    public function createGlobal(?Authenticatable $user): bool
    {
        return $this->puede('feriados_globales');
    }

    public function update(?Authenticatable $user, Feriado $feriado): bool
    {
        return $this->administra($feriado);
    }

    public function delete(?Authenticatable $user, Feriado $feriado): bool
    {
        return $this->administra($feriado);
    }

    private function administra(Feriado $feriado): bool
    {
        if ($feriado->esGlobal()) {
            return $this->puede('feriados_globales');
        }

        return $this->puede('operar') && CurrentEntidad::hayEntidad() && $feriado->entidad_id === CurrentEntidad::id();
    }
}
