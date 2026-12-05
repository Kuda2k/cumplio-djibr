@extends('layouts.shell')

@section('sin-cabecera', '1')

@section('contenido')
    <x-djibr.error-pagina codigo="404" titulo="Página no encontrada" texto="No encontramos lo que buscas. Puede que el enlace sea antiguo o que ese recurso no sea de tu entidad."/>
@endsection
