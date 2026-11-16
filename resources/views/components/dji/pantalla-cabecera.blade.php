@props(['titulo', 'anio'])
<header class="dji-pantalla__cabecera">
    <a class="dji-volver" href="{{ route('panel', ['anio' => $anio]) }}" data-testid="volver-panel">← Panel</a>
    <h1 class="dji-pantalla__titulo">{{ $titulo }}</h1>
    <div class="dji-pantalla__extra">{{ $slot }}</div>
</header>
