<?php

namespace App\Console\Commands;

use App\Djibr\Core\ContextoDemo;
use App\Djibr\Core\CoreTicketFirmador;
use App\Models\Entidad;
use Illuminate\Console\Command;

class DjibrTicket extends Command
{
    protected $signature = 'djibr:ticket
        {--entidad=1 : id de la entidad en el CORE}
        {--usuario=1 : id del usuario en el CORE}
        {--sistema=1 : id del sistema DJIBR en el CORE}
        {--perfil=OPERADOR : perfil_codigo}
        {--nivel=NIVEL_1 : NIVEL_1, NIVEL_2 o NIVEL_3}
        {--ttl=120 : segundos de vida (30 a 600)}
        {--ctx=completo : completo (el que pide DJIBR) | actual (el corto que hoy manda el CORE a DJIBR)}
        {--sin-permisos : no incluir ctx.permisos (prueba el respaldo por nivel de acceso)}';

    protected $description = 'Imprime la URL de entrada a DJIBR con un ticket firmado como lo haría el CORE (PLAN §8.7). No corre en producción';

    public function handle(CoreTicketFirmador $firmador): int
    {
        if (app()->environment('production')) {
            $this->components->error('djibr:ticket no corre en producción: los tickets los emite el CORE.');

            return self::FAILURE;
        }

        $clave = (string) config('djibr.core.key');

        if ($clave === '') {
            $this->components->error('Falta CORE_CONTEXT_KEY_DJIBR en el .env (la misma clave que el CORE usa para firmar a DJIBR).');

            return self::FAILURE;
        }

        $nivel = strtoupper((string) $this->option('nivel'));
        $ctx = (string) $this->option('ctx');

        if (! in_array($nivel, ['NIVEL_1', 'NIVEL_2', 'NIVEL_3'], true) || ! in_array($ctx, ['completo', 'actual'], true)) {
            $this->components->error('--nivel debe ser NIVEL_1, NIVEL_2 o NIVEL_3 y --ctx completo o actual.');

            return self::FAILURE;
        }

        $entidadId = (int) $this->option('entidad');
        $usuarioId = (int) $this->option('usuario');
        $sistemaId = (int) $this->option('sistema');

        if ($entidadId <= 0 || $usuarioId <= 0 || $sistemaId <= 0) {
            $this->components->error('--entidad, --usuario y --sistema deben ser enteros mayores que 0.');

            return self::FAILURE;
        }

        $ticket = $firmador->emitir(
            $clave, $entidadId, $usuarioId, $sistemaId,
            $this->ctx($ctx, $entidadId, (string) $this->option('perfil'), $nivel, ! $this->option('sin-permisos')),
            (int) $this->option('ttl'),
        );

        // Solo la URL en la salida estándar: así otros programas (Playwright) la pueden leer tal cual.
        $this->line(rtrim((string) config('app.url'), '/').'/?core_context='.$ticket);

        return self::SUCCESS;
    }

    /** @return array<string, mixed> */
    private function ctx(string $formato, int $entidadId, string $perfil, string $nivel, bool $conPermisos): array
    {
        $entidad = Entidad::find($entidadId);
        $demo = ContextoDemo::ctx($nivel);
        $nombre = $entidad?->nombre ?? ($entidadId === ContextoDemo::ENTIDAD_ID ? $demo['entidad_nombre'] : "Entidad {$entidadId}");
        $permisos = match ($nivel) {
            'NIVEL_1' => ['consultar' => true, 'reportar' => true, 'operar' => true, 'editar' => true, 'eliminar' => true, 'cargar_evidencia' => true, 'administrar' => false],
            // Como SaaSAccessResolver::completarPermisos (CORE): los niveles 2 y 3 consultan y reportan, pero no operan.
            default => ['consultar' => true, 'reportar' => true, 'operar' => false, 'editar' => false, 'eliminar' => false, 'cargar_evidencia' => false, 'administrar' => false],
        };

        if ($formato === 'actual') {
            // Lo que hoy manda la rama genérica del CORE a DJIBR (PortalEntidadController.php:5115-5131): el logo va vacío.
            $ctx = [
                'entidad_nombre' => $nombre,
                'entidad_logo_url' => '',
                'perfil_codigo' => $perfil,
                'rol_codigo' => 'OPERADOR',
            ];
        } else {
            $ctx = [
                'entidad_nombre' => $nombre,
                'entidad_logo_url' => $entidad?->logo_url ?? $demo['entidad_logo_url'],
                'titular' => $entidad?->titular ?? $demo['titular'],
                'titular_cargo' => $entidad?->titular_cargo ?? $demo['titular_cargo'],
                'funcionario_responsable' => $entidad?->funcionario_responsable ?? $demo['funcionario_responsable'],
                'funcionario_responsable_cargo' => $entidad?->funcionario_responsable_cargo ?? $demo['funcionario_responsable_cargo'],
                'operador' => $entidad?->operador ?? $demo['operador'],
                'usuario_nombre' => $demo['usuario_nombre'],
                'entidad_siglas' => $entidad?->siglas,
                'anios_habilitados' => $entidad?->anios_habilitados,
                'version_sistema' => config('djibr.version'),
                'perfil_codigo' => $perfil,
                'perfil_nombre' => $demo['perfil_nombre'],
                'nivel_acceso_id' => (int) substr($nivel, -1),
                'nivel_acceso_nombre' => $nivel,
                'rol_codigo' => 'OPERADOR',
                'rol_nombre' => $demo['rol_nombre'],
                'modelo_operativo_nombre' => $entidad?->modelo_operativo_nombre ?? $demo['modelo_operativo_nombre'],
            ];
        }

        if ($conPermisos) {
            $ctx['permisos'] = $permisos;
        }

        return array_filter($ctx, fn ($v) => $v !== null);
    }
}
