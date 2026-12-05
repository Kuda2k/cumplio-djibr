@extends('layouts.shell')
@push('cabecera')
<link rel="stylesheet" href="{{ asset('djibr/shared/djibr-data-navegacion.css') }}?v=6">
<link rel="stylesheet" href="{{ asset('djibr/shared/djibr-f43-kpis.css') }}?v=7">
@endpush

@section('contenido')
    <div class="djibr-card" data-testid="data-card"></div>

    <div class="djibr-pantalla" data-testid="pantalla-data">
        @include('data.partials.navegacion', ['navAnios' => $data->anios, 'navAnio' => $data->anio, 'navTab' => $data->tab])

        @if (session('mensaje'))
            <p class="djibr-nota djibr-nota--ok" data-testid="data-mensaje" role="status">{{ session('mensaje') }}</p>
        @endif

        @if (session('feriado_error'))
            <p class="djibr-nota djibr-nota--error" data-testid="feriado-error" role="alert">{{ session('feriado_error') }}</p>
        @endif

        <div @class(['djibr-pantalla__cuerpo', 'djibr-pantalla__cuerpo--tabla' => $data->tab === 'acumulada']) data-testid="data-cuerpo">
            @include('data.partials.'.$data->tab)
        </div>
    </div>
@endsection
