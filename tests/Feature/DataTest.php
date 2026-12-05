<?php

namespace Tests\Feature;

use App\Djibr\Core\CurrentEntidad;
use App\Models\Carga;
use App\Models\Feriado;
use App\Models\Registro;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Support\ConDatosDemo;
use Tests\TestCase;

/** /data (PLAN §9.3) leyendo solo de la base de datos, con las cargas reales de djibr:demo. */
class DataTest extends TestCase
{
    use ConDatosDemo;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->prepararDemo();
    }

    private function data(string $url = '/data', string $nivel = 'NIVEL_1', int $entidad = 1, array $extra = []): TestResponse
    {
        return $this->withSession($this->sesion($nivel, $entidad, $extra))->get($url);
    }

    private function cargaDe(int $anio): Carga
    {
        return Carga::withoutGlobalScopes()->where('entidad_id', 1)->where('anio', $anio)->firstOrFail();
    }

    public function test_pestanas_por_anio_y_subpestanas(): void
    {
        $this->data()
            ->assertOk()
            ->assertSee('data-testid="data-anio-2024"', false)
            ->assertSee('data-testid="data-anio-2025"', false)
            ->assertSee('data-testid="data-anio-2026"', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('data-testid="data-tab-cargas"', false)
            ->assertSee('Data acumulada')
            ->assertSee('Feriados')
            ->assertSee('href="'.e(route('data', ['anio' => 2025, 'tab' => 'cargas'])).'"', false);
    }

    public function test_por_defecto_el_ano_mas_reciente_con_carga(): void
    {
        $this->data()->assertSee('Última carga del año:', false)->assertSee('Octubre')->assertSee('14/10/2026 03:00');
        $this->data('/data?anio=1999')->assertSee('14/10/2026 03:00');
        $this->data('/data?tab=otra')->assertSee('data-testid="tabla-cargas"', false);
    }

    public function test_boton_volver_al_panel_conserva_el_anio(): void
    {
        $this->data('/data?anio=2025')
            ->assertSee('data-testid="volver-panel"', false)
            ->assertSee('href="'.e(route('panel', ['anio' => 2025])).'"', false);
    }

    public function test_cargas_12_filas_con_las_cargas_reales(): void
    {
        $carga = $this->cargaDe(2026);
        $html = $this->data()->assertSee('Es la que usa el Panel.')->getContent();

        foreach (['ID', 'Mes', 'Fecha de corte', 'Registros', 'Archivo', 'Acciones'] as $columna) {
            $this->assertStringContainsString("<th>{$columna}</th>", $html);
        }
        $this->assertSame(12, preg_match_all('/data-testid="cargas-fila-(\d+)"/', $html));
        $this->assertStringContainsString('data-testid="cargas-fila-12"', $html);
        $this->assertStringNotContainsString('cargas-fila-13', $html);

        // La fila de octubre es la carga real: id, corte, registros, archivo y quién la subió
        preg_match('#data-testid="cargas-fila-10">(.*?)</tr>#s', $html, $fila);
        $this->assertStringContainsString("<td>{$carga->id}</td>", $fila[1]);
        $this->assertStringContainsString('14/10/2026 03:00', $fila[1]);
        $this->assertStringContainsString('<td>228</td>', $fila[1]);
        $this->assertStringContainsString('contraloria_demo_2026.xlsx', $fila[1]);
        $this->assertStringContainsString('por Usuario Demo el '.now()->format('d/m/Y'), $fila[1]);

        // 2024 y 2025 tienen su carga en diciembre
        $this->data('/data?anio=2024')->assertSee('15/01/2025 03:00')->assertSee('<td>209</td>', false);
        $this->data('/data?anio=2025')->assertSee('15/01/2026 03:00')->assertSee('<td>287</td>', false);
    }

    public function test_los_botones_apuntan_a_las_rutas_reales_de_la_carga(): void
    {
        $carga = $this->cargaDe(2026);
        $html = $this->data()->getContent();

        $this->assertSame(11, substr_count($html, 'data-testid="btn-cargar-')); // los 11 meses sin carga
        $this->assertStringContainsString('data-testid="btn-editar-'.$carga->id.'"', $html);
        $this->assertStringContainsString('data-testid="btn-eliminar-'.$carga->id.'"', $html);
        $this->assertStringContainsString('href="'.url("/data/cargas/{$carga->id}/archivo").'"', $html);
        $this->assertStringContainsString('action="'.url("/data/cargas/{$carga->id}").'"', $html);
        $this->assertStringContainsString('name="_method" value="DELETE"', $html);
        $this->assertStringContainsString('data-meses-con-carga="10"', $html);
    }

    public function test_los_botones_funcionan_contra_las_rutas_reales(): void
    {
        $carga = $this->cargaDe(2026);
        $sesion = $this->sesion();

        $this->withSession($sesion)->get("/data/cargas/{$carga->id}/archivo")->assertOk();
        $this->withSession($sesion)->delete("/data/cargas/{$carga->id}")->assertRedirect();

        $this->assertSame(0, Carga::withoutGlobalScopes()->where('anio', 2026)->count());
        $this->data('/data?anio=2026')->assertDontSee('btn-editar-'.$carga->id, false)->assertSee('Aún no hay cargas en 2026.', false);
    }

    public function test_nivel_3_y_nivel_2_no_ven_cargar_editar_ni_eliminar(): void
    {
        foreach (['NIVEL_2', 'NIVEL_3'] as $nivel) {
            $html = $this->data('/data', $nivel)->assertOk()->getContent();

            foreach (['btn-cargar-', 'btn-editar-', 'btn-eliminar-', 'btn-descargar-', 'modal-carga', 'Validar y cargar', '<th>Acciones</th>'] as $texto) {
                $this->assertStringNotContainsString($texto, $html, "{$nivel}: {$texto}");
            }
            $this->assertStringContainsString('cargas-fila-10', $html); // consultar sí
        }
    }

    public function test_sin_permiso_de_consulta_es_403_y_sin_sesion_401(): void
    {
        $this->withSession($this->sesion('NIVEL_1', 1, ['permisos' => ['operar' => true]]))->get('/data')->assertForbidden();

        $this->flushSession();
        $this->get('/data')->assertUnauthorized();
    }

    public function test_el_modal_trae_sus_campos_y_apunta_a_post_data_cargas(): void
    {
        $this->data()
            ->assertSee('x-data="modalCarga"', false)
            ->assertSee('Cargar reporte de la Contraloría')
            ->assertSee('data-testid="modal-anio"', false)
            ->assertSee('type="file"', false)
            ->assertSee('accept=".xlsx"', false)
            ->assertSee('Sube el Excel tal cual lo descargaste del aplicativo de la Contraloría. No lo edites.')
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('data-accion="'.url('/data/cargas').'"', false)
            ->assertSee('data-abierto="0"', false)
            ->assertDontSee('data-testid="modal-resumen"', false)
            ->assertDontSee('data-testid="modal-errores"', false);
    }

    // ---- aislamiento por entidad ----

    public function test_otra_entidad_no_ve_las_cargas_ni_los_registros_de_la_primera(): void
    {
        $html = $this->data('/data', 'NIVEL_1', 2)->assertOk()->getContent();

        $this->assertStringNotContainsString('contraloria_demo', $html);
        $this->assertStringNotContainsString('btn-editar-', $html);
        $this->assertStringContainsString('Aún no hay cargas en', $html);

        $this->data('/data?tab=acumulada', 'NIVEL_1', 2)->assertSee('Aún no hay cargas en', false)->assertDontSee('data-testid="tabla-acumulada"', false);
    }

    public function test_cada_entidad_ve_sus_propias_cargas(): void
    {
        $this->importarDemo(2026, 10, 'corte_2026-10-23/contraloria_demo_2026.xlsx', 2);

        $this->data('/data', 'NIVEL_1', 2)->assertSee('23/10/2026 03:00')->assertSee('<td>244</td>', false);
        $this->data('/data')->assertSee('14/10/2026 03:00')->assertDontSee('23/10/2026 03:00');
    }

    // ---- Data acumulada ----

    public function test_data_acumulada_16_columnas_exactas(): void
    {
        $html = $this->data('/data?tab=acumulada')->assertOk()->getContent();

        preg_match_all('#<th>(.*?)</th>#', $html, $m);
        $this->assertSame([
            'NUMERAL', 'TIPO DOC.', 'N° DOCUMENTO', 'NOMBRE DEL DECLARANTE', 'CARGO', 'TIPO FIRMA', 'OPORTUNIDAD',
            'AÑO PRESUPUESTAL', 'FECHA DE INICIO DEL CARGO', 'FECHA CESE DEL CARGO', 'FECHA PRESENTACIÓN',
            'FECHA DE OBSERVACIÓN DJIBR Y COMUNICACIÓN', 'ESTADOS DJIBR', 'ROL', 'DÍAS DE PRESENTACIÓN', 'TIPO CESE',
        ], array_map('html_entity_decode', $m[1]));
    }

    public function test_data_acumulada_2026_muestra_228_registros_en_5_paginas_de_50(): void
    {
        $r = $this->data('/data?tab=acumulada')
            ->assertSee('228 registros · corte 14/10/2026 03:00')
            ->assertSee('Página 1 de 5')
            ->assertSee('Siguiente ›');

        $this->assertSame(50, substr_count($r->getContent(), '<td>D.N.I.</td>'));

        $total = 0;
        foreach (range(1, 5) as $pagina) {
            $total += substr_count($this->data("/data?tab=acumulada&pagina={$pagina}")->getContent(), '<td>D.N.I.</td>');
        }
        $this->assertSame(228, $total);
        $this->assertSame(28, substr_count($this->data('/data?tab=acumulada&pagina=5')->getContent(), '<td>D.N.I.</td>'));
        $this->assertSame(28, substr_count($this->data('/data?tab=acumulada&pagina=99')->getContent(), '<td>D.N.I.</td>')); // se acota a la última
    }

    public function test_las_celdas_vienen_de_la_base_con_su_formato(): void
    {
        $primero = CurrentEntidad::usar(1, fn () => Registro::where('carga_id', $this->cargaDe(2026)->id)->orderBy('numeral')->first());
        $html = $this->data('/data?tab=acumulada')->getContent();

        $this->assertStringContainsString('<td>'.$primero->dni.'</td>', $html);
        $this->assertStringContainsString('<td>AL CESAR</td>', $html); // la oportunidad como viene en el archivo
        $this->assertStringContainsString('<td>PRESENTACION TARDIA</td>', $html);
        $this->assertMatchesRegularExpression('#<td>\d{2}/\d{2}/\d{4}</td>#', $html);
        $this->assertStringContainsString('<td>-</td>', $html);
        $this->assertDoesNotMatchRegularExpression('#<td>(?!CESE DEL CARGO)[A-ZÑ]{3,} [A-ZÑ]{3,} [A-ZÑ]{3,}</td>#u', $html); // nombres en NombrePropio
    }

    public function test_filtros_por_oportunidad_y_estado(): void
    {
        $this->data('/data?tab=acumulada&op=INICIO')->assertSee('93 coinciden con el filtro');
        $this->data('/data?tab=acumulada&estado=NO_PRESENTADO')->assertSee('12 coinciden con el filtro')->assertDontSee('data-testid="acumulada-paginas"', false);
        $this->data('/data?tab=acumulada&op=PERIODICA&estado=NO_PRESENTADO')->assertSee('7 coinciden con el filtro');
        $this->data('/data?tab=acumulada&op=XX&estado=YY')->assertDontSee('coinciden con el filtro')->assertSee('228 registros');
    }

    public function test_busqueda_por_dni_y_por_nombre(): void
    {
        $r = CurrentEntidad::usar(1, fn () => Registro::where('carga_id', $this->cargaDe(2026)->id)->orderBy('numeral')->first());
        $apellido = mb_strtolower(explode(' ', $r->nombre)[1]);

        $porDni = $this->data('/data?tab=acumulada&q='.$r->dni)->getContent();
        $this->assertStringContainsString('<td>'.$r->dni.'</td>', $porDni);
        $this->assertStringContainsString('coinciden con el filtro', $porDni);

        $this->data('/data?tab=acumulada&q='.urlencode($apellido))->assertSee('coinciden con el filtro'); // sin distinguir mayúsculas
        $this->data('/data?tab=acumulada&q=zzzzzz')->assertSee('No hay registros con ese filtro.')->assertSee('0 coinciden con el filtro');
        $this->data('/data?tab=acumulada&q=%25')->assertSee('0 coinciden con el filtro'); // % es un carácter, no un comodín
    }

    public function test_el_corte_se_puede_elegir(): void
    {
        $setiembre = $this->importarDemo(2026, 9, 'corte_2026-10-23/contraloria_demo_2026.xlsx'); // 244 registros

        $this->data('/data?tab=acumulada')->assertSee('228 registros · corte 14/10/2026 03:00'); // por defecto: la de mayor mes
        $this->data("/data?tab=acumulada&corte={$setiembre->id}")->assertSee('244 registros · corte 23/10/2026 03:00')->assertSee('Página 1 de 5');
        $this->data('/data?tab=acumulada&corte=999999')->assertSee('228 registros'); // un corte que no es del año vuelve al por defecto
        $this->data('/data?tab=acumulada')->assertSee('Setiembre — 23/10/2026 03:00')->assertSee('Octubre — 14/10/2026 03:00');
    }

    public function test_no_se_puede_pedir_el_corte_de_otra_entidad(): void
    {
        $ajena = $this->importarDemo(2026, 10, 'corte_2026-10-23/contraloria_demo_2026.xlsx', 2);

        $this->data("/data?tab=acumulada&corte={$ajena->id}")
            ->assertSee('228 registros · corte 14/10/2026 03:00')
            ->assertDontSee('23/10/2026');
    }

    // ---- Feriados ----

    public function test_feriados_leidos_de_la_base_con_su_origen(): void
    {
        $this->importarDemo(2026, 10, 'escenario_png/contraloria_demo_2026.xlsx'); // asegura la entidad
        CurrentEntidad::usar(1, fn () => Feriado::create(['entidad_id' => 1, 'fecha' => '2026-08-15', 'tipo' => 'Local', 'motivo' => 'Aniversario propio']));
        Feriado::create(['entidad_id' => 2, 'fecha' => '2026-08-16', 'tipo' => 'Local', 'motivo' => 'De otra entidad']);

        $html = $this->data('/data?tab=feriados&anio=2026')->assertOk()
            ->assertSee('Los feriados se usan para calcular los plazos en días hábiles.')
            ->assertSee('01/01/2026')->assertSee('jueves')->assertSee('Año Nuevo')
            ->assertSee('Global')->assertSee('Entidad')
            ->assertSee('Aniversario propio')
            ->assertDontSee('De otra entidad')
            ->getContent();

        $this->assertSame(16, substr_count($html, '<td>Global</td>')); // los 16 de 2026 del seed
        $this->assertSame(1, substr_count($html, '<td>Entidad</td>'));
    }

    public function test_cada_feriado_trae_sus_acciones_segun_permisos(): void
    {
        $propio = Feriado::create(['entidad_id' => 1, 'fecha' => '2026-08-15', 'tipo' => 'Local', 'motivo' => 'Propio']);
        $global = Feriado::withoutGlobalScopes()->whereNull('entidad_id')->whereYear('fecha', 2026)->first();

        $operador = $this->data('/data?tab=feriados&anio=2026')->getContent();
        $this->assertStringContainsString('data-id="'.$propio->id.'"', $operador);
        $this->assertStringNotContainsString('data-id="'.$global->id.'"', $operador); // los globales no son del operador
        $this->assertStringContainsString('data-testid="form-feriado"', $operador);

        $super = $this->data('/data?tab=feriados&anio=2026', 'NIVEL_1', 1, ['rol_codigo' => 'SUPER'])->getContent();
        $this->assertStringContainsString('data-id="'.$global->id.'"', $super);

        $consulta = $this->data('/data?tab=feriados&anio=2026', 'NIVEL_3')->assertOk()->getContent();
        $this->assertStringNotContainsString('form-feriado', $consulta);
        $this->assertStringNotContainsString('data-id=', $consulta);
        $this->assertStringNotContainsString('Eliminar', $consulta);
    }

    public function test_sin_estilos_ni_scripts_en_linea(): void
    {
        foreach (['/data', '/data?tab=acumulada', '/data?tab=feriados'] as $url) {
            $html = $this->data($url)->getContent();

            $this->assertDoesNotMatchRegularExpression('/\sstyle\s*=/i', $html, $url);
            $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*\ssrc=)[^>]*>/i', $html, $url);
            $this->assertStringNotContainsString('<style', $html);
        }
    }

    public function test_el_panel_enlaza_a_data_y_a_dashboard(): void
    {
        $this->data('/')
            ->assertSee('href="'.url('/data').'"', false)
            ->assertSee('href="'.url('/dashboard').'"', false);
    }
}
