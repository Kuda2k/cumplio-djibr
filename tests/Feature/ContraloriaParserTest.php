<?php

namespace Tests\Feature;

use App\Djibr\Import\ContraloriaParser;
use App\Djibr\Import\InvalidReportException;
use Carbon\CarbonImmutable;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\UsaFixtures;
use Tests\TestCase;

/** PLAN §7: lectura y validación del reporte de la Contraloría, con los fixtures anonimizados. */
class ContraloriaParserTest extends TestCase
{
    use UsaFixtures;

    private function parsear(string $ruta, ...$contexto)
    {
        return (new ContraloriaParser)->parse($ruta, ...$contexto);
    }

    /** @return list<string> códigos de error, en orden y sin repetir */
    private function codigos(string $ruta, ...$contexto): array
    {
        try {
            $this->parsear($ruta, ...$contexto);
        } catch (InvalidReportException $e) {
            return $e->codigos();
        }

        $this->fail('Se esperaba InvalidReportException');
    }

    private function error(string $ruta, ...$contexto): InvalidReportException
    {
        try {
            $this->parsear($ruta, ...$contexto);
        } catch (InvalidReportException $e) {
            return $e;
        }

        $this->fail('Se esperaba InvalidReportException');
    }

    /** @return array<string, array{string, int, int, ?string}> */
    public static function validos(): array
    {
        return [
            '2020' => ['escenario_png/contraloria_demo_2020.xlsx', 2020, 17, null],
            '2021' => ['escenario_png/contraloria_demo_2021.xlsx', 2021, 204, null],
            '2022' => ['escenario_png/contraloria_demo_2022.xlsx', 2022, 166, null],
            '2023' => ['escenario_png/contraloria_demo_2023.xlsx', 2023, 189, null],
            '2024' => ['escenario_png/contraloria_demo_2024.xlsx', 2024, 209, '2025-01-15 03:00'],
            '2025' => ['escenario_png/contraloria_demo_2025.xlsx', 2025, 287, '2026-01-15 03:00'],
            '2026' => ['escenario_png/contraloria_demo_2026.xlsx', 2026, 228, '2026-10-14 03:00'],
            'corte 23/10/2026' => ['corte_2026-10-23/contraloria_demo_2026.xlsx', 2026, 244, '2026-10-23 03:00'],
        ];
    }

    #[DataProvider('validos')]
    public function test_lee_los_8_fixtures_validos_con_sus_conteos(string $fixture, int $anio, int $filas, ?string $corte): void
    {
        $r = $this->parsear($this->fixture($fixture), $anio, [2020, 2021, 2022, 2023, 2024, 2025, 2026]);

        $this->assertCount($filas, $r->filas);
        $this->assertSame($anio, $r->anio);
        $this->assertSame($filas, $r->resumen['total']);
        $this->assertSame([], $r->advertencias);
        $this->assertSame('MUNICIPALIDAD DEMO DE PRUEBA', $r->entidadReporte);
        $this->assertSame('PERIODO: 00000 - ROL:', $r->periodoReporte);
        $this->assertInstanceOf(CarbonImmutable::class, $r->fechaCorte);
        $this->assertNotNull($r->fechaEmision);

        if ($corte !== null) {
            $this->assertSame($corte, $r->fechaCorte->format('Y-m-d H:i'));
        }
    }

    public function test_los_conteos_por_oportunidad_y_estado_cuadran_con_esperados_json(): void
    {
        $esperados = $this->esperados();

        foreach ([2024, 2025, 2026] as $anio) {
            $r = $this->parsear($this->fixture("escenario_png/contraloria_demo_{$anio}.xlsx"));

            foreach ($esperados['escenario_png']['bloques'][$anio]['filas'] as $op => $fila) {
                $this->assertEquals($fila['estados'], $r->resumen['oportunidad_estado'][$op], "{$anio} {$op}");
                $this->assertSame($fila['monitoreo'], $r->resumen['oportunidades'][$op], "{$anio} {$op}");
            }
        }

        $corte = $this->parsear($this->fixture('corte_2026-10-23/contraloria_demo_2026.xlsx'));
        foreach ($esperados['escenario_corte_2026_10_23']['bloques'][2026]['filas'] as $op => $fila) {
            $this->assertEquals($fila['estados'], $corte->resumen['oportunidad_estado'][$op], "corte {$op}");
        }
    }

