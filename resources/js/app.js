import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

/**
 * Lightweight chart bootstrap. Charts are opt-in via [data-chart] elements
 * so pages that do not render charts never pay the ApexCharts cost.
 */
document.addEventListener('DOMContentLoaded', () => {
    const nodes = document.querySelectorAll('[data-chart]');

    if (!nodes.length) {
        return;
    }

    import('apexcharts').then(({ default: ApexCharts }) => {
        nodes.forEach((node) => {
            const series = JSON.parse(node.dataset.series || '[]');
            const labels = JSON.parse(node.dataset.labels || '[]');
            const type = node.dataset.chart || 'area';

            const options = {
                chart: {
                    type,
                    height: Number(node.dataset.height || 280),
                    toolbar: { show: false },
                    fontFamily: 'Inter Variable, Inter, sans-serif',
                    animations: { speed: 450 },
                },
                series,
                labels,
                colors: ['#4f46e5', '#10b981', '#f59e0b', '#f43f5e', '#0ea5e9'],
                dataLabels: { enabled: false },
                stroke: { curve: 'smooth', width: 2.5 },
                grid: { borderColor: '#e2e8f0', strokeDashArray: 4 },
                xaxis: {
                    categories: labels,
                    axisBorder: { show: false },
                    axisTicks: { show: false },
                    labels: { style: { colors: '#64748b', fontSize: '12px' } },
                },
                yaxis: {
                    labels: {
                        style: { colors: '#64748b', fontSize: '12px' },
                        formatter: (value) => (type === 'area' || type === 'bar' ? `$${Number(value).toLocaleString()}` : value),
                    },
                },
                legend: { position: 'bottom', horizontalAlign: 'center', labels: { colors: '#475569' } },
                tooltip: { theme: 'light' },
                fill: type === 'area' ? { type: 'gradient', gradient: { opacityFrom: 0.35, opacityTo: 0.02 } } : undefined,
            };

            new ApexCharts(node, options).render();
        });
    });
});
