<?php

namespace Tests\Feature\Db;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\CreaDatos;
use Tests\TestCase;

/** PLAN §5: tipos, restricciones e índices exactos, contra PostgreSQL real (djibr_test). */
class EsquemaTest extends TestCase
{
    use CreaDatos;
    use RefreshDatabase;

    /** @return array<string, array{type: string, nullable: string, len: ?int}> */
    private function columnas(string $tabla): array
    {
        $filas = DB::select(
            'SELECT column_name, data_type, is_nullable, character_maximum_length FROM information_schema.columns WHERE table_schema = ? AND table_name = ?',
            ['public', $tabla],
        );

        $columnas = [];
        foreach ($filas as $f) {
            $columnas[$f->column_name] = ['type' => $f->data_type, 'nullable' => $f->is_nullable, 'len' => $f->character_maximum_length];
        }

        return $columnas;
    }

    /** @return list<string> */
    private function indices(string $tabla): array
    {
        return array_map(fn ($i) => $i->indexdef, DB::select('SELECT indexdef FROM pg_indexes WHERE schemaname = ? AND tablename = ?', ['public', $tabla]));
    }

    public function test_estan_todas_las_tablas_del_plan(): void
    {
        $tablas = array_map(fn ($t) => $t->table_name, DB::select("SELECT table_name FROM information_schema.tables WHERE table_schema = 'public'"));

        foreach (['djibr_entidades', 'djibr_cargas', 'djibr_registros', 'djibr_feriados', 'djibr_auditoria', 'djibr_tickets_usados', 'sessions', 'cache', 'cache_locks'] as $tabla) {
            $this->assertContains($tabla, $tablas, $tabla);
        }
        $this->assertNotContains('users', $tablas);
        $this->assertNotContains('password_reset_tokens', $tablas);
    }

    public function test_entidades(): void
    {
        $c = $this->columnas('djibr_entidades');

        $this->assertSame('bigint', $c['id']['type']);
        $this->assertSame('character varying', $c['nombre']['type']);
        $this->assertSame(255, $c['nombre']['len']);
        $this->assertSame(20, $c['siglas']['len']);
        $this->assertSame(500, $c['logo_url']['len']);
        $this->assertSame('jsonb', $c['anios_habilitados']['type']);
        $this->assertSame('YES', $c['anios_habilitados']['nullable']);
        $this->assertSame('timestamp with time zone', $c['ultimo_ingreso_at']['type']);
        $this->assertSame('timestamp with time zone', $c['created_at']['type']);
        $this->assertCount(18, $c); // las del plan §5.1: id … updated_at

        // El id viene del CORE: no es serial
        $this->assertNull(DB::selectOne("SELECT column_default FROM information_schema.columns WHERE table_name = 'djibr_entidades' AND column_name = 'id'")->column_default);
    }

    public function test_cargas(): void
    {
        $c = $this->columnas('djibr_cargas');

        $this->assertSame('smallint', $c['anio']['type']);
        $this->assertSame('smallint', $c['mes']['type']);
        $this->assertSame('timestamp without time zone', $c['fecha_corte']['type']);
        $this->assertSame('NO', $c['fecha_corte']['nullable']);
        $this->assertSame('YES', $c['fecha_emision']['nullable']);
        $this->assertSame('character', $c['archivo_sha256']['type']);
        $this->assertSame(64, $c['archivo_sha256']['len']);
        $this->assertSame('integer', $c['archivo_bytes']['type']);
        $this->assertSame('integer', $c['total_registros']['type']);
        $this->assertSame('jsonb', $c['resumen']['type']);
        $this->assertSame('NO', $c['resumen']['nullable']);
        $this->assertSame('bigint', $c['usuario_core_id']['type']);
        $this->assertSame(80, $c['periodo_reporte']['len']);

        $indices = implode("\n", $this->indices('djibr_cargas'));
        $this->assertStringContainsString('UNIQUE INDEX djibr_cargas_entidad_id_anio_mes_unique', $indices);
        $this->assertStringContainsString('(entidad_id, anio, mes)', $indices);
        $this->assertStringContainsString('(entidad_id)', $indices);
    }

