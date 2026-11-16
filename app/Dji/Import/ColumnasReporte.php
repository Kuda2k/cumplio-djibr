<?php

namespace App\Dji\Import;

/** Las 16 columnas del reporte de la Contraloría, en el orden y con los títulos del Excel (PLAN §7.1). */
final class ColumnasReporte
{
    public const TITULOS = [
        'NUMERAL', 'TIPO DOC.', 'N° DOCUMENTO', 'NOMBRE DEL DECLARANTE', 'CARGO', 'TIPO FIRMA', 'OPORTUNIDAD',
        'AÑO PRESUPUESTAL', 'FECHA DE INICIO DEL CARGO', 'FECHA CESE DEL CARGO', 'FECHA PRESENTACIÓN',
        'FECHA DE OBSERVACIÓN DJI Y COMUNICACIÓN', 'ESTADOS DJI', 'ROL', 'DÍAS DE PRESENTACIÓN', 'TIPO CESE',
    ];
}
