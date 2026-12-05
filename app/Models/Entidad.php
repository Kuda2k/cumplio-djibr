<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Espejo mínimo de la entidad del CORE. El id es el `entidad_id` del CORE (no autoincremental). */
class Entidad extends Model
{
    protected $table = 'djibr_entidades';

    public $incrementing = false;

    protected $keyType = 'int';

    protected $fillable = [
        'id', 'nombre', 'siglas', 'logo_url', 'logo_cache_path', 'tipo_entidad', 'nivel_gobierno',
        'titular', 'titular_cargo', 'funcionario_responsable', 'funcionario_responsable_cargo', 'operador',
        'modelo_operativo', 'modelo_operativo_nombre', 'anios_habilitados', 'ultimo_ingreso_at',
    ];

    protected function casts(): array
    {
        return [
            'anios_habilitados' => 'array',
            'ultimo_ingreso_at' => 'immutable_datetime',
        ];
    }

    public function cargas(): HasMany
    {
        return $this->hasMany(Carga::class, 'entidad_id');
    }
}
