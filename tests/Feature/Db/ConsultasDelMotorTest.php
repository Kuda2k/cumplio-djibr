<?php

namespace Tests\Feature\Db;

use App\Djibr\Calc\CargasVigentes;
use App\Djibr\Calc\IsciQuery;
use App\Djibr\Calc\MensualQuery;
use App\Djibr\Calc\Oportunidad;
use App\Djibr\Calc\TendenciaQuery;
use App\Djibr\Core\CurrentEntidad;
use App\Models\Carga;
use Database\Seeders\FeriadosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreaDatos;
use Tests\TestCase;

/** PLAN §6.2, §6.8 y §6.11 con datos inventados (DNI 9xxxxxxx). El Preventivo (§6.7) está en PreventivoQueryTest. */
class ConsultasDelMotorTest extends TestCase
{
    use CreaDatos;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(FeriadosSeeder::class);
        $this->entidad(1)->update(['anios_habilitados' => [2024, 2025, 2026]]);
        $this->entidad(2)->update(['anios_habilitados' => [2024, 2025, 2026]]);
    }

    // ---- cargas vigentes (§6.2) ----

    public function test_de_cada_ano_se_usa_solo_la_carga_de_mayor_mes(): void
    {
        $this->carga(1, 2026, 9);
        $octubre = $this->carga(1, 2026, 10);
        $this->carga(1, 2026, 3);
        $dic = $this->carga(1, 2025, 12);
        $this->carga(1, 2025, 6);

        $vigentes = CargasVigentes::deEntidad(1, [2024, 2025, 2026]);

        $this->assertSame([2025 => $dic->id, 2026 => $octubre->id], array_map(fn ($c) => $c->id, $vigentes));
    }

    public function test_los_anios_no_habilitados_se_ignoran_y_otras_entidades_no_cuentan(): void
    {
        $this->carga(1, 2024, 12);
        $this->carga(2, 2026, 10);

        $this->assertSame([2024], array_keys(CargasVigentes::deEntidad(1, [2024, 2025, 2026])));
        $this->assertSame([], CargasVigentes::deEntidad(1, [2025, 2026]));
        $this->assertSame([], CargasVigentes::deEntidad(1, []));
    }

    // ---- ISCI P.13 (§6.8) ----

    public function test_isci_lista_los_inicio_del_ano_de_las_cargas_vigentes(): void
    {
        $vigente = $this->carga(1, 2026, 10);
        $vieja = $this->carga(1, 2026, 9);
        $otroAnio = $this->carga(1, 2025, 12);
        $ajena = $this->carga(2, 2026, 10);

        $inicio = fn ($carga, $dni, $fecha, $nombre = 'P') => $this->registro($carga, ['dni' => $dni, 'nombre' => $nombre, 'oportunidad' => 'INICIO', 'fecha_inicio' => $fecha]);
        $inicio($vigente, '90000001', '2026-03-10', 'ZETA');
        $inicio($vigente, '90000002', '2026-03-10', 'ALFA');
        $inicio($vigente, '90000003', '2025-12-30');   // inicio en 2025: no es de 2026
        $inicio($otroAnio, '90000004', '2026-01-02');  // una carga de 2025 con inicio en 2026: sí cuenta
        $inicio($vieja, '90000005', '2026-04-01');     // carga no vigente: no
        $inicio($ajena, '90000006', '2026-05-01');     // otra entidad: no
        $this->registro($vigente, ['dni' => '90000007', 'oportunidad' => 'PERIODICA', 'oportunidad_raw' => 'PERIODICA', 'fecha_inicio' => '2026-06-01']); // otra oportunidad

        $r = app(IsciQuery::class)->registros(1, 2026);

        $this->assertSame(['90000004', '90000002', '90000001'], $r->pluck('dni')->all()); // por fecha de inicio y nombre
        $this->assertSame(3, app(IsciQuery::class)->cantidad(1, 2026));
        $this->assertSame(1, app(IsciQuery::class)->cantidad(1, 2025));
    }

    public function test_evaluacion_isci(): void
    {
        $this->assertSame('Cumple: criterio específico 1', IsciQuery::evaluacion(80.01));
        $this->assertSame('Cumple parcialmente: criterio específico 2', IsciQuery::evaluacion(80.0));
        $this->assertSame('Cumple parcialmente: criterio específico 2', IsciQuery::evaluacion(50.01));
        $this->assertSame('No alcanza los criterios específicos', IsciQuery::evaluacion(50.0));
        $this->assertSame('No alcanza los criterios específicos', IsciQuery::evaluacion(0.0));
        $this->assertSame('Sin datos', IsciQuery::evaluacion(null));
    }

    // ---- Mensual y Tendencia (§6.11) ----

    public function test_mensual_cuenta_por_mes_de_presentacion_solo_del_mismo_ano(): void
    {
        $carga = $this->carga(1, 2026, 10);
        $r = fn (string $estado, ?string $presentacion, string $op = 'INICIO') => $this->registro($carga, ['oportunidad' => $op, 'estado' => $estado, 'fecha_presentacion' => $presentacion]);
        $r('PRESENTADO', '2026-01-10');
        $r('PRESENTADO', '2026-01-25');
        $r('PRESENTACION_TARDIA', '2026-01-30');
        $r('PRESENTACION_TARDIA', '2026-03-02');
        $r('NO_PRESENTADO', null);                 // sin fecha: no aparece
        $r('PRESENTADO', '2025-12-30');            // otro año: no
        $r('PRESENTADO', '2026-12-31');
        $r('PRESENTADO', '2026-02-02', 'CESE');    // otra oportunidad

        // Como todo lo que toca registros, necesita entidad activa (en web sale de la sesión)
        $s = CurrentEntidad::usar(1, fn () => app(MensualQuery::class)->serie($carga->id, 2026, Oportunidad::INICIO));

        $this->assertSame([3, 0, 1, 0, 0, 0, 0, 0, 0, 0, 0, 1], $s['programado']);
        $this->assertSame([2, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 1], $s['presentado']);
        $this->assertSame([1, 0, 1, 0, 0, 0, 0, 0, 0, 0, 0, 0], $s['tardia']);
        $this->assertSame(5, array_sum($s['programado']));
    }

    public function test_tendencia_un_punto_por_carga_del_ano(): void
    {
        $sept = $this->carga(1, 2026, 9, ['fecha_corte' => '2026-09-30 03:00:00']);
        $oct = $this->carga(1, 2026, 10, ['fecha_corte' => '2026-10-14 03:00:00']);
        $this->carga(1, 2025, 12);
        $this->carga(2, 2026, 11);

        foreach ([[$sept, ['PRESENTADO', 'PRESENTADO', 'PRESENTACION_TARDIA', 'NO_PRESENTADO']], [$oct, ['PRESENTADO', 'PRESENTACION_TARDIA', 'PRESENTACION_TARDIA', 'NO_PRESENTADO']]] as [$carga, $estados]) {
            foreach ($estados as $i => $estado) {
                $this->registro($carga, ['numeral' => $i + 1, 'oportunidad' => 'INICIO', 'estado' => $estado]);
            }
            $this->registro($carga, ['numeral' => 9, 'oportunidad' => 'CESE', 'oportunidad_raw' => 'AL CESAR', 'estado' => 'PRESENTADO']); // otra oportunidad
        }

        $s = app(TendenciaQuery::class)->serie(1, 2026, Oportunidad::INICIO);

        $this->assertSame(['30/09', '14/10'], $s['labels']);
        $this->assertSame([$sept->id, $oct->id], $s['cargas']);
        $this->assertSame([50.0, 25.0], $s['presentado']);
        $this->assertSame([25.0, 50.0], $s['tardia']);
        $this->assertSame([25.0, 25.0], $s['noPresentado']);
    }

    public function test_tendencia_sin_cargas_o_con_una_sola(): void
    {
        $this->assertSame([], app(TendenciaQuery::class)->serie(1, 2026, Oportunidad::INICIO)['labels']);

        $this->carga(1, 2026, 10);
        $this->assertCount(1, app(TendenciaQuery::class)->serie(1, 2026, Oportunidad::PERIODICA)['labels']);
        $this->assertSame([0.0], app(TendenciaQuery::class)->serie(1, 2026, Oportunidad::PERIODICA)['presentado']); // sin registros: 0 %
    }
}
