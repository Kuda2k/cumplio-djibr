<?php

namespace Tests\Feature\Db;

use App\Djibr\Core\CurrentEntidad;
use App\Models\Feriado;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\FeriadosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\CreaDatos;
use Tests\TestCase;

class FeriadosTest extends TestCase
{
    use CreaDatos;
    use RefreshDatabase;

    public function test_el_seeder_crea_55_feriados_globales(): void
    {
        $this->seed(FeriadosSeeder::class);

        $this->assertSame(55, DB::table('djibr_feriados')->count());
        $this->assertSame(55, DB::table('djibr_feriados')->whereNull('entidad_id')->count());
        $this->assertSame(55, DB::table('djibr_feriados')->distinct('fecha')->count('fecha'));
        $this->assertSame([22, 17, 16], [
            DB::table('djibr_feriados')->whereYear('fecha', 2024)->count(),
            DB::table('djibr_feriados')->whereYear('fecha', 2025)->count(),
            DB::table('djibr_feriados')->whereYear('fecha', 2026)->count(),
        ]);
    }

    public function test_el_seeder_es_idempotente(): void
    {
        $this->seed(FeriadosSeeder::class);
        $this->seed(FeriadosSeeder::class);
        $this->seed(FeriadosSeeder::class);

        $this->assertSame(55, DB::table('djibr_feriados')->count());
    }

    public function test_el_seeder_respeta_lo_que_ya_estaba(): void
    {
        $this->feriado(null, '2026-01-01', ['motivo' => 'Cambiado a mano']);

        $this->seed(FeriadosSeeder::class);

        $this->assertSame(55, DB::table('djibr_feriados')->count());
        $this->assertSame('Cambiado a mano', DB::table('djibr_feriados')->where('fecha', '2026-01-01')->whereNull('entidad_id')->value('motivo'));
    }

    public function test_el_seeder_no_toca_los_feriados_de_las_entidades(): void
    {
        $this->entidad(1);
        $this->feriado(1, '2026-01-01', ['tipo' => 'Local', 'motivo' => 'Propio']); // misma fecha que un global

        $this->seed(FeriadosSeeder::class);

        $this->assertSame(56, DB::table('djibr_feriados')->count());
        $this->assertSame(1, DB::table('djibr_feriados')->where('entidad_id', 1)->count());
    }

    public function test_database_seeder_solo_siembra_feriados(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(55, DB::table('djibr_feriados')->count());
        foreach (['djibr_entidades', 'djibr_cargas', 'djibr_registros', 'djibr_auditoria', 'djibr_tickets_usados'] as $tabla) {
            $this->assertSame(0, DB::table($tabla)->count(), $tabla);
        }
    }

    public function test_no_se_duplica_un_feriado_global(): void
    {
        $this->feriado(null, '2026-05-01');

        $this->assertSame('23505', $this->violacion(fn () => $this->feriado(null, '2026-05-01', ['motivo' => 'Repetido']))->getCode());

        $this->assertSame(1, DB::table('djibr_feriados')->count());
    }

    public function test_no_se_duplica_un_feriado_de_la_misma_entidad(): void
    {
        $this->entidad(1);
        $this->feriado(1, '2026-08-15');

        $this->assertSame('23505', $this->violacion(fn () => $this->feriado(1, '2026-08-15', ['motivo' => 'Repetido']))->getCode());

        $this->assertSame(1, DB::table('djibr_feriados')->count());
    }

    public function test_una_misma_fecha_puede_ser_global_y_de_una_entidad_y_de_otra(): void
    {
        $this->entidad(1);
        $this->entidad(2);

        $this->feriado(null, '2026-07-28');
        $this->feriado(1, '2026-07-28');
        $this->feriado(2, '2026-07-28');

        $this->assertSame(3, DB::table('djibr_feriados')->where('fecha', '2026-07-28')->count());
    }

    public function test_dos_feriados_globales_de_distinta_fecha_conviven(): void
    {
        $this->feriado(null, '2026-05-01');
        $this->feriado(null, '2026-05-02');

        $this->assertSame(2, Feriado::withoutGlobalScopes()->count());
    }

    public function test_cada_entidad_ve_los_globales_y_los_suyos(): void
    {
        $this->entidad(1);
        $this->entidad(2);
        $this->seed(FeriadosSeeder::class);
        $this->feriado(1, '2026-08-15', ['motivo' => 'De la entidad 1']);
        $this->feriado(2, '2026-08-16', ['motivo' => 'De la entidad 2']);

        $uno = CurrentEntidad::usar(1, fn () => Feriado::pluck('motivo')->all());
        $dos = CurrentEntidad::usar(2, fn () => Feriado::pluck('motivo')->all());

        $this->assertCount(56, $uno);
        $this->assertContains('De la entidad 1', $uno);
        $this->assertNotContains('De la entidad 2', $uno);
        $this->assertCount(56, $dos);
        $this->assertContains('De la entidad 2', $dos);
        $this->assertNotContains('De la entidad 1', $dos);
    }
}