    public function test_cada_fila_trae_los_datos_normalizados(): void
    {
        $f = $this->parsear($this->fixture('escenario_png/contraloria_demo_2026.xlsx'))->filas[0];

        $this->assertSame(1, $f->numeral);
        $this->assertSame('D.N.I.', $f->tipoDoc);
        $this->assertSame('90000037', $f->dni);
        $this->assertSame('AL CESAR', $f->oportunidadRaw);
        $this->assertSame('CESE', $f->oportunidad->value);
        $this->assertSame('PRESENTADO', $f->estado->value);
        $this->assertSame('PRESENTADO', $f->estadoRaw);
        $this->assertSame(2026, $f->anio);
        $this->assertSame('2023-07-27', $f->fechaInicio->toDateString());
        $this->assertSame('2026-01-16', $f->fechaCese->toDateString());
        $this->assertSame('2026-01-20', $f->fechaPresentacion->toDateString());
        $this->assertNull($f->diasPresentacion);
    }

    public function test_fila_original_guarda_las_16_celdas_como_texto_con_su_cabecera(): void
    {
        $original = $this->parsear($this->fixture('escenario_png/contraloria_demo_2026.xlsx'))->filas[0]->original;

        $this->assertCount(16, $original);
        $this->assertSame(['NUMERAL', 'TIPO DOC.', 'N° DOCUMENTO', 'NOMBRE DEL DECLARANTE', 'CARGO', 'TIPO FIRMA', 'OPORTUNIDAD',
            'AÑO PRESUPUESTAL', 'FECHA DE INICIO DEL CARGO', 'FECHA CESE DEL CARGO', 'FECHA PRESENTACIÓN',
            'FECHA DE OBSERVACIÓN DJIBR Y COMUNICACIÓN', 'ESTADOS DJIBR', 'ROL', 'DÍAS DE PRESENTACIÓN', 'TIPO CESE'], array_keys($original));
        $this->assertSame('90000037', $original['N° DOCUMENTO']);
        $this->assertSame('27/07/2023', $original['FECHA DE INICIO DEL CARGO']);
        $this->assertSame('1', $original['NUMERAL']);
        foreach ($original as $celda) {
            $this->assertIsString($celda);
        }
    }

    // ---- los 4 inválidos, con su código y mensaje exactos de PLAN §7.3 ----

    public function test_cabecera_cambiada(): void
    {
        $e = $this->error($this->fixture('invalidos/cabecera_cambiada.xlsx'));

        $this->assertSame(['CABECERA'], $e->codigos());
        $this->assertSame(
            'El archivo no tiene las columnas del reporte de la Contraloría. Columna 5: se esperaba «CARGO» y llegó «CARGO ACTUAL».',
            $e->errores[0]->mensaje,
        );
        $this->assertSame(6, $e->errores[0]->fila);
        $this->assertSame('5', $e->errores[0]->columna);
    }

    public function test_dos_anios(): void
    {
        $e = $this->error($this->fixture('invalidos/dos_anios.xlsx'));

        $this->assertSame(['VARIOS_ANIOS'], $e->codigos());
        $this->assertSame('El archivo trae varios años (2024, 2025). Descarga un reporte por año.', $e->errores[0]->mensaje);
    }

    public function test_sin_fecha_de_corte(): void
    {
        $e = $this->error($this->fixture('invalidos/sin_fecha_corte.xlsx'));

        $this->assertSame(['SIN_FECHA_CORTE'], $e->codigos());
        $this->assertSame('No se encontró la «Fecha de corte» en la fila 4 del archivo.', $e->errores[0]->mensaje);
        $this->assertSame(4, $e->errores[0]->fila);
    }

