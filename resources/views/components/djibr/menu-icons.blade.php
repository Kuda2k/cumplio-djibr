@props(['total'])
<a class="djibr-menu-data" href="{{ url('/data') }}" data-testid="menu-data" title="Data acumulada" aria-label="Data acumulada">
    <span class="djibr-menu-data__icono"><x-djibr.data-icon/></span>
    <span class="djibr-menu-data__badge" data-testid="menu-data-badge">{{ \App\Djibr\Support\Numero::miles($total) }}</span>
</a>
<a class="djibr-menu-dashboard" href="{{ url('/dashboard') }}" data-testid="menu-dashboard" title="Dashboard" aria-label="Dashboard">
    <x-djibr.cube-icon/>
</a>
