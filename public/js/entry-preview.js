(() => {
    const money = new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    document.querySelectorAll('[data-entry-panel]').forEach(panel => {
        const form = panel.querySelector('form');
        const amount = panel.querySelector('[data-entry-amount]');
        const name = panel.querySelector('[data-entry-name]');
        const update = () => {
            const raw = form.elements.namedItem(amount.dataset.entryAmount).value.trim().replace(',', '.');
            amount.textContent = /^\d+(?:\.\d{1,2})?$/.test(raw) ? 'L ' + money.format(Number(raw)) : 'L —';
            name.textContent = form.elements.namedItem('name').value.trim();
        };
        form.addEventListener('input', update);
        window.addEventListener('pageshow', update);
        update();
    });
})();
