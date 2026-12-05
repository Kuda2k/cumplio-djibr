<?php

namespace App\Djibr\Core;

use Illuminate\Http\Request;

/**
 * Sesion administrativa DJIBR: 30 minutos de inactividad desde la ultima solicitud valida.
 * El ticket CORE se consume solo en el ingreso. No se admite djibr.ctx (Web Usuario).
 */
final class AdminSession
{
    private const INACTIVIDAD_SEGUNDOS = 1800;

    public static function validarYRenovar(Request $request): bool
    {
        $admin = $request->session()->get('djibr.admin');
        $ahora = time();

        if (! is_array($admin)
            || ! is_int($admin['usuario_id'] ?? null)
            || $admin['usuario_id'] <= 0
            || ! is_int($admin['vence_at'] ?? null)
            || $admin['vence_at'] <= $ahora) {
            return false;
        }

        // Solo la actividad de una sesion ADMIN aun vigente desplaza el vencimiento.
        // Una sesion caducada nunca se reactiva sin un nuevo ingreso desde CORE.
        $admin['vence_at'] = $ahora + self::INACTIVIDAD_SEGUNDOS;
        $request->session()->put('djibr.admin', $admin);

        return true;
    }
}
