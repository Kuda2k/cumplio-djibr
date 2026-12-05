@extends('layouts.shell')

@section('sin-cabecera', '1')

@section('contenido')
    <div class="djibr-mensaje" data-testid="sesion-cerrada">
        <h1 class="djibr-mensaje__titulo">Sesión cerrada</h1>
        <p class="djibr-mensaje__texto">Cerraste tu sesión en DJIBR. Para volver a entrar, ábrelo desde «Mis sistemas» en Cumplio.</p>
        <a class="djibr-boton djibr-boton--primario djibr-mensaje__boton" href="{{ config('djibr.core.portal_url') }}" data-testid="ir-a-cumplio">Ir a Cumplio</a>
    </div>
@endsection