    public function test_registros(): void
    {
        $c = $this->columnas('djibr_registros');

        $this->assertSame(15, $c['dni']['len']);
        $this->assertSame(200, $c['nombre']['len']);
        $this->assertSame(400, $c['cargo']['len']);
        $this->assertSame(12, $c['oportunidad']['len']);
        $this->assertSame('smallint', $c['anio_presupuestal']['type']);
        foreach (['fecha_inicio', 'fecha_cese', 'fecha_presentacion', 'fecha_observacion'] as $fecha) {
            $this->assertSame('date', $c[$fecha]['type'], $fecha);
            $this->assertSame('YES', $c[$fecha]['nullable'], $fecha);
        }
        $this->assertSame('jsonb', $c['fila_original']['type']);
        $this->assertSame('bigint', $c['entidad_id']['type']);
        $this->assertArrayNotHasKey('updated_at', $c);

        $indices = implode("\n", $this->indices('djibr_registros'));
        $this->assertStringContainsString('(carga_id, oportunidad, estado)', $indices);
        $this->assertStringContainsString('(entidad_id, dni)', $indices);
        $this->assertStringContainsString('(entidad_id, anio_presupuestal, oportunidad)', $indices);
    }

    public function test_feriados_y_sus_indices_unicos_parciales(): void
    {
        $indices = implode("\n", $this->indices('djibr_feriados'));

        $this->assertStringContainsString('UNIQUE INDEX djibr_feriados_global_fecha_unique', $indices);
        $this->assertStringContainsString('(fecha) WHERE (entidad_id IS NULL)', $indices);
        $this->assertStringContainsString('(entidad_id, fecha) WHERE (entidad_id IS NOT NULL)', $indices);

        $c = $this->columnas('djibr_feriados');
        $this->assertSame(40, $c['tipo']['len']);
        $this->assertSame(200, $c['motivo']['len']);
        $this->assertSame('YES', $c['entidad_id']['nullable']);
    }

    public function test_auditoria_y_tickets(): void
    {
        $a = $this->columnas('djibr_auditoria');
        $this->assertSame('inet', $a['ip']['type']);
        $this->assertSame('jsonb', $a['detalle']['type']);
        $this->assertSame(40, $a['accion']['len']);
        $this->assertSame(255, $a['user_agent']['len']);
        $this->assertSame('YES', $a['entidad_id']['nullable']);
        $this->assertSame('YES', $a['usuario_core_id']['nullable']);
        $this->assertArrayNotHasKey('updated_at', $a);

        $t = $this->columnas('djibr_tickets_usados');
        $this->assertSame(64, $t['jti']['len']);
        $this->assertSame('timestamp with time zone', $t['exp']['type']);
        $this->assertSame('timestamp with time zone', $t['usado_at']['type']);
        $this->assertSame(['jti', 'entidad_id', 'usuario_core_id', 'exp', 'usado_at'], array_keys($t));
    }

    public function test_check_de_mes_y_de_anio(): void
    {
        $this->entidad(1);

        foreach ([0, 13] as $mes) {
            $this->assertSame('23514', $this->violacion(fn () => $this->carga(1, 2026, $mes))->getCode()); // check_violation
        }
        foreach ([2018, 2101] as $anio) {
            $this->assertSame('23514', $this->violacion(fn () => $this->carga(1, $anio, 5))->getCode());
        }

        $this->carga(1, 2019, 1);
        $this->carga(1, 2100, 12);
        $this->assertSame(2, DB::table('djibr_cargas')->count());
    }

