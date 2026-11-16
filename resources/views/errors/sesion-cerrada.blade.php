@extends('layouts.shell')

@section('sin-cabecera', '1')

@section('contenido')
    <div class="dji-mensaje" data-testid="sesion-cerrada">
        <h1 class="dji-mensaje__titulo">Sesión cerrada</h1>
        <p class="dji-mensaje__texto">Cerraste tu sesión en DJI. Para volver a entrar, ábrelo desde «Mis sistemas» en Cumplio.</p>
        <a class="dji-boton dji-boton--primario dji-mensaje__boton" href="{{ config('dji.core.portal_url') }}" data-testid="ir-a-cumplio">Ir a Cumplio</a>
    </div>
@endsection
