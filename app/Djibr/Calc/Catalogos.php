<?php

namespace App\Djibr\Calc;

use Normalizer;

/** Catálogos y normalización de texto (PLAN §6.1). */
final class Catalogos
{
    private const ESTADOS = [
        'PRESENTADO' => Estado::PRESENTADO,
        'PRESENTACION TARDIA' => Estado::PRESENTACION_TARDIA,
        'NO PRESENTADO' => Estado::NO_PRESENTADO,
        'ENVIADO POR PRESENTAR' => Estado::ENVIADO_POR_PRESENTAR,
        'ENVIADO POR PRESENTAR CGR' => Estado::ENVIADO_POR_PRESENTAR,
        'PENDIENTE' => Estado::PENDIENTE,
        'OBSERVADO' => Estado::OBSERVADO,
    ];

    private const OPORTUNIDADES = [
        'AL INICIO' => Oportunidad::INICIO,
        'INICIO' => Oportunidad::INICIO,
        'PERIODICA' => Oportunidad::PERIODICA,
        'PERIODICO' => Oportunidad::PERIODICA,
        'AL CESAR' => Oportunidad::CESE,
        'AL CESE' => Oportunidad::CESE,
        'CESE' => Oportunidad::CESE,
        'CESAR' => Oportunidad::CESE,
    ];

    /** Sin tildes (NFKD), en mayúsculas, espacios colapsados y recortado. */
    public static function norm(?string $s): string
    {
        $s = trim((string) $s);

        if ($s === '') {
            return '';
        }

        $descompuesto = Normalizer::normalize($s, Normalizer::FORM_KD);
        $sinMarcas = preg_replace('/\p{Mn}+/u', '', $descompuesto === false ? $s : $descompuesto) ?? $s;

        return trim(preg_replace('/\s+/u', ' ', mb_strtoupper($sinMarcas)) ?? '');
    }

    public static function estado(?string $raw): ?Estado
    {
        return self::ESTADOS[self::norm($raw)] ?? null;
    }

    public static function oportunidad(?string $raw): ?Oportunidad
    {
        return self::OPORTUNIDADES[self::norm($raw)] ?? null;
    }
}
