<?php

namespace Tests\Unit;

use App\Djibr\Core\ContextoDemo;
use App\Djibr\Core\DjibrPermissions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DjibrPermissionsTest extends TestCase
{
    /** @param list<string> $esperadas */
    private function afirmar(array $ctx, array $esperadas): void
    {
        $p = DjibrPermissions::desde($ctx);

        foreach (['consultar', 'reportar', 'operar', 'eliminar', 'administrar', 'feriados_globales'] as $accion) {
            $this->assertSame(in_array($accion, $esperadas, true), $p->puede($accion), $accion);
        }
    }

    public function test_nivel_1_consulta_reporta_y_opera(): void
    {
        $this->afirmar(['nivel_acceso_nombre' => 'NIVEL_1'], ['consultar', 'reportar', 'operar', 'eliminar']);
    }

    public function test_nivel_2_consulta_y_reporta(): void
    {
        $this->afirmar(['nivel_acceso_nombre' => 'Nivel 2'], ['consultar', 'reportar']);
    }

    public function test_nivel_3_solo_consulta(): void
    {
        $this->afirmar(['nivel_acceso_nombre' => 'NIVEL_3'], ['consultar']);
        $this->afirmar(ContextoDemo::ctx('NIVEL_3'), ['consultar']);
    }

    public function test_nivel_3_con_perfil_de_autoridad_tambien_reporta(): void
    {
        foreach (['TITULAR', 'FUNCIONARIO_RESPONSABLE', 'ADMIN_ENTIDAD'] as $perfil) {
            $this->afirmar(['nivel_acceso_nombre' => 'NIVEL_3', 'perfil_codigo' => $perfil], ['consultar', 'reportar']);
        }
    }

    public function test_el_nivel_sale_del_id_si_el_nombre_no_lo_dice(): void
    {
        $this->afirmar(['nivel_acceso_id' => 2, 'nivel_acceso_nombre' => 'Consulta avanzada'], ['consultar', 'reportar']);
        $this->afirmar(['nivel_acceso_id' => '1'], ['consultar', 'reportar', 'operar', 'eliminar']);
    }

    public function test_el_nivel_sale_de_lo_que_el_core_realmente_manda(): void
    {
        // El CORE manda el texto de niveles_acceso.nombre y el perfil ESTANDAR_NIVEL_n (docs/NOTAS_CORE.md), no «NIVEL_n» en el nombre.
        $this->afirmar(['nivel_acceso_id' => 31, 'nivel_acceso_nombre' => 'Edicion, consultas y reportes'], ['consultar', 'reportar', 'operar', 'eliminar']);
        $this->afirmar(['nivel_acceso_id' => 32, 'nivel_acceso_nombre' => 'Consultas y reportes'], ['consultar', 'reportar']);
        $this->afirmar(['nivel_acceso_id' => 33, 'nivel_acceso_nombre' => 'Consultas'], ['consultar']);
        $this->afirmar(['nivel_acceso_nombre' => 'Consultas', 'perfil_codigo' => 'ESTANDAR_NIVEL_1'], ['consultar', 'reportar', 'operar', 'eliminar']); // el perfil manda sobre el texto
        $this->afirmar(['perfil_codigo' => 'ESTANDAR_NIVEL_2'], ['consultar', 'reportar']);
        $this->afirmar(['nivel_acceso_nombre' => 'EDICIÓN, Consultas y Reportes'], ['consultar', 'reportar', 'operar', 'eliminar']);
    }

    /** @return array<string, array{array<string, mixed>}> */
    public static function formasDePermisos(): array
    {
        return [
            'claves simples y booleanos' => [['consultar' => true, 'operar' => true]],
            'con prefijo puede_' => [['puede_consultar' => true, 'puede_operar' => true]],
            'valores 0/1' => [['consultar' => 1, 'operar' => 1, 'reportar' => 0]],
            'texto' => [['consultar' => '1', 'operar' => 'true']],
        ];
    }

    #[DataProvider('formasDePermisos')]
    public function test_permisos_del_ctx_aceptan_todas_las_formas(array $permisos): void
    {
        $this->afirmar(['permisos' => $permisos], ['consultar', 'operar', 'eliminar']);
    }

    public function test_los_permisos_del_ctx_mandan_sobre_el_nivel(): void
    {
        $this->afirmar(['permisos' => ['consultar' => true], 'nivel_acceso_nombre' => 'NIVEL_1'], ['consultar']);
    }

    public function test_eliminar_explicito_manda_sobre_operar(): void
    {
        $this->afirmar(['permisos' => ['consultar' => true, 'operar' => true, 'eliminar' => false]], ['consultar', 'operar']);
        $this->afirmar(['permisos' => ['consultar' => true, 'eliminar' => true]], ['consultar', 'eliminar']);
    }

    public function test_rol_core_super_o_admin_todo(): void
    {
        foreach (['SUPER', 'ADMIN_CORE', 'super'] as $rol) {
            $this->afirmar(['rol_codigo' => $rol], ['consultar', 'reportar', 'operar', 'eliminar', 'administrar', 'feriados_globales']);
        }
    }

    public function test_sin_datos_no_se_permite_nada(): void
    {
        $this->afirmar([], []);
        $this->afirmar(['permisos' => [], 'nivel_acceso_id' => 9, 'rol_codigo' => 'OPE_CORE'], []);
        $this->afirmar(['permisos' => 'todo'], []);
    }

    public function test_feriados_globales_solo_para_roles_core(): void
    {
        $this->assertFalse(DjibrPermissions::desde(['nivel_acceso_nombre' => 'NIVEL_1'])->puede('feriados_globales'));
        $this->assertTrue(DjibrPermissions::desde(['permisos' => ['consultar' => true], 'rol_codigo' => 'ADMIN_CORE'])->puede('feriados_globales'));
    }
}
