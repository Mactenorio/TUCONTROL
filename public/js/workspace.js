'use strict';

(() => {
    const menu = document.querySelector('[data-workspace-menu]');
    const toggle = document.querySelector('[data-nav-toggle]');
    const close = document.querySelector('[data-nav-close]');
    if (!menu || !toggle || !close) return;

    try {
        localStorage.setItem('tucontrol-guest-theme', document.documentElement.dataset.bsTheme);
        localStorage.removeItem('tucontrol-pending-theme');
    } catch {
        // The account theme is saved on the server.
    }

    const shell = menu.closest('.shell-private');
    const compact = matchMedia('(max-width: 900px), (hover: none)');
    shell.classList.add('workspace-enhanced');
    toggle.hidden = false;

    function setOpen(open, returnFocus = false) {
        shell.classList.toggle('workspace-nav-open', open);
        toggle.setAttribute('aria-expanded', String(open));
        toggle.setAttribute('aria-label', open ? 'Cerrar menú' : 'Abrir menú');
        close.hidden = !open;
        menu.inert = compact.matches && !open;
        if (returnFocus) toggle.focus();
    }

    setOpen(false);
    toggle.addEventListener('click', () => {
        const open = toggle.getAttribute('aria-expanded') !== 'true';
        setOpen(open, !open);
        if (open) (menu.querySelector('nav a[aria-current]') ?? menu.querySelector('nav a'))?.focus();
    });
    close.addEventListener('click', () => setOpen(false, true));
    compact.addEventListener('change', () => setOpen(false));
    menu.addEventListener('pointerleave', () => delete menu.dataset.dismissed);
    menu.addEventListener('focusin', () => delete menu.dataset.dismissed);

    document.addEventListener('keydown', event => {
        if (event.key !== 'Escape' || document.querySelector('dialog:modal')) return;
        if (shell.classList.contains('workspace-nav-open')) {
            setOpen(false, true);
        } else if (!compact.matches && (menu.matches(':hover') || menu.contains(document.activeElement))) {
            menu.dataset.dismissed = 'true';
            if (menu.contains(document.activeElement)) shell.querySelector('main').focus();
        }
    });
})();
