<?php

namespace Tests\Feature\Db;

use App\Models\Carga;
use App\Models\Feriado;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ConDatosDemo;
use Tests\Support\EntraPorCore;
use Tests\TestCase;

/**
 * Permisos con el ctx tal como lo arma el CORE (SaaSAccessResolver::completarPermisos) y entrando por el ticket real:
 * lo que no se puede usar no se muestra y el servidor responde 403 (PLAN §8.6 y §13.3).
 */
class PermisosTest extends TestCase
{
    use ConDatosDemo;
    use EntraPorCore;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->prepararDemo();
        Http::fake(['*' => Http::response("%PDF-1.7\nfalso", 200)]);
    }

    private const TODOS = ['consultar' => true, 'reportar' => true, 'operar' => true, 'editar' => true, 'eliminar' => true, 'cargar_evidencia' => true, 'administrar' => false];

    private const SOLO_LEE = ['consultar' => true, 'reportar' => true, 'operar' => false, 'editar' => false, 'eliminar' => false, 'cargar_evidencia' => false, 'administrar' => false];

    /** @return array<string, array{array<string, mixed>, bool, bool}> ctx, ¿opera?, ¿edita feriados globales? */
    public static function perfiles(): array
    {
        return [
            'ESTANDAR_NIVEL_1 (opera)' => [['perfil_codigo' => 'ESTANDAR_NIVEL_1', 'rol_codigo' => 'OPERADOR', 'permisos' => self::TODOS], true, false],
            'ESTANDAR_NIVEL_2 (consulta y reporta)' => [['perfil_codigo' => 'ESTANDAR_NIVEL_2', 'rol_codigo' => 'OPERADOR', 'permisos' => self::SOLO_LEE], false, false],
            'ESTANDAR_NIVEL_3 (consulta)' => [['perfil_codigo' => 'ESTANDAR_NIVEL_3', 'rol_codigo' => 'OPERADOR', 'permisos' => self::SOLO_LEE], false, false],
            'rol SUPER (todo y feriados globales)' => [['perfil_codigo' => 'SUPER', 'rol_codigo' => 'SUPER', 'permisos' => self::TODOS + ['administrar' => true]], true, true],
            'sin permisos: nivel 3 por el nombre del CORE' => [['perfil_codigo' => '', 'rol_codigo' => '', 'nivel_acceso_id' => 47, 'nivel_acceso_nombre' => 'Consultas', 'permisos' => null], false, false],
            'sin permisos: nivel 1 por el perfil' => [['perfil_codigo' => 'ESTANDAR_NIVEL_1', 'rol_codigo' => 'OPERADOR', 'nivel_acceso_nombre' => 'Edicion, consultas y reportes', 'permisos' => null], true, false],
        ];
    }

    #[DataProvider('perfiles')]
    public function test_cada_perfil_ve_y_puede_lo_que_le_corresponde(array $ctx, bool $opera, bool $feriadosGlobales): void
    {
        $entrada = $this->entrarPorCore($ctx);
        $carga = Carga::withoutGlobalScopes()->where('entidad_id', 1)->where('anio', 2026)->firstOrFail();
        $global = Feriado::withoutGlobalScopes()->whereNull('entidad_id')->firstOrFail();

        // Consultar: todos los perfiles ven el Panel, Data, Dashboard, el logo y los PDF.
        foreach (['/', '/data', '/dashboard', '/logo', '/reportes/2026/inicio-monitoreo.pdf'] as $ruta) {
            $this->conCookieDe($entrada)->get($ruta)->assertOk();
        }

        $html = $this->conCookieDe($entrada)->get('/data')->getContent();
        foreach (['btn-cargar-', 'btn-editar-', 'btn-eliminar-', 'btn-descargar-', 'modal-carga'] as $boton) {
            $opera
                ? $this->assertStringContainsString($boton, $html, $boton)
                : $this->assertStringNotContainsString($boton, $html, $boton);
        }

        $estado = fn ($r) => $r->getStatusCode();
        $subida = ['anio' => 2026, 'mes' => 11, 'archivo' => $this->subido($this->fixture('escenario_png/contraloria_demo_2026.xlsx'))];

        $this->assertSame($opera, $estado($this->conCookieDe($entrada)->post('/data/cargas', $subida)) !== 403, 'POST /data/cargas');
        $this->assertSame($opera, $estado($this->conCookieDe($entrada)->get("/data/cargas/{$carga->id}/archivo")) !== 403, 'GET archivo');
        $this->assertSame($opera, $estado($this->conCookieDe($entrada)->post('/feriados', ['fecha' => '2026-11-20', 'tipo' => 'Local', 'motivo' => 'Prueba'])) !== 403, 'POST /feriados');
        $this->assertSame($feriadosGlobales, $estado($this->conCookieDe($entrada)->put("/feriados/{$global->id}", ['fecha' => $global->fecha->toDateString(), 'tipo' => 'Nacional', 'motivo' => $global->motivo])) !== 403, 'feriado global');
        $this->assertSame($opera, $estado($this->conCookieDe($entrada)->delete("/data/cargas/{$carga->id}")) !== 403, 'DELETE carga');
    }

    public function test_sin_consultar_todo_es_403_aunque_tenga_otros_permisos(): void
    {
        $entrada = $this->entrarPorCore(['permisos' => ['consultar' => false, 'operar' => true, 'reportar' => true]]);

        foreach (['/', '/data', '/dashboard', '/logo', '/reportes/2026/inicio-monitoreo.pdf'] as $ruta) {
            $this->conCookieDe($entrada)->get($ruta)->assertForbidden();
        }
    }

    public function test_un_ctx_sin_ningun_dato_de_permisos_no_permite_nada(): void
    {
        $entrada = $this->entrarPorCore(['perfil_codigo' => '', 'rol_codigo' => '', 'permisos' => []]);

        $this->conCookieDe($entrada)->get('/')->assertForbidden();
    }
}
