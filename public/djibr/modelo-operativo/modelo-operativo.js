(function () {
    'use strict';

    const runtime = document.getElementById('djibrMoRuntime');
    if (!runtime) return;
    const csrf = runtime.dataset.csrfToken;
    const baseUrl = runtime.dataset.endpoint;

    const modal = document.getElementById('djibrMoModal');
    const deleteModal = document.getElementById('djibrMoDeleteModal');
    const createBtn = document.getElementById('djibrMoCreate');
    const closeBtn = document.getElementById('djibrMoClose');
    const saveTop = document.getElementById('djibrMoSaveTop');
    const addPeriodoBtn = document.getElementById('djibrMoAddPeriodo');
    const cancelPeriodoEditBtn = document.getElementById('djibrMoCancelPeriodoEdit');
    const periodActions = document.getElementById('djibrMoPeriodActions');
    const tableBody = document.getElementById('djibrMoTableBody');
    const periodosBody = document.getElementById('djibrMoPeriodosBody');
    const pageMessage = document.getElementById('djibrMoPageMessage');
    const modalMessage = document.getElementById('djibrMoMessage');

    const idInput = document.getElementById('djibrMoId');
    const denominacion = document.getElementById('djibrMoDenominacion');
    const tipoEntidad = document.getElementById('djibrMoTipoEntidad');
    const nivelGobierno = document.getElementById('djibrMoNivelGobierno');
    const anio = document.getElementById('djibrMoAnio');
    const fechaInicio = document.getElementById('djibrMoFechaInicio');
    const fechaFin = document.getElementById('djibrMoFechaFin');

    const deleteName = document.getElementById('djibrMoDeleteName');
    const deleteCancel = document.getElementById('djibrMoDeleteCancel');
    const deleteConfirm = document.getElementById('djibrMoDeleteConfirm');


    /* Calendario visual en español. Las entradas ISO originales se mantienen para el CRUD. */
    const calendar = document.getElementById('djibrMoCalendar');
    const calPrev = document.getElementById('djibrMoCalPrev');
    const calNext = document.getElementById('djibrMoCalNext');
    const calMonth = document.getElementById('djibrMoCalMonth');
    const calYear = document.getElementById('djibrMoCalYear');
    const calGrid = document.getElementById('djibrMoCalGrid');
    const calToday = document.getElementById('djibrMoCalToday');
    const calClear = document.getElementById('djibrMoCalClear');
    const dateButtons = Array.from(document.querySelectorAll('[data-djibr-date]'));
    const monthsEs = ['Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
    let activeDateButton = null;
    let calendarCursor = new Date(new Date().getFullYear(), new Date().getMonth(), 1);
    let calendarFocusDate = null;

    function pad2(value) { return String(value).padStart(2, '0'); }
    function toIso(date) { return date.getFullYear() + '-' + pad2(date.getMonth() + 1) + '-' + pad2(date.getDate()); }
    function fromIso(iso) {
        if (!/^\d{4}-\d{2}-\d{2}$/.test(String(iso || ''))) return null;
        const [year, month, day] = iso.split('-').map(Number);
        const date = new Date(year, month - 1, day);
        return date.getFullYear() === year && date.getMonth() === month - 1 && date.getDate() === day ? date : null;
    }
    function displayDate(iso) {
        const date = fromIso(iso);
        return date ? pad2(date.getDate()) + '/' + pad2(date.getMonth() + 1) + '/' + date.getFullYear() : 'dd/mm/aaaa';
    }
    function syncDateDisplay() {
        dateButtons.forEach((btn) => {
            const input = document.getElementById(btn.dataset.djibrDate);
            const present = Boolean(fromIso(input.value));
            btn.querySelector('.djibr-mo-date-text').textContent = displayDate(input.value);
            btn.classList.toggle('has-value', present);
        });
    }
    monthsEs.forEach((name, index) => calMonth.add(new Option(name, String(index))));
    for (let y = 2000; y <= 2100; y++) calYear.add(new Option(String(y), String(y)));

    function placeCalendar() {
        if (!activeDateButton || calendar.hidden) return;
        const rect = activeDateButton.getBoundingClientRect();
        const width = calendar.offsetWidth;
        const height = calendar.offsetHeight;
        const left = Math.max(12, Math.min(rect.left, window.innerWidth - width - 12));
        const top = (window.innerHeight - rect.bottom >= height + 12 || rect.top < height + 12)
            ? Math.min(window.innerHeight - height - 12, rect.bottom + 6)
            : rect.top - height - 6;
        calendar.style.left = left + 'px';
        calendar.style.top = Math.max(12, top) + 'px';
    }
    function paintCalendar(focusIso = null) {
        const month = calendarCursor.getMonth();
        const year = calendarCursor.getFullYear();
        calMonth.value = String(month);
        calYear.value = String(year);
        calPrev.disabled = year === 2000 && month === 0;
        calNext.disabled = year === 2100 && month === 11;
        calGrid.replaceChildren();
        const mondayOffset = (new Date(year, month, 1).getDay() + 6) % 7;
        const first = new Date(year, month, 1 - mondayOffset);
        const selectedIso = activeDateButton ? document.getElementById(activeDateButton.dataset.djibrDate).value : '';
        const todayIso = toIso(new Date());
        const preferred = focusIso || selectedIso || toIso(new Date(year, month, 1));
        for (let i = 0; i < 42; i++) {
            const date = new Date(first.getFullYear(), first.getMonth(), first.getDate() + i);
            const iso = toIso(date);
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'djibr-mo-calendar-day';
            btn.textContent = date.getDate();
            btn.dataset.iso = iso;
            btn.setAttribute('role', 'gridcell');
            btn.setAttribute('aria-label', new Intl.DateTimeFormat('es-PE', {dateStyle:'full'}).format(date));
            if (date.getMonth() !== month) btn.classList.add('is-outside');
            if (iso === todayIso) btn.classList.add('is-today');
            if (iso === selectedIso) { btn.classList.add('is-selected'); btn.setAttribute('aria-selected', 'true'); }
            btn.tabIndex = iso === preferred ? 0 : -1;
            btn.disabled = date.getFullYear() < 2000 || date.getFullYear() > 2100;
            calGrid.appendChild(btn);
        }
        placeCalendar();
    }
    function closeCalendar(restoreFocus = false) {
        const previous = activeDateButton;
        if (previous) previous.setAttribute('aria-expanded', 'false');
        calendar.hidden = true;
        activeDateButton = null;
        if (restoreFocus && previous) previous.focus();
    }
    function openCalendar(button) {
        if (activeDateButton === button && !calendar.hidden) { closeCalendar(true); return; }
        closeCalendar();
        activeDateButton = button;
        button.setAttribute('aria-expanded', 'true');
        const selected = fromIso(document.getElementById(button.dataset.djibrDate).value);
        const year = Number(anio.value);
        const base = selected || (year >= 2000 && year <= 2100 ? new Date(year, 0, 1) : new Date());
        calendarCursor = new Date(base.getFullYear(), base.getMonth(), 1);
        calendarFocusDate = toIso(base);
        calendar.hidden = false;
        paintCalendar(calendarFocusDate);
        placeCalendar();
        const focused = Array.from(calGrid.querySelectorAll('[data-iso]')).find(el => el.dataset.iso === calendarFocusDate);
        if (focused) focused.focus(); else calMonth.focus();
    }
    function pickCalendarDate(iso) {
        if (!activeDateButton) return;
        const input = document.getElementById(activeDateButton.dataset.djibrDate);
        input.value = iso;
        input.dispatchEvent(new Event('change', {bubbles: true}));
        syncDateDisplay();
        closeCalendar(true);
    }
    dateButtons.forEach((btn) => btn.addEventListener('click', () => openCalendar(btn)));
    calPrev.addEventListener('click', () => { calendarCursor = new Date(calendarCursor.getFullYear(), calendarCursor.getMonth() - 1, 1); paintCalendar(); });
    calNext.addEventListener('click', () => { calendarCursor = new Date(calendarCursor.getFullYear(), calendarCursor.getMonth() + 1, 1); paintCalendar(); });
    calMonth.addEventListener('change', () => { calendarCursor = new Date(Number(calYear.value), Number(calMonth.value), 1); paintCalendar(); });
    calYear.addEventListener('change', () => { calendarCursor = new Date(Number(calYear.value), Number(calMonth.value), 1); paintCalendar(); });
    calGrid.addEventListener('click', (event) => {
        const day = event.target.closest('[data-iso]');
        if (day && !day.disabled) pickCalendarDate(day.dataset.iso);
    });
    calGrid.addEventListener('keydown', (event) => {
        const btn = event.target.closest('[data-iso]');
        if (!btn) return;
        const date = fromIso(btn.dataset.iso);
        if (!date) return;
        let delta = 0;
        switch (event.key) {
            case 'ArrowLeft': delta = -1; break;
            case 'ArrowRight': delta = 1; break;
            case 'ArrowUp': delta = -7; break;
            case 'ArrowDown': delta = 7; break;
            case 'Home': delta = -((date.getDay() + 6) % 7); break;
            case 'End': delta = 6 - ((date.getDay() + 6) % 7); break;
            case 'PageUp': delta = -30; break;
            case 'PageDown': delta = 30; break;
            default: return;
        }
        event.preventDefault();
        const next = new Date(date.getFullYear(), date.getMonth(), date.getDate() + delta);
        if (next.getFullYear() < 2000 || next.getFullYear() > 2100) return;
        calendarCursor = new Date(next.getFullYear(), next.getMonth(), 1);
        calendarFocusDate = toIso(next);
        paintCalendar(calendarFocusDate);
        const dayButton = Array.from(calGrid.querySelectorAll('[data-iso]')).find(el => el.dataset.iso === calendarFocusDate);
        if (dayButton) dayButton.focus();
    });
    calToday.addEventListener('click', () => pickCalendarDate(toIso(new Date())));
    calClear.addEventListener('click', () => pickCalendarDate(''));
    document.addEventListener('pointerdown', (event) => {
        if (!calendar.hidden && !calendar.contains(event.target) && !dateButtons.some(btn => btn.contains(event.target))) closeCalendar();
    });
    window.addEventListener('resize', placeCalendar);
    document.addEventListener('scroll', placeCalendar, true);
    syncDateDisplay();

    let periodos = [];
    let editingPeriodoIndex = null;
    let deleteId = null;

    function showMessage(element, text, type) {
        element.textContent = text || '';
        element.className = 'djibr-mo-message ' + (text ? 'show ' + (type || 'ok') : '');
    }

    function isValid() {
        const ok = Boolean(
            denominacion.value.trim() &&
            tipoEntidad.value &&
            nivelGobierno.value &&
            periodos.length
        );
        saveTop.disabled = !ok;
        return ok;
    }

    function resetPeriodoForm() {
        editingPeriodoIndex = null;
        anio.value = new Date().getFullYear();
        fechaInicio.value = '';
        fechaFin.value = '';
        syncDateDisplay();
        closeCalendar();
        addPeriodoBtn.textContent = 'Agregar';
        cancelPeriodoEditBtn.hidden = true;
        periodActions.classList.remove('is-editing');
    }

    function startPeriodoEdit(index) {
        const periodo = periodos[index];
        if (!periodo) return;

        editingPeriodoIndex = index;
        anio.value = Number(periodo.anio);
        fechaInicio.value = periodo.fecha_inicio;
        fechaFin.value = periodo.fecha_fin;
        syncDateDisplay();

        addPeriodoBtn.textContent = 'Actualizar';
        cancelPeriodoEditBtn.hidden = false;
        periodActions.classList.add('is-editing');

        showMessage(modalMessage, 'Periodo cargado para edición.', 'ok');
        anio.focus();
    }

    function validatePeriodoInput() {
        const year = Number(anio.value);
        const start = fechaInicio.value;
        const end = fechaFin.value;

        if (!year || !start || !end) {
            showMessage(modalMessage, 'Complete año, fecha de inicio y fecha de fin.', 'error');
            return null;
        }

        if (end < start) {
            showMessage(modalMessage, 'La fecha de fin no puede ser menor que la fecha de inicio.', 'error');
            return null;
        }

        const duplicatedYear = periodos.some((periodo, index) => (
            Number(periodo.anio) === year && index !== editingPeriodoIndex
        ));

        if (duplicatedYear) {
            showMessage(modalMessage, 'El año ' + year + ' ya existe en este modelo operativo.', 'error');
            return null;
        }

        return { anio: year, fecha_inicio: start, fecha_fin: end };
    }

    function savePeriodo() {
        const payload = validatePeriodoInput();
        if (!payload) return;

        if (editingPeriodoIndex === null) {
            periodos.push(payload);
            showMessage(modalMessage, 'Periodo agregado.', 'ok');
        } else {
            periodos[editingPeriodoIndex] = payload;
            showMessage(modalMessage, 'Periodo actualizado.', 'ok');
        }

        resetPeriodoForm();
        renderPeriodos();
    }

    function renderPeriodos() {
        periodosBody.innerHTML = '';

        if (!periodos.length) {
            periodosBody.innerHTML = '<tr><td colspan="5" class="djibr-mo-empty">Agregue al menos un periodo.</td></tr>';
            isValid();
            return;
        }

        const ordered = periodos
            .map((periodo, index) => ({ periodo, index }))
            .sort((a, b) => Number(b.periodo.anio) - Number(a.periodo.anio));

        ordered.forEach(({ periodo, index }, position) => {
            const row = document.createElement('tr');
            if (index === editingPeriodoIndex) row.classList.add('djibr-mo-period-row-editing');

            row.innerHTML = `
                <td class="col-id"><div class="djibr-mo-id">${String(position + 1).padStart(2, '0')}</div></td>
                <td class="djibr-mo-period-cell">${periodo.anio}</td>
                <td class="djibr-mo-period-cell">${displayDate(periodo.fecha_inicio)}</td>
                <td class="djibr-mo-period-cell">${displayDate(periodo.fecha_fin)}</td>
                <td class="col-actions">
                    <div class="djibr-mo-actions">
                        <button type="button" class="djibr-mo-icon" data-period-action="edit" data-period-index="${index}" title="Editar periodo" aria-label="Editar periodo">✎</button>
                        <button type="button" class="djibr-mo-icon djibr-mo-icon--danger" data-period-action="remove" data-period-index="${index}" title="Retirar periodo" aria-label="Retirar periodo">×</button>
                    </div>
                </td>
            `;
            periodosBody.appendChild(row);
        });

        isValid();
    }

    function openModal(model) {
        document.getElementById('djibrMoForm').reset();
        periodos = [];
        editingPeriodoIndex = null;
        idInput.value = '';
        showMessage(modalMessage, '', 'ok');

        document.getElementById('djibrMoModalTitle').textContent =
            model ? 'Editar Modelo Operativo' : 'Crear Modelo Operativo';

        if (model) {
            idInput.value = model.id;
            denominacion.value = model.denominacion || '';
            tipoEntidad.value = model.tipo_entidad || '';
            nivelGobierno.value = model.nivel_gobierno || '';

            periodos = Array.isArray(model.periodos)
                ? model.periodos.map((periodo) => ({
                    anio: Number(periodo.anio),
                    fecha_inicio: String(periodo.fecha_inicio).slice(0,10),
                    fecha_fin: String(periodo.fecha_fin).slice(0,10)
                }))
                : [];
        }

        resetPeriodoForm();
        renderPeriodos();
        modal.hidden = false;
        setTimeout(() => denominacion.focus(), 30);
    }

    function closeModal() {
        resetPeriodoForm();
        closeCalendar();
        modal.hidden = true;
    }

    async function saveModel() {
        if (!isValid()) return;

        if (editingPeriodoIndex !== null) {
            showMessage(modalMessage, 'Hay un periodo en edición. Actualícelo o cancele la edición antes de guardar el modelo.', 'error');
            return;
        }

        const modelId = idInput.value;
        const url = modelId ? `${baseUrl}/${modelId}` : baseUrl;
        const method = modelId ? 'PUT' : 'POST';

        saveTop.disabled = true;

        try {
            const response = await fetch(url, {
                method,
                headers: {
                    'X-CSRF-TOKEN': csrf,
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    denominacion: denominacion.value.trim(),
                    tipo_entidad: tipoEntidad.value,
                    nivel_gobierno: nivelGobierno.value,
                    periodos
                })
            });

            const data = await response.json();

            if (!response.ok || !data.ok) {
                let message = data.message || 'No se pudo guardar el modelo operativo.';
                if (data.errors) message = Object.values(data.errors).flat().join(' ');
                showMessage(modalMessage, message, 'error');
                isValid();
                return;
            }

            if (data.sync_core && data.sync_core.ok === false) {
                showMessage(pageMessage, data.sync_core.message || 'Modelo guardado en DJIBR; publicación CORE pendiente.', 'error');
            }

            closeModal();
            window.location.reload();
        } catch (error) {
            showMessage(modalMessage, 'No se pudo guardar el modelo operativo.', 'error');
            isValid();
        }
    }

    function requestDelete(model) {
        deleteId = model.id;
        deleteName.textContent = model.denominacion || ('ID ' + model.id);
        deleteModal.hidden = false;
    }

    async function confirmDelete() {
        if (!deleteId) return;
        deleteConfirm.disabled = true;

        try {
            const response = await fetch(`${baseUrl}/${deleteId}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': csrf,
                    'Accept': 'application/json'
                }
            });

            const data = await response.json();

            if (!response.ok || !data.ok) {
                deleteModal.hidden = true;
                showMessage(pageMessage, data.message || 'No se pudo eliminar el modelo operativo.', 'error');
                return;
            }

            window.location.reload();
        } catch (error) {
            deleteModal.hidden = true;
            showMessage(pageMessage, 'No se pudo eliminar el modelo operativo.', 'error');
        } finally {
            deleteConfirm.disabled = false;
            deleteId = null;
        }
    }

    createBtn.addEventListener('click', () => openModal(null));
    closeBtn.addEventListener('click', closeModal);
    saveTop.addEventListener('click', saveModel);
    addPeriodoBtn.addEventListener('click', savePeriodo);

    cancelPeriodoEditBtn.addEventListener('click', () => {
        resetPeriodoForm();
        showMessage(modalMessage, 'Edición de periodo cancelada.', 'ok');
        renderPeriodos();
    });

    [denominacion, tipoEntidad, nivelGobierno].forEach((element) => {
        element.addEventListener('input', isValid);
        element.addEventListener('change', isValid);
    });

    periodosBody.addEventListener('click', (event) => {
        const button = event.target.closest('[data-period-action]');
        if (!button) return;

        const index = Number(button.dataset.periodIndex);
        if (!Number.isInteger(index) || !periodos[index]) return;

        if (button.dataset.periodAction === 'edit') {
            startPeriodoEdit(index);
            renderPeriodos();
            return;
        }

        if (button.dataset.periodAction === 'remove') {
            periodos.splice(index, 1);

            if (editingPeriodoIndex === index) {
                resetPeriodoForm();
            } else if (editingPeriodoIndex !== null && index < editingPeriodoIndex) {
                editingPeriodoIndex -= 1;
            }

            showMessage(modalMessage, 'Periodo retirado del modelo.', 'ok');
            renderPeriodos();
        }
    });

    tableBody.addEventListener('click', (event) => {
        const button = event.target.closest('[data-action]');
        if (!button) return;

        const row = button.closest('tr[data-model-id]');
        if (!row) return;

        const model = JSON.parse(row.getAttribute('data-model'));

        if (button.dataset.action === 'edit') {
            openModal(model);
            return;
        }

        if (button.dataset.action === 'delete') {
            requestDelete(model);
        }
    });

    deleteCancel.addEventListener('click', () => {
        deleteId = null;
        deleteModal.hidden = true;
    });

    deleteConfirm.addEventListener('click', confirmDelete);

    modal.addEventListener('click', (event) => {
        if (event.target === modal) closeModal();
    });

    deleteModal.addEventListener('click', (event) => {
        if (event.target === deleteModal) {
            deleteId = null;
            deleteModal.hidden = true;
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        if (!calendar.hidden) { event.stopImmediatePropagation(); closeCalendar(true); return; }
        if (!modal.hidden) closeModal();
        if (!deleteModal.hidden) {
            deleteId = null;
            deleteModal.hidden = true;
        }
    });
})();
