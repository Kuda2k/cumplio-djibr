@extends('layouts.shell')
@push('cabecera')
<link rel="stylesheet" href="{{ asset('dji/shared/dji-data-navegacion.css') }}?v=6">
<link rel="stylesheet" href="{{ asset('dji/shared/dji-f43-kpis.css') }}?v=7">
@endpush

@section('contenido')
    <div class="dji-card" data-testid="data-card"></div>

    <div class="dji-pantalla" data-testid="pantalla-data">
        @include('data.partials.navegacion', ['navAnios' => $data->anios, 'navAnio' => $data->anio, 'navTab' => $data->tab])

        @if (session('mensaje'))
            <p class="dji-nota dji-nota--ok" data-testid="data-mensaje" role="status">{{ session('mensaje') }}</p>
        @endif

        @if (session('feriado_error'))
            <p class="dji-nota dji-nota--error" data-testid="feriado-error" role="alert">{{ session('feriado_error') }}</p>
        @endif

        <div @class(['dji-pantalla__cuerpo', 'dji-pantalla__cuerpo--tabla' => $data->tab === 'acumulada']) data-testid="data-cuerpo">
            @include('data.partials.'.$data->tab)
        </div>
    </div>
@endsection
