import {
    BarController,
    BarElement,
    CategoryScale,
    Chart,
    Legend,
    LinearScale,
    LineController,
    LineElement,
    PointElement,
    Tooltip,
} from 'chart.js';

Chart.register(
    BarController,
    BarElement,
    CategoryScale,
    LinearScale,
    LineController,
    LineElement,
    PointElement,
    Tooltip,
    Legend,
);

/**
 * Error frequency chart for the monitoring dashboard.
 *
 * Data is aggregated server-side and injected as window.akErrorChart, so this
 * module never fetches anything and the chart cannot drift from the numbers
 * shown above it.
 */
const canvas = document.getElementById('errorTrendChart');
const data = window.akErrorChart;

if (canvas && data) {
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    new Chart(canvas, {
        type: 'bar',
        data: {
            labels: data.labels,
            datasets: [
                {
                    label: 'بحرانی',
                    data: data.critical,
                    backgroundColor: '#a4342b',
                    stack: 'errors',
                    barThickness: 14,
                },
                {
                    label: 'خطا',
                    data: data.error,
                    backgroundColor: '#c98b52',
                    stack: 'errors',
                    barThickness: 14,
                },
                {
                    label: 'هشدار',
                    data: data.warning,
                    backgroundColor: '#c9a97a',
                    stack: 'errors',
                    barThickness: 14,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: reduced ? false : { duration: 500 },
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: {
                    position: 'bottom',
                    rtl: true,
                    labels: {
                        boxWidth: 10,
                        boxHeight: 10,
                        color: '#6e6e66',
                        font: { size: 10, family: 'Vazirmatn' },
                    },
                },
                tooltip: {
                    rtl: true,
                    callbacks: {
                        label: (ctx) =>
                            `${ctx.dataset.label}: ${new Intl.NumberFormat('fa-IR').format(ctx.parsed.y)}`,
                    },
                },
            },
            scales: {
                x: {
                    stacked: true,
                    grid: { display: false },
                    ticks: { color: '#96968c', font: { size: 9 } },
                },
                y: {
                    stacked: true,
                    beginAtZero: true,
                    ticks: { precision: 0, color: '#96968c', font: { size: 9 } },
                    grid: { color: 'rgba(228, 224, 214, 0.7)' },
                },
            },
        },
    });
}
