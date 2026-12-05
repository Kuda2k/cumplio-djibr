<?php

namespace App\Djibr\Core;

use App\Models\Entidad;

/**
 * Upsert de la entidad con lo que trae el ctx del CORE, solo campos no vacíos (PLAN §5.1).
 * Las cargas apuntan a djibr_entidades, así que siempre se asegura antes de guardar nada.
 */
final class EntidadSync
{
    /** campo de djibr_entidades => [clave del ctx, largo máximo] */
    private const CAMPOS = [
        'nombre' => ['entidad_nombre', 255],
        'siglas' => ['entidad_siglas', 20],
        'logo_url' => ['entidad_logo_url', 500],
        'tipo_entidad' => ['tipo_entidad', 60],
        'nivel_gobierno' => ['nivel_gobierno', 60],
        'titular' => ['titular', 200],
        'titular_cargo' => ['titular_cargo', 200],
        'funcionario_responsable' => ['funcionario_responsable', 200],
        'funcionario_responsable_cargo' => ['funcionario_responsable_cargo', 200],
        'operador' => ['operador', 200],
        'modelo_operativo' => ['modelo_operativo', 120],
        'modelo_operativo_nombre' => ['modelo_operativo_nombre', 120],
    ];

    public static function asegurar(CoreContext $contexto): Entidad
    {
        $atributos = [];

        foreach (self::CAMPOS as $campo => [$clave, $largo]) {
            $valor = $contexto->ctx[$clave] ?? null;

            if (is_string($valor) && trim($valor) !== '') {
                $atributos[$campo] = mb_substr(trim($valor), 0, $largo);
            }
        }

        $existente = Entidad::find($contexto->entidadId);

        if ($existente === null) {
            $atributos['nombre'] ??= 'Entidad '.$contexto->entidadId;
            $atributos['siglas'] ??= mb_substr(SiglasEntidad::calcular($atributos['nombre']), 0, 20) ?: null;

            return Entidad::create(['id' => $contexto->entidadId] + $atributos);
        }

        $existente->fill($atributos)->save();

        return $existente;
    }
}
