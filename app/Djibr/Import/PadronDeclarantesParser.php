<?php

namespace App\Djibr\Import;

use App\Djibr\Calc\Catalogos;
use DateTimeImmutable;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use Throwable;

/** Lee el padrón de declarantes con las cabeceras en la fila 6. */
final class PadronDeclarantesParser
{
    private const CABECERAS = [
        'NRO. DE DOCUMENTO', 'NOMBRE DEL DECLARANTE', 'CARGO ESPECIFICO', 'ESTADO DEL CARGO',
        'FECHA DE INGRESO A LA ENTIDAD', 'FECHA QUE ASUME EL CARGO', 'FECHA DE CESE EN EL CARGO',
        'FECHA DE REGISTRO EN EL SISTEMA', 'FECHA DE ACTUALIZACION REGISTRO EN EL SISTEMA',
        'ESTADO CARGO ESPECIFICO', 'ESTADO ASIGNACION CARGO', 'TIPO DE CESE', 'DESCRIPCION DEL CESE',
    ];

    private const FILA_CABECERAS = 6;

    private const LOTE = 500;

    /** Excel admite fechas hasta 31/12/9999. */
    private const MAX_SERIE_EXCEL = 2_958_465;

    /** @return array{filas: list<array<string, ?string>>, excluidas: int} */
    public function parse(string $ruta, int $anio): array
    {
        $lector = new Xlsx;
        $lector->setReadDataOnly(true);
        $lector->setReadEmptyCells(false);
        try {
            $info = $lector->listWorksheetInfo($ruta)[0] ?? null;
        } catch (Throwable) {
            throw new InvalidReportException([ValidaArchivo::tipo()]);
        }
        if ($info === null) {
            throw new InvalidReportException([ValidaArchivo::tipo()]);
        }
        $ultima = (int) $info['totalRows'];
        if ($ultima - self::FILA_CABECERAS > ContraloriaParser::MAX_FILAS) {
            $this->error('DEMASIADAS_FILAS', 'El padrón supera 10 000 filas.');
        }
        $lector->setLoadSheetsOnly($info['worksheetName']);

        $filas = [];
        $excluidas = 0;
        for ($desde = self::FILA_CABECERAS + 1; $desde <= $ultima; $desde += self::LOTE) {
            $hasta = min($ultima, $desde + self::LOTE - 1);
            $lector->setReadFilter(new RangoPadronDeclarantes($desde, $hasta));
            try {
                $libro = $lector->load($ruta);
            } catch (Throwable) {
                throw new InvalidReportException([ValidaArchivo::tipo()]);
            }
            try {
                $hoja = $libro->getSheet(0);
                if ($desde === self::FILA_CABECERAS + 1) {
                    $cabeceras = $hoja->rangeToArray('A6:M6', '', false, false)[0];
                    if (array_map(Catalogos::norm(...), array_map('strval', $cabeceras)) !== array_map(Catalogos::norm(...), self::CABECERAS)) {
                        $this->error('CABECERA_PADRON', 'Elija el archivo «Reporte de Declarantes» con sus encabezados originales.');
                    }
                }
                foreach ($hoja->rangeToArray("A{$desde}:M{$hasta}", null, false, false, true) as $numero => $celdas) {
                    if (array_filter($celdas, fn ($valor) => $valor !== null && $valor !== '') === []) {
                        continue;
                    }
                    $registro = $this->fecha($celdas['H'], $numero, 'H');
                    if ($registro === null) {
                        $this->error('FECHA_REGISTRO_PADRON', "Fila {$numero}: falta la fecha de registro de la columna H.", $numero);
                    }
                    if ((int) substr($registro, 0, 4) !== $anio) {
                        $excluidas++;
                        continue;
                    }
                    $documento = trim((string) $celdas['A']);
                    $nombre = trim((string) $celdas['B']);
                    if ($documento === '' || $nombre === '' || str_starts_with($documento, '=') || str_starts_with($nombre, '=')) {
                        $this->error('IDENTIDAD_PADRON', "Fila {$numero}: el documento y nombre deben ser valores completos.", $numero);
                    }
                    $filas[] = [
                        'documento' => $documento,
                        'nombre' => $nombre,
                        'cargo' => trim((string) $celdas['C']),
                        'estado_cargo' => trim((string) $celdas['D']),
                        'fecha_ingreso' => $this->fecha($celdas['E'], $numero, 'E'),
                        'fecha_inicio' => $this->fecha($celdas['F'], $numero, 'F'),
                        'fecha_cese' => $this->fecha($celdas['G'], $numero, 'G'),
                        'fecha_registro' => $registro,
                    ];
                }
            } finally {
                $libro->disconnectWorksheets();
            }
        }
        if ($filas === []) {
            $this->error('SIN_FILAS_PADRON', "El padrón no tiene registros de {$anio} en la columna H.");
        }

        return ['filas' => $filas, 'excluidas' => $excluidas];
    }

    private function fecha(mixed $valor, int $fila, string $columna): ?string
    {
        if ($valor instanceof \DateTimeInterface) {
            return $valor->format('Y-m-d');
        }
        $texto = trim((string) $valor);
        if ($texto === '' || $texto === '-') {
            return null;
        }
        if ((is_int($valor) || is_float($valor)) && $valor >= 1 && $valor < self::MAX_SERIE_EXCEL + 1) {
            return Date::excelToDateTimeObject($valor)->format('Y-m-d');
        }
        foreach (['d/m/Y', 'j/n/Y', 'Y-m-d'] as $formato) {
            $fecha = DateTimeImmutable::createFromFormat('!'.$formato, $texto);
            if ($fecha !== false && $fecha->format($formato) === $texto) {
                return $fecha->format('Y-m-d');
            }
        }
        $this->error('FECHA_PADRON', "Fila {$fila}: la fecha de la columna {$columna} no es válida.", $fila);
    }

    private function error(string $codigo, string $mensaje, ?int $fila = null): never
    {
        throw new InvalidReportException([new ErrorCarga($codigo, $mensaje, $fila)]);
    }
}

final class RangoPadronDeclarantes implements IReadFilter
{
    public function __construct(private readonly int $desde, private readonly int $hasta) {}

    public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
    {
        return strlen($columnAddress) === 1 && $columnAddress <= 'M'
            && ($row === 6 || ($row >= $this->desde && $row <= $this->hasta));
    }
}
