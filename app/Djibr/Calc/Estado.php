<?php

namespace App\Djibr\Calc;

enum Estado: string
{
    case PRESENTADO = 'PRESENTADO';
    case PRESENTACION_TARDIA = 'PRESENTACION_TARDIA';
    case NO_PRESENTADO = 'NO_PRESENTADO';
    case ENVIADO_POR_PRESENTAR = 'ENVIADO_POR_PRESENTAR';
    case PENDIENTE = 'PENDIENTE';
    case OBSERVADO = 'OBSERVADO';

    /** Numerador del indicador: presentado + enviado por presentar (PLAN §6.1). */
    public function esDentroDelPlazo(): bool
    {
        return $this === self::PRESENTADO || $this === self::ENVIADO_POR_PRESENTAR;
    }

    /** Resto del denominador: presentación tardía + no presentado + pendiente. OBSERVADO no entra. */
    public function esFueraDelPlazo(): bool
    {
        return $this === self::PRESENTACION_TARDIA || $this === self::NO_PRESENTADO || $this === self::PENDIENTE;
    }

    /** Correctivo = no presentado + pendiente. */
    public function esCorrectivo(): bool
    {
        return $this === self::NO_PRESENTADO || $this === self::PENDIENTE;
    }

    /** Ya presentó (a tiempo o tarde): no tiene días restantes ni de retraso. */
    public function yaPresento(): bool
    {
        return $this === self::PRESENTADO || $this === self::PRESENTACION_TARDIA;
    }

    /** Texto para filtros y listas de la interfaz (los PDF usan los literales del Anexo B.1). */
    public function rotulo(): string
    {
        return match ($this) {
            self::PRESENTADO => 'Presentado',
            self::PRESENTACION_TARDIA => 'Presentación tardía',
            self::NO_PRESENTADO => 'No presentado',
            self::ENVIADO_POR_PRESENTAR => 'Enviado por presentar CGR',
            self::PENDIENTE => 'Pendiente',
            self::OBSERVADO => 'Observado',
        };
    }
}
