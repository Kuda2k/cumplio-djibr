<?php

namespace App\Models\Djibr;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Sin SoftDeletes: contrato compatible con el catálogo heredado. */
final class CatalogoOpcion extends Model
{
    protected $table = 'djibr_catalogo_opciones';

    protected $fillable = ['catalogo_id', 'codigo', 'nombre', 'descripcion', 'metadata', 'orden', 'activo'];

    protected $casts = ['activo' => 'boolean', 'orden' => 'integer', 'metadata' => 'array'];

    public function catalogo(): BelongsTo
    {
        return $this->belongsTo(Catalogo::class, 'catalogo_id');
    }
}