    public function test_una_carga_por_entidad_anio_y_mes(): void
    {
        $this->entidad(1);
        $this->entidad(2);
        $this->carga(1, 2026, 10);

        $this->assertSame('23505', $this->violacion(fn () => $this->carga(1, 2026, 10))->getCode());

        $this->carga(1, 2026, 11);
        $this->carga(1, 2025, 10);
        $this->carga(2, 2026, 10); // otra entidad, mismo mes: permitido
        $this->assertSame(4, DB::table('djibr_cargas')->count());
    }

    public function test_la_carga_exige_una_entidad_existente(): void
    {
        $e = $this->violacion(fn () => $this->carga(99, 2026, 10));

        $this->assertSame('23503', $e->getCode()); // foreign_key_violation
    }

    public function test_check_de_oportunidad(): void
    {
        $this->entidad(1);
        $carga = $this->carga(1);

        foreach (['INICIO', 'PERIODICA', 'CESE'] as $op) {
            $this->registro($carga, ['oportunidad' => $op]);
        }
        // Insert directo: el cast a enum de Eloquent lo frenaría antes de llegar al CHECK de PostgreSQL
        $this->violacion(fn () => DB::table('djibr_registros')->insert([
            'carga_id' => $carga->id, 'entidad_id' => 1, 'numeral' => 9, 'tipo_doc' => 'D.N.I.', 'dni' => '90000009',
            'nombre' => 'PERSONA DEMO', 'oportunidad' => 'AL INICIO', 'oportunidad_raw' => 'AL INICIO',
            'anio_presupuestal' => 2026, 'estado' => 'PRESENTADO', 'estado_raw' => 'PRESENTADO', 'fila_original' => '{}',
        ]));
        $this->assertSame(3, DB::table('djibr_registros')->count());
    }

    public function test_borrar_la_carga_borra_sus_registros(): void
    {
        $this->entidad(1);
        $this->entidad(2);
        $cargaA = $this->carga(1, 2026, 9);
        $cargaB = $this->carga(1, 2026, 10);
        $otra = $this->carga(2, 2026, 10);
        foreach ([$cargaA, $cargaB, $otra] as $carga) {
            $this->registro($carga, ['numeral' => 1, 'dni' => '90000001']);
            $this->registro($carga, ['numeral' => 2, 'dni' => '90000002']);
        }
        $this->assertSame(6, DB::table('djibr_registros')->count());

        DB::table('djibr_cargas')->where('id', $cargaA->id)->delete(); // cascada de la base de datos, sin pasar por Eloquent

        $this->assertSame(4, DB::table('djibr_registros')->count());
        $this->assertSame(0, DB::table('djibr_registros')->where('carga_id', $cargaA->id)->count());
        $this->assertSame(2, DB::table('djibr_registros')->where('carga_id', $cargaB->id)->count());
        $this->assertSame(2, DB::table('djibr_registros')->where('carga_id', $otra->id)->count());
    }

    public function test_el_dni_conserva_los_ceros_a_la_izquierda(): void
    {
        $this->entidad(1);
        $this->registro($this->carga(1), ['dni' => sprintf('%08d', 12345)]);

        $this->assertSame(sprintf('%08d', 12345), DB::table('djibr_registros')->value('dni'));
    }

    public function test_el_ticket_usado_no_se_puede_repetir(): void
    {
        $fila = ['jti' => 'abc-123', 'entidad_id' => 1, 'usuario_core_id' => 5, 'exp' => now()->addMinutes(2), 'usado_at' => now()];
        DB::table('djibr_tickets_usados')->insert($fila);

        $e = $this->violacion(fn () => DB::table('djibr_tickets_usados')->insert($fila));

        $this->assertSame('23505', $e->getCode()); // unique_violation
        $this->assertSame(1, DB::table('djibr_tickets_usados')->count());
    }

    public function test_la_base_de_pruebas_es_postgres_djibr_test(): void
    {
        $this->assertSame('pgsql', DB::getDriverName());
        $this->assertSame('djibr_test', DB::getDatabaseName());
        $this->assertSame('America/Lima', DB::selectOne('SHOW TIME ZONE')->TimeZone);
    }
}
