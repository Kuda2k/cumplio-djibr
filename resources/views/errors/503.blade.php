@extends('layouts.shell')

@section('sin-cabecera', '1')

@section('contenido')
    <x-dji.error-pagina codigo="503" titulo="Servicio no disponible" :texto="$mensaje ?? 'El servicio no está disponible por el momento. Intenta en unos minutos.'"/>
@endsection
