@extends('reportes.layout-pdf')
@section('contenido')
    @include('reportes.parciales.preventivo-filtros-compartidos')
    @include('reportes.parciales.preventivo-periodica-tabla')
@endsection
