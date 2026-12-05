// Escala el lienzo de 1663 × 935 con `zoom` CSS (PLAN §3.4). Va por CSSOM: la CSP no permite style="".
const ANCHO_LIENZO = 1663;
const ZOOM_MIN = 0.7;
const ZOOM_MAX = 1.3;

export function calcularZoom(anchoVentana) {
    const zoom = Math.min(ZOOM_MAX, Math.max(ZOOM_MIN, anchoVentana / ANCHO_LIENZO));

    return Math.round(zoom * 10000) / 10000;
}

export function aplicarZoom() {
    const lienzo = document.getElementById('djibr-stage');

    if (!lienzo) {
        return;
    }

    const zoom = calcularZoom(window.innerWidth);

    lienzo.style.setProperty('zoom', String(zoom));
    document.documentElement.style.setProperty('--djibr-zoom', String(zoom));
}

// Con 4 o 5 años el contenedor de bloques se achica; el servidor calcula el factor (PLAN §9.2.7).
function aplicarZoomBloques() {
    const interior = document.querySelector('.djibr-bloques__interior[data-zoom]');

    if (interior) {
        interior.style.setProperty('zoom', interior.dataset.zoom);
    }
}

aplicarZoom();
aplicarZoomBloques();
window.addEventListener('resize', aplicarZoom);