    public function test_estado_desconocido(): void
    {
        $e = $this->error($this->fixture('invalidos/estado_desconocido.xlsx'));

        $this->assertSame(['VALOR_DESCONOCIDO'], $e->codigos());
        $this->assertSame('Fila 10: el estado «ESTADO RARO» no es reconocido.', $e->errores[0]->mensaje);
        $this->assertSame(10, $e->errores[0]->fila);
        $this->assertSame('ESTADOS DJIBR', $e->errores[0]->columna);
    }

    // ---- variantes armadas copiando un fixture ----

    public function test_las_cabeceras_se_comparan_sin_tildes_ni_mayusculas_ni_espacios_de_mas(): void
    {
        $ruta = $this->copiaModificada('escenario_png/contraloria_demo_2024.xlsx', function ($hoja) {
            $hoja->setCellValue('H6', 'Año   Presupuestal');
            $hoja->setCellValue('K6', 'fecha presentacion');
        });

        $this->assertCount(209, $this->parsear($ruta)->filas);
    }

    public function test_un_dni_numerico_se_completa_a_8_digitos(): void
    {
        $ruta = $this->copiaModificada('escenario_png/contraloria_demo_2024.xlsx', function ($hoja) {
            $hoja->setCellValueExplicit('C7', 37, DataType::TYPE_NUMERIC);
            $hoja->setCellValueExplicit('C8', sprintf('%08d', 12345), DataType::TYPE_STRING);
        });

        $filas = $this->parsear($ruta)->filas;

        $this->assertSame(sprintf('%08d', 37), $filas[0]->dni);
        $this->assertSame(sprintf('%08d', 12345), $filas[1]->dni); // el texto conserva sus ceros
    }

    public function test_acepta_fechas_como_texto_dd_mm_aaaa_y_aaaa_mm_dd_y_guion_como_vacio(): void
    {
        $ruta = $this->copiaModificada('escenario_png/contraloria_demo_2024.xlsx', function ($hoja) {
            $hoja->setCellValueExplicit('I7', '15/03/2023', DataType::TYPE_STRING);
            $hoja->setCellValueExplicit('K7', '2024-05-06', DataType::TYPE_STRING);
            $hoja->setCellValueExplicit('J7', '-', DataType::TYPE_STRING);
            $hoja->setCellValueExplicit('L7', '', DataType::TYPE_STRING);
        });

        $f = $this->parsear($ruta)->filas[0];

        $this->assertSame('2023-03-15', $f->fechaInicio->toDateString());
        $this->assertSame('2024-05-06', $f->fechaPresentacion->toDateString());
        $this->assertNull($f->fechaCese);
        $this->assertNull($f->fechaObservacion);
    }

    public function test_fecha_ilegible(): void
    {
        $ruta = $this->copiaModificada('escenario_png/contraloria_demo_2024.xlsx', function ($hoja) {
            $hoja->setCellValueExplicit('K7', '31/02/2024', DataType::TYPE_STRING);
        });

        $e = $this->error($ruta);

        $this->assertSame(['FECHA_INVALIDA'], $e->codigos());
        $this->assertSame('Fila 7: la fecha «31/02/2024» de la columna FECHA PRESENTACIÓN no es válida.', $e->errores[0]->mensaje);
    }

    public function test_devuelve_todos_los_errores_y_no_solo_el_primero(): void
    {
        $ruta = $this->copiaModificada('escenario_png/contraloria_demo_2024.xlsx', function ($hoja) {
            $hoja->setCellValueExplicit('M7', 'RARO UNO', DataType::TYPE_STRING);
            $hoja->setCellValueExplicit('M8', 'RARO DOS', DataType::TYPE_STRING);
            $hoja->setCellValueExplicit('G9', 'OTRA COSA', DataType::TYPE_STRING);
            $hoja->setCellValueExplicit('K10', 'ayer', DataType::TYPE_STRING);
            $hoja->setCellValueExplicit('A4', 'Fecha de corte: ', DataType::TYPE_STRING);
        });

        $e = $this->error($ruta);

        $this->assertSame(['SIN_FECHA_CORTE', 'VALOR_DESCONOCIDO', 'FECHA_INVALIDA'], $e->codigos());
        $this->assertSame([
            'No se encontró la «Fecha de corte» en la fila 4 del archivo.',
            'Fila 7: el estado «RARO UNO» no es reconocido.',
            'Fila 8: el estado «RARO DOS» no es reconocido.',
            'Fila 9: la oportunidad «OTRA COSA» no es reconocida.',
            'Fila 10: la fecha «ayer» de la columna FECHA PRESENTACIÓN no es válida.',
        ], $e->mensajes());
    }

