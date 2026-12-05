/* DJIBR Feriados Nacionales - interacciones locales sin JavaScript inline (CSP). */
(() => {
  'use strict';
  // Modal nativo: sin estilos ni eventos inline, compatible con CSP.
  const dialog = document.getElementById('djibrFnCreateDialog');
  const open = document.getElementById('djibrFnOpenModal');
  if (dialog && open) {
    open.addEventListener('click', () => {
      if (typeof dialog.showModal === 'function') dialog.showModal();
      else dialog.setAttribute('open', '');
    });
    dialog.querySelectorAll('[data-close-dialog]').forEach(button => {
      button.addEventListener('click', () => dialog.close ? dialog.close() : dialog.removeAttribute('open'));
    });
    dialog.addEventListener('click', event => {
      if (event.target === dialog) dialog.close();
    });
  }
  const createForm = document.getElementById('djibrFnCreateForm');
  const create = document.getElementById('djibrFnOpenYear');
  if (createForm && create) createForm.addEventListener('submit', event => {
    event.preventDefault();
    const input = document.getElementById('djibrFnSelectedYear');
    if (!input || !input.checkValidity()) { input?.reportValidity(); return; }
    const year = Number(input.value);
    if (!Number.isInteger(year) || year < 2000 || year > 2100) return;
    window.location.assign(create.dataset.base.replace(/\/$/, '') + '/' + year);
  });
  // Fechas dd/mm/aaaa: el usuario escribe solo digitos; se insertan las barras.
  const formatDateDigits = value => {
    const digits = String(value || '').replace(/\D/g, '').slice(0, 8);
    return [digits.slice(0, 2), digits.slice(2, 4), digits.slice(4, 8)].filter(Boolean).join('/');
  };
  document.querySelectorAll('[data-djibr-date-mask]').forEach(input => {
    input.addEventListener('input', () => {
      const start = input.selectionStart ?? input.value.length;
      const digitsBefore = input.value.slice(0, start).replace(/\D/g, '').length;
      const formatted = formatDateDigits(input.value);
      input.value = formatted;
      let position = 0;
      let count = 0;
      while (position < formatted.length && count < digitsBefore) {
        if (/\d/.test(formatted[position])) count++;
        position++;
      }
      if (digitsBefore === 2 || digitsBefore === 4) {
        if (formatted[position] === '/') position++;
      }
      input.setSelectionRange(position, position);
    });
    input.addEventListener('blur', () => { input.value = formatDateDigits(input.value); });
  });

  // Un solo modal fuera de la tabla: no altera el ancho de las columnas.
  const editDialog = document.getElementById('djibrFnEditDialog');
  const editForm = document.getElementById('djibrFnEditForm');
  if (editDialog && editForm) {
    document.querySelectorAll('[data-djibr-edit-open]').forEach(button => {
      button.addEventListener('click', () => {
        const action = button.getAttribute('data-action');
        if (!action) return;
        editForm.setAttribute('action', action);
        document.getElementById('djibrFnEditFecha').value = button.getAttribute('data-fecha') || '';
        document.getElementById('djibrFnEditMotivo').value = button.getAttribute('data-motivo') || '';
        if (typeof editDialog.showModal === 'function') editDialog.showModal();
        else editDialog.setAttribute('open', '');
        document.getElementById('djibrFnEditFecha').focus();
      });
    });
    editDialog.querySelectorAll('[data-close-edit-dialog]').forEach(button => {
      button.addEventListener('click', () => {
        if (typeof editDialog.close === 'function') editDialog.close();
        else editDialog.removeAttribute('open');
      });
    });
    editDialog.addEventListener('click', event => {
      if (event.target === editDialog) editDialog.close();
    });
  }
  document.querySelectorAll('.djibr-fn-delete-form').forEach(form => {
    form.addEventListener('submit', event => {
      if (!window.confirm('¿Eliminar este feriado nacional? Puede modificar cálculos históricos.')) event.preventDefault();
    });
  });
})();
