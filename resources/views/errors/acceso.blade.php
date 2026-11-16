@extends('layouts.shell')

@section('sin-cabecera', '1')

@section('contenido')
    <div class="dji-mensaje" data-testid="acceso-denegado">
        <h1 class="dji-mensaje__titulo">No pudimos validar tu acceso</h1>
        <p class="dji-mensaje__texto">No pudimos validar tu acceso. Vuelve a entrar desde Cumplio.</p>
        <a class="dji-boton dji-boton--primario dji-mensaje__boton" href="{{ config('dji.core.portal_url') }}" data-testid="ir-a-cumplio">Ir a Cumplio</a>
    </div>
@endsection
