/* iframe-height: DJI exclusivamente, no manipula estilos de CORE/GIA. */
(() => {
  'use strict';
  const root = document.querySelector('[data-dji-gia-root]');
  if (!root) return;
  // Solo los indicadores circulares: reemplazar el guion numérico por cero.
  // Las celdas de reportes sin carga permanecen deshabilitadas.
  root.querySelectorAll('.dji-gia__gauge').forEach((gauge) => {
    const walker = document.createTreeWalker(gauge, NodeFilter.SHOW_TEXT);
    let node;
    while ((node = walker.nextNode())) {
      if (/^[\s]*[—–-][\s]*$/.test(node.nodeValue || '')) {
        node.nodeValue = '0';
      }
    }
  });
  // Vista central para Monitoreo y Correctivo Inicio, Periódica y Cese; cada reporte conserva su propia lógica y PDF.
  const reportHost = root.querySelector('[data-dji-monitoreo-host]');
  const years = root.querySelector('.dji-gia__anios');
  if (reportHost && years) {
    const frame = reportHost.querySelector('[data-dji-monitoreo-frame]');
    const download = reportHost.querySelector('[data-dji-monitoreo-pdf]');
    const back = reportHost.querySelector('[data-dji-monitoreo-back]');
    const title = reportHost.querySelector('[data-dji-monitoreo-title]');
    root.addEventListener('click', (event) => {
      const link = event.target.closest('a[data-dji-monitoreo-preview], a[data-dji-correctivo-preview], a[data-dji-isci-preview], a[data-dji-preventivo-preview]');
      if (!link || !root.contains(link)) return;
      if (!frame || !download || !back || !title) return;
      const target = new URL(link.href, window.location.href);
      if (target.origin !== window.location.origin) return;
      const match = /^\/reportes\/([0-9]{4})\/((?:inicio|periodica|cese)-monitoreo|(?:inicio|periodica|cese)-correctivo|inicio-isci|periodica-preventivo)\/vista$/.exec(target.pathname);
      if (!match) return;
      event.preventDefault();
      download.href = target.pathname.replace(/\/vista$/, '.pdf') + target.search;
      const etiquetas = {inicio: 'Inicio', periodica: 'Periódica', cese: 'Cese'};
      const esCorrectivo = match[2].endsWith('-correctivo');
      const esIsci = match[2] === 'inicio-isci';
      const esPreventivo = match[2] === 'periodica-preventivo';
      const clase = esIsci ? 'ISCI' : (esPreventivo ? 'Preventivo' : (esCorrectivo ? 'Correctivo' : 'Monitoreo'));
      const oportunidad = esIsci ? 'Inicio' : etiquetas[match[2].replace(/-(monitoreo|correctivo|preventivo)$/, '')];
      title.textContent = `${clase} · ${oportunidad} · ${match[1]}`;
      reportHost.setAttribute('aria-label', `Vista de ${clase} DJI`);
      frame.setAttribute('title', `Contenido de ${clase} DJI`);
      years.hidden = true;
      reportHost.hidden = false;
      frame.src = target.href;
      // F17 V2: no hacer scrollIntoView: al expandir el iframe desplaza el documento CORE
      // y corta su encabezado institucional. Se conserva la posicion de lectura actual.
    });
    frame.addEventListener('load', () => {
      try {
        const ubicacion = frame.contentWindow.location;
        if (ubicacion.origin !== window.location.origin || !ubicacion.pathname.endsWith('/vista')) return;
        download.href = ubicacion.pathname.replace(/\/vista$/, '.pdf') + ubicacion.search;
      } catch (_) { /* Mantener enlace previamente verificado. */ }
    });
    back.addEventListener('click', () => {
      frame.removeAttribute('src');
      reportHost.hidden = true;
      years.hidden = false;
      years.focus({preventScroll:true});
    });
  }
  // Evitar restauracion local de scroll del iframe en accesos nuevos;
  // la posicion del documento CORE padre se audita por separado.
  if (window.history && 'scrollRestoration' in window.history) window.history.scrollRestoration = 'manual';
  if (window.parent === window) return;
  // El origen del padre lo suministra Laravel desde la configuracion CORE validada.
  // document.referrer cambia a DJI al navegar internamente y nunca es un origen confiable.
  const origin = root.dataset.djiCoreOrigin || '';
  if (!/^https:\/\/[^/]+$/.test(origin)) return;
  let last = 0;
  const update = () => {
    const height = Math.max(root.scrollHeight, root.getBoundingClientRect().height, document.body.scrollHeight);
    const size = Math.ceil(height);
    if (!Number.isFinite(size) || size <= 0 || size === last) return;
    last = size;
    window.parent.postMessage({ type: 'cumplio:dji-panel-height', height: size }, origin);
  };
  window.addEventListener('load', update);
  window.addEventListener('resize', update);
  if (typeof ResizeObserver !== 'undefined') new ResizeObserver(update).observe(root);
  update();
})();
