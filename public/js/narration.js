'use strict';

const voiceSettings = document.querySelector('[data-narration]');
if (voiceSettings) {
    const form = voiceSettings.closest('form');
    const select = voiceSettings.querySelector('select');
    const preview = voiceSettings.querySelector('[data-preview]');
    const key = 'tucontrol.voice.' + voiceSettings.dataset.user;
    try {
        select.value = localStorage.getItem(key) === '0' ? '0' : '1';
    } catch { /* Browser storage can be disabled. */ }
    let controller;
    let player;
    let url;
    function stop() {
        controller?.abort();
        controller = null;
        if (player) {
            player.onended = null;
            player.onerror = null;
            player.pause();
            player = null;
        }
        if (url) URL.revokeObjectURL(url);
        url = null;
    }
    async function say(text, ended, failed) {
        stop();
        const request = new AbortController();
        controller = request;
        try {
            const response = await fetch(voiceSettings.dataset.endpoint, {
                method: 'POST', signal: request.signal,
                headers: {'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': form.elements.namedItem('_token').value},
                body: JSON.stringify({speaker: Number(select.value), text: text.slice(0, 2400)}),
            });
            if (!response.ok) throw new Error('voice');
            const blob = await response.blob();
            if (request.signal.aborted) return;
            url = URL.createObjectURL(blob);
            player = new Audio(url);
            player.onended = () => { stop(); ended(); };
            player.onerror = () => { stop(); failed(); };
            await player.play();
        } catch {
            if (!request.signal.aborted) { stop(); failed(); }
        }
    }
    select.addEventListener('change', () => {
        try { localStorage.setItem(key, select.value); } catch { /* Session selection remains active. */ }
    });
    preview.addEventListener('click', () => {
        if (form.querySelector('[data-conversation]')?.getAttribute('aria-pressed') === 'true') return;
        say('Hola. Esta es mi voz. Cuando tengas dudas sobre un movimiento, podemos revisarlo juntos.',
            () => {}, () => { document.querySelector('#chat-status').textContent = 'No se pudo reproducir la muestra.'; });
    });
    window.addEventListener('pagehide', stop);
    form.narration = {say, stop};
}
