<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $titulo }}</title>
    <!--estilos-->
</head>
<body class="pdf">
    @php
        // F07: formato exclusivo de Correctivo Inicio; los demás reportes conservan su diseño.
        // F13: mismo encabezado premium para Correctivo Inicio y Periódica.
        $esPreventivoPeriodica = in_array($tipo, [\App\Djibr\Reportes\ReporteTipo::PERIODICA_PREVENTIVO, \App\Djibr\Reportes\ReporteTipo::INICIO_PREVENTIVO, \App\Djibr\Reportes\ReporteTipo::CESE_PREVENTIVO], true);
        $esIsciInicio = in_array($tipo, [\App\Djibr\Reportes\ReporteTipo::INICIO_ISCI, \App\Djibr\Reportes\ReporteTipo::PERIODICA_SEGUIMIENTO, \App\Djibr\Reportes\ReporteTipo::CESE_SEGUIMIENTO], true);
        $esCorrectivoInicio = in_array($tipo, [\App\Djibr\Reportes\ReporteTipo::INICIO_CORRECTIVO, \App\Djibr\Reportes\ReporteTipo::PERIODICA_CORRECTIVO, \App\Djibr\Reportes\ReporteTipo::CESE_CORRECTIVO], true);
    @endphp
    <header class="pdf-cab {{ $esCorrectivoInicio ? 'pdf-cab--correctivo-inicio' : (in_array($tipo, [\App\Djibr\Reportes\ReporteTipo::INICIO_MONITOREO, \App\Djibr\Reportes\ReporteTipo::PERIODICA_MONITOREO, \App\Djibr\Reportes\ReporteTipo::CESE_MONITOREO], true) ? 'pdf-cab--monitoreo' : ($esIsciInicio ? 'pdf-cab--isci-inicio' : ($esPreventivoPeriodica ? 'pdf-cab--preventivo-periodica' : ''))) }}">
        @if ($esCorrectivoInicio || $esIsciInicio || $esPreventivoPeriodica)
            <div class="pdf-correctivo-inicio-titulo">
                <h1 class="pdf-titulo">{{ $titulo }}</h1>
                @if ($esIsciInicio && $subtitulo)<h2 class="pdf-subtitulo">{{ $subtitulo }}</h2>@endif
            </div>
        @else
        @if (!in_array($tipo, [\App\Djibr\Reportes\ReporteTipo::INICIO_MONITOREO, \App\Djibr\Reportes\ReporteTipo::PERIODICA_MONITOREO, \App\Djibr\Reportes\ReporteTipo::CESE_MONITOREO], true))
        <img class="pdf-logo" src="{{ $logo }}" alt="Logo de la entidad">
        @endif
        <div>
            <div class="pdf-entidad">{{ $entidad }}</div>
            <h1 class="pdf-titulo">{{ $titulo }}</h1>
            @if ($tipo === \App\Djibr\Reportes\ReporteTipo::INICIO_MONITOREO)
                <h2 class="pdf-subtitulo">{{ $subtitulo }}</h2>
            @elseif ($subtitulo)
                <h2 class="pdf-subtitulo">{{ $subtitulo }}</h2>
            @endif
            @if (!in_array($tipo, [\App\Djibr\Reportes\ReporteTipo::INICIO_MONITOREO, \App\Djibr\Reportes\ReporteTipo::PERIODICA_MONITOREO, \App\Djibr\Reportes\ReporteTipo::CESE_MONITOREO], true))
                <div class="pdf-corte">Fecha de corte: {{ $corte }}</div>
            @endif
        </div>
        @endif
    </header>

    @yield('contenido')
</body>
</html>
