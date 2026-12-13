'use strict';

const form = document.querySelector('#movement-form');
if (form) {
    const type = form.elements.namedItem('type');
    const category = form.elements.namedItem('category_id');
    const account = form.elements.namedItem('account_id');

    function filterOptions(select, allowed) {
        for (const option of select.options) {
            option.disabled = !allowed(option);
            option.hidden = option.disabled;
        }
        if (!select.selectedOptions.length || select.selectedOptions[0].disabled) {
            select.value = Array.from(select.options).find(option => !option.disabled)?.value ?? '';
        }
    }

    function syncMovement() {
        filterOptions(category, option => option.dataset.type === type.value);
        filterOptions(account, option => type.value === 'expense' || option.dataset.kind !== 'card' || option.hasAttribute('data-existing-income'));
    }

    type.addEventListener('change', syncMovement);
    syncMovement();
}

if (window.Chart) {
    const dark = document.documentElement.dataset.bsTheme === 'dark';
    const textColor = dark ? '#c8d6ed' : '#445674';
    const currency = new Intl.NumberFormat('es-HN', { style: 'currency', currency: 'HNL' });

    for (const canvas of document.querySelectorAll('[data-trend]')) {
        const rows = JSON.parse(canvas.dataset.trend);
        const line = canvas.dataset.chartStyle === 'line';
        const series = [
            { key: 'income', label: 'Ingresos', color: dark ? '#63a6ff' : '#2869db' },
            { key: 'expense', label: 'Gastos', color: line ? (dark ? '#51d4e9' : '#087caa') : (dark ? '#f493a2' : '#ce4967') },
        ];
        new Chart(canvas, {
            type: line ? 'line' : 'bar',
            data: {
                labels: rows.map(row => row.label),
                datasets: series.map(({ key, label, color }) => ({
                    label,
                    data: rows.map(row => row[key] / 100),
                    backgroundColor: color,
                    ...(line ? { borderColor: color, borderWidth: 2.5, pointRadius: 3, tension: .32 } : { borderRadius: 5, maxBarThickness: 32 }),
                })),
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: matchMedia('(prefers-reduced-motion: reduce)').matches ? false : undefined,
                plugins: {
                    legend: { position: 'bottom', labels: { color: textColor, usePointStyle: true } },
                    tooltip: { callbacks: { label: item => item.dataset.label + ': ' + currency.format(item.parsed.y) } },
                },
                scales: {
                    x: { ticks: { color: textColor }, grid: { display: false } },
                    y: { beginAtZero: true, ticks: { color: textColor, callback: value => currency.format(value) },
                        grid: { color: dark ? '#31425d' : '#e8edf6' } },
                },
            },
        });
    }
}

document.querySelector('[data-print]')?.addEventListener('click', () => window.print());

const dialog = document.querySelector('[data-auto-dialog]');
if (dialog && typeof dialog.showModal === 'function') {
    dialog.removeAttribute('open');
    dialog.showModal();
    if (dialog.dataset.cancelUrl) {
        dialog.addEventListener('cancel', event => {
            event.preventDefault();
            window.location.assign(dialog.dataset.cancelUrl);
        });
    }
}
