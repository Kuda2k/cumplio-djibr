<?php

namespace Tests\Support;

use App\Dji\Core\ContextoDemo;
use App\Dji\Core\CoreContext;
use App\Dji\Import\CargaImporter;
use App\Models\Carga;
use Database\Seeders\FeriadosSeeder;
use Illuminate\Support\Facades\Storage;

/** Escenario demo real: feriados, la entidad 1 y sus 3 cargas (2024 y 2025 en diciembre, 2026 en octubre) vía `dji:demo`. */
trait ConDatosDemo
{
    use UsaFixtures;

    protected function prepararDemo(): void
    {
        Storage::fake('local');
        $this->seed(FeriadosSeeder::class);
        $this->artisan('dji:demo')->assertExitCode(0);
    }

    /** @return array{dji.ctx: CoreContext} */
    protected function sesion(string $nivel = 'NIVEL_1', int $entidad = 1, array $extra = []): array
    {
        return ['dji.ctx' => new CoreContext(1, $entidad, 1, time() + 600, 'jti', $extra + ContextoDemo::ctx($nivel))];
    }

    /** Importa un fixture como una carga más de la entidad. */
    protected function importarDemo(int $anio, int $mes, string $fixture, int $entidad = 1): Carga
    {
        $ctx = $this->sesion(entidad: $entidad)['dji.ctx'];

        return app(CargaImporter::class)->importar($entidad, $anio, $mes, $this->subido($this->fixture($fixture)), $ctx, true);
    }
}
