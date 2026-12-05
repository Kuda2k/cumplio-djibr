/* CUMPLIÓ · Escalado del contenido DJIBR dentro del Web Usuario.
 * No cambia rutas, componentes, eventos de formularios ni cálculos.
 * El zoom legado por window.innerWidth se neutraliza con CSS scoped.
 */
(function () {
    'use strict';
    var VIEW_PANEL = { width: 1352, height: 810 };
    var VIEW_COMPLETA = { width: 1663, height: 935 };
    var portal = document.querySelector('[data-djibr-portal]');
    var viewport = document.getElementById('djibr-portal-viewport');
    if (!portal || !viewport) return;
    var isPanel = portal.getAttribute('data-djibr-mode') === 'panel';
    var size = isPanel ? VIEW_PANEL : VIEW_COMPLETA;
    function ajustar() {
        var width = viewport.clientWidth;
        if (!width) return;
        var factor = Math.min(1, Math.max(0.1, width / size.width));
        /* Se usa CSSOM para mantener los cálculos independientes del JS legado. */
        viewport.style.setProperty('--djibr-portal-scale', String(factor));
        viewport.style.height = Math.ceil(size.height * factor) + 'px';
    }
    ajustar();
    if (typeof ResizeObserver !== 'undefined') {
        new ResizeObserver(ajustar).observe(viewport);
    } else {
        window.addEventListener('resize', ajustar, { passive: true });
    }
    window.addEventListener('load', ajustar, { once: true });
})();
