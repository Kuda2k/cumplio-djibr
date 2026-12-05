<?php

namespace App\Services\Djibr;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Throwable;

/** Indicadores del Admin antiguo, adaptados al esquema real del ZIP Docker DJIBR. Sin acceso a CORE DB. */
final class DashboardDataService
{
    public function data(): array
    {
        $connection = config('database.default');
        $databaseName = (string) config("database.connections.{$connection}.database", '-');
        $data = [
            'modelos_total' => 0,
            'catalogos_total' => 0,
            'opciones_total' => 0,
            'auditoria_total' => 0,
            'tablas_total' => 0,
            'campos_total' => 0,
            'rutas_total' => count(Route::getRoutes()),
            'schema' => 'public',
            'database_name' => $databaseName,
            'postgres_version_corta' => 'PostgreSQL',
            'laravel_version' => app()->version(),
            'php_version' => PHP_VERSION,
            'estado' => ['bd' => 'Rev.', 'core' => 'Pendiente', 'sync' => 'Pendiente', 'web_usuario' => 'Disponible sin SSO'],
            'distribucion' => ['principal' => 0, 'secundario' => 0, 'tecnico' => 0],
        ];

        try {
            $version = DB::selectOne("select current_setting('server_version') as version");
            $data['postgres_version_corta'] = 'PostgreSQL '.(string) ($version->version ?? '');
            $data['estado']['bd'] = 'OK';
            $tabla = DB::selectOne("select count(*) as total from information_schema.tables where table_schema = ? and left(table_name, 4) = ?", ['public', 'djibr_']);
            $columnas = DB::selectOne("select count(*) as total from information_schema.columns where table_schema = ? and left(table_name, 4) = ?", ['public', 'djibr_']);
            $data['tablas_total'] = (int) ($tabla->total ?? 0);
            $data['campos_total'] = (int) ($columnas->total ?? 0);

            foreach (['djibr_catalogos' => 'catalogos_total', 'djibr_catalogo_opciones' => 'opciones_total', 'djibr_auditoria' => 'auditoria_total'] as $table => $label) {
                if (Schema::hasTable($table)) {
                    $data[$label] = (int) DB::table($table)->count();
                }
            }
            if (Schema::hasTable('djibr_modelos_operativos')) {
                $data['modelos_total'] = (int) DB::table('djibr_modelos_operativos')->whereNull('deleted_at')->count();
            }
            $data['distribucion'] = [
                'principal' => $data['catalogos_total'],
                'secundario' => $data['opciones_total'],
                'tecnico' => $data['auditoria_total'],
            ];
        } catch (Throwable $e) {
            $data['estado']['bd'] = 'Rev.';
            // No se incluye SQL ni valores de consultas en la respuesta al usuario.
            report($e);
        }

        return $data;
    }
}
