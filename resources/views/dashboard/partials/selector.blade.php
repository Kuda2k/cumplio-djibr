<nav class="dash-selector dash-no-print" aria-label="Seleccionar dashboard DJIBR">
  @foreach (['01', '02', '03', '04'] as $numero)
    <a class="dash-selector__item {{ $vistaActiva === $numero ? 'is-active' : '' }}" href="{{ route('dashboard', ['vista' => $numero, 'anio' => $anioActivo ?? null]) }}" aria-current="{{ $vistaActiva === $numero ? 'page' : 'false' }}">
      <svg class="dash-selector__icon" aria-hidden="true" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="3"/><rect x="7" y="12" width="2.4" height="5" rx=".5"/><rect x="11" y="9" width="2.4" height="8" rx=".5"/><rect x="15" y="6" width="2.4" height="11" rx=".5"/></svg>
      <span>Dashboard {{ $numero }}</span>
    </a>
  @endforeach
</nav>
