@extends('reportes.layout-pdf')

@section('contenido')
    @if (in_array($tipo, [\App\Djibr\Reportes\ReporteTipo::INICIO_CORRECTIVO, \App\Djibr\Reportes\ReporteTipo::PERIODICA_CORRECTIVO, \App\Djibr\Reportes\ReporteTipo::CESE_CORRECTIVO], true))
        {{-- F15: plantilla visual unica para Correctivo Inicio, Periodica y Cese, en todos los anios. --}}
        <section class="correctivo-inicio-web-cabecera" data-correctivo-oportunidad="{{ strtolower($tipo->oportunidad()->value) }}" aria-label="Encabezado del reporte Correctivo">
            <h1>{{ $titulo }}</h1>
        </section>
    @endif

    @if (in_array($tipo, [\App\Djibr\Reportes\ReporteTipo::INICIO_CORRECTIVO, \App\Djibr\Reportes\ReporteTipo::PERIODICA_CORRECTIVO, \App\Djibr\Reportes\ReporteTipo::CESE_CORRECTIVO], true))
        @include('reportes.parciales.correctivo-inicio-tabla')
    @else
        @include('reportes.parciales.tabla')
    @endif
@endsection
