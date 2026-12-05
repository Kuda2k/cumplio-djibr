<?php

namespace Tests\Feature\Db;

use App\Djibr\Core\ContextoDemo;
use App\Djibr\Core\CoreContext;
use App\Djibr\Core\CurrentEntidad;
use App\Djibr\Import\CargaExistenteException;
use App\Djibr\Import\CargaImporter;
use App\Djibr\Import\InvalidReportException;
use App\Models\Auditoria;
use App\Models\Carga;
use App\Models\Entidad;
use App\Models\Registro;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\Support\UsaFixtures;
use Tests\TestCase;

/** PLAN §7.4: guardado de la carga, reemplazo con 409, almacenamiento privado, auditoría y permisos. */
class CargaTest extends TestCase
{
    use RefreshDatabase;
    use UsaFixtures;

    private const F2024 = 'escenario_png/contraloria_demo_2024.xlsx';

    private const F2026 = 'escenario_png/contraloria_demo_2026.xlsx';

    private const CORTE = 'corte_2026-10-23/contraloria_demo_2026.xlsx';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->withoutVite();
    }

    protected function tearDown(): void
    {
        Carga::flushEventListeners();

        parent::tearDown();
    }

    private function importador(): CargaImporter
    {
        return app(CargaImporter::class);
    }

    private function ctx(string $nivel = 'NIVEL_1', int $entidad = 1, array $ctxExtra = []): CoreContext
    {
        return new CoreContext($entidad, $entidad, 1, time() + 600, 'jti', $ctxExtra + ContextoDemo::ctx($nivel));
    }

    /** @return array<string, CoreContext> */
    private function sesion(string $nivel = 'NIVEL_1', int $entidad = 1, array $ctxExtra = []): array
    {
        return ['djibr.ctx' => $this->ctx($nivel, $entidad, $ctxExtra)];
    }

    private function importar(string $fixture, int $anio, int $mes, bool $reemplazar = false, int $entidad = 1): Carga
    {
        return $this->importador()->importar($entidad, $anio, $mes, $this->subido($this->fixture($fixture)), $this->ctx(entidad: $entidad), $reemplazar);
    }

    private function cargas(): int
    {
        return Carga::withoutGlobalScopes()->count();
    }

    private function registros(): int
    {
        return Registro::withoutGlobalScopes()->count();
    }

    /** @return list<string> */
    private function archivos(): array
    {
        return Storage::disk('local')->allFiles('djibr');
    }

    private function subir(array $datos = [], string $nivel = 'NIVEL_1', int $entidad = 1)
    {
        return $this->withSession($this->sesion($nivel, $entidad))->post('/data/cargas', $datos);
    }

    // ---- importer ----

    public function test_importa_el_fixture_y_guarda_la_carga_con_todos_sus_datos(): void
    {
        $ruta = $this->fixture(self::F2026);
        $carga = $this->importar(self::F2026, 2026, 10);

        $carga = Carga::withoutGlobalScopes()->find($carga->id);

        $this->assertSame(1, $carga->entidad_id);
        $this->assertSame([2026, 10, 228], [$carga->anio, $carga->mes, $carga->total_registros]);
        $this->assertSame('2026-10-14 03:00:00', $carga->fecha_corte->format('Y-m-d H:i:s'));
        $this->assertSame('2026-10-15 00:38:15', $carga->fecha_emision->format('Y-m-d H:i:s'));
        $this->assertSame('MUNICIPALIDAD DEMO DE PRUEBA', $carga->entidad_reporte);
        $this->assertSame('PERIODO: 00000 - ROL:', $carga->periodo_reporte);
        $this->assertSame(hash_file('sha256', $ruta), $carga->archivo_sha256);
        $this->assertSame(filesize($ruta), $carga->archivo_bytes);
        $this->assertSame('contraloria_demo_2026.xlsx', $carga->archivo_nombre);
        $this->assertSame(1, $carga->usuario_core_id);
        $this->assertSame('Usuario Demo', $carga->usuario_nombre);
        $this->assertSame(228, $this->registros());
    }

    public function test_el_archivo_va_al_disco_privado_con_nombre_uuid(): void
    {
        $carga = $this->importar(self::F2026, 2026, 10);

        $this->assertMatchesRegularExpression('#^djibr/1/2026/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\.xlsx$#', $carga->archivo_path);
        Storage::disk('local')->assertExists($carga->archivo_path);
        $this->assertSame(file_get_contents($this->fixture(self::F2026)), Storage::disk('local')->get($carga->archivo_path));
        $this->assertStringNotContainsString('contraloria_demo', $carga->archivo_path); // el nombre original no se usa en disco
        $this->assertSame('local', config('filesystems.default'));
        $this->assertFalse(config('filesystems.disks.local.serve')); // y no se sirve por URL pública
    }

    public function test_los_registros_quedan_con_sus_tipos_y_su_entidad(): void
    {
        $this->importar(self::F2026, 2026, 10);

        $r = Registro::withoutGlobalScopes()->where('numeral', 1)->first();

        $this->assertSame(1, $r->entidad_id);
        $this->assertSame('90000037', $r->dni);
        $this->assertSame('D.N.I.', $r->tipo_doc);
        $this->assertSame('AL CESAR', $r->oportunidad_raw);
        $this->assertSame('CESE', $r->oportunidad->value);
        $this->assertSame('PRESENTADO', $r->estado->value);
        $this->assertSame('2023-07-27', $r->fecha_inicio->toDateString());
        $this->assertSame('2026-01-16', $r->fecha_cese->toDateString());
        $this->assertCount(16, $r->fila_original);
        $this->assertSame(['1'], [$r->fila_original['NUMERAL']]);
        $this->assertSame(228, Registro::withoutGlobalScopes()->where('entidad_id', 1)->count());
    }

    public function test_el_resumen_jsonb_cuadra_con_esperados_json(): void
    {
        $carga = $this->importar(self::F2026, 2026, 10);
        $esperado = $this->esperados()['escenario_png']['bloques'][2026]['filas'];

        $resumen = Carga::withoutGlobalScopes()->find($carga->id)->resumen;

        $this->assertSame(228, $resumen['total']);
        $this->assertEquals(['INICIO' => 93, 'PERIODICA' => 57, 'CESE' => 78], $resumen['oportunidades']);
        $this->assertEquals(['PRESENTADO' => 160, 'PRESENTACION_TARDIA' => 56, 'NO_PRESENTADO' => 12], $resumen['estados']);
        foreach ($esperado as $op => $fila) {
            $this->assertEquals($fila['estados'], $resumen['oportunidad_estado'][$op]);
        }
        $this->assertSame([], $resumen['advertencias']);
    }

    public function test_los_conteos_en_la_base_son_los_dorados(): void
    {
        $carga = $this->importar(self::F2026, 2026, 10);

        $porEstado = Registro::withoutGlobalScopes()->where('carga_id', $carga->id)->selectRaw('estado, count(*) n')->groupBy('estado')->pluck('n', 'estado')->all();

        $this->assertEquals(['PRESENTADO' => 160, 'PRESENTACION_TARDIA' => 56, 'NO_PRESENTADO' => 12], $porEstado);
    }

    public function test_la_entidad_se_crea_con_lo_que_trae_el_ctx(): void
    {
        $this->importar(self::F2026, 2026, 10);

        $e = Entidad::find(1);

        $this->assertSame('Municipalidad Demo de Prueba', $e->nombre);
        $this->assertSame('MDP', $e->siglas);
        $this->assertSame('Titular Demo', $e->titular);
    }

    public function test_audita_carga_creada_sin_datos_personales(): void
    {
        $carga = $this->importar(self::F2026, 2026, 10);

        $a = Auditoria::latest('id')->first();

        $this->assertSame('CARGA_CREADA', $a->accion);
        $this->assertSame([1, 1], [$a->entidad_id, $a->usuario_core_id]);
        $this->assertEquals(['carga_id' => $carga->id, 'anio' => 2026, 'mes' => 10, 'total' => 228, 'sha256' => $carga->archivo_sha256], $a->detalle);
    }

    public function test_un_reporte_invalido_no_guarda_nada(): void
    {
        foreach (['invalidos/cabecera_cambiada.xlsx', 'invalidos/dos_anios.xlsx', 'invalidos/sin_fecha_corte.xlsx', 'invalidos/estado_desconocido.xlsx'] as $invalido) {
            try {
                $this->importar($invalido, 2024, 12);
                $this->fail("{$invalido} no debió importarse");
            } catch (InvalidReportException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertSame([0, 0, 0], [$this->cargas(), $this->registros(), Auditoria::count()]);
        $this->assertSame([], $this->archivos());
    }

    public function test_anio_distinto_y_no_habilitado(): void
    {
        try {
            $this->importar(self::F2024, 2026, 10);
            $this->fail('Debió fallar');
        } catch (InvalidReportException $e) {
            $this->assertSame(['ANIO_DISTINTO'], $e->codigos());
        }

        $sinHabilitar = $this->ctx(ctxExtra: ['anios_habilitados' => [2025, 2026]]);
        try {
            $this->importador()->importar(1, 2024, 12, $this->subido($this->fixture(self::F2024)), $sinHabilitar, false);
            $this->fail('Debió fallar');
        } catch (InvalidReportException $e) {
            $this->assertSame(['ANIO_NO_HABILITADO'], $e->codigos());
        }

        $this->assertSame(0, $this->cargas());
    }

    public function test_una_falla_en_la_transaccion_deja_todo_como_estaba(): void
    {
        $falla = true;
        DB::beforeExecuting(function ($sql) use (&$falla) {
            if ($falla && str_contains($sql, 'insert into "djibr_registros"')) {
                throw new RuntimeException('falla simulada al insertar registros');
            }
        });

        try {
            $this->importar(self::F2026, 2026, 10);
            $this->fail('Debió fallar');
        } catch (RuntimeException $e) {
            $this->assertSame('falla simulada al insertar registros', $e->getMessage());
        }
        $falla = false;

        $this->assertSame([0, 0, 0], [$this->cargas(), $this->registros(), Auditoria::count()]);
        $this->assertSame([], $this->archivos()); // el archivo que ya se había escrito se borra
    }

    public function test_una_falla_al_reemplazar_conserva_la_carga_anterior_y_su_archivo(): void
    {
        $original = $this->importar(self::F2026, 2026, 10);

        $falla = true;
        DB::beforeExecuting(function ($sql) use (&$falla) {
            if ($falla && str_contains($sql, 'insert into "djibr_registros"')) {
                throw new RuntimeException('falla simulada');
            }
        });

        try {
            $this->importar(self::CORTE, 2026, 10, reemplazar: true);
            $this->fail('Debió fallar');
        } catch (RuntimeException) {
        }
        $falla = false;

        $this->assertSame(228, $this->registros());
        $this->assertSame(228, Carga::withoutGlobalScopes()->find($original->id)->total_registros);
        $this->assertSame([$original->archivo_path], $this->archivos());
    }

    // ---- reemplazo ----

    public function test_sin_confirmar_el_reemplazo_lanza_409_y_no_cambia_nada(): void
    {
        $original = $this->importar(self::F2026, 2026, 10);

        try {
            $this->importar(self::CORTE, 2026, 10);
            $this->fail('Debió lanzar CargaExistenteException');
        } catch (CargaExistenteException $e) {
            $this->assertSame('Ya existe una carga para Octubre. Vuelve a subir el archivo y confirma el reemplazo.', $e->getMessage());
        }

        $this->assertSame(1, $this->cargas());
        $this->assertSame(228, $this->registros());
        $this->assertSame([$original->archivo_path], $this->archivos());
        $this->assertSame(1, Auditoria::count());
    }

    public function test_confirmando_se_reemplaza_conservando_el_id_y_borrando_el_archivo_viejo(): void
    {
        $original = $this->importar(self::F2026, 2026, 10);

        $nueva = $this->importar(self::CORTE, 2026, 10, reemplazar: true);

        $this->assertSame($original->id, $nueva->id);
        $this->assertSame(1, $this->cargas());
        $this->assertSame(244, $this->registros());
        $this->assertSame(244, $nueva->total_registros);
        $this->assertSame('2026-10-23 03:00', $nueva->fecha_corte->format('Y-m-d H:i'));
        $this->assertNotSame($original->archivo_path, $nueva->archivo_path);
        Storage::disk('local')->assertMissing($original->archivo_path);
        Storage::disk('local')->assertExists($nueva->archivo_path);
        $this->assertSame([$nueva->archivo_path], $this->archivos());
    }

    public function test_el_reemplazo_se_audita(): void
    {
        $this->importar(self::F2026, 2026, 10);
        $this->importar(self::CORTE, 2026, 10, reemplazar: true);

        $a = Auditoria::latest('id')->first();

        $this->assertSame('CARGA_REEMPLAZADA', $a->accion);
        $this->assertSame(244, $a->detalle['total']);
        $this->assertSame(10, $a->detalle['mes']);
    }

    public function test_dos_entidades_pueden_tener_carga_del_mismo_mes(): void
    {
        $this->importar(self::F2026, 2026, 10, entidad: 1);
        $this->importar(self::F2026, 2026, 10, entidad: 2);

        $this->assertSame(2, $this->cargas());
        $this->assertSame(456, $this->registros());
        $this->assertSame(228, Registro::withoutGlobalScopes()->where('entidad_id', 2)->count());
    }

    public function test_la_entidad_de_la_carga_debe_ser_la_de_la_sesion(): void
    {
        $this->expectException(\LogicException::class);

        $this->importador()->importar(2, 2026, 10, $this->subido($this->fixture(self::F2026)), $this->ctx(entidad: 1), false);
    }

    public function test_no_deja_entidad_activa_fijada_al_terminar(): void
    {
        $this->importar(self::F2026, 2026, 10);

        $this->assertFalse(CurrentEntidad::hayEntidad());
    }

    // ---- HTTP: POST /data/cargas ----

    public function test_subir_un_reporte_valido_redirige_a_data(): void
    {
        $this->subir(['anio' => 2026, 'mes' => 10, 'archivo' => $this->subido($this->fixture(self::F2026))])
            ->assertRedirect(route('data', ['anio' => 2026, 'tab' => 'cargas']))
            ->assertSessionHas('carga_resultado.resumen.registros', 228);

        $this->assertSame(1, $this->cargas());
    }

    public function test_tras_subir_un_valido_el_modal_muestra_el_resumen(): void
    {
        $this->followingRedirects()
            ->subir(['anio' => 2026, 'mes' => 10, 'archivo' => $this->subido($this->fixture(self::F2026))])
            ->assertOk()
            ->assertSee('data-testid="modal-resumen"', false)
            ->assertSee('Carga de Octubre 2026 guardada (ID '.Carga::withoutGlobalScopes()->first()->id.')')
            ->assertSee('228 registros · corte 14/10/2026 03:00')
            ->assertSee('Presentado: 160')
            ->assertSee('Presentación tardía: 56')
            ->assertSee('No presentado: 12')
            ->assertSee('Inicio: 93')
            ->assertSee('Periódica: 57')
            ->assertSee('Cese: 78')
            ->assertSee('data-abierto="1"', false);
    }

    public function test_el_resumen_se_muestra_una_sola_vez(): void
    {
        $this->subir(['anio' => 2026, 'mes' => 10, 'archivo' => $this->subido($this->fixture(self::F2026))]);

        $this->get('/data?anio=2026')->assertSee('modal-resumen', false);
        $this->get('/data?anio=2026')->assertDontSee('data-testid="modal-resumen"', false);
    }

    public function test_subir_un_invalido_muestra_los_errores_y_no_guarda_nada(): void
    {
        $this->subir(['anio' => 2024, 'mes' => 1, 'archivo' => $this->subido($this->fixture('invalidos/estado_desconocido.xlsx'))])
            ->assertRedirect(route('data', ['anio' => 2024, 'tab' => 'cargas']));

        $this->get('/data?anio=2024')
            ->assertSee('data-testid="modal-errores"', false)
            ->assertSee('Fila 10: el estado «ESTADO RARO» no es reconocido.')
            ->assertDontSee('data-testid="modal-resumen"', false);

        $this->assertSame([0, 0, 0], [$this->cargas(), $this->registros(), Auditoria::count()]);
        $this->assertSame([], $this->archivos());
    }

    public function test_cada_invalido_muestra_su_mensaje(): void
    {
        $esperados = [
            'invalidos/cabecera_cambiada.xlsx' => 'Columna 5: se esperaba «CARGO» y llegó «CARGO ACTUAL».',
            'invalidos/dos_anios.xlsx' => 'El archivo trae varios años (2024, 2025). Descarga un reporte por año.',
            'invalidos/sin_fecha_corte.xlsx' => 'No se encontró la «Fecha de corte» en la fila 4 del archivo.',
        ];

        foreach ($esperados as $fixture => $mensaje) {
            $this->subir(['anio' => 2024, 'mes' => 1, 'archivo' => $this->subido($this->fixture($fixture))]);

            $this->assertStringContainsString($mensaje, implode(' ', session('carga_resultado.errores') ?? []), $fixture);
        }
    }

    public function test_el_servidor_responde_409_si_el_mes_ya_tiene_carga_sin_confirmar(): void
    {
        $this->subir(['anio' => 2026, 'mes' => 10, 'archivo' => $this->subido($this->fixture(self::F2026))]);
        $id = Carga::withoutGlobalScopes()->first()->id;

        $this->subir(['anio' => 2026, 'mes' => 10, 'archivo' => $this->subido($this->fixture(self::CORTE))])
            ->assertStatus(409)
            ->assertSee('Ya existe una carga para Octubre. Vuelve a subir el archivo y confirma el reemplazo.')
            ->assertSee('data-testid="modal-errores"', false);

        $this->assertSame([1, 228], [$this->cargas(), $this->registros()]);
        $this->assertSame(228, Carga::withoutGlobalScopes()->find($id)->total_registros);
    }

    public function test_con_reemplazar_1_el_servidor_reemplaza(): void
    {
        $this->subir(['anio' => 2026, 'mes' => 10, 'archivo' => $this->subido($this->fixture(self::F2026))]);

        $this->subir(['anio' => 2026, 'mes' => 10, 'reemplazar' => '1', 'archivo' => $this->subido($this->fixture(self::CORTE))])
            ->assertRedirect()
            ->assertSessionHas('carga_resultado.resumen.registros', 244);

        $this->assertSame([1, 244], [$this->cargas(), $this->registros()]);
    }

    public function test_reemplazar_0_no_confirma(): void
    {
        $this->subir(['anio' => 2026, 'mes' => 10, 'archivo' => $this->subido($this->fixture(self::F2026))]);

        $this->subir(['anio' => 2026, 'mes' => 10, 'reemplazar' => '0', 'archivo' => $this->subido($this->fixture(self::CORTE))])->assertStatus(409);
    }

    public function test_la_entidad_sale_de_la_sesion_y_no_del_formulario(): void
    {
        $this->subir(['anio' => 2026, 'mes' => 10, 'entidad_id' => 2, 'archivo' => $this->subido($this->fixture(self::F2026))])->assertRedirect();

        $carga = Carga::withoutGlobalScopes()->first();
        $this->assertSame(1, $carga->entidad_id);
        $this->assertSame(1, Registro::withoutGlobalScopes()->value('entidad_id'));
    }

    public function test_el_archivo_es_obligatorio_y_debe_ser_xlsx(): void
    {
        $this->subir(['anio' => 2026, 'mes' => 10])->assertRedirect();
        $this->assertSame(['El archivo debe ser el Excel (.xlsx) que descargaste de la Contraloría.'], session('carga_resultado.errores'));

        $texto = $this->temporal('txt');
        file_put_contents($texto, 'hola');
        $this->subir(['anio' => 2026, 'mes' => 10, 'archivo' => $this->subido($texto, 'reporte.txt')])->assertRedirect();
        $this->assertSame(['El archivo debe ser el Excel (.xlsx) que descargaste de la Contraloría.'], session('carga_resultado.errores'));

        $this->assertSame(0, $this->cargas());
    }

    public function test_un_archivo_que_php_rechazo_por_tamano(): void
    {
        $this->withSession($this->sesion());
        $rechazado = new UploadedFile($this->fixture(self::F2026), 'grande.xlsx', null, UPLOAD_ERR_INI_SIZE, true);

        $this->subir(['anio' => 2026, 'mes' => 10, 'archivo' => $rechazado])->assertRedirect();

        $this->assertSame(['El archivo supera el tamaño permitido (5 MB).'], session('carga_resultado.errores'));
    }

    public function test_mes_o_anio_fuera_de_rango_son_422(): void
    {
        $archivo = fn () => $this->subido($this->fixture(self::F2026));

        $this->subir(['anio' => 2026, 'mes' => 13, 'archivo' => $archivo()])->assertStatus(422);
        $this->subir(['anio' => 2026, 'mes' => 0, 'archivo' => $archivo()])->assertStatus(422);
        $this->subir(['anio' => 2026, 'archivo' => $archivo()])->assertStatus(422);
        $this->subir(['anio' => 1999, 'mes' => 5, 'archivo' => $archivo()])->assertStatus(422);
        $this->subir(['anio' => 'abc', 'mes' => 5, 'archivo' => $archivo()])->assertStatus(422);

        $this->assertSame(0, $this->cargas());
    }

    public function test_limite_de_10_cargas_por_minuto_por_usuario(): void
    {
        for ($i = 1; $i <= 10; $i++) {
            $this->subir(['anio' => 2026, 'mes' => 10])->assertRedirect(); // sin archivo: error rápido, cuenta igual
        }

        $this->subir(['anio' => 2026, 'mes' => 10])->assertStatus(429);
    }

    public function test_la_auditoria_de_una_peticion_guarda_ip_y_navegador(): void
    {
        $this->withHeader('User-Agent', 'Prueba/1.0')
            ->withSession($this->sesion())
            ->post('/data/cargas', ['anio' => 2026, 'mes' => 10, 'archivo' => $this->subido($this->fixture(self::F2026))]);

        $a = Auditoria::latest('id')->first();

        $this->assertSame('127.0.0.1', $a->ip);
        $this->assertSame('Prueba/1.0', $a->user_agent);
    }

    // ---- permisos y aislamiento ----

    public function test_sin_permiso_de_operar_todo_es_403_y_no_se_guarda_nada(): void
    {
        $carga = $this->importar(self::F2026, 2026, 10);

        foreach (['NIVEL_2', 'NIVEL_3'] as $nivel) {
            $sesion = $this->sesion($nivel);

            $this->withSession($sesion)->post('/data/cargas', ['anio' => 2026, 'mes' => 11, 'archivo' => $this->subido($this->fixture(self::F2026))])->assertForbidden();
            $this->withSession($sesion)->put("/data/cargas/{$carga->id}", ['mes' => 11])->assertForbidden();
            $this->withSession($sesion)->delete("/data/cargas/{$carga->id}")->assertForbidden();
            $this->withSession($sesion)->get("/data/cargas/{$carga->id}/archivo")->assertForbidden();
        }

        $this->assertSame([1, 228], [$this->cargas(), $this->registros()]);
        $this->assertSame(10, Carga::withoutGlobalScopes()->first()->mes);
    }

    public function test_eliminar_sigue_a_operar_salvo_que_el_core_mande_eliminar(): void
    {
        $carga = $this->importar(self::F2026, 2026, 10);
        $sinEliminar = ['djibr.ctx' => new CoreContext(1, 1, 1, time() + 600, 'x', ['permisos' => ['consultar' => true, 'operar' => true, 'eliminar' => false]])];

        $this->withSession($sinEliminar)->delete("/data/cargas/{$carga->id}")->assertForbidden();
        $this->withSession($sinEliminar)->put("/data/cargas/{$carga->id}", ['mes' => 11])->assertRedirect(); // operar sí puede mover
        $this->assertSame(1, $this->cargas());
    }

    public function test_sin_sesion_es_401_y_no_500(): void
    {
        $carga = $this->importar(self::F2026, 2026, 10);

        $this->post('/data/cargas', ['anio' => 2026, 'mes' => 11])->assertUnauthorized();
        $this->put("/data/cargas/{$carga->id}", ['mes' => 11])->assertUnauthorized();
        $this->delete("/data/cargas/{$carga->id}")->assertUnauthorized();
        $this->get("/data/cargas/{$carga->id}/archivo")->assertUnauthorized();
    }

    public function test_una_carga_de_otra_entidad_es_404_en_editar_eliminar_y_descargar(): void
    {
        $ajena = $this->importar(self::F2026, 2026, 10, entidad: 2);
        $sesion = $this->sesion(entidad: 1);

        $this->withSession($sesion)->put("/data/cargas/{$ajena->id}", ['mes' => 11])->assertNotFound();
        $this->withSession($sesion)->delete("/data/cargas/{$ajena->id}")->assertNotFound();
        $this->withSession($sesion)->get("/data/cargas/{$ajena->id}/archivo")->assertNotFound();

        $this->assertSame([1, 228], [$this->cargas(), $this->registros()]);
        $this->assertSame(10, Carga::withoutGlobalScopes()->find($ajena->id)->mes);
        Storage::disk('local')->assertExists($ajena->archivo_path);
    }

    public function test_una_carga_inexistente_es_404(): void
    {
        $this->withSession($this->sesion())->delete('/data/cargas/999999')->assertNotFound();
        $this->withSession($this->sesion())->put('/data/cargas/999999', ['mes' => 3])->assertNotFound();
    }

    // ---- editar: mover y reemplazar el archivo ----

    public function test_mover_la_carga_a_otro_mes(): void
    {
        $carga = $this->importar(self::F2026, 2026, 10);

        $this->withSession($this->sesion())->put("/data/cargas/{$carga->id}", ['mes' => 11])
            ->assertRedirect(route('data', ['anio' => 2026, 'tab' => 'cargas']));

        $movida = Carga::withoutGlobalScopes()->find($carga->id);
        $this->assertSame(11, $movida->mes);
        $this->assertSame($carga->archivo_path, $movida->archivo_path);
        $this->assertSame(228, $this->registros());

        $a = Auditoria::latest('id')->first();
        $this->assertSame('CARGA_MOVIDA', $a->accion);
        $this->assertSame([11, 10], [$a->detalle['mes'], $a->detalle['mes_anterior']]);
    }

    public function test_mover_a_un_mes_con_carga_pide_confirmacion_y_con_ella_la_reemplaza(): void
    {
        $septiembre = $this->importar(self::F2026, 2026, 9);
        $octubre = $this->importar(self::CORTE, 2026, 10);
        $sesion = $this->sesion();

        $this->withSession($sesion)->put("/data/cargas/{$octubre->id}", ['mes' => 9])->assertStatus(409);
        $this->assertSame([2, 472], [$this->cargas(), $this->registros()]);

        $this->withSession($sesion)->put("/data/cargas/{$octubre->id}", ['mes' => 9, 'reemplazar' => '1'])->assertRedirect();

        $this->assertSame(1, $this->cargas());
        $this->assertSame(244, $this->registros());
        $this->assertSame(9, Carga::withoutGlobalScopes()->find($octubre->id)->mes);
        $this->assertNull(Carga::withoutGlobalScopes()->find($septiembre->id));
        Storage::disk('local')->assertMissing($septiembre->archivo_path);
        $this->assertSame($septiembre->id, Auditoria::latest('id')->first()->detalle['carga_reemplazada_id']);
    }

    public function test_editar_con_un_archivo_nuevo_en_el_mismo_mes_no_pide_confirmacion(): void
    {
        $carga = $this->importar(self::F2026, 2026, 10);

        $this->withSession($this->sesion())->put("/data/cargas/{$carga->id}", ['mes' => 10, 'archivo' => $this->subido($this->fixture(self::CORTE))])->assertRedirect();

        $nueva = Carga::withoutGlobalScopes()->find($carga->id);
        $this->assertSame([1, 244, 244], [$this->cargas(), $this->registros(), $nueva->total_registros]);
        Storage::disk('local')->assertMissing($carga->archivo_path);
        $this->assertSame('CARGA_REEMPLAZADA', Auditoria::latest('id')->first()->accion);
    }

    public function test_editar_con_archivo_y_otro_mes_conserva_el_id(): void
    {
        $carga = $this->importar(self::F2026, 2026, 10);

        $this->withSession($this->sesion())->put("/data/cargas/{$carga->id}", ['mes' => 12, 'archivo' => $this->subido($this->fixture(self::CORTE))])->assertRedirect();

        $nueva = Carga::withoutGlobalScopes()->find($carga->id);
        $this->assertSame([12, 244], [$nueva->mes, $nueva->total_registros]);
        $this->assertSame(1, $this->cargas());
        $this->assertSame('CARGA_MOVIDA', Auditoria::latest('id')->first()->accion);
    }

    public function test_editar_con_un_archivo_de_otro_anio_falla_sin_cambiar_nada(): void
    {
        $carga = $this->importar(self::F2026, 2026, 10);

        $this->withSession($this->sesion())->put("/data/cargas/{$carga->id}", ['mes' => 10, 'archivo' => $this->subido($this->fixture(self::F2024))])->assertRedirect();

        $this->assertContains('El archivo corresponde al año 2024 y estás cargando en 2026.', session('carga_resultado.errores'));
        $this->assertSame(228, Carga::withoutGlobalScopes()->find($carga->id)->total_registros);
    }

    // ---- eliminar y descargar ----

    public function test_eliminar_borra_registros_archivo_y_audita(): void
    {
        $carga = $this->importar(self::F2026, 2026, 10);
        $otra = $this->importar(self::F2026, 2026, 11);

        $this->withSession($this->sesion())->delete("/data/cargas/{$carga->id}")
            ->assertRedirect(route('data', ['anio' => 2026, 'tab' => 'cargas']))
            ->assertSessionHas('mensaje', 'Se eliminó la carga de Octubre 2026.');

        $this->assertSame([1, 228], [$this->cargas(), $this->registros()]);
        $this->assertSame(0, Registro::withoutGlobalScopes()->where('carga_id', $carga->id)->count());
        Storage::disk('local')->assertMissing($carga->archivo_path);
        Storage::disk('local')->assertExists($otra->archivo_path);

        $a = Auditoria::latest('id')->first();
        $this->assertSame('CARGA_ELIMINADA', $a->accion);
        $this->assertEquals(['carga_id' => $carga->id, 'anio' => 2026, 'mes' => 10, 'total' => 228], $a->detalle);
    }

    public function test_descargar_el_excel_original(): void
    {
        $carga = $this->importar(self::F2026, 2026, 10);

        $r = $this->withSession($this->sesion())->get("/data/cargas/{$carga->id}/archivo")->assertOk();

        $this->assertSame(file_get_contents($this->fixture(self::F2026)), $r->streamedContent());
        $this->assertStringContainsString('contraloria_demo_2026.xlsx', $r->headers->get('Content-Disposition'));
        $this->assertStringContainsString('no-store', $r->headers->get('Cache-Control'));
    }

    public function test_si_el_archivo_ya_no_esta_en_disco_es_404(): void
    {
        $carga = $this->importar(self::F2026, 2026, 10);
        Storage::disk('local')->delete($carga->archivo_path);

        $this->withSession($this->sesion())->get("/data/cargas/{$carga->id}/archivo")->assertNotFound();
    }

    public function test_el_nombre_del_archivo_se_sanea(): void
    {
        $subido = new UploadedFile($this->fixture(self::F2026), '..\\..\\etc/pass"wd<>|:*?.xlsx', null, null, true);

        $carga = $this->importador()->importar(1, 2026, 10, $subido, $this->ctx(), false);

        $this->assertSame('pass_wd_.xlsx', $carga->archivo_nombre);
    }
}
