(function () {
    'use strict';

    // Contrato Web Usuario CORE v1: no se transmiten datos de sesion ni credenciales.
    // El aviso se entrega solo al origen CORE configurado por el servidor.
    if (window.parent === window) return;

    var portal = document.documentElement.getAttribute('data-core-portal-url') || '';
    var targetOrigin;
    try {
        var parsed = new URL(portal, window.location.href);
        if (parsed.protocol !== 'https:' && !(parsed.protocol === 'http:' && (parsed.hostname === 'localhost' || parsed.hostname.endsWith('.test')))) return;
        targetOrigin = parsed.origin;
    } catch (error) {
        return;
    }

    window.parent.postMessage({
        type: 'CUMPLIO_WEB_SESSION_EVENT',
        version: 1,
        event: 'SESSION_EXPIRED',
        system: 'djibr'
    }, targetOrigin);
})();
