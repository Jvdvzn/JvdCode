import {
    CategoryScale,
    Chart,
    Filler,
    LineController,
    LineElement,
    LinearScale,
    PointElement,
    Tooltip,
} from 'chart.js';

Chart.register(LineController, LineElement, PointElement, LinearScale, CategoryScale, Filler, Tooltip);

/**
 * Dashboard revenue trend.
 *
 * Data arrives through `window.akChartData` because it is rendered per request
 * by Blade; the module itself never fetches anything.
 */
const canvas = document.getElementById('revenueChart');
const data = window.akChartData;

if (canvas && data) {
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    new Chart(canvas, {
        type: 'line',
        data: {
            labels: data.labels,
            datasets: [
                {
                    data: data.values,
                    borderColor: '#8c6b41',
                    backgroundColor: 'rgba(140, 107, 65, 0.08)',
                    borderWidth: 1.5,
                    pointRadius: 0,
                    pointHoverRadius: 3,
                    fill: true,
                    tension: 0.35,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: reduced ? false : { duration: 600 },
            plugins: {
                legend: { display: false },
                tooltip: {
                    rtl: true,
                    callbacks: {
                        label: (ctx) =>
                            `${new Intl.NumberFormat('fa-IR').format(ctx.parsed.y)} تومان`,
                    },
                },
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { maxTicksLimit: 8, color: '#96968c', font: { size: 10 } },
                },
                y: {
                    beginAtZero: true,
                    grid: { color: '#ece7dc' },
                    ticks: {
                        color: '#96968c',
                        font: { size: 10 },
                        callback: (value) =>
                            new Intl.NumberFormat('fa-IR', { notation: 'compact' }).format(value),
                    },
                },
            },
        },
    });
}
