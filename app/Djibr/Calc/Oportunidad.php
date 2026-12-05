<?php

namespace App\Djibr\Calc;

enum Oportunidad: string
{
    case INICIO = 'INICIO';
    case PERIODICA = 'PERIODICA';
    case CESE = 'CESE';

    /** Texto de la pestaña vertical del Panel. */
    public function pestana(): string
    {
        return match ($this) {
            self::INICIO => 'Inicio',
            self::PERIODICA => 'Periódico',
            self::CESE => 'Cese',
        };
    }

    /** Texto para filtros y listas de la interfaz. */
    public function rotulo(): string
    {
        return match ($this) {
            self::INICIO => 'Inicio',
            self::PERIODICA => 'Periódica',
            self::CESE => 'Cese',
        };
    }

    /** Sufijo de las clases CSS y de los tipos de reporte: inicio, periodica, cese. */
    public function slug(): string
    {
        return strtolower($this->value);
    }
}
