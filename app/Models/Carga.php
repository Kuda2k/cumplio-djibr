<?php

namespace App\Models;

use App\Models\Scopes\EntidadScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Una carga por entidad, año y mes. */
#[ScopedBy([EntidadScope::class])]
class Carga extends Model
{
    protected $table = 'djibr_cargas';

    protected $fillable = [
        'entidad_id', 'anio', 'mes', 'fecha_corte', 'fecha_emision', 'entidad_reporte', 'periodo_reporte',
        'archivo_path', 'archivo_nombre', 'archivo_sha256', 'archivo_bytes', 'total_registros', 'resumen',
        'usuario_core_id', 'usuario_nombre',
    ];

    protected function casts(): array
    {
        return [
            'anio' => 'integer',
            'mes' => 'integer',
            'fecha_corte' => 'immutable_datetime',
            'fecha_emision' => 'immutable_datetime',
            'archivo_bytes' => 'integer',
            'total_registros' => 'integer',
            'resumen' => 'array',
        ];
    }

    public function entidad(): BelongsTo
    {
        return $this->belongsTo(Entidad::class, 'entidad_id');
    }

    public function registros(): HasMany
    {
        return $this->hasMany(Registro::class, 'carga_id');
    }
}
