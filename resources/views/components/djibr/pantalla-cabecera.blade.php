@props(['titulo', 'anio'])
<header class="djibr-pantalla__cabecera">
    <a class="djibr-volver" href="{{ route('panel', ['anio' => $anio]) }}" data-testid="volver-panel">← Panel</a>
    <h1 class="djibr-pantalla__titulo">{{ $titulo }}</h1>
    <div class="djibr-pantalla__extra">{{ $slot }}</div>
</header>
