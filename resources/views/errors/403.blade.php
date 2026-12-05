@extends('layouts.shell')

@section('sin-cabecera', '1')

@section('contenido')
    <x-djibr.error-pagina codigo="403" titulo="No tienes permiso" texto="Tu perfil no permite esta acción. Si la necesitas, pídela a quien administra tu acceso en Cumplio."/>
@endsection
