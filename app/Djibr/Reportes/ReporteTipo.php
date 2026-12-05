<?php

namespace App\Djibr\Reportes;

use App\Djibr\Calc\Oportunidad;

/** Catálogo de 12 reportes PDF. Los 8 existentes conservan su URL. El valor es el último tramo de la URL: /reportes/{año}/{tipo}.pdf. */
enum ReporteTipo: string
{
    case INICIO_MONITOREO = 'inicio-monitoreo';
    case INICIO_PREVENTIVO = 'inicio-preventivo';
    case INICIO_CORRECTIVO = 'inicio-correctivo';
    case INICIO_ISCI = 'inicio-isci';
    case PERIODICA_MONITOREO = 'periodica-monitoreo';
    case PERIODICA_SEGUIMIENTO = 'periodica-seguimiento';
    case PERIODICA_PREVENTIVO = 'periodica-preventivo';
    case PERIODICA_CORRECTIVO = 'periodica-correctivo';
    case CESE_MONITOREO = 'cese-monitoreo';
    case CESE_SEGUIMIENTO = 'cese-seguimiento';
    case CESE_PREVENTIVO = 'cese-preventivo';
    case CESE_CORRECTIVO = 'cese-correctivo';

    public function oportunidad(): Oportunidad
    {
        return match ($this) {
            self::INICIO_MONITOREO, self::INICIO_CORRECTIVO, self::INICIO_ISCI, self::INICIO_PREVENTIVO => Oportunidad::INICIO,
            self::PERIODICA_MONITOREO, self::PERIODICA_PREVENTIVO, self::PERIODICA_CORRECTIVO, self::PERIODICA_SEGUIMIENTO => Oportunidad::PERIODICA,
            self::CESE_MONITOREO, self::CESE_CORRECTIVO, self::CESE_SEGUIMIENTO, self::CESE_PREVENTIVO => Oportunidad::CESE,
        };
    }

    /** monitoreo | correctivo | preventivo | seguimiento | isci */
    public function clase(): string
    {
        return match ($this) {
            self::INICIO_MONITOREO, self::PERIODICA_MONITOREO, self::CESE_MONITOREO => 'monitoreo',
            self::INICIO_CORRECTIVO, self::PERIODICA_CORRECTIVO, self::CESE_CORRECTIVO => 'correctivo',
            self::PERIODICA_PREVENTIVO, self::INICIO_PREVENTIVO, self::CESE_PREVENTIVO => 'preventivo',
            self::PERIODICA_SEGUIMIENTO, self::CESE_SEGUIMIENTO => 'seguimiento',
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
            self::INICIO_PREVENTIVO => '',
            self::PERIODICA_SEGUIMIENTO => '',
            self::CESE_SEGUIMIENTO => '',
            self::CESE_PREVENTIVO => '',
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
            self::INICIO_PREVENTIVO, self::CESE_PREVENTIVO => 'reportes.preventivo-oportunidad',
            self::PERIODICA_SEGUIMIENTO, self::CESE_SEGUIMIENTO => 'reportes.seguimiento',
            default => 'reportes.'.$this->clase(),
        };
    }

    /** Título literal de PLAN §9.5. */
    public function titulo(int $anio): string
    {
        return match ($this) {
            self::INICIO_MONITOREO => "Reporte: Monitoreo de presentación Declaración Jurada de Ingresos, Bienes y Rentas (DJIBR) Inicio {$anio}",
            self::INICIO_CORRECTIVO => "Reporte: Seguimiento de Sujetos Obligados que \"No presentaron\" su DJIBR al Inicio del Cargo {$anio}",
            self::INICIO_ISCI => "Reporte de registro DJIBR de Inicio de los sujetos obligados (funcionarios y servidores) {$anio}",
            self::INICIO_PREVENTIVO => "Reporte Preventivo DJIBR de Inicio {$anio}",
            self::PERIODICA_SEGUIMIENTO => "Reporte de Seguimiento DJIBR Periódica {$anio}",
            self::CESE_SEGUIMIENTO => "Reporte de Seguimiento DJIBR de Cese {$anio}",
            self::CESE_PREVENTIVO => "Reporte Preventivo DJIBR de Cese {$anio}",
            self::PERIODICA_MONITOREO => "Reporte: Monitoreo de presentación Declaración Jurada de Ingresos, Bienes y Rentas (DJIBR) Periódica {$anio}",
            self::PERIODICA_PREVENTIVO => "Reporte de Alerta: Sujetos Obligados que deben presentar DJIBR – Periódica Año {$anio}",
            self::PERIODICA_CORRECTIVO => "Reporte: Seguimiento de Sujetos Obligados que \"No presentaron\" su DJIBR Periódica {$anio}",
            self::CESE_MONITOREO => "Reporte: Monitoreo de presentación Declaración Jurada de Ingresos, Bienes y Rentas (DJIBR) Cese {$anio}",
            self::CESE_CORRECTIVO => "Reporte: Seguimiento de Sujetos Obligados que \"No presentaron\" su DJIBR Cese {$anio}",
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
