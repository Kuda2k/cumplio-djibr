<?php

namespace App\Djibr\Import;

/** Las 16 columnas del reporte de la Contraloría, en el orden y con los títulos del Excel (PLAN §7.1). */
final class ColumnasReporte
{
    public const TITULOS = [
        'NUMERAL', 'TIPO DOC.', 'N° DOCUMENTO', 'NOMBRE DEL DECLARANTE', 'CARGO', 'TIPO FIRMA', 'OPORTUNIDAD',
        'AÑO PRESUPUESTAL', 'FECHA DE INICIO DEL CARGO', 'FECHA CESE DEL CARGO', 'FECHA PRESENTACIÓN',
        'FECHA DE OBSERVACIÓN DJIBR Y COMUNICACIÓN', 'ESTADOS DJIBR', 'ROL', 'DÍAS DE PRESENTACIÓN', 'TIPO CESE',
    ];

    /**
     * Títulos alternativos aceptados por columna (índice => títulos). El Excel que exporta la
     * Contraloría puede seguir usando los rótulos «DJI»; se aceptan para que la carga no se rompa.
     */
    public const ALIAS = [
        11 => ['FECHA DE OBSERVACIÓN DJI Y COMUNICACIÓN'],
        12 => ['ESTADOS DJI'],
    ];

    /** @return list<string> el título oficial seguido de sus alias */
    public static function aceptados(int $indice): array
    {
        return [self::TITULOS[$indice], ...(self::ALIAS[$indice] ?? [])];
    }
}
