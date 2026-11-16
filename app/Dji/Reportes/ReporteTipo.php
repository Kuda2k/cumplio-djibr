<?php

namespace App\Dji\Reportes;

use App\Dji\Calc\Oportunidad;

/** Los 8 reportes PDF (PLAN §9.5). El valor es el último tramo de la URL: /reportes/{año}/{tipo}.pdf. */
enum ReporteTipo: string
{
    case INICIO_MONITOREO = 'inicio-monitoreo';
    case INICIO_CORRECTIVO = 'inicio-correctivo';
    case INICIO_ISCI = 'inicio-isci';
    case PERIODICA_MONITOREO = 'periodica-monitoreo';
    case PERIODICA_PREVENTIVO = 'periodica-preventivo';
    case PERIODICA_CORRECTIVO = 'periodica-correctivo';
    case CESE_MONITOREO = 'cese-monitoreo';
    case CESE_CORRECTIVO = 'cese-correctivo';

    public function oportunidad(): Oportunidad
    {
        return match ($this) {
            self::INICIO_MONITOREO, self::INICIO_CORRECTIVO, self::INICIO_ISCI => Oportunidad::INICIO,
            self::PERIODICA_MONITOREO, self::PERIODICA_PREVENTIVO, self::PERIODICA_CORRECTIVO => Oportunidad::PERIODICA,
            self::CESE_MONITOREO, self::CESE_CORRECTIVO => Oportunidad::CESE,
        };
    }

    /** monitoreo | correctivo | preventivo | isci */
    public function clase(): string
    {
        return match ($this) {
            self::INICIO_MONITOREO, self::PERIODICA_MONITOREO, self::CESE_MONITOREO => 'monitoreo',
            self::INICIO_CORRECTIVO, self::PERIODICA_CORRECTIVO, self::CESE_CORRECTIVO => 'correctivo',
            self::PERIODICA_PREVENTIVO => 'preventivo',
            self::INICIO_ISCI => 'isci',
        };
    }

    /** Hoja del Excel de Jaime que replica. */
    public function hoja(): string
    {
        return match ($this) {
            self::INICIO_MONITOREO => 'R1.1',
            self::INICIO_CORRECTIVO => 'R1.2',
            self::INICIO_ISCI => 'R1.3',
            self::PERIODICA_MONITOREO => 'R2.1',
            self::PERIODICA_CORRECTIVO => 'R2.2',
            self::PERIODICA_PREVENTIVO => 'R2.3',
            self::CESE_MONITOREO => 'R3.1',
            self::CESE_CORRECTIVO => 'R3.2',
        };
    }

    public function vista(): string
    {
        return match ($this) {
            self::INICIO_MONITOREO => 'reportes.monitoreo-inicio',
            self::PERIODICA_MONITOREO => 'reportes.monitoreo-periodica',
            self::CESE_MONITOREO => 'reportes.monitoreo-cese',
            default => 'reportes.'.$this->clase(),
        };
    }

    /** Título literal de PLAN §9.5. */
    public function titulo(int $anio): string
    {
        return match ($this) {
            self::INICIO_MONITOREO => "Reporte: Monitoreo de presentación Declaración Jurada de Intereses (DJI) Inicio {$anio}",
            self::INICIO_CORRECTIVO => "Reporte: Seguimiento de Sujetos Obligados que \"No presentaron\" su DJI al Inicio del Cargo {$anio}",
            self::INICIO_ISCI => "Reporte de registro DJI de Inicio de los sujetos obligados (funcionarios y servidores) {$anio}",
            self::PERIODICA_MONITOREO => "Reporte: Monitoreo de presentación Declaración Jurada de Intereses (DJI) Periódica {$anio}",
            self::PERIODICA_PREVENTIVO => "Reporte de Alerta: Sujetos Obligados que deben presentar DJI – Periódica Año {$anio}",
            self::PERIODICA_CORRECTIVO => "Reporte: Seguimiento de Sujetos Obligados que \"No presentaron\" su DJI Periódica {$anio}",
            self::CESE_MONITOREO => "Reporte: Monitoreo de presentación Declaración Jurada de Intereses (DJI) Cese {$anio}",
            self::CESE_CORRECTIVO => "Reporte: Seguimiento de Sujetos Obligados que \"No presentaron\" su DJI Cese {$anio}",
        };
    }

    public function subtitulo(): ?string
    {
        return match ($this) {
            self::INICIO_MONITOREO => '(Pregunta 13 - Evaluación de la Implementación del Sistema de Control Interno - ISCI)',
            self::INICIO_ISCI => 'Sistema de Declaraciones Juradas para la Gestión de Conflicto de Intereses',
            default => null,
        };
    }
}
