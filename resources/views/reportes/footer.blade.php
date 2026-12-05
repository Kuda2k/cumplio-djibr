<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <!--estilos-->
</head>
<body>
    <table class="pie-gia" role="presentation" style="width:calc(100% - 76px); margin:0 38px; border-collapse:collapse; table-layout:fixed;">
        <tr>
            <td style="width:33.33%; text-align:left; padding:0 6px; font-family:Arial, sans-serif; font-size:9px; color:#4d6274; white-space:normal; overflow-wrap:break-word; line-height:1.15;">{{ $entidad }}</td>
            <td style="width:33.33%; text-align:center; padding:0 6px; font-family:Arial, sans-serif; font-size:9px; color:#4d6274; white-space:nowrap;">Reporte al {{ substr($generado, 0, 10) }} | Pág. <span class="pageNumber"></span> de <span class="totalPages"></span></td>
            <td style="width:33.33%; text-align:right; padding:0 6px; font-family:Arial, sans-serif; font-size:9px; color:#4d6274; white-space:nowrap;">Declaración Jurada de Ingresos, Bienes y Rentas (DJIBR)</td>
        </tr>
    </table>
</body>
</html>
