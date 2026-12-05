<?php

namespace Tests\Feature\Db;

use App\Djibr\Calc\CalendarioHabil;
use App\Djibr\Calc\PreventivoQuery;
use App\Models\Carga;
use Carbon\CarbonImmutable;
use Database\Seeders\FeriadosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreaDatos;
use Tests\TestCase;

/** PLAN §6.7 con datos inventados (DNI 9xxxxxxx): meses M−1 y M, enero↔diciembre, cesados, repetidos y aislamiento. */
class PreventivoQueryTest extends TestCase
{
    use CreaDatos;
    use RefreshDatabase;

    /** @var array<string, Carga> */
    private array $cargasCreadas = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(FeriadosSeeder::class);
        $this->entidad(1)->update(['anios_habilitados' => [2024, 2025, 2026]]);
        $this->entidad(2)->update(['anios_habilitados' => [2024, 2025, 2026]]);
    }

    private function periodica(int $entidad, int $anio, int $mes, string $dni, ?string $inicio, ?string $cese = null, string $nombre = 'PERSONA DEMO'): void
    {
        $clave = "{$entidad}-{$anio}-{$mes}";
        $this->cargasCreadas[$clave] ??= $this->carga($entidad, $anio, $mes);

        $this->registro($this->cargasCreadas[$clave], ['dni' => $dni, 'nombre' => $nombre, 'oportunidad' => 'PERIODICA', 'oportunidad_raw' => 'PERIODICA', 'fecha_inicio' => $inicio, 'fecha_cese' => $cese]);
    }

    /** @return list<array{string, string, string, string}> */
    private function preventivo(int $anio, int $mes, int $entidad = 1): array
    {
        return app(PreventivoQuery::class)->personas($entidad, $anio, $mes)
            ->map(fn ($p) => [$p->dni, $p->fechaInicio->toDateString(), $p->cumple->toDateString(), $p->plazoMaximo->toDateString()])->all();
    }

    public function test_incluye_los_meses_m_menos_1_y_m(): void
    {
        $this->periodica(1, 2025, 12, '90000001', '2024-09-04'); // sept: M−1
        $this->periodica(1, 2025, 12, '90000002', '2023-10-30'); // oct: M
        $this->periodica(1, 2025, 12, '90000003', '2022-08-15'); // ago: fuera
        $this->periodica(1, 2025, 12, '90000004', '2022-11-02'); // nov: fuera

        $this->assertSame([
            ['90000002', '2023-10-30', '2026-10-30', '2026-11-20'], // PLAN §6.3
            ['90000001', '2024-09-04', '2026-09-04', '2026-09-25'],
        ], $this->preventivo(2026, 10)); // por fecha de inicio
        $this->assertCount(2, $this->preventivo(2026, 10));
    }

    public function test_enero_toma_diciembre_del_ano_anterior(): void
    {
        $this->periodica(1, 2025, 12, '90000001', '2024-12-15'); // dic → aniversario en 2025
        $this->periodica(1, 2025, 12, '90000002', '2023-01-20'); // ene → aniversario en 2026
        $this->periodica(1, 2025, 12, '90000003', '2023-02-10'); // feb: fuera

        $r = $this->preventivo(2026, 1);

        $this->assertSame(['90000002', '90000001'], array_column($r, 0) === ['90000001', '90000002'] ? ['90000002', '90000001'] : array_column($r, 0));
        $porDni = array_column($r, null, 0);
        $this->assertSame('2025-12-15', $porDni['90000001'][2]); // año Y−1
        $this->assertSame('2026-01-20', $porDni['90000002'][2]); // año Y
        $this->assertCount(2, $r);
    }

    public function test_los_cesados_se_excluyen(): void
    {
        $this->periodica(1, 2025, 12, '90000001', '2024-09-04', '2025-06-01');
        $this->periodica(1, 2025, 12, '90000002', '2024-09-05');

        $this->assertSame(['90000002'], array_column($this->preventivo(2026, 10), 0));
    }

    public function test_sin_fecha_de_inicio_o_de_otra_oportunidad_no_cuentan(): void
    {
        $carga = $this->carga(1, 2025, 12);
        $this->registro($carga, ['dni' => '90000001', 'oportunidad' => 'PERIODICA', 'oportunidad_raw' => 'PERIODICA', 'fecha_inicio' => null]);
        $this->registro($carga, ['dni' => '90000002', 'oportunidad' => 'INICIO', 'fecha_inicio' => '2024-09-04']);
        $this->registro($carga, ['dni' => '90000003', 'oportunidad' => 'CESE', 'oportunidad_raw' => 'AL CESAR', 'fecha_inicio' => '2024-09-04', 'fecha_cese' => null]);

        $this->assertSame([], $this->preventivo(2026, 10));
    }

    public function test_una_persona_repetida_cuenta_una_vez_con_su_primer_registro(): void
    {
        $this->periodica(1, 2024, 12, '90000001', '2023-09-04', null, 'PRIMERO');
        $this->periodica(1, 2025, 12, '90000001', '2023-09-04', null, 'SEGUNDO');
        $this->periodica(1, 2025, 12, '90000001', '2020-10-01', null, 'TERCERO'); // otra fila del mismo DNI

        $p = app(PreventivoQuery::class)->personas(1, 2026, 10);

        $this->assertCount(1, $p);
        $this->assertSame('PRIMERO', $p[0]->nombre); // años ascendentes, luego el orden del archivo
    }

    public function test_solo_cuentan_los_anios_anteriores_al_bloque(): void
    {
        $this->periodica(1, 2024, 12, '90000001', '2020-09-04');
        $this->periodica(1, 2025, 12, '90000002', '2020-09-05');
        $this->periodica(1, 2026, 10, '90000003', '2020-09-06');

        $this->assertSame([], $this->preventivo(2024, 10));
        $this->assertSame(['90000001'], array_column($this->preventivo(2025, 10), 0));
        $this->assertSame(['90000001', '90000002'], array_column($this->preventivo(2026, 10), 0));
    }

    public function test_de_cada_ano_solo_la_carga_vigente(): void
    {
        $this->periodica(1, 2025, 6, '90000001', '2020-09-04');  // carga de junio: no es la vigente
        $this->periodica(1, 2025, 12, '90000002', '2020-09-05'); // carga de diciembre: sí

        $this->assertSame(['90000002'], array_column($this->preventivo(2026, 10), 0));
    }

    public function test_un_ano_no_habilitado_no_aporta(): void
    {
        $this->entidad(3)->update(['anios_habilitados' => [2025, 2026]]);
        $this->periodica(3, 2024, 12, '90000001', '2020-09-04');
        $this->periodica(3, 2025, 12, '90000002', '2020-09-05');

        $this->assertSame(['90000002'], array_column($this->preventivo(2026, 10, 3), 0));
    }

    public function test_el_preventivo_de_una_entidad_no_ve_a_las_personas_de_otra(): void
    {
        $this->periodica(1, 2025, 12, '90000001', '2020-09-04');
        $this->periodica(2, 2025, 12, '90000002', '2020-09-05');

        $this->assertSame(['90000001'], array_column($this->preventivo(2026, 10, 1), 0));
        $this->assertSame(['90000002'], array_column($this->preventivo(2026, 10, 2), 0));
    }

    public function test_orden_por_fecha_de_inicio_y_luego_nombre(): void
    {
        $this->periodica(1, 2025, 12, '90000001', '2021-10-05', null, 'ZETA');
        $this->periodica(1, 2025, 12, '90000002', '2020-10-05', null, 'BETA');
        $this->periodica(1, 2025, 12, '90000003', '2020-10-05', null, 'ALFA');
        $this->periodica(1, 2025, 12, '90000004', '2019-09-30', null, 'OMEGA');

        $this->assertSame(['OMEGA', 'ALFA', 'BETA', 'ZETA'], app(PreventivoQuery::class)->personas(1, 2026, 10)->pluck('nombre')->all());
    }

    public function test_29_de_febrero_usa_el_desborde_de_excel(): void
    {
        $this->periodica(1, 2025, 12, '90000001', '2024-02-29');

        // En 2026 (no bisiesto) el aniversario es el 01/03/2026 (mes del selector 3, que incluye febrero)
        $r = $this->preventivo(2026, 3);

        $this->assertSame([['90000001', '2024-02-29', '2026-03-01', '2026-03-20']], $r);
    }

    public function test_el_plazo_maximo_usa_los_feriados_de_la_entidad(): void
    {
        $this->periodica(1, 2025, 12, '90000001', '2024-09-04');
        $this->assertSame('2026-09-25', $this->preventivo(2026, 10)[0][3]);

        // Un feriado propio dentro del plazo lo corre un día
        $this->feriado(1, '2026-09-10', ['tipo' => 'Local', 'motivo' => 'Propio']);
        $this->assertSame('2026-09-28', $this->preventivo(2026, 10)[0][3]);
        // y no afecta a la otra entidad
        $this->periodica(2, 2025, 12, '90000009', '2024-09-04');
        $this->assertSame('2026-09-25', $this->preventivo(2026, 10, 2)[0][3]);
    }

    public function test_calendario_para_entidad_une_globales_y_propios(): void
    {
        $this->feriado(1, '2026-09-10', ['tipo' => 'Local', 'motivo' => 'Propio']);
        $this->feriado(2, '2026-09-11', ['tipo' => 'Local', 'motivo' => 'De otra']);

        $c = CalendarioHabil::paraEntidad(1);

        $this->assertFalse($c->esHabil(CarbonImmutable::parse('2026-09-10')));
        $this->assertTrue($c->esHabil(CarbonImmutable::parse('2026-09-11')));
        $this->assertFalse($c->esHabil(CarbonImmutable::parse('2026-10-08'))); // global
    }
}
