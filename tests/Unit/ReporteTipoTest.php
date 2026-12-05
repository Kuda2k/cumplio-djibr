<?php

namespace Tests\Unit;

use App\Djibr\Calc\Oportunidad;
use App\Djibr\Reportes\ReporteTipo;
use PHPUnit\Framework\TestCase;

/** Los 8 títulos son los literales de PLAN §9.5 (comillas rectas en «"No presentaron"»). */
class ReporteTipoTest extends TestCase
{
    public function test_son_ocho_tipos_con_su_url(): void
    {
        $this->assertSame(
            ['inicio-monitoreo', 'inicio-correctivo', 'inicio-isci', 'periodica-monitoreo', 'periodica-preventivo', 'periodica-correctivo', 'cese-monitoreo', 'cese-correctivo'],
            array_map(fn (ReporteTipo $t) => $t->value, ReporteTipo::cases()),
        );
        $this->assertNull(ReporteTipo::tryFrom('inicio-otro'));
    }

    public function test_titulos_literales(): void
    {
        $esperados = [
            'inicio-monitoreo' => 'Reporte: Monitoreo de presentación Declaración Jurada de Ingresos, Bienes y Rentas (DJIBR) Inicio 2026',
            'inicio-correctivo' => 'Reporte: Seguimiento de Sujetos Obligados que "No presentaron" su DJIBR al Inicio del Cargo 2026',
            'inicio-isci' => 'Reporte de registro DJIBR de los sujetos obligados (funcionarios y servidores) 2026',
            'periodica-monitoreo' => 'Reporte: Monitoreo de presentación Declaración Jurada de Ingresos, Bienes y Rentas (DJIBR) Periódica 2026',
            'periodica-preventivo' => 'Reporte de Alerta: Sujetos Obligados que deben presentar DJIBR – Periódica Año 2026',
            'periodica-correctivo' => 'Reporte: Seguimiento de Sujetos Obligados que "No presentaron" su DJIBR Periódica 2026',
            'cese-monitoreo' => 'Reporte: Monitoreo de presentación Declaración Jurada de Ingresos, Bienes y Rentas (DJIBR) Cese 2026',
            'cese-correctivo' => 'Reporte: Seguimiento de Sujetos Obligados que "No presentaron" su DJIBR Cese 2026',
        ];

        foreach (ReporteTipo::cases() as $tipo) {
            $this->assertSame($esperados[$tipo->value], $tipo->titulo(2026), $tipo->value);
        }
    }

    public function test_el_anio_va_en_el_titulo(): void
    {
        $this->assertStringEndsWith('Inicio 2025', ReporteTipo::INICIO_MONITOREO->titulo(2025));
    }

    public function test_oportunidad_clase_y_hoja(): void
    {
        $this->assertSame(Oportunidad::PERIODICA, ReporteTipo::PERIODICA_PREVENTIVO->oportunidad());
        $this->assertSame('preventivo', ReporteTipo::PERIODICA_PREVENTIVO->clase());
        $this->assertSame('reportes.isci', ReporteTipo::INICIO_ISCI->vista());
        $this->assertSame('R2.3', ReporteTipo::PERIODICA_PREVENTIVO->hoja());
        $this->assertSame('R3.2', ReporteTipo::CESE_CORRECTIVO->hoja());
    }

    public function test_solo_dos_llevan_subtitulo(): void
    {
        $con = array_filter(ReporteTipo::cases(), fn (ReporteTipo $t) => $t->subtitulo() !== null);

        $this->assertCount(2, $con);
    }
}
