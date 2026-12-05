<?php

namespace App\Djibr\Support;

/**
 * "MARTA ELENA DE LA ROCA" → "Marta Elena de la Roca". Respeta Ñ y tildes (mb_*).
 */
final class NombrePropio
{
    private const CONECTORES = ['de', 'del', 'la', 'las', 'los', 'y', 'e'];

    public static function formatear(string $s): string
    {
        $palabras = preg_split('/\s+/u', trim($s), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        foreach ($palabras as $i => $palabra) {
            $palabra = mb_strtolower($palabra);

            $palabras[$i] = $i > 0 && in_array($palabra, self::CONECTORES, true)
                ? $palabra
                : self::capitalizar($palabra);
        }

        return implode(' ', $palabras);
    }

    /** Mayúscula al inicio y tras guion o apóstrofo: "o'brien-ruiz" → "O'Brien-Ruiz". */
    private static function capitalizar(string $palabra): string
    {
        return preg_replace_callback(
            '/(^|[-\'’])(\p{L})/u',
            fn (array $m) => $m[1].mb_strtoupper($m[2]),
            $palabra,
        ) ?? $palabra;
    }
}
