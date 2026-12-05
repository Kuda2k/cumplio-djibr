<?php

namespace Tests\Support;

use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use ZipArchive;

/**
 * Los fixtures anonimizados de referencia/fixtures/ y copias modificadas de ellos. Un caso nuevo se arma
 * copiando un fixture y cambiando celdas con PhpSpreadsheet dentro de la prueba; nunca con datos reales.
 */
trait UsaFixtures
{
    protected function fixture(string $relativa): string
    {
        return base_path('referencia/fixtures/'.$relativa);
    }

    protected function subido(string $ruta, ?string $nombre = null): UploadedFile
    {
        return new UploadedFile($ruta, $nombre ?? basename($ruta), 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }

    /** @return string ruta de un .xlsx temporal que se borra al terminar la prueba */
    protected function temporal(string $extension = 'xlsx'): string
    {
        $carpeta = storage_path('framework/testing');
        @mkdir($carpeta, 0775, true);
        $ruta = $carpeta.'/prueba-'.bin2hex(random_bytes(6)).'.'.$extension;

        $this->beforeApplicationDestroyed(function () use ($ruta) {
            @unlink($ruta);
        });

        return $ruta;
    }

    /** Copia un fixture, aplica `$editar(Worksheet)` y devuelve la ruta de la copia. */
    protected function copiaModificada(string $fixture, callable $editar): string
    {
        $libro = IOFactory::load($this->fixture($fixture));
        $editar($libro->getSheet(0));

        $ruta = $this->temporal();
        IOFactory::createWriter($libro, 'Xlsx')->save($ruta);

        $libro->disconnectWorksheets();
        unset($libro);
        gc_collect_cycles();

        return $ruta;
    }

    protected function ultimaFila(Worksheet $hoja): int
    {
        return $hoja->getHighestRow();
    }

    /** Un reporte válido con `$filas` filas, armado a mano (XML mínimo) para probar los límites sin llenar la memoria. */
    protected function xlsxConFilas(int $filas, ?int $anio = 2026, array $cabecerasDistintas = []): string
    {
        $celda = fn (string $ref, string|int $valor) => is_int($valor)
            ? "<c r=\"{$ref}\"><v>{$valor}</v></c>"
            : "<c r=\"{$ref}\" t=\"inlineStr\"><is><t>".htmlspecialchars($valor, ENT_XML1).'</t></is></c>';

        $columnas = range('A', 'P');
        $cabeceras = ['NUMERAL', 'TIPO DOC.', 'N° DOCUMENTO', 'NOMBRE DEL DECLARANTE', 'CARGO', 'TIPO FIRMA', 'OPORTUNIDAD', 'AÑO PRESUPUESTAL',
            'FECHA DE INICIO DEL CARGO', 'FECHA CESE DEL CARGO', 'FECHA PRESENTACIÓN', 'FECHA DE OBSERVACIÓN DJIBR Y COMUNICACIÓN',
            'ESTADOS DJIBR', 'ROL', 'DÍAS DE PRESENTACIÓN', 'TIPO CESE'];
        $cabeceras = array_replace($cabeceras, $cabecerasDistintas);

        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';
        foreach ([1 => 'Fecha de emisión: 15/10/2026 00:38:15', 2 => 'REPORTE DE CUMPLIMIENTO - MUNICIPALIDAD DEMO DE PRUEBA', 3 => 'PERIODO: 00000 - ROL: ', 4 => 'Fecha de corte: 14/10/2026 03:00'] as $n => $texto) {
            $xml .= "<row r=\"{$n}\">".$celda("A{$n}", $texto).'</row>';
        }
        $xml .= '<row r="6">';
        foreach ($cabeceras as $i => $titulo) {
            $xml .= $celda($columnas[$i].'6', $titulo);
        }
        $xml .= '</row>';

        for ($i = 1; $i <= $filas; $i++) {
            $n = 6 + $i;
            $valores = [$i, 'D.N.I.', (string) (90000000 + $i), 'PERSONA DEMO', 'CARGO DEMO', 'DIGITAL', 'AL INICIO', (int) $anio,
                '01/02/2026', '', '10/02/2026', '10/02/2026', 'PRESENTADO', 'DECLARANTE ENTIDAD', '', ''];
            $xml .= "<row r=\"{$n}\">";
            foreach ($valores as $c => $valor) {
                if ($valor !== '') {
                    $xml .= $celda($columnas[$c].$n, $valor);
                }
            }
            $xml .= '</row>';
        }

        $pie = 7 + $filas;
        $xml .= "<row r=\"{$pie}\">".$celda("A{$pie}", "Total registros procesados: {$filas} de {$filas}").'</row></sheetData></worksheet>';

        $ruta = $this->temporal();
        $zip = new ZipArchive;
        $zip->open($ruta, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="REPORTE DE CUMPLIMIENTO" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');
        $zip->addFromString('xl/worksheets/sheet1.xml', $xml);
        $zip->close();

        return $ruta;
    }

    /** @return array<string, mixed> */
    protected function esperados(): array
    {
        return json_decode(file_get_contents($this->fixture('esperados.json')), true, 32, JSON_THROW_ON_ERROR);
    }
}
