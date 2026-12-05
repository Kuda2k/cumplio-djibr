@extends('layouts.shell')

@section('sin-cabecera', '1')

@section('contenido')
    <x-djibr.error-pagina codigo="429" titulo="Demasiadas solicitudes" texto="Hiciste muchas solicitudes seguidas. Espera un minuto e inténtalo de nuevo."/>
@endsection