    public function test_los_mensajes_no_llevan_dni_ni_nombres(): void
    {
        $ruta = $this->copiaModificada('escenario_png/contraloria_demo_2024.xlsx', function ($hoja) {
            $hoja->setCellValueExplicit('M7', 'RARO', DataType::TYPE_STRING);
        });
        $dni = $this->parsear($this->fixture('escenario_png/contraloria_demo_2024.xlsx'))->filas[0]->dni;

        $mensajes = implode(' ', $this->error($ruta)->mensajes());

        $this->assertStringNotContainsString($dni, $mensajes);
    }

    public function test_archivo_incompleto(): void
    {
        $ruta = $this->copiaModificada('escenario_png/contraloria_demo_2024.xlsx', function ($hoja) {
            $hoja->setCellValueExplicit('A'.$this->ultimaFila($hoja), 'Total registros procesados: 200 de 209', DataType::TYPE_STRING);
        });

        $e = $this->error($ruta);

        $this->assertSame(['INCOMPLETO'], $e->codigos());
        $this->assertSame('El archivo está incompleto (200 de 209 registros).', $e->errores[0]->mensaje);
    }

    public function test_pie_distinto_es_solo_una_advertencia(): void
    {
        $ruta = $this->copiaModificada('escenario_png/contraloria_demo_2024.xlsx', function ($hoja) {
            $hoja->setCellValueExplicit('A'.$this->ultimaFila($hoja), 'Total registros procesados: 210 de 210', DataType::TYPE_STRING);
        });

        $r = $this->parsear($ruta);

        $this->assertCount(209, $r->filas);
        $this->assertSame(['El pie del archivo dice 210 registros y se leyeron 209.'], $r->advertencias);
    }

    public function test_sin_registros(): void
    {
        $ruta = $this->copiaModificada('escenario_png/contraloria_demo_2024.xlsx', function ($hoja) {
            $hoja->removeRow(7, $this->ultimaFila($hoja) - 7);
        });

        $e = $this->error($ruta);

        $this->assertSame(['VACIO'], $e->codigos());
        $this->assertSame('El archivo no tiene registros.', $e->errores[0]->mensaje);
    }

    public function test_acepta_las_columnas_con_el_rotulo_antiguo_dji(): void
    {
        $r = $this->parsear($this->xlsxConFilas(3, 2026, [
            11 => 'FECHA DE OBSERVACIÓN DJI Y COMUNICACIÓN',
            12 => 'ESTADOS DJI',
        ]));

        $this->assertCount(3, $r->filas);
        // fila_original se guarda siempre con los títulos oficiales DJIBR.
        $this->assertArrayHasKey('ESTADOS DJIBR', $r->filas[0]->original);
        $this->assertSame('PRESENTADO', $r->filas[0]->original['ESTADOS DJIBR']);
    }

    public function test_rechaza_una_columna_con_otro_nombre(): void
    {
        $e = $this->error($this->xlsxConFilas(3, 2026, [12 => 'ESTADOS OTRO SISTEMA']));

        $this->assertSame(['CABECERA'], $e->codigos());
    }

    public function test_demasiadas_filas(): void
    {
        $e = $this->error($this->xlsxConFilas(10_001));

        $this->assertSame(['DEMASIADAS_FILAS'], $e->codigos());
        $this->assertSame('El archivo supera 10 000 registros.', $e->errores[0]->mensaje);
    }

