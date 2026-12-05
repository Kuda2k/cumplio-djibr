/* CUMPLIÓ DJIBR · F17 V2 · Paginación exclusivamente HTML de reportes.
 * PDF Gotenberg conserva siempre las filas completas. 10 registros por defecto.
 * Compatibilidad: una tabla sin tbody estándar o con celdas fusionadas no se altera.
 */
(() => {
  'use strict';
  const OPCIONES = [10, 25, 50, 100];
  function iniciar() {
    const tablas = document.querySelectorAll('body.pdf table.pdf-tabla');
    tablas.forEach((tabla, indice) => {
      const cuerpo = tabla.tBodies.length === 1 ? tabla.tBodies[0] : null;
      if (!cuerpo || tabla.hasAttribute('data-djibr-paginas')) return;
      const filas = Array.from(cuerpo.rows);
      const datosValidos = filas.every(fila =>
        fila.cells.length > 1 && !fila.classList.contains('pdf-tabla__total') &&
        Array.from(fila.cells).every(celda => celda.colSpan === 1 && celda.rowSpan === 1)
      );
      if (!datosValidos || filas.length === 0) return;
      tabla.setAttribute('data-djibr-paginas', '10');
      const nav = document.createElement('nav');
      nav.className = 'djibr-paginador';
      nav.setAttribute('aria-label', 'Paginación de registros del reporte');
      const resumen = document.createElement('span');
      resumen.setAttribute('aria-live', 'polite');
      const selectorLabel = document.createElement('label');
      selectorLabel.className = 'djibr-paginador__selector';
      selectorLabel.append(document.createTextNode('Registros por página'));
      const selector = document.createElement('select');
      selector.setAttribute('aria-label', 'Registros por página');
      OPCIONES.forEach(cantidad => {
        const opt = document.createElement('option');
        opt.value = String(cantidad);
        opt.textContent = String(cantidad);
        selector.append(opt);
      });
      selector.value = '10';
      selectorLabel.append(selector);
      const controles = document.createElement('div');
      controles.className = 'djibr-paginador__controles';
      nav.append(resumen, selectorLabel, controles);
      tabla.insertAdjacentElement('afterend', nav);
      let cantidad = 10;
      let pagina = 1;
      const puntos = () => {
        const span = document.createElement('span');
        span.className = 'djibr-paginador__puntos';
        span.textContent = '…';
        span.setAttribute('aria-hidden', 'true');
        return span;
      };
      function mostrar(destino) {
        const paginas = Math.max(1, Math.ceil(filas.length / cantidad));
        if (destino < 1 || destino > paginas) return;
        pagina = destino;
        const desde = (pagina - 1) * cantidad;
        filas.forEach((fila, i) => { fila.hidden = i < desde || i >= desde + cantidad; });
        resumen.textContent = `Mostrando ${desde + 1}–${Math.min(desde + cantidad, filas.length)} de ${filas.length} registros`;
        controles.replaceChildren();
        const boton = (texto, destinoBoton, titulo, activo = false) => {
          const b = document.createElement('button');
          b.type = 'button';
          b.textContent = texto;
          b.setAttribute('aria-label', titulo);
          if (activo) b.setAttribute('aria-current', 'page');
          b.disabled = destinoBoton < 1 || destinoBoton > paginas;
          b.addEventListener('click', () => mostrar(destinoBoton));
          return b;
        };
        controles.append(boton('‹', pagina - 1, 'Página anterior'));
        const visibles = new Set([1, paginas]);
        for (let p = Math.max(1, pagina - 2); p <= Math.min(paginas, pagina + 2); p++) visibles.add(p);
        let ultimo = 0;
        [...visibles].sort((a,b) => a-b).forEach(p => {
          if (p > ultimo + 1) controles.append(puntos());
          controles.append(boton(String(p), p, `Ir a página ${p}`, p === pagina));
          ultimo = p;
        });
        controles.append(boton('›', pagina + 1, 'Página siguiente'));
      }
      selector.addEventListener('change', () => {
        const nuevo = Number(selector.value);
        if (!OPCIONES.includes(nuevo)) return;
        cantidad = nuevo;
        pagina = 1;
        mostrar(1);
      });
      mostrar(1);
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', iniciar, {once:true});
  else iniciar();
})();
