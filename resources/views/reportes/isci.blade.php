@extends('reportes.layout-pdf')

@section('contenido')
    {{-- F22: vista ISCI Inicio, mismo estándar estructural de Correctivo, tono azul. --}}
    <section class="isci-inicio-web-cabecera" aria-label="Encabezado ISCI Inicio">
        <h1>{{ $titulo }}</h1>
        @if ($subtitulo)<h2>{{ $subtitulo }}</h2>@endif
    </section>
    @include('reportes.parciales.isci-inicio-tabla')
@endsection
