import {
    ArcElement,
    BarController,
    BarElement,
    CategoryScale,
    Chart,
    PieController,
    Legend,
    LineController,
    LineElement,
    LinearScale,
    PointElement,
    Tooltip,
} from 'chart.js';

Chart.register(
    ArcElement, BarController, BarElement, CategoryScale, PieController,
    Legend, LineController, LineElement, LinearScale, PointElement, Tooltip,
);

Chart.defaults.font.family = "'Arimo', Arial, sans-serif";
Chart.defaults.font.size = 11;
Chart.defaults.maintainAspectRatio = false;

const porcentajesDentro = {
    id: 'porcentajesDentro',
    afterDatasetsDraw(chart) {
        if (chart.config.type !== 'pie') return;
        const values = chart.data.datasets[0].data.map(Number);
        const total = values.reduce((a, b) => a + b, 0);
        if (!total) return;
        const { ctx } = chart;
        const meta = chart.getDatasetMeta(0);
        ctx.save();
        ctx.font = '400 12px Arimo, Arial, sans-serif';
        ctx.fillStyle = '#ffffff';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        meta.data.forEach((arc, i) => {
            if (!values[i]) return;
            const pos = arc.tooltipPosition();
            ctx.fillText(`${(values[i] * 100 / total).toFixed(1).replace('.', ',')}%`, pos.x, pos.y);
        });
        ctx.restore();
    },
};
Chart.register(porcentajesDentro);

const nodo = document.getElementById('djibr-dashboard-data');

if (nodo) {
    const datos = JSON.parse(nodo.textContent);

    const constructores = {
        programacionAnual: () => ({
            type: 'bar',
            data: {
                labels: datos.programacionAnual.labels,
                datasets: [
                    { type: 'bar', label: 'Presentado en plazo', data: datos.programacionAnual.presentado, backgroundColor: datos.colores.estado.PRESENTADO, order: 2 },
                    { type: 'bar', label: 'Presentación tardía', data: datos.programacionAnual.tardia, backgroundColor: datos.colores.estado.PRESENTACION_TARDIA, order: 2 },
                    { type: 'line', label: 'Programado', data: datos.programacionAnual.programado, borderColor: '#0070c0', backgroundColor: '#0070c0', pointRadius: 4, tension: 0.18, order: 1 },
                ],
            },
            options: {
                scales: { x: { grid: { display: false } }, y: { beginAtZero: true, ticks: { display: false }, grid: { display: false }, border: { display: false } } },
                plugins: { legend: { position: 'top' } },
            },
        }),

        apiladas: () => ({
            type: 'bar',
            data: {
                labels: datos.apiladas.labels,
                datasets: datos.apiladas.datasets.map((d) => ({ label: d.label, data: d.data, backgroundColor: d.color })),
            },
            options: {
                scales: { x: { stacked: true }, y: { stacked: true, beginAtZero: true } },
                plugins: { legend: { position: 'bottom' } },
            },
        }),

        dona: () => ({
            type: 'pie',
            data: {
                labels: datos.dona.labels,
                datasets: [{ data: datos.dona.data, backgroundColor: datos.dona.colores }],
            },
            options: { plugins: { legend: { position: 'bottom' } } },
        })

    };

    document.querySelectorAll('canvas[data-grafico]').forEach((canvas) => {
        const construir = constructores[canvas.dataset.grafico];

        if (construir) {
            new Chart(canvas, construir());
        }
    });
}
