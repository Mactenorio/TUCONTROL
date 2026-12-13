'use strict';

(() => {
    const root = document.documentElement;
    const themeKey = 'tucontrol-guest-theme';
    const pendingKey = 'tucontrol-pending-theme';
    const validTheme = value => value === 'light' || value === 'dark';
    let pending = '';
    try {
        const saved = localStorage.getItem(themeKey);
        if (validTheme(saved)) root.dataset.bsTheme = saved;
        const selection = localStorage.getItem(pendingKey);
        if (validTheme(selection)) pending = selection;
    } catch {
        // The current page also works when browser storage is unavailable.
    }

    document.addEventListener('DOMContentLoaded', () => {
        const button = document.querySelector('[data-auth-theme]');
        if (!button) return;
        const label = button.querySelector('[data-theme-label]');
        const field = document.querySelector('[data-login-theme]');

        if (!pending && field && validTheme(field.value)) pending = field.value;
        if (pending) root.dataset.bsTheme = pending;

        const update = () => {
            const dark = root.dataset.bsTheme === 'dark';
            label.textContent = dark ? 'Oscuro' : 'Claro';
            button.setAttribute('aria-label', dark ? 'Cambiar al modo claro' : 'Cambiar al modo oscuro');
            if (field) field.value = pending;
        };
        update();
        button.hidden = false;
        button.addEventListener('click', () => {
            pending = root.dataset.bsTheme === 'dark' ? 'light' : 'dark';
            root.dataset.bsTheme = pending;
            try {
                localStorage.setItem(themeKey, pending);
                localStorage.setItem(pendingKey, pending);
            } catch {
                // The form still sends the choice on this page.
            }
            update();
        });
    });
})();
