<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <!--estilos-->
</head>
<body>
    <table class="pie-gia" role="presentation" style="{{ in_array($tipo, [\App\Dji\Reportes\ReporteTipo::INICIO_MONITOREO, \App\Dji\Reportes\ReporteTipo::PERIODICA_MONITOREO, \App\Dji\Reportes\ReporteTipo::CESE_MONITOREO, \App\Dji\Reportes\ReporteTipo::INICIO_CORRECTIVO, \App\Dji\Reportes\ReporteTipo::PERIODICA_CORRECTIVO, \App\Dji\Reportes\ReporteTipo::CESE_CORRECTIVO, \App\Dji\Reportes\ReporteTipo::PERIODICA_PREVENTIVO, \App\Dji\Reportes\ReporteTipo::INICIO_ISCI], true) ? 'width:calc(100% - 76px); margin:0 38px;' : 'width:100%; margin:0;' }} border-collapse:collapse; table-layout:fixed;">
        <tr>
            <td style="width:33.33%; text-align:left; padding:0 18px; font-family:Arial, sans-serif; font-size:9px; color:#4d6274; white-space:nowrap;">www.cumplio.pe</td>
            <td style="width:33.33%; text-align:center; padding:0 12px; font-family:Arial, sans-serif; font-size:9px; color:#4d6274; white-space:nowrap;">Reporte al {{ substr($generado, 0, 10) }} | Pág. <span class="pageNumber"></span> de <span class="totalPages"></span></td>
            <td style="width:33.33%; text-align:right; padding:0 18px; font-family:Arial, sans-serif; font-size:9px; color:#4d6274; white-space:nowrap;">Declaración Jurada de Intereses (DJI)</td>
        </tr>
    </table>
</body>
</html>
