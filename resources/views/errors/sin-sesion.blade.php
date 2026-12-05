<!doctype html>
<html lang="es" data-core-portal-url="{{ config('djibr.core.portal_url') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <title>Acceso finalizado | CUMPLIÓ</title>
    <link rel="stylesheet" href="{{ asset('css/djibr-sesion-finalizada.css') }}?v=1.0">
</head>
<body>
<main>
    <section class="panel" aria-labelledby="titulo">
        <div class="marca"><span class="sello" aria-hidden="true">✓</span> CUMPLIÓ</div>
        <div class="submarca">Plataforma institucional SaaS · Acceso seguro</div>
        <div class="linea"></div>
        <div class="icono" aria-hidden="true">
            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
        </div>
        <h1 id="titulo">Tu sesión ha finalizado</h1>
        <p>No hay una sesión de acceso válida para continuar. Regresa al Portal CUMPLIÓ para iniciar sesión o renovar tu acceso.</p>
        <a class="boton" href="{{ config('djibr.core.portal_url') }}">Ir al Portal CUMPLIÓ</a>
        <div class="nota">Tus permisos y accesos se verificarán nuevamente al ingresar.</div>
        <footer>© CUMPLIÓ · Entorno institucional seguro</footer>
    </section>
</main>
<script src="{{ asset('js/djibr-sesion-expirada.js') }}?v=1.0" defer></script>
</body>
</html>
