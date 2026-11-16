@props(['total'])
<a class="dji-menu-data" href="{{ url('/data') }}" data-testid="menu-data" title="Data acumulada" aria-label="Data acumulada">
    <span class="dji-menu-data__icono"><x-dji.data-icon/></span>
    <span class="dji-menu-data__badge" data-testid="menu-data-badge">{{ \App\Dji\Support\Numero::miles($total) }}</span>
</a>
<a class="dji-menu-dashboard" href="{{ url('/dashboard') }}" data-testid="menu-dashboard" title="Dashboard" aria-label="Dashboard">
    <x-dji.cube-icon/>
</a>
