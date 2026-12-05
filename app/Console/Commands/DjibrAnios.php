<?php

namespace App\Console\Commands;

use App\Djibr\Core\AniosHabilitadosResolver;
use App\Models\Entidad;
use Illuminate\Console\Command;

class DjibrAnios extends Command
{
    protected $signature = 'djibr:anios {entidad : id de la entidad en el CORE} {anios? : 2024-2026 o 2024,2025,2026; sin valor solo muestra los actuales} {--quitar : borra el valor guardado y vuelve a la regla por defecto}';

    protected $description = 'Fija o consulta los años habilitados de una entidad (PLAN §8.8, paso 2)';

    public function handle(AniosHabilitadosResolver $resolver): int
    {
        $entidad = Entidad::find((int) $this->argument('entidad'));

        if ($entidad === null) {
            $this->components->error('No existe esa entidad en DJIBR (se crea cuando un usuario entra desde el CORE).');

            return self::FAILURE;
        }

        if ($this->option('quitar')) {
            $entidad->update(['anios_habilitados' => null]);
        } elseif (($texto = $this->argument('anios')) !== null) {
            $anios = $this->analizar((string) $texto);

            if ($anios === null) {
                $this->components->error('Formato no válido. Ejemplos: 2024-2026 o 2024,2025,2026 (años entre 2019 y 2100).');

                return self::FAILURE;
            }

            $entidad->update(['anios_habilitados' => $anios]);
        }

        $this->components->info("Entidad {$entidad->id}: ".implode(', ', $resolver->resolver($entidad->refresh(), [])));

        return self::SUCCESS;
    }

    /** @return ?list<int> */
    private function analizar(string $texto): ?array
    {
        $texto = trim($texto);

        if (preg_match('/^(\d{4})\s*-\s*(\d{4})$/', $texto, $m)) {
            $anios = $m[1] <= $m[2] && $m[2] - $m[1] < AniosHabilitadosResolver::MAXIMO ? range((int) $m[1], (int) $m[2]) : [];
        } elseif (preg_match('/^\d{4}(\s*,\s*\d{4})*$/', $texto)) {
            $anios = array_values(array_unique(array_map('intval', explode(',', $texto))));
            sort($anios);
        } else {
            return null;
        }

        $validos = $anios !== [] && count($anios) <= AniosHabilitadosResolver::MAXIMO && min($anios) >= AniosHabilitadosResolver::ANIO_MIN && max($anios) <= AniosHabilitadosResolver::ANIO_MAX;

        return $validos ? $anios : null;
    }
}
