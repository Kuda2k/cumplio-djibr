<?php

namespace App\Djibr\Core;

/**
 * Siglas de una entidad: inicial de cada palabra salvo los conectores (PLAN §8.4).
 * "Municipalidad de Santa Sofía" → "MSS".
 */
final class SiglasEntidad
{
    private const CONECTORES = ['de', 'del', 'la', 'las', 'los', 'y', 'e'];

    public static function calcular(string $nombre): string
    {
        $siglas = '';

        foreach (preg_split('/\s+/u', trim($nombre), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $palabra) {
            $palabra = preg_replace('/^[^\p{L}\p{N}]+/u', '', $palabra) ?? '';

            if ($palabra === '' || in_array(mb_strtolower($palabra), self::CONECTORES, true)) {
                continue;
            }

            $siglas .= mb_strtoupper(mb_substr($palabra, 0, 1));
        }

        return $siglas;
    }
}
