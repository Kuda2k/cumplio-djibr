<?php

namespace Tests\Feature\Db;

use App\Djibr\Core\CurrentEntidad;
use App\Models\Auditoria;
use App\Models\Carga;
use App\Models\Entidad;
use App\Models\Registro;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** PLAN §8.7: la entidad demo con 2024 y 2025 en diciembre y 2026 en octubre, vía el importador real. */
class DjibrDemoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    /** @return list<array{int, int, int, int}> */
    private function cargas(): array
    {
        return Carga::withoutGlobalScopes()->orderBy('anio')->get()->map(fn ($c) => [$c->entidad_id, $c->anio, $c->mes, $c->total_registros])->all();
    }

    public function test_deja_3_cargas_209_287_228(): void
    {
        $this->artisan('djibr:demo')->assertExitCode(0);

        $this->assertSame([[1, 2024, 12, 209], [1, 2025, 12, 287], [1, 2026, 10, 228]], $this->cargas());
        $this->assertSame(724, Registro::withoutGlobalScopes()->count());
    }

    public function test_crea_la_entidad_1_con_anios_habilitados_2024_2026(): void
    {
        $this->artisan('djibr:demo')->assertExitCode(0);

        $e = Entidad::find(1);

        $this->assertSame('Municipalidad Demo de Prueba', $e->nombre);
        $this->assertSame([2024, 2025, 2026], $e->anios_habilitados);
        $this->assertSame('Titular Demo', $e->titular);
    }

    public function test_es_idempotente(): void
    {
        $this->artisan('djibr:demo')->assertExitCode(0);
        $ids = Carga::withoutGlobalScopes()->orderBy('anio')->pluck('id')->all();

        $this->artisan('djibr:demo')->assertExitCode(0);
        $this->artisan('djibr:demo')->assertExitCode(0);

        $this->assertSame([[1, 2024, 12, 209], [1, 2025, 12, 287], [1, 2026, 10, 228]], $this->cargas());
        $this->assertSame($ids, Carga::withoutGlobalScopes()->orderBy('anio')->pluck('id')->all());
        $this->assertSame(724, Registro::withoutGlobalScopes()->count());
        $this->assertCount(3, Storage::disk('local')->allFiles('djibr')); // los archivos viejos se borran
        $this->assertSame(1, Entidad::count());
    }

    public function test_usa_el_importador_real_y_audita(): void
    {
        $this->artisan('djibr:demo')->assertExitCode(0);
        $this->artisan('djibr:demo')->assertExitCode(0);

        $this->assertEquals(['CARGA_CREADA' => 3, 'CARGA_REEMPLAZADA' => 3], Auditoria::selectRaw('accion, count(*) n')->groupBy('accion')->pluck('n', 'accion')->all());
    }

    public function test_fija_la_entidad_solo_durante_la_carga(): void
    {
        $this->artisan('djibr:demo')->assertExitCode(0);

        $this->assertFalse(CurrentEntidad::hayEntidad());
    }

    public function test_no_corre_en_produccion(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('djibr:demo')->assertExitCode(1);

        $this->assertSame(0, Carga::withoutGlobalScopes()->count());
        $this->assertSame(0, Entidad::count());
    }
}
