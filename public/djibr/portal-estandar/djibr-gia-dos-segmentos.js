/* iframe-height: DJIBR exclusivamente, no manipula estilos de CORE/GIA. */
(() => {
  'use strict';
  const root = document.querySelector('[data-djibr-gia-root]');
  if (!root) return;
  // Solo los indicadores circulares: reemplazar el guion numérico por cero.
  // Las celdas de reportes sin carga permanecen deshabilitadas.
  root.querySelectorAll('.djibr-gia__gauge').forEach((gauge) => {
    const walker = document.createTreeWalker(gauge, NodeFilter.SHOW_TEXT);
    let node;
    while ((node = walker.nextNode())) {
      if (/^[\s]*[—–-][\s]*$/.test(node.nodeValue || '')) {
        node.nodeValue = '0';
      }
    }
  });
  // Vista central para Monitoreo y Correctivo Inicio, Periódica y Cese; cada reporte conserva su propia lógica y PDF.
  const reportHost = root.querySelector('[data-djibr-monitoreo-host]');
  const years = root.querySelector('.djibr-gia__anios');
  if (reportHost && years) {
    const frame = reportHost.querySelector('[data-djibr-monitoreo-frame]');
    const download = reportHost.querySelector('[data-djibr-monitoreo-pdf]');
    const back = reportHost.querySelector('[data-djibr-monitoreo-back]');
    const title = reportHost.querySelector('[data-djibr-monitoreo-title]');
    const loading = reportHost.querySelector('[data-djibr-report-loading]');
    const exportModal = root.querySelector('[data-djibr-pdf-export-overlay]');
    const exportStatus = exportModal?.querySelector('[data-djibr-pdf-export-status]');
    const exportProgress = exportModal?.querySelector('[data-djibr-pdf-export-progress]');
    const exportCancel = exportModal?.querySelector('[data-djibr-pdf-export-cancel]');
    let exportRequest = null;
    let exportCloseHandle = null;
    let activeReportUrl = '';
    function showReportLoading(message, isError = false) {
      if (!loading) return;
      loading.hidden = false;
      loading.textContent = message;
      loading.dataset.error = isError ? '1' : '0';
      reportHost.dataset.cargando = '1';
    }
    function closeReportLoading() {
      if (loading) loading.hidden = true;
      reportHost.dataset.cargando = '0';
    }
    // Patrón ya implementado en GIA SA REP01: estado, cancelación, descarga controlada.
    function exportOverlay(mode, status, progress) {
      if (exportCloseHandle) { clearTimeout(exportCloseHandle); exportCloseHandle = null; }
      if (!exportModal) return;
      exportModal.hidden = mode === 'close';
      exportModal.setAttribute('aria-hidden', String(mode === 'close'));
      document.body.classList.toggle('djibr-gia-report-export-is-open', mode !== 'close');
      exportModal.classList.toggle('is-success', mode === 'success');
      exportModal.classList.toggle('is-error', mode === 'error');
      if (exportStatus && status) exportStatus.textContent = status;
      if (exportProgress && progress) exportProgress.textContent = progress;
      if (mode === 'open') exportCancel?.focus({preventScroll: true});
    }
    function scheduleExportClose(ms) { exportCloseHandle = setTimeout(() => exportOverlay('close'), ms); }
    if (exportCancel) exportCancel.addEventListener('click', () => {
      if (exportRequest) exportRequest.abort(); else exportOverlay('close');
    });
    if (download) download.addEventListener('click', async (event) => {
      if (!exportModal) return;
      const pdfUrl = new URL(download.href, window.location.href);
      if (pdfUrl.origin !== window.location.origin || !/^\/reportes\/[0-9]{4}\/.+\.pdf$/.test(pdfUrl.pathname)) return;
      event.preventDefault();
      if (exportRequest) return;
      const controller = new AbortController();
      exportRequest = controller;
      exportOverlay('open', 'Preparando archivo PDF...', 'Procesando descarga...');
      try {
        const response = await fetch(pdfUrl.href, {credentials: 'same-origin', headers: {Accept: 'application/pdf'}, signal: controller.signal});
        if (!response.ok) throw new Error('HTTP ' + response.status);
        const blob = await response.blob();
        if (!blob.size || !(blob.type || '').includes('pdf')) throw new Error('Respuesta PDF inválida o vacía.');
        if (controller.signal.aborted) return;
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url; link.download = 'DJIBR_' + pdfUrl.pathname.split('/').at(-1);
        link.hidden = true;
        document.body.appendChild(link); link.click(); link.remove();
        setTimeout(() => URL.revokeObjectURL(url), 30000);
        exportOverlay('success', 'Archivo listo', 'Se inició la descarga del PDF.');
        scheduleExportClose(1000);
      } catch (error) {
        exportOverlay('error', error.name === 'AbortError' ? 'Generación cancelada' : 'No se pudo generar el PDF',
          error.name === 'AbortError' ? 'No se descargó ningún archivo.' : String(error.message || 'Error inesperado'));
        scheduleExportClose(error.name === 'AbortError' ? 650 : 3000);
      } finally { exportRequest = null; }
    });
    root.addEventListener('click', (event) => {
      const link = event.target.closest('a[data-djibr-monitoreo-preview], a[data-djibr-correctivo-preview], a[data-djibr-isci-preview], a[data-djibr-seguimiento-preview], a[data-djibr-preventivo-preview]');
      if (!link || !root.contains(link)) return;
      if (!frame || !download || !back || !title) return;
      const target = new URL(link.href, window.location.href);
      if (target.origin !== window.location.origin) return;
      const match = /^\/reportes\/([0-9]{4})\/((?:inicio|periodica|cese)-monitoreo|(?:inicio|periodica|cese)-(?:correctivo|preventivo)|(?:periodica|cese)-seguimiento|inicio-isci)\/vista$/.exec(target.pathname);
      if (!match) return;
      event.preventDefault();
      download.href = target.pathname.replace(/\/vista$/, '.pdf') + target.search;
      const etiquetas = {inicio: 'Inicio', periodica: 'Periódica', cese: 'Cese'};
      const esCorrectivo = match[2].endsWith('-correctivo');
      const esIsci = match[2] === 'inicio-isci';
      const esPreventivo = match[2].endsWith('-preventivo');
      const esSeguimiento = match[2].endsWith('-seguimiento');
      const clase = (esIsci || esSeguimiento) ? 'Seguimiento' : (esPreventivo ? 'Preventivo' : (esCorrectivo ? 'Correctivo' : 'Monitoreo'));
      const oportunidad = esIsci ? 'Inicio' : etiquetas[match[2].replace(/-(monitoreo|correctivo|preventivo|seguimiento)$/, '')];
      title.textContent = `${clase} · ${oportunidad} · ${match[1]}`;
      reportHost.setAttribute('aria-label', `Vista de ${clase} DJIBR`);
      frame.setAttribute('title', `Contenido de ${clase} DJIBR`);
      years.hidden = true;
      reportHost.hidden = false;
      target.searchParams.set('panel', '1');
      activeReportUrl = target.pathname + target.search;
      frame.removeAttribute('src');
      showReportLoading('Cargando reporte seleccionado…');
      // El iframe conserva su propia barra superior en el panel. La vista
      // abierta de forma independiente muestra Volver y Generar PDF.
      frame.src = target.href;
      // F17 V2: no hacer scrollIntoView: al expandir el iframe desplaza el documento CORE
      // y corta su encabezado institucional. Se conserva la posicion de lectura actual.
    });
    frame.addEventListener('load', () => {
      try {
        if (!frame.hasAttribute('src')) return;
        const ubicacion = frame.contentWindow.location;
        if (ubicacion.origin !== window.location.origin || !ubicacion.pathname.endsWith('/vista')) {
          showReportLoading('No se pudo abrir el reporte seleccionado.', true);
          return;
        }
        if (ubicacion.pathname !== new URL(activeReportUrl, window.location.href).pathname) return;
        closeReportLoading();
        const filtrosPdf = new URLSearchParams(ubicacion.search);
        filtrosPdf.delete('panel');
        const queryPdf = filtrosPdf.toString();
        download.href = ubicacion.pathname.replace(/\/vista$/, '.pdf') + (queryPdf ? `?${queryPdf}` : '');
      } catch (_) { showReportLoading('No se pudo verificar el reporte seleccionado.', true); }
    });
    frame.addEventListener('error', () => showReportLoading('Error al cargar el reporte seleccionado.', true));
    back.addEventListener('click', () => {
      frame.removeAttribute('src');
      activeReportUrl = '';
      closeReportLoading();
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
  // document.referrer cambia a DJIBR al navegar internamente y nunca es un origen confiable.
  const origin = root.dataset.djibrCoreOrigin || '';
  if (!/^https:\/\/[^/]+$/.test(origin)) return;
  let last = 0;
  const update = () => {
    const height = Math.max(root.scrollHeight, root.getBoundingClientRect().height, document.body.scrollHeight);
    const size = Math.ceil(height);
    if (!Number.isFinite(size) || size <= 0 || size === last) return;
    last = size;
    window.parent.postMessage({ type: 'cumplio:djibr-panel-height', height: size }, origin);
  };
  window.addEventListener('load', update);
  window.addEventListener('resize', update);
  if (typeof ResizeObserver !== 'undefined') new ResizeObserver(update).observe(root);
  update();
})();
