@props(['codigo', 'titulo', 'texto', 'boton' => 'Volver al Panel', 'href' => null])

<div class="djibr-mensaje" data-testid="error-{{ $codigo }}">
    <h1 class="djibr-mensaje__titulo">{{ $titulo }}</h1>
    <p class="djibr-mensaje__texto" data-testid="error-{{ $codigo }}-mensaje">{{ $texto }}</p>
    <a class="djibr-boton djibr-boton--primario djibr-mensaje__boton" href="{{ $href ?? url('/') }}">{{ $boton }}</a>
</div>
