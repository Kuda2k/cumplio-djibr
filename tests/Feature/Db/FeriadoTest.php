<?php

namespace Tests\Feature\Db;

use App\Djibr\Calc\CorrectivoQuery;
use App\Djibr\Calc\Oportunidad;
use App\Djibr\Calc\PreventivoQuery;
use App\Models\Auditoria;
use App\Models\Feriado;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\ConDatosDemo;
use Tests\TestCase;

/** PLAN §10 y §8.6: CRUD de feriados, permisos, aislamiento y su efecto en los días de retraso. */
class FeriadoTest extends TestCase
{
    use ConDatosDemo;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->prepararDemo();
    }

    private function propios(int $entidad = 1): int
    {
        return Feriado::withoutGlobalScopes()->where('entidad_id', $entidad)->count();
    }

    private function crear(array $datos = [], string $nivel = 'NIVEL_1', int $entidad = 1, array $extra = [])
    {
        return $this->withSession($this->sesion($nivel, $entidad, $extra))->post('/feriados', $datos + ['fecha' => '2026-09-10', 'tipo' => 'Local', 'motivo' => 'Aniversario propio']);
    }

    private function propio(string $fecha = '2026-09-10', int $entidad = 1): Feriado
    {
        return Feriado::create(['entidad_id' => $entidad, 'fecha' => $fecha, 'tipo' => 'Local', 'motivo' => 'Propio']);
    }

    // ---- crear ----

    public function test_crea_un_feriado_de_la_entidad_y_audita(): void
    {
        $this->crear()->assertRedirect(route('data', ['anio' => 2026, 'tab' => 'feriados']))->assertSessionHas('mensaje', 'Se agregó el feriado del 10/09/2026.');

        $f = Feriado::withoutGlobalScopes()->where('entidad_id', 1)->first();
        $this->assertSame(['2026-09-10', 'Local', 'Aniversario propio', 1], [$f->fecha->toDateString(), $f->tipo, $f->motivo, $f->creado_por]);

        $a = Auditoria::where('accion', 'FERIADO_CREADO')->latest('id')->first();
        $this->assertSame([1, 1], [$a->entidad_id, $a->usuario_core_id]);
        $this->assertEquals(['feriado_id' => $f->id, 'fecha' => '2026-09-10', 'tipo' => 'Local', 'global' => false], $a->detalle);
    }

    public function test_el_feriado_aparece_en_la_pestana(): void
    {
        $this->crear();

        $this->withSession($this->sesion())->get('/data?tab=feriados&anio=2026')->assertSee('10/09/2026')->assertSee('Aniversario propio');
    }

    public function test_la_entidad_sale_de_la_sesion_y_no_del_formulario(): void
    {
        $this->crear(['entidad_id' => 2])->assertRedirect();

        $this->assertSame([1, 0], [$this->propios(1), $this->propios(2)]);
    }

    public function test_datos_invalidos_no_guardan_nada_y_dicen_por_que(): void
    {
        $casos = [
            [['fecha' => ''], 'Indica la fecha del feriado.'],
            [['fecha' => '2026-02-30'], 'La fecha del feriado no es válida.'],
            [['fecha' => '10/09/2026'], 'La fecha del feriado no es válida.'],
            [['fecha' => '1999-01-01'], 'La fecha del feriado no es válida.'],
            [['motivo' => ''], 'Indica el motivo del feriado.'],
            [['motivo' => str_repeat('a', 201)], 'El motivo es muy largo (máx. 200 caracteres).'],
            [['tipo' => ''], 'Indica el tipo de feriado.'],
            [['tipo' => str_repeat('a', 41)], 'El tipo de feriado es muy largo (máx. 40 caracteres).'],
        ];

        foreach ($casos as [$datos, $mensaje]) {
            $this->crear($datos)->assertSessionHas('feriado_error', $mensaje);
        }

        $this->assertSame(0, $this->propios());
        $this->assertSame(0, Auditoria::where('accion', 'FERIADO_CREADO')->count());
        $this->withSession($this->sesion())->get('/data?tab=feriados')->assertSee('data-testid="feriado-error"', false);
    }

    public function test_no_se_duplica_el_feriado_de_la_entidad_pero_si_puede_coincidir_con_un_global_o_con_otra_entidad(): void
    {
        $this->crear()->assertSessionHas('mensaje');
        $this->crear(['motivo' => 'Otra vez'])->assertSessionHas('feriado_error', 'Ya existe un feriado de tu entidad en esa fecha.');
        $this->assertSame(1, $this->propios());

        $this->crear(['fecha' => '2026-01-01'])->assertSessionHas('mensaje');       // es global: permitido
        $this->crear(['fecha' => '2026-09-10'], 'NIVEL_1', 2)->assertSessionHas('mensaje'); // otra entidad: permitido
        $this->assertSame([2, 1], [$this->propios(1), $this->propios(2)]);
    }

    public function test_crear_exige_poder_operar(): void
    {
        foreach (['NIVEL_2', 'NIVEL_3'] as $nivel) {
            $this->crear([], $nivel)->assertForbidden();
        }
        $this->assertSame(0, $this->propios());
    }

    public function test_solo_super_o_admin_core_crean_globales(): void
    {
        $this->crear(['global' => '1', 'fecha' => '2026-11-27'])->assertForbidden();
        $this->assertNull(Feriado::withoutGlobalScopes()->whereNull('entidad_id')->where('fecha', '2026-11-27')->first());

        foreach (['SUPER', 'ADMIN_CORE'] as $i => $rol) {
            $this->crear(['global' => '1', 'fecha' => '2026-11-2'.(7 + $i)], 'NIVEL_1', 1, ['rol_codigo' => $rol])->assertSessionHas('mensaje');
        }
        $global = Feriado::withoutGlobalScopes()->whereNull('entidad_id')->where('fecha', '2026-11-27')->first();
        $this->assertNull($global->entidad_id);
        $this->assertTrue(Auditoria::where('accion', 'FERIADO_CREADO')->latest('id')->first()->detalle['global']);

        $this->crear(['global' => '1', 'fecha' => '2026-11-27'], 'NIVEL_1', 1, ['rol_codigo' => 'SUPER'])->assertSessionHas('feriado_error', 'Ya existe un feriado global en esa fecha.');
    }

    // ---- editar y eliminar ----

    public function test_edita_un_feriado_propio(): void
    {
        $f = $this->propio();

        $this->withSession($this->sesion())->put("/feriados/{$f->id}", ['fecha' => '2026-09-11', 'tipo' => 'Local', 'motivo' => 'Cambiado'])
            ->assertRedirect()->assertSessionHas('mensaje', 'Se guardó el feriado del 11/09/2026.');

        $f->refresh();
        $this->assertSame(['2026-09-11', 'Cambiado'], [$f->fecha->toDateString(), $f->motivo]);
        $this->assertSame('FERIADO_EDITADO', Auditoria::latest('id')->first()->accion);
    }

    public function test_editar_a_una_fecha_ocupada_falla(): void
    {
        $f = $this->propio('2026-09-10');
        $this->propio('2026-09-11');

        $this->withSession($this->sesion())->put("/feriados/{$f->id}", ['fecha' => '2026-09-11', 'tipo' => 'Local', 'motivo' => 'X'])
            ->assertSessionHas('feriado_error', 'Ya existe un feriado de tu entidad en esa fecha.');

        $this->assertSame('2026-09-10', $f->fresh()->fecha->toDateString());
        // guardar sin cambiar la fecha no es un duplicado de sí mismo
        $this->withSession($this->sesion())->put("/feriados/{$f->id}", ['fecha' => '2026-09-10', 'tipo' => 'Local', 'motivo' => 'Mismo día'])->assertSessionHas('mensaje');
    }

    public function test_elimina_un_feriado_propio_y_audita(): void
    {
        $f = $this->propio();

        $this->withSession($this->sesion())->delete("/feriados/{$f->id}")->assertRedirect()->assertSessionHas('mensaje', 'Se eliminó el feriado del 10/09/2026.');

        $this->assertSame(0, $this->propios());
        $this->assertSame('FERIADO_ELIMINADO', Auditoria::latest('id')->first()->accion);
    }

    public function test_editar_y_eliminar_exigen_poder_operar(): void
    {
        $f = $this->propio();

        foreach (['NIVEL_2', 'NIVEL_3'] as $nivel) {
            $sesion = $this->sesion($nivel);
            $this->withSession($sesion)->put("/feriados/{$f->id}", ['fecha' => '2026-09-11', 'tipo' => 'Local', 'motivo' => 'X'])->assertForbidden();
            $this->withSession($sesion)->delete("/feriados/{$f->id}")->assertForbidden();
        }

        $this->assertSame('Propio', $f->fresh()->motivo);
    }

    public function test_los_globales_solo_los_toca_super_o_admin_core(): void
    {
        $global = Feriado::withoutGlobalScopes()->whereNull('entidad_id')->where('fecha', '2026-01-01')->first();

        $this->withSession($this->sesion())->put("/feriados/{$global->id}", ['fecha' => '2026-01-01', 'tipo' => 'Nacional', 'motivo' => 'Hackeado'])->assertForbidden();
        $this->withSession($this->sesion())->delete("/feriados/{$global->id}")->assertForbidden();
        $this->assertSame('Año Nuevo', $global->fresh()->motivo);

        $super = $this->sesion('NIVEL_1', 1, ['rol_codigo' => 'ADMIN_CORE']);
        $this->withSession($super)->put("/feriados/{$global->id}", ['fecha' => '2026-01-01', 'tipo' => 'Nacional', 'motivo' => 'Año Nuevo 2026'])->assertSessionHas('mensaje');
        $this->assertSame('Año Nuevo 2026', $global->fresh()->motivo);
        $this->withSession($super)->delete("/feriados/{$global->id}")->assertSessionHas('mensaje');
        $this->assertNull(Feriado::withoutGlobalScopes()->find($global->id));
    }

    // ---- aislamiento y sesión ----

    public function test_el_feriado_de_otra_entidad_es_404(): void
    {
        $ajeno = $this->propio('2026-09-10', 2);
        $sesion = $this->sesion();

        $this->withSession($sesion)->put("/feriados/{$ajeno->id}", ['fecha' => '2026-09-11', 'tipo' => 'Local', 'motivo' => 'X'])->assertNotFound();
        $this->withSession($sesion)->delete("/feriados/{$ajeno->id}")->assertNotFound();

        $this->assertSame('Propio', $ajeno->fresh()->motivo);
        $this->withSession($this->sesion('NIVEL_1', 1, ['rol_codigo' => 'SUPER']))->delete("/feriados/{$ajeno->id}")->assertNotFound(); // ni siquiera un SUPER desde otra entidad
    }

    public function test_sin_sesion_es_401(): void
    {
        $f = $this->propio();

        $this->flushSession();
        $this->post('/feriados', ['fecha' => '2026-09-10', 'tipo' => 'Local', 'motivo' => 'X'])->assertUnauthorized();
        $this->put("/feriados/{$f->id}", [])->assertUnauthorized();
        $this->delete("/feriados/{$f->id}")->assertUnauthorized();
    }

    // ---- el efecto en los plazos (el motivo de tener feriados) ----

    /** @return array<string, array{string|null, int|null}> dni → [plazo, retraso] */
    private function correctivosDeInicio(int $entidad = 1): array
    {
        $r = [];
        foreach (app(CorrectivoQuery::class)->filas($entidad, 2026, Oportunidad::INICIO) as $fila) {
            $r[$fila['registro']->dni] = [$fila['dias']->plazo?->toDateString(), $fila['dias']->retraso];
        }
        ksort($r);

        return $r;
    }

    public function test_un_feriado_de_la_entidad_cambia_los_dias_de_retraso_del_correctivo(): void
    {
        $antes = $this->correctivosDeInicio();

        // Oráculo (tools/motor_referencia.py): los 3 correctivos de Inicio 2026 vencían el 25/09 con retraso −12
        $this->assertSame(['90000444' => ['2026-09-25', -12], '90003404' => ['2026-09-25', -12], '90003626' => ['2026-09-25', -12]], $antes);

        $this->crear(['fecha' => '2026-09-10'])->assertSessionHas('mensaje');

        // Con el 10/09 feriado el plazo corre al 28/09 y el retraso baja a −11 (también según el oráculo)
        $this->assertSame(['90000444' => ['2026-09-28', -11], '90003404' => ['2026-09-28', -11], '90003626' => ['2026-09-28', -11]], $this->correctivosDeInicio());

        // Quitarlo devuelve los números originales
        $this->withSession($this->sesion())->delete('/feriados/'.Feriado::withoutGlobalScopes()->where('entidad_id', 1)->value('id'));
        $this->assertSame($antes, $this->correctivosDeInicio());
    }

    public function test_el_feriado_de_una_entidad_no_cambia_los_plazos_de_otra(): void
    {
        $this->importarDemo(2026, 10, 'escenario_png/contraloria_demo_2026.xlsx', 2);

        $this->crear(['fecha' => '2026-09-10']);

        $this->assertSame('2026-09-28', $this->correctivosDeInicio(1)['90000444'][0]);
        $this->assertSame('2026-09-25', $this->correctivosDeInicio(2)['90000444'][0]);
    }

    public function test_un_feriado_cambia_tambien_las_alertas_del_preventivo(): void
    {
        $plazo = fn () => app(PreventivoQuery::class)->personas(1, 2026, 10)->firstWhere('dni', '90002886')->plazoMaximo->toDateString();

        $this->assertSame('2026-09-25', $plazo()); // PLAN §6.3: workday(04/09/2026, 15)

        $this->crear(['fecha' => '2026-09-10']);

        $this->assertSame('2026-09-28', $plazo());
    }
}
