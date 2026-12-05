<?php

namespace Tests\Feature\Db;

use App\Djibr\Core\ContextoDemo;
use App\Djibr\Core\CoreContext;
use App\Djibr\Core\CurrentEntidad;
use App\Djibr\Core\SinEntidadActivaException;
use App\Models\Carga;
use App\Models\Feriado;
use App\Models\Registro;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreaDatos;
use Tests\TestCase;

/** Aislamiento por entidad (PLAN §12): ninguna consulta sin `entidad_id`. */
class EntidadScopeTest extends TestCase
{
    use CreaDatos;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([1, 2] as $id) {
            $this->entidad($id);
            $carga = $this->carga($id, 2026, 10);
            $this->registro($carga, ['numeral' => 1, 'dni' => "9000000{$id}"]);
            $this->registro($carga, ['numeral' => 2, 'dni' => "9000001{$id}"]);
            $this->feriado($id, '2026-08-15');
        }
        $this->feriado(null, '2026-01-01');
        CurrentEntidad::limpiar();
    }

    public function test_carga_solo_ve_las_de_la_entidad_activa(): void
    {
        $this->assertSame([1], CurrentEntidad::usar(1, fn () => Carga::pluck('entidad_id')->all()));
        $this->assertSame([2], CurrentEntidad::usar(2, fn () => Carga::pluck('entidad_id')->all()));
    }

    public function test_registro_solo_ve_los_de_la_entidad_activa(): void
    {
        $uno = CurrentEntidad::usar(1, fn () => Registro::orderBy('numeral')->pluck('dni')->all());

        $this->assertSame(['90000001', '90000011'], $uno);
        $this->assertSame(['90000002', '90000012'], CurrentEntidad::usar(2, fn () => Registro::orderBy('numeral')->pluck('dni')->all()));
    }

    public function test_feriado_ve_los_de_la_entidad_y_los_globales(): void
    {
        $this->assertSame([null, 1], CurrentEntidad::usar(1, fn () => Feriado::orderByRaw('entidad_id NULLS FIRST')->pluck('entidad_id')->all()));
        $this->assertSame([null, 2], CurrentEntidad::usar(2, fn () => Feriado::orderByRaw('entidad_id NULLS FIRST')->pluck('entidad_id')->all()));
    }

    public function test_el_scope_se_aplica_a_find_a_first_y_a_los_conteos(): void
    {
        $ajena = CurrentEntidad::usar(2, fn () => Carga::first());

        CurrentEntidad::usar(1, function () use ($ajena) {
            $this->assertNull(Carga::find($ajena->id));
            $this->assertSame(1, Carga::count());
            $this->assertFalse(Carga::where('id', $ajena->id)->exists());
            $this->assertNull(Carga::where('anio', 2026)->where('mes', 10)->first()?->entidad_id === 2 ? 'fuga' : null);
        });
    }

    public function test_route_model_binding_resuelve_con_scope(): void
    {
        $ajena = CurrentEntidad::usar(2, fn () => Carga::first());

        CurrentEntidad::usar(1, function () use ($ajena) {
            $this->assertNull((new Carga)->resolveRouteBinding($ajena->id)); // otra entidad → 404
            $propia = Carga::first();
            $this->assertSame($propia->id, (new Carga)->resolveRouteBinding($propia->id)->id);
        });
    }

    public function test_las_relaciones_tambien_quedan_aisladas(): void
    {
        $registros = CurrentEntidad::usar(1, fn () => Carga::first()->registros()->pluck('entidad_id')->unique()->all());

        $this->assertSame([1], $registros);
    }

    public function test_sin_entidad_activa_lanza_excepcion(): void
    {
        $this->expectException(SinEntidadActivaException::class);

        Carga::count();
    }

    public function test_sin_entidad_activa_ningun_modelo_con_scope_devuelve_todo(): void
    {
        foreach ([Carga::class, Registro::class, Feriado::class] as $modelo) {
            try {
                $modelo::get();
                $this->fail("{$modelo} devolvió filas sin entidad activa");
            } catch (SinEntidadActivaException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_sin_scopes_ve_todo_solo_si_se_pide_explicitamente(): void
    {
        $this->assertSame(2, Carga::withoutGlobalScopes()->count());
        $this->assertSame(4, Registro::withoutGlobalScopes()->count());
        $this->assertSame(3, Feriado::withoutGlobalScopes()->count());
    }

    public function test_la_entidad_sale_de_la_sesion_en_web(): void
    {
        $contexto = new CoreContext(10, 2, 1, time() + 60, 'x', ContextoDemo::ctx());

        $this->withSession(['djibr.ctx' => $contexto]);

        $this->assertSame(2, CurrentEntidad::id());
        $this->assertSame([2], Carga::pluck('entidad_id')->all());
    }

    public function test_la_entidad_fijada_manda_sobre_la_sesion_y_usar_restaura(): void
    {
        $this->withSession(['djibr.ctx' => new CoreContext(10, 2, 1, time() + 60, 'x', [])]);

        CurrentEntidad::usar(1, function () {
            $this->assertSame(1, CurrentEntidad::id());
        });

        $this->assertSame(2, CurrentEntidad::id()); // vuelve a la de la sesión
    }

    public function test_una_peticion_con_sesion_de_otra_entidad_no_ve_las_cargas_ajenas(): void
    {
        $contexto = new CoreContext(10, 2, 1, time() + 60, 'x', ContextoDemo::ctx());
        $ajena = CurrentEntidad::usar(1, fn () => Carga::first());

        $this->withSession(['djibr.ctx' => $contexto]);

        $this->assertNull(Carga::find($ajena->id));
    }
}
