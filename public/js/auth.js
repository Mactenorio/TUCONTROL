'use strict';

const accessForm = document.querySelector('[data-auth-form]');
const transition = document.querySelector('[data-auth-transition]');
const passwordToggle = document.querySelector('[data-password-toggle]');

if (passwordToggle) {
    const password = document.getElementById(passwordToggle.getAttribute('aria-controls'));
    passwordToggle.hidden = false;
    passwordToggle.addEventListener('click', () => {
        const showing = password.type === 'text';
        password.type = showing ? 'password' : 'text';
        passwordToggle.textContent = showing ? 'Mostrar' : 'Ocultar';
    });
}

if (accessForm && transition) {
    const button = accessForm.querySelector('button[type="submit"]');
    let submitting = false;

    accessForm.addEventListener('submit', event => {
        event.preventDefault();
        if (submitting) return;

        submitting = true;
        button.disabled = true;
        accessForm.setAttribute('aria-busy', 'true');
        transition.hidden = false;

        // Let the browser paint the indicator before the form navigates.
        let sent = false;
        const send = () => {
            if (sent) return;
            sent = true;
            HTMLFormElement.prototype.submit.call(accessForm);
        };
        requestAnimationFrame(() => requestAnimationFrame(send));
        setTimeout(send, 100);
    });

    window.addEventListener('pageshow', () => {
        submitting = false;
        button.disabled = false;
        accessForm.removeAttribute('aria-busy');
        transition.hidden = true;
    });
}
