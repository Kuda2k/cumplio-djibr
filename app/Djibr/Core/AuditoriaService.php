<?php

namespace App\Djibr\Core;

use App\Models\Auditoria;

/**
 * Escribe en djibr_auditoria. El `detalle` lleva ids, año, mes, tipo de reporte y conteos: NUNCA nombres ni DNI.
 */
final class AuditoriaService
{
    /** Claves que jamás se guardan aunque alguien las pase. */
    private const PROHIBIDAS = ['dni', 'nombre', 'nombres', 'documento', 'n_documento', 'declarante', 'fila', 'filas'];

    /** @param array<string, mixed> $detalle */
    public function registrar(string $accion, ?int $entidadId, ?int $usuarioCoreId, array $detalle = []): Auditoria
    {
        // En una petición web hay sesión; en comandos (djibr:demo) no hay IP ni navegador que registrar.
        $request = app()->bound('request') && request()->hasSession() ? request() : null;

        return Auditoria::create([
            'entidad_id' => $entidadId,
            'usuario_core_id' => $usuarioCoreId,
            'accion' => $accion,
            'detalle' => array_diff_key($detalle, array_flip(self::PROHIBIDAS)),
            'ip' => $request?->ip(),
            'user_agent' => $request === null ? null : mb_substr((string) $request->userAgent(), 0, 255),
        ]);
    }
}
