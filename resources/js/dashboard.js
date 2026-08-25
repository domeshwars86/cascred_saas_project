import { Chart, ArcElement, BarElement, CategoryScale, DoughnutController, BarController, Legend, LinearScale, Tooltip } from 'chart.js';

// Only the pieces this page actually renders (a doughnut + a bar chart) are
// registered, not chart.js/auto's whole catalogue - keeps this entry point's
// bundle small since it's loaded only on the dashboard (see dashboard.blade.php
// and vite.config.js's second input entry).
Chart.register(ArcElement, BarElement, CategoryScale, DoughnutController, BarController, Legend, LinearScale, Tooltip);

const CC_CHART_COLORS = {
    pending: '#f59e0b',
    approved: '#06b6d4',
    rejected: '#ef4444',
    disbursed: '#10b981',
    closed: '#94a3b8',
};

document.addEventListener('DOMContentLoaded', () => {
    const dataEl = document.getElementById('cc-dashboard-data');
    if (!dataEl) {
        return;
    }

    const data = JSON.parse(dataEl.textContent);

    const statusCanvas = document.getElementById('ccLoanStatusChart');
    if (statusCanvas) {
        const labels = Object.keys(data.loanStatusBreakdown);
        new Chart(statusCanvas, {
            type: 'doughnut',
            data: {
                labels: labels.map((label) => label.charAt(0).toUpperCase() + label.slice(1)),
                datasets: [{
                    data: Object.values(data.loanStatusBreakdown),
                    backgroundColor: labels.map((label) => CC_CHART_COLORS[label] ?? '#818cf8'),
                    borderWidth: 0,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { color: '#a8b3c7', boxWidth: 10, padding: 12 } },
                },
            },
        });
    }

    const trendCanvas = document.getElementById('ccCollectionsTrendChart');
    if (trendCanvas) {
        new Chart(trendCanvas, {
            type: 'bar',
            data: {
                labels: Object.keys(data.collectionsTrend),
                datasets: [{
                    label: 'Collections',
                    data: Object.values(data.collectionsTrend).map(Number),
                    backgroundColor: '#6366f1',
                    borderRadius: 4,
                    maxBarThickness: 36,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { display: false }, ticks: { color: '#a8b3c7' } },
                    y: { grid: { color: 'rgba(255,255,255,0.06)' }, ticks: { color: '#a8b3c7' }, beginAtZero: true },
                },
            },
        });
    }
});
