'use strict';

const chat = document.querySelector('#chat-form');
if (chat) {
    const log = document.querySelector('#chat-log');
    const status = document.querySelector('#chat-status');
    const input = chat.elements.namedItem('message');
    const submit = chat.querySelector('button[type="submit"]');

    for (const example of chat.querySelectorAll('[data-example]')) {
        example.addEventListener('click', () => {
            if (submit.disabled) return;
            input.value = example.dataset.example;
            input.focus();
        });
    }

    for (const shortcut of document.querySelectorAll('[data-ask]')) {
        shortcut.addEventListener('click', () => {
            if (submit.disabled) return;
            input.value = shortcut.dataset.ask;
            chat.requestSubmit();
        });
    }
    const post = async (url, data) => {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': chat.elements.namedItem('_token').value,
            },
            body: JSON.stringify(data),
        });
        const result = await response.json().catch(() => ({}));
        if ([401, 419].includes(response.status)) {
            throw new Error('Tu sesión venció. Recarga la página para volver a entrar.');
        }
        if (response.status === 429) {
            throw new Error('Espera un minuto antes de continuar.');
        }
        if (!response.ok) {
            const fieldError = Object.values(result.errors || {}).flat()[0];
            throw new Error(fieldError || result.message || 'No se pudo completar la solicitud.');
        }
        return result;
    };

    const line = (speaker, message, className) => {
        const paragraph = document.createElement('p');
        paragraph.className = className;
        const label = document.createElement('strong');
        label.textContent = speaker;
        paragraph.append(label, document.createTextNode(message));
        return paragraph;
    };

    const addReview = (article, url) => {
        const review = document.createElement('div');
        review.className = 'chat-review';
        review.dataset.reviewUrl = url;
        for (const [decision, label, style] of [
            ['confirm', 'Confirmar y guardar', 'btn-primary'],
            ['cancel', 'Cancelar', 'btn-outline-secondary'],
        ]) {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'btn btn-sm ' + style;
            button.dataset.decision = decision;
            button.textContent = label;
            review.append(button);
        }
        article.append(review);
    };

    chat.addEventListener('submit', async event => {
        event.preventDefault();
        const message = input.value.trim();
        if (!message || submit.disabled) return;
        submit.disabled = true;
        status.textContent = 'Estoy revisando tu consulta…';
        try {
            const result = await post(chat.action, { message });
            const article = document.createElement('article');
            article.className = 'chat-exchange';
            article.append(line('Tú', message, 'chat-line chat-user'), line('Asistente', result.reply, 'chat-line'));
            chat.dispatchEvent(new CustomEvent('assistant-answer', { detail: result }));
            if (result.ledger_url) {
                const link = document.createElement('a');
                link.href = result.ledger_url;
                link.textContent = 'Ver movimientos del período →';
                article.append(link);
            }
            const preview = document.querySelector('#draft-preview');
            preview.hidden = !result.draft_fields;
            for (const field of preview.querySelectorAll('[data-field]')) {
                const value = result.draft_fields?.[field.dataset.field] ?? 'Por definir';
                field.classList.toggle('draft-changed', !preview.hidden && field.textContent !== value);
                field.textContent = value;
            }
            if (result.review_url) preview.dataset.reviewUrlActive = result.review_url;
            else delete preview.dataset.reviewUrlActive;
            if (result.review_url) addReview(article, result.review_url);
            log.querySelector('.assistant-welcome')?.remove();
            log.append(article);
            log.scrollTop = log.scrollHeight;
            status.textContent = '';
            if (input.value.trim() === message) input.value = '';
        } catch (error) {
            chat.dispatchEvent(new Event('assistant-error'));
            status.textContent = error.message;
        } finally {
            submit.disabled = false;
        }
    });

    log.addEventListener('click', async event => {
        const action = event.target.closest('[data-decision]');
        if (!action || action.disabled) return;
        const review = action.closest('[data-review-url]');
        const buttons = review.querySelectorAll('button');
        buttons.forEach(button => { button.disabled = true; });
        status.textContent = 'Procesando propuesta…';
        try {
            const result = await post(review.dataset.reviewUrl, { decision: action.dataset.decision });
            const outcome = document.createElement('p');
            outcome.className = 'small text-body-secondary mb-0';
            outcome.textContent = result.reply;
            review.replaceWith(outcome);
            const preview = document.querySelector('#draft-preview');
            if (preview.dataset.reviewUrlActive === review.dataset.reviewUrl) preview.hidden = true;
            status.textContent = result.reply;
        } catch (error) {
            chat.dispatchEvent(new Event('assistant-error'));
            status.textContent = error.message;
            buttons.forEach(button => { button.disabled = false; });
        }
    });

    log.scrollTop = log.scrollHeight;
}
