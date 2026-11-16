@props(['codigo', 'titulo', 'texto', 'boton' => 'Volver al Panel', 'href' => null])

<div class="dji-mensaje" data-testid="error-{{ $codigo }}">
    <h1 class="dji-mensaje__titulo">{{ $titulo }}</h1>
    <p class="dji-mensaje__texto" data-testid="error-{{ $codigo }}-mensaje">{{ $texto }}</p>
    <a class="dji-boton dji-boton--primario dji-mensaje__boton" href="{{ $href ?? url('/') }}">{{ $boton }}</a>
</div>
