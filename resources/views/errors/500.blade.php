@extends('layouts.shell')

@section('sin-cabecera', '1')

@section('contenido')
    <x-djibr.error-pagina codigo="500" titulo="Algo salió mal" texto="No pudimos completar la acción. No se perdió nada de lo ya guardado. Intenta de nuevo en unos minutos."/>
@endsection
