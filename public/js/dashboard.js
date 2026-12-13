'use strict';

(() => {
    const canvas = document.querySelector('[data-breakdown]');
    if (!canvas || !window.Chart) return;

    const parts = JSON.parse(canvas.dataset.breakdown);
    const currency = new Intl.NumberFormat('es-HN', { style: 'currency', currency: 'HNL' });

    new Chart(canvas, {
        type: 'doughnut',
        data: {
            labels: parts.map(part => part.label),
            datasets: [{
                data: parts.map(part => part.value / 100),
                backgroundColor: JSON.parse(canvas.dataset.colors),
                borderWidth: 0,
                borderRadius: parts.length > 1 ? 6 : 0,
                spacing: parts.length > 1 ? 3 : 0,
            }],
        },
        options: {
            cutout: '76%',
            maintainAspectRatio: false,
            animation: matchMedia('(prefers-reduced-motion: reduce)').matches ? false : undefined,
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: item => item.label + ': ' + currency.format(item.parsed) } },
            },
        },
    });
})();
