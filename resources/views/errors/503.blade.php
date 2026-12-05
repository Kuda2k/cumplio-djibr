@extends('layouts.shell')

@section('sin-cabecera', '1')

@section('contenido')
    <x-djibr.error-pagina codigo="503" titulo="Servicio no disponible" :texto="$mensaje ?? 'El servicio no está disponible por el momento. Intenta en unos minutos.'"/>
@endsection
