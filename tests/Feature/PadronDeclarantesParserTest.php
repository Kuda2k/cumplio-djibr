<?php

namespace Tests\Feature;

use App\Djibr\Import\InvalidReportException;
use App\Djibr\Import\PadronDeclarantesParser;
use DateTimeImmutable;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PHPUnit\Framework\TestCase;

final class PadronDeclarantesParserTest extends TestCase
{
    public function test_filtra_por_registro_y_conserva_inicio_y_cese(): void
    {
        $archivo = $this->padron();
        try {
            $parser = new PadronDeclarantesParser;
            $reporte = $parser->parse($archivo, 2026);

            self::assertSame(2, $reporte['excluidas']);
            self::assertCount(1, $reporte['filas']);
            $fila = $reporte['filas'][0];
            self::assertSame('00000001', $fila['documento']);
            self::assertSame('2025-10-03', $fila['fecha_inicio']);
            self::assertSame('2026-07-31', $fila['fecha_cese']);
            self::assertSame('2026-01-05', $fila['fecha_registro']);
            self::assertArrayNotHasKey('estado_presentacion', $fila);
            self::assertSame('00000002', $parser->parse($archivo, 2025)['filas'][0]['documento']);
        } finally {
            unlink($archivo);
        }
    }

    public function test_rechaza_una_carga_sin_filas_del_anio(): void
    {
        $archivo = $this->padron();
        try {
            $this->expectException(InvalidReportException::class);
            (new PadronDeclarantesParser)->parse($archivo, 2024);
        } finally {
            unlink($archivo);
        }
    }

    private function padron(): string
    {
        $libro = new Spreadsheet;
        $hoja = $libro->getActiveSheet();
        $hoja->setTitle('RptDeclarantes');
        $hoja->setCellValue('A3', 'Reporte de Declarantes');
        $hoja->fromArray([
            ['NRO. DE DOCUMENTO', 'NOMBRE DEL DECLARANTE', 'CARGO ESPECIFICO', 'ESTADO DEL CARGO',
                'FECHA DE INGRESO A LA ENTIDAD', 'FECHA QUE ASUME EL CARGO', 'FECHA DE CESE EN EL CARGO',
                'FECHA DE REGISTRO EN EL SISTEMA', 'FECHA DE ACTUALIZACION REGISTRO EN EL SISTEMA',
                'ESTADO CARGO ESPECIFICO ', 'ESTADO ASIGNACION CARGO', 'TIPO DE CESE', 'DESCRIPCION DEL CESE'],
            ['00000001', 'Persona de prueba A', 'Analista', 'CESADO', '2025-10-01',
                '2025-10-03', '2026-07-31', Date::PHPToExcel(new DateTimeImmutable('2026-01-05'))],
            ['00000002', 'Persona de prueba B', 'Analista', 'VIGENTE', '2025-10-03',
                '2026-01-03', null, '2025-12-15'],
            ['00000003', 'Persona de prueba C', 'Analista', 'CESADO', '2023-01-01',
                '2023-01-01', '2026-02-04', '2023-01-10'],
        ], null, 'A6');
        $archivo = tempnam(sys_get_temp_dir(), 'padron-djibr-');
        (new Xlsx($libro))->save($archivo);
        $libro->disconnectWorksheets();

        return $archivo;
    }
}
