@extends('layouts.shell')

@section('sin-cabecera', '1')

@section('contenido')
    <div class="djibr-mensaje" data-testid="acceso-denegado">
        <h1 class="djibr-mensaje__titulo">No pudimos validar tu acceso</h1>
        <p class="djibr-mensaje__texto">No pudimos validar tu acceso. Vuelve a entrar desde Cumplio.</p>
        <a class="djibr-boton djibr-boton--primario djibr-mensaje__boton" href="{{ config('djibr.core.portal_url') }}" data-testid="ir-a-cumplio">Ir a Cumplio</a>
    </div>
@endsection
