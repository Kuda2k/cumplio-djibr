<?php

namespace Tests\Feature\Db;

use App\Djibr\Reportes\ReporteService;
use App\Djibr\Reportes\ReporteSinCargaException;
use App\Djibr\Reportes\ReporteTipo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\ConDatosDemo;
use Tests\TestCase;

/** Datos de los 8 reportes de 2026 contra esperados.json (escenario_png): conteos, DNI, orden y columnas de PLAN §9.5. */
class ReporteServiceTest extends TestCase
{
    use ConDatosDemo;
    use RefreshDatabase;

    private array $esperado;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prepararDemo();
        $this->esperado = $this->esperados()['escenario_png']['bloques'][2026]['filas'];
        $this->withSession($this->sesion()); // el servicio lee el usuario del ctx de la sesión
    }

    private function datos(ReporteTipo $tipo, int $anio = 2026, int $mes = 10): array
    {
        return app(ReporteService::class)->datos($tipo, 1, $anio, $mes);
    }

    /** @return list<string> */
    private function titulos(array $datos): array
    {
        return array_column($datos['columnas'], 'titulo');
    }

    public function test_monitoreo_inicio_conteos_dorados(): void
    {
        $d = $this->datos(ReporteTipo::INICIO_MONITOREO);
        $e = $this->esperado['INICIO'];

        $this->assertSame($e['monitoreo'], $d['cuadros'][0]['total']);
        $this->assertSame($e['indicador_dentro'], $d['cuadros'][1]['total']);
        $this->assertSame($e['indicador_fuera'], $d['cuadros'][2]['total']);
        $this->assertSame($e['gauge'], $d['indicador']->gauge);
        $this->assertSame('Universo – Obligados Registrados para DJIBR 2026', $d['cuadros'][0]['titulo']);
        $this->assertSame('Presentación DJIBR – Dentro del Plazo', $d['cuadros'][1]['titulo']);
        $this->assertSame('Presentación DJIBR – No Presentaron', $d['cuadros'][2]['titulo']);
        $this->assertSame([['estado' => 'PRESENTADO', 'n' => 54], ['estado' => 'PRESENTACIÓN TARDIA', 'n' => 36], ['estado' => 'NO PRESENTADO', 'n' => 3]], $d['cuadros'][0]['filas']);
        $this->assertSame(['Dentro del plazo', 'Fuera del plazo', 'Total'], array_column($d['presentacion'], 'etiqueta'));
        $this->assertSame('58,06', $d['presentacion'][0]['pct']);
        $this->assertSame('41,94', $d['presentacion'][1]['pct']);
        $this->assertSame($e['isci_p13_registros'], $d['isci']['registros']);
    }

    public function test_monitoreo_periodica_y_cese_conteos_dorados(): void
    {
        $p = $this->datos(ReporteTipo::PERIODICA_MONITOREO);
        $this->assertSame([57, 39, 18], [$p['cuadros'][0]['total'], $p['cuadros'][1]['total'], $p['cuadros'][2]['total']]);
        $this->assertSame('68,42', $p['presentacion'][0]['pct']);
        $this->assertNull($p['isci'], 'el bloque ISCI solo va en el Monitoreo de Inicio');

        $c = $this->datos(ReporteTipo::CESE_MONITOREO);
        $this->assertSame([78, 67, 11], [$c['cuadros'][0]['total'], $c['cuadros'][1]['total'], $c['cuadros'][2]['total']]);
        $this->assertSame('85,90', $c['presentacion'][0]['pct']);
        $this->assertSame('Universo DJIBR Cese – Sujetos Obligados Registrados', $c['cuadros'][0]['titulo']);
        $this->assertSame('Presentación DJIBR Cese – No Presentaron', $c['cuadros'][2]['titulo']);
    }

    public function test_correctivo_inicio_dnis_dorados_y_columnas(): void
    {
        $d = $this->datos(ReporteTipo::INICIO_CORRECTIVO);
        $detalle = collect($this->esperado['INICIO']['correctivo_detalle']);

        $this->assertSame(': : Sujetos Obligados que no presentaron su DJIBR Inicio: 3', $d['linea']);
        $this->assertSame(['ID', 'Nombres y Apellidos (Sujetos Obligados)', 'DNI', 'Órgano o Unidad Orgánica (Cargo)', 'Inicio en el Cargo', 'Debió Presentación DJIBR', 'Días restantes Presentación DJIBR', 'Días retraso Presentación DJIBR'], $this->titulos($d));
        $this->assertEqualsCanonicalizing($detalle->pluck('dni')->all(), array_column($d['filas'], 'dni'));

        foreach ($d['filas'] as $fila) {
            $dorado = $detalle->firstWhere('dni', $fila['dni']);
            $this->assertSame('25/09/2026', $fila['debio']);
            $this->assertSame('-', $fila['restantes']);
            $this->assertSame((string) $dorado['retraso'], $fila['retraso']);
        }
    }

    public function test_correctivo_periodica_ordenado_por_plazo_y_cese_sin_dias(): void
    {
        $p = $this->datos(ReporteTipo::PERIODICA_CORRECTIVO);
        $this->assertCount($this->esperado['PERIODICA']['correctivo'], $p['filas']);
        $this->assertSame('Debió Presentar DJIBR', $this->titulos($p)[5]);

        $plazos = array_map(fn ($f) => implode('-', array_reverse(explode('/', $f['debio']))), $p['filas']);
        $ordenados = $plazos;
        sort($ordenados);
        $this->assertSame($ordenados, $plazos, 'por plazo ascendente');

        $c = $this->datos(ReporteTipo::CESE_CORRECTIVO);
        $this->assertSame(': : Sujetos Obligados que no presentaron su DJIBR Cese: 2', $c['linea']);
        $this->assertSame(['ID', 'Nombres y Apellidos (Sujetos Obligados)', 'DNI', 'Órgano o Unidad Orgánica (Cargo)', 'Inicio en el Cargo', 'Cese en el Cargo'], $this->titulos($c));
        $this->assertEqualsCanonicalizing(array_column($this->esperado['CESE']['correctivo_detalle'], 'dni'), array_column($c['filas'], 'dni'));
    }

    public function test_preventivo_con_cumple_anio_en_espanol(): void
    {
        $d = $this->datos(ReporteTipo::PERIODICA_PREVENTIVO);
        $detalle = collect($this->esperado['PERIODICA']['preventivo_detalle']);

        $this->assertSame('Octubre', $d['mesReferencia']);
        $this->assertSame(': : Sujetos Obligados que deben presentar su DJIBR Periódica: 6', $d['linea']);
        $this->assertSame(['ID', 'Nombres y Apellidos', 'DNI', 'Órgano o Unidad Orgánica (Cargo)', 'Inicio en el Cargo', 'Cumple año', 'Plazo Máximo Presentar'], $this->titulos($d));
        $this->assertCount(6, $d['filas']);

        $fila = collect($d['filas'])->firstWhere('dni', '90000888');
        $this->assertSame('mar, 01.Set.2026', $fila['cumple']);
        $this->assertSame('01/09/1997', $fila['inicio']);
        $this->assertSame('22/09/2026', $fila['plazo']);
        $this->assertSame('1', collect($d['filas'])->first()['id']);

        foreach ($detalle as $dorado) {
            $this->assertNotNull(collect($d['filas'])->firstWhere('dni', $dorado['dni']), $dorado['dni']);
        }
    }

    public function test_isci_lista_los_93_registros(): void
    {
        $d = $this->datos(ReporteTipo::INICIO_ISCI);

        $this->assertSame(': : Sujetos obligados con DJIBR de Inicio registrada en 2026: 93', $d['linea']);
        $this->assertCount(93, $d['filas']);
        $this->assertSame('Fecha Inicio en el Cargo', $this->titulos($d)[4]);
        $this->assertSame('Sistema de Declaraciones Juradas para la Gestión de Conflicto de Intereses', $d['subtitulo']);
    }

    public function test_nombres_propios_y_organo_con_cargo(): void
    {
        $fila = $this->datos(ReporteTipo::INICIO_CORRECTIVO)['filas'][2]; // 90000444

        $this->assertSame('Rosa Elena de la Cruz Sanchez', $fila['nombre']);
        $this->assertSame('—', $fila['organo']['organo']);
        $this->assertMatchesRegularExpression('/^\(CARGO DEMO \d+\)$/', $fila['organo']['cargo']);
    }

    public function test_cabecera_con_entidad_corte_usuario_y_logo_incrustado(): void
    {
        $d = $this->datos(ReporteTipo::CESE_MONITOREO);

        $this->assertSame('municipalidad demo de prueba', mb_strtolower($d['entidad']));
        $this->assertSame('14/10/2026 03:00', $d['corte']);
        $this->assertSame('Usuario Demo', $d['usuario']);
        $this->assertStringStartsWith('data:image/', $d['logo']);
    }

    public function test_anio_sin_carga_lanza_excepcion(): void
    {
        $this->expectException(ReporteSinCargaException::class);

        $this->datos(ReporteTipo::INICIO_MONITOREO, 2023);
    }
}
