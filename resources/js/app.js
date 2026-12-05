import Alpine from '@alpinejs/csp';
import './panel-zoom';

// Build CSP de Alpine: los componentes se registran con Alpine.data() y en los atributos
// solo van nombres de propiedades y métodos (PLAN §3.2).
Alpine.data('selectorPeriodo', () => ({
    // Al cambiar Año o Mes se envía el formulario GET.
    enviar() {
        this.$root.requestSubmit();
    },
}));

// Modal "Cargar reporte de la Contraloría" (PLAN §9.3). Los datos llegan por atributos data-* del contenedor.
Alpine.data('modalCarga', () => ({
    abierto: false,
    modo: 'crear', // crear | editar
    mes: '',
    mesOriginal: '',
    cargaId: '',
    archivo: '',
    confirmado: false,
    mesesNombres: [],
    mesesConCarga: [],
    mesHoy: '',
    accionBase: '',
    resultado: '', // lo que dejó el servidor al abrir: resumen | errores | vacío

    init() {
        const d = this.$el.dataset;

        this.mesesNombres = (d.meses || '').split(',');
        this.mesesConCarga = (d.mesesConCarga || '').split(',').filter(Boolean).map(Number);
        this.mesHoy = d.mesHoy;
        this.mes = d.mesHoy;
        this.accionBase = d.accion;
        this.abierto = d.abierto === '1';
        this.resultado = d.resultado || '';
    },

    abrirCargar(evento) {
        this.modo = 'crear';
        this.cargaId = '';
        this.mesOriginal = '';
        this.mes = evento.currentTarget.dataset.mes || this.mesHoy;
        this.reiniciar();
    },

    abrirEditar(evento) {
        const d = evento.currentTarget.dataset;

        this.modo = 'editar';
        this.cargaId = d.carga;
        this.mesOriginal = d.mes;
        this.mes = d.mes;
        this.reiniciar();
    },

    reiniciar() {
        this.resultado = '';
        this.archivo = '';
        this.confirmado = false;
        this.abierto = true;
    },

    cerrar() {
        this.abierto = false;
    },

    elegirArchivo(evento) {
        const archivos = evento.target.files;

        this.archivo = archivos && archivos.length ? archivos[0].name : '';
    },

    get verResumen() {
        return this.resultado === 'resumen';
    },

    get verErrores() {
        return this.resultado === 'errores';
    },

    // Tras una carga lograda solo se muestra el resumen; con errores el formulario sigue para reintentar.
    get verFormulario() {
        return this.resultado !== 'resumen';
    },

    get textoCerrar() {
        return this.verResumen ? 'Cerrar' : 'Cancelar';
    },

    get titulo() {
        return this.modo === 'editar' ? 'Editar carga' : 'Cargar reporte de la Contraloría';
    },

    get accion() {
        return this.modo === 'editar' ? `${this.accionBase}/${this.cargaId}` : this.accionBase;
    },

    get metodo() {
        return this.modo === 'editar' ? 'PUT' : 'POST';
    },

    // Reemplaza si el mes elegido ya tiene una carga distinta de la que se edita.
    get reemplaza() {
        const mes = Number(this.mes);

        return this.mesesConCarga.includes(mes) && !(this.modo === 'editar' && mes === Number(this.mesOriginal));
    },

    get valorReemplazar() {
        return this.reemplaza && this.confirmado ? '1' : '0';
    },

    get mensajeReemplazo() {
        return `Ya existe una carga para ${this.mesesNombres[Number(this.mes) - 1]}. Si continúas, se reemplazará.`;
    },

    // En edición el archivo es opcional (solo se cambia el mes).
    get puedeEnviar() {
        return (this.modo === 'editar' || this.archivo !== '') && (!this.reemplaza || this.confirmado);
    },
}));

// Pide confirmación antes de enviar (eliminar carga o feriado).
Alpine.data('confirmarEnvio', () => ({
    confirmar(evento) {
        if (!window.confirm(this.$el.dataset.mensaje)) {
            evento.preventDefault();
        }
    },
}));

// Un solo formulario sirve para agregar y para editar un feriado de la entidad.
Alpine.data('formularioFeriado', () => ({
    accionBase: '',
    id: '',
    fecha: '',
    tipo: 'Nacional',
    motivo: '',

    init() {
        this.accionBase = this.$el.dataset.accion;
    },

    editar(evento) {
        const d = evento.currentTarget.dataset;

        this.id = d.id;
        this.fecha = d.fecha;
        this.tipo = d.tipo;
        this.motivo = d.motivo;
    },

    cancelar() {
        this.id = '';
        this.fecha = '';
        this.tipo = 'Nacional';
        this.motivo = '';
    },

    get editando() {
        return this.id !== '';
    },

    get accion() {
        return this.editando ? `${this.accionBase}/${this.id}` : this.accionBase;
    },

    get metodo() {
        return this.editando ? 'PUT' : 'POST';
    },

    get textoBoton() {
        return this.editando ? 'Guardar cambios' : 'Agregar';
    },
}));

// DJIBR / Data acumulada: aplicar los filtros de chips en cuanto cambian.
// Delegacion en document evita atributos inline y respeta la CSP del sistema.
// Los parametros GET mantienen las demas selecciones y el boton Buscar sirve para q.
document.addEventListener('change', (event) => {
    const control = event.target;
    if (!(control instanceof HTMLInputElement) || control.type !== 'checkbox') return;
    const form = control.closest('form[data-testid="filtros-acumulada"]');
    if (!(form instanceof HTMLFormElement)) return;
    // Recalcular desde pagina 1 al alterar un filtro.
    const pagina = form.querySelector('input[name="pagina"]');
    if (pagina) pagina.value = '1';
    if (typeof form.requestSubmit === 'function') form.requestSubmit();
    else form.submit();
});

window.Alpine = Alpine;
Alpine.start();
