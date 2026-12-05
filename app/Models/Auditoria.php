<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Registro de acciones. `detalle` NUNCA lleva nombres ni DNI: solo ids, año, mes, tipo de reporte y conteos.
 * `entidad_id` y `usuario_core_id` pueden ser nulos (un ticket malformado no tiene entidad). Solo `created_at`.
 */
class Auditoria extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'djibr_auditoria';

    protected $fillable = ['entidad_id', 'usuario_core_id', 'accion', 'detalle', 'ip', 'user_agent'];

    protected function casts(): array
    {
        return ['detalle' => 'array'];
    }
}
