'use strict';

document.addEventListener('DOMContentLoaded', function () {
    const menuButton = document.querySelector('[data-admin-menu]');
    const sidebar = document.getElementById('admin-sidebar');
    if (menuButton && sidebar) {
        menuButton.addEventListener('click', function (event) {
            event.stopPropagation();
            const open = sidebar.classList.toggle('open');
            menuButton.setAttribute('aria-expanded', String(open));
        });
        document.addEventListener('click', function (event) {
            if (sidebar.classList.contains('open') && !sidebar.contains(event.target)) {
                sidebar.classList.remove('open');
                menuButton.setAttribute('aria-expanded', 'false');
            }
        });
    }
    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(drawCharts);
    } else {
        drawCharts();
    }
});

function drawCharts() {
    const source = document.getElementById('chart-data');
    if (!source || typeof Chart === 'undefined') return;
    const data = JSON.parse(source.textContent);
    const blue = '#0071e3';
    const ink = '#1d1d1f';
    const palette = ['#0071e3', '#03aa49', '#8668ff', '#ed6300', '#00a1b3', '#707070'];
    Chart.defaults.font.family = 'Inter, "Helvetica Neue", Arial, sans-serif';
    Chart.defaults.font.size = 12;
    Chart.defaults.color = '#707070';
    Chart.defaults.borderColor = '#e2e2e5';
    Chart.defaults.maintainAspectRatio = false;
    Chart.defaults.plugins.legend.labels.usePointStyle = true;

    new Chart(document.getElementById('chart-monthly'), {
        data: {
            labels: data.months,
            datasets: [
                { type: 'bar', label: 'Bookings', data: data.bookings, backgroundColor: blue, borderRadius: 10, maxBarThickness: 36, yAxisID: 'y' },
                { type: 'line', label: 'Revenue (GH₵)', data: data.revenue, borderColor: ink, backgroundColor: ink, tension: 0.35, pointRadius: 3, yAxisID: 'y1' }
            ]
        },
        options: {
            interaction: { mode: 'index', intersect: false },
            scales: {
                y: { beginAtZero: true, title: { display: true, text: 'Bookings' }, ticks: { precision: 0 } },
                y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, title: { display: true, text: 'Revenue (GH₵)' } }
            }
        }
    });

    new Chart(document.getElementById('chart-status'), {
        type: 'doughnut',
        data: { labels: data.statuses, datasets: [{ data: data.statusData, backgroundColor: palette, borderWidth: 2, borderColor: '#ffffff' }] },
        options: { plugins: { legend: { position: 'bottom' } }, cutout: '60%' }
    });

    new Chart(document.getElementById('chart-category'), {
        type: 'bar',
        data: { labels: data.categories, datasets: [{ label: 'Revenue (GH₵)', data: data.catRevenue, backgroundColor: palette, borderRadius: 10, maxBarThickness: 28 }] },
        options: { indexAxis: 'y', plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true } } }
    });
}
