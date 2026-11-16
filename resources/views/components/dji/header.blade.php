<header class="dji-header" data-testid="shell-header">
    <div class="dji-header__sistema">SISTEMA</div>
    <div class="dji-header__titulo">{{ $titulo }}</div>
    <div class="dji-header__subtitulo">Monitoreo de la presentación de la DJI – Ley N° 31227 <span class="dji-header__sep">|</span> Versión {{ $version }}</div>

    <div class="dji-header__avatar" data-testid="shell-avatar">{{ $iniciales }}</div>
    <div class="dji-header__usuario" data-testid="shell-user-name">{{ $nombre }}</div>
    <div class="dji-header__pildora dji-header__pildora--rol" data-testid="shell-pill-rol">{{ $rol }}</div>
    <div class="dji-header__pildora dji-header__pildora--web" data-testid="shell-pill-web">{{ $web }}</div>

    <form method="POST" action="{{ url('/salir') }}">
        @csrf
        <button type="submit" class="dji-header__salir" data-testid="shell-salir" title="Salir" aria-label="Salir">
            <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" aria-hidden="true"><path d="M12 3v8"/><path d="M6.3 6.8a8 8 0 1 0 11.4 0"/></svg>
        </button>
    </form>

    <button type="button" class="dji-header__campana" data-testid="shell-notificaciones" title="Sin notificaciones" aria-label="Sin notificaciones" disabled>
        <svg viewBox="0 0 24 24" width="22" height="24" fill="#f6b93b" aria-hidden="true"><path d="M12 2a1.5 1.5 0 0 1 1.5 1.5v.6C16.4 4.8 18 7.2 18 10.2V15l2 2.2V18H4v-.8L6 15v-4.8C6 7.2 7.6 4.8 10.5 4.1v-.6A1.5 1.5 0 0 1 12 2zm-2.2 17h4.4a2.2 2.2 0 0 1-4.4 0z"/></svg>
    </button>
</header>
