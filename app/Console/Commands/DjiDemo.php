<?php

namespace App\Console\Commands;

use App\Dji\Core\ContextoDemo;
use App\Dji\Core\CurrentEntidad;
use App\Dji\Core\EntidadSync;
use App\Dji\Import\CargaImporter;
use App\Models\Carga;
use Illuminate\Console\Command;
use Illuminate\Http\UploadedFile;

class DjiDemo extends Command
{
    protected $signature = 'dji:demo';

    protected $description = 'Crea la entidad 1 «Municipalidad Demo de Prueba» y carga los fixtures de escenario_png con el importador real (PLAN §8.7)';

    /** año → [mes, archivo]: 2024 y 2025 en diciembre y 2026 en octubre. */
    private const CARGAS = [
        2024 => [12, 'contraloria_demo_2024.xlsx'],
        2025 => [12, 'contraloria_demo_2025.xlsx'],
        2026 => [10, 'contraloria_demo_2026.xlsx'],
    ];

    public function handle(CargaImporter $importador): int
    {
        if (app()->environment('production')) {
            $this->components->error('dji:demo no corre en producción: crearía una entidad ficticia.');

            return self::FAILURE;
        }

        $contexto = ContextoDemo::contexto();
        $entidad = EntidadSync::asegurar($contexto);
        $entidad->update(['anios_habilitados' => array_keys(self::CARGAS)]);

        $filas = [];

        // Idempotente: `reemplazar` actualiza la carga de ese mes en vez de crear otra.
        CurrentEntidad::usar($entidad->id, function () use ($importador, $contexto, $entidad, &$filas) {
            foreach (self::CARGAS as $anio => [$mes, $archivo]) {
                $ruta = base_path('referencia/fixtures/escenario_png/'.$archivo);
                $subido = new UploadedFile($ruta, $archivo, null, null, true);

                $carga = $importador->importar($entidad->id, $anio, $mes, $subido, $contexto, reemplazar: true);
                $filas[] = [$carga->id, $anio, $mes, $carga->total_registros, $carga->fecha_corte->format('d/m/Y H:i')];
            }

            $this->components->info('Cargas de la entidad '.$entidad->id.': '.Carga::count());
        });

        $this->table(['ID', 'Año', 'Mes', 'Registros', 'Corte'], $filas);

        return self::SUCCESS;
    }
}