    public function test_10_mil_filas_justas_se_leen_por_lotes_sin_llenar_la_memoria(): void
    {
        $ruta = $this->xlsxConFilas(10_000);
        gc_collect_cycles();
        memory_reset_peak_usage();
        $base = memory_get_usage();

        $r = $this->parsear($ruta);

        $this->assertCount(10_000, $r->filas);
        $this->assertSame('90010000', $r->filas[9_999]->dni);

        // memory_limit en producción: 256 MB (docs/NOTAS_README_JAIME.md). Las 10 000 filas ocupan ~80–95 MB.
        $usado = (memory_get_peak_usage() - $base) / 1048576;
        fwrite(STDERR, sprintf("\n[parser 10 000 filas] pico adicional: %.1f MB\n", $usado));
        $this->assertLessThan(120, $usado);
    }

    public function test_un_archivo_que_no_es_excel(): void
    {
        $ruta = $this->temporal();
        file_put_contents($ruta, 'esto no es un excel');

        $e = $this->error($ruta);

        $this->assertSame(['ARCHIVO_TIPO'], $e->codigos());
        $this->assertSame('El archivo debe ser el Excel (.xlsx) que descargaste de la Contraloría.', $e->errores[0]->mensaje);
    }

    public function test_el_anio_del_archivo_debe_ser_el_de_la_pestana(): void
    {
        $e = $this->error($this->fixture('escenario_png/contraloria_demo_2024.xlsx'), 2026);

        $this->assertSame(['ANIO_DISTINTO'], $e->codigos());
        $this->assertSame('El archivo corresponde al año 2024 y estás cargando en 2026.', $e->errores[0]->mensaje);
    }

    public function test_el_anio_debe_estar_habilitado(): void
    {
        $e = $this->error($this->fixture('escenario_png/contraloria_demo_2024.xlsx'), 2024, [2025, 2026]);

        $this->assertSame(['ANIO_NO_HABILITADO'], $e->codigos());
        $this->assertSame('El año 2024 no está habilitado para tu entidad.', $e->errores[0]->mensaje);
    }

    public function test_anio_distinto_y_no_habilitado_juntos(): void
    {
        $e = $this->error($this->fixture('escenario_png/contraloria_demo_2024.xlsx'), 2030, [2025, 2026]);

        $this->assertSame(['ANIO_DISTINTO', 'ANIO_NO_HABILITADO'], $e->codigos());
    }

    public function test_entidad_distinta_es_una_advertencia(): void
    {
        $r = $this->parsear($this->fixture('escenario_png/contraloria_demo_2024.xlsx'), 2024, [2024], 'Municipalidad Distrital de Lince');

        $this->assertSame(['El reporte dice «MUNICIPALIDAD DEMO DE PRUEBA» y tu entidad es «Municipalidad Distrital de Lince». Verifica que sea el archivo correcto.'], $r->advertencias);
    }

    public function test_la_misma_entidad_escrita_distinto_no_advierte(): void
    {
        foreach (['Municipalidad Demo de Prueba', 'MUNICIPALIDAD DISTRITAL DEMO DE PRUEBA', 'Municipalidad Provincial Demo Prueba', 'Demo de Prueba'] as $nombre) {
            $r = $this->parsear($this->fixture('escenario_png/contraloria_demo_2024.xlsx'), 2024, [2024], $nombre);

            $this->assertSame([], $r->advertencias, $nombre);
        }
    }

    public function test_una_celda_con_formula_no_se_evalua(): void
    {
        $ruta = $this->copiaModificada('escenario_png/contraloria_demo_2024.xlsx', function ($hoja) {
            $hoja->setCellValueExplicit('D7', '=1+1', DataType::TYPE_STRING);
        });

        $this->assertSame('=1+1', $this->parsear($ruta)->filas[0]->nombre);
    }

    public function test_el_parser_se_puede_reusar_sin_arrastrar_errores(): void
    {
        $parser = new ContraloriaParser;

        try {
            $parser->parse($this->fixture('invalidos/estado_desconocido.xlsx'));
        } catch (InvalidReportException) {
        }

        $this->assertCount(209, $parser->parse($this->fixture('escenario_png/contraloria_demo_2024.xlsx'))->filas);
    }
}
