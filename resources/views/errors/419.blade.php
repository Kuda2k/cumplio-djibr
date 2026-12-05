@extends('layouts.shell')

@section('sin-cabecera', '1')

@section('contenido')
    <x-djibr.error-pagina codigo="419" titulo="La página venció" texto="Pasó demasiado tiempo desde que la abriste. Vuelve al Panel y repite la acción."/>
@endsection
