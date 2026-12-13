'use strict';

const receiptForm = document.querySelector('[data-capture-form]');
if (receiptForm) {
    const submit = receiptForm.querySelector('button');
    const status = receiptForm.querySelector('[data-capture-status]');
    receiptForm.addEventListener('submit', () => {
        submit.disabled = true;
        status.textContent = 'Leyendo la factura…';
    });
    window.addEventListener('pageshow', () => {
        submit.disabled = false;
        status.textContent = '';
    });
}

const voiceForm = document.querySelector('[data-voice-form]');
if (voiceForm) {
    const mic = voiceForm.querySelector('[data-dictate]');
    const transcript = voiceForm.querySelector('[data-transcript]');
    const voiceStatus = voiceForm.querySelector('[data-dictation-status]');
    const liveVoice = voiceForm.querySelector('[data-live-voice]');
    if (liveVoice) {
        new MutationObserver(() => { liveVoice.textContent = voiceStatus.textContent; })
            .observe(voiceStatus, {subtree: true, characterData: true, childList: true});
    }
    const aiPanel = voiceForm.querySelector('[data-ai-dictation]');
    const record = voiceForm.querySelector('[data-record-url]');
    const consent = voiceForm.querySelector('[data-audio-consent]');
    const Recognition = window.SpeechRecognition || window.webkitSpeechRecognition;
    const recorderMime = ['audio/webm', 'audio/mp4', 'audio/ogg'].find(type => window.MediaRecorder?.isTypeSupported(type));
    const canRecord = record && recorderMime && navigator.mediaDevices?.getUserMedia;
    const canDictate = window.isSecureContext && Recognition;
    let active = null;

    voiceForm.addEventListener('submit', event => {
        if (!active) return;
        event.preventDefault();
        event.stopImmediatePropagation();
        voiceStatus.textContent = 'Termina el dictado y revisa el texto antes de enviarlo.';
    }, true);

    function syncVoiceControls() {
        if (mic) mic.disabled = active === 'recording' || active === 'sending';
        if (canRecord) {
            consent.disabled = active !== null;
            record.disabled = !consent.checked || active === 'native' || active === 'sending';
        }
    }

    function showTranscript(text) {
        transcript.value = text.trim().slice(0, transcript.maxLength);
        voiceStatus.textContent = voiceForm.id === 'chat-form'
            ? 'Puedes editar el texto arriba si algo se oyó mal y luego pulsar «Enviar».'
            : 'Revisa lo que dijiste y continúa con el asistente.';
    }

    if (canDictate && mic) {
        mic.hidden = false;
        mic.title = 'Muestra palabras mientras hablas. El navegador puede usar su servicio de voz.';
        const recognition = new Recognition();
        recognition.lang = 'es-HN';
        recognition.interimResults = true;
        recognition.continuous = true;
        let prefix = '';
        let timer;
        let reported = false;

        recognition.onstart = () => {
            voiceStatus.textContent = 'Escuchando… habla con naturalidad.';
            timer = setTimeout(() => recognition.stop(), 25000);
        };
        recognition.onresult = event => {
            const text = Array.from(event.results, result => result[0].transcript).join(' ');
            if (text.trim()) {
                reported = true;
                transcript.value = (prefix + text.trim()).slice(0, transcript.maxLength);
                voiceStatus.textContent = 'Escuchando…';
            }
        };
        recognition.onerror = event => {
            reported = true;
            voiceStatus.textContent = ({
                'not-allowed': 'Permite el micrófono para TUCONTROL en tu navegador.',
                'audio-capture': 'No encontramos un micrófono disponible. Revisa la conexión y los permisos de Windows.',
                'network': 'El servicio de dictado del navegador no respondió. Usa otra opción de dictado o escribe el gasto.',
                'service-not-allowed': 'El navegador bloqueó su servicio de dictado. Usa otra opción o escribe el gasto.',
            })[event.error] ?? 'No se reconoció la voz. Vuelve a intentarlo o escribe el gasto.';
        };
        recognition.onend = () => {
            clearTimeout(timer);
            active = null;
            mic.textContent = 'Dictar con el navegador';
            if (reported && voiceStatus.textContent === 'Escuchando…') voiceStatus.textContent = 'Puedes editar el texto antes de enviarlo.';
            if (!reported) voiceStatus.textContent = 'No se captó texto. Prueba otra vez o escribe el gasto.';
            syncVoiceControls();
        };
        mic.addEventListener('click', () => {
            if (active === 'native') {
                recognition.stop();
                return;
            }
            try {
                prefix = transcript.value.trim() ? transcript.value.trim() + ' ' : '';
                recognition.start();
                active = 'native';
                reported = false;
                mic.textContent = 'Detener dictado';
                voiceStatus.textContent = 'Abriendo el micrófono…';
                syncVoiceControls();
            } catch {
                voiceStatus.textContent = 'No se pudo iniciar el dictado. Puedes escribir el gasto.';
            }
        });
        window.addEventListener('pagehide', () => {
            clearTimeout(timer);
            if (active === 'native') recognition.abort();
        });
    }

    if (canRecord) {
        aiPanel.hidden = false;
        syncVoiceControls();
        let recorder;
        let pending;
        let leaving = false;
        const extensions = { 'audio/webm': 'webm', 'audio/mp4': 'mp4', 'audio/ogg': 'ogg' };

        function finishRecording() {
            active = null;
            recorder = null;
            record.setAttribute('aria-pressed', 'false');
            record.textContent = 'Grabar con IA';
            syncVoiceControls();
        }

        // Si el usuario hace clic o escribe en el textarea para corregir manualmente, cancelar grabación/envío en curso
        transcript.addEventListener('input', () => {
            if (recorder?.state === 'recording') {
                recorder.stop();
            }
            if (pending) {
                pending.abort();
                pending = null;
                finishRecording();
            }
            voiceStatus.textContent = 'Editando texto manualmente. Pulsa «Enviar» cuando esté listo.';
        });

        let retryText = null;
        async function sendRecording(audio, previousText, provisional) {
            if (leaving) return false;
            if (!audio.size) {
                voiceStatus.textContent = 'La grabación quedó vacía. Vuelve a intentarlo.';
                return false;
            }
            active = 'sending';
            syncVoiceControls();
            voiceStatus.textContent = 'Convirtiendo el audio en texto…';
            const body = new FormData();
            body.append('audio', audio, 'dictado.' + extensions[recorderMime]);
            body.append('consent', '1');
            pending = new AbortController();
            try {
                const response = await fetch(record.dataset.recordUrl, {
                    method: 'POST',
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': voiceForm.elements.namedItem('_token').value },
                    signal: pending.signal,
                    body,
                });
                const data = await response.json().catch(() => ({}));
                if ([401, 419].includes(response.status)) {
                    voiceStatus.textContent = 'Tu sesión venció. Recarga la página para volver a entrar.';
                } else if (response.status === 429) {
                    voiceStatus.textContent = 'Alcanzaste el límite de intentos. Espera un minuto.';
                } else if (response.ok && typeof data.transcript === 'string') {
                    if (transcript.value !== provisional) {
                        voiceStatus.textContent = 'Conservé tu edición. Revisa el mensaje y pulsa «Enviar».';
                        return false;
                    }
                    if (!data.transcript.trim()) {
                        voiceStatus.textContent = 'No distinguí las palabras. Puedes escribirlo o volver a dictar.';
                        retryText = provisional;
                        return false;
                    }
                    showTranscript([previousText, data.transcript].filter(Boolean).join(' '));
                    if (data.review) {
                        retryText = transcript.value;
                        voiceStatus.textContent = 'Algunas palabras no se oyeron claras. Corrígelas arriba y pulsa «Enviar».';
                        transcript.focus();
                        return false;
                    }
                    if (talking) voiceStatus.textContent = '';
                    return true;
                } else {
                    voiceStatus.textContent = data.message || 'No se pudo transcribir el audio. Intenta de nuevo o escribe el gasto.';
                }
            } catch (err) {
                if (!leaving && err?.name !== 'AbortError') {
                    voiceStatus.textContent = 'No se pudo enviar la grabación. Intenta de nuevo o escribe el gasto.';
                }
            } finally {
                pending = null;
            }
            return false;
        }

        const conversation = voiceForm.querySelector('[data-conversation]');
        let talking = false;
        let generation = 0;
        let meter;
        let meterTimer;
        const endMeter = () => {
            clearInterval(meterTimer);
            if (meter) meter.close().catch(() => {});
            meter = null;
        };
        let conversationStream = null;
        function releaseMicrophone(stream) {
            stream?.getTracks().forEach(track => track.stop());
            if (conversationStream === stream) conversationStream = null;
        }
        function onPress(button, activate) {
            let pressed = false;
            button.addEventListener('pointerdown', event => {
                if (!event.isPrimary || event.button !== 0 || button.disabled) return;
                pressed = true;
                activate();
            });
            button.addEventListener('pointercancel', () => { pressed = false; });
            button.addEventListener('click', event => {
                if (!pressed || event.detail === 0) activate();
                pressed = false;
            });
        }
        function endConversation() {
            releaseMicrophone(conversationStream);
            talking = false;
            generation++;
            endMeter();
            if (conversation) {
                conversation.textContent = 'Conversar por voz';
                conversation.setAttribute('aria-pressed', 'false');
            }
            voiceForm.narration?.stop();
            window.speechSynthesis?.cancel();
            if (recorder?.state === 'recording') recorder.stop();
            pending?.abort();
        }
        if (conversation && window.AudioContext && (voiceForm.narration || window.speechSynthesis)) {
            conversation.hidden = false;
            onPress(conversation, () => {
                if (talking) {
                    endConversation();
                    voiceStatus.textContent = 'Conversación por voz finalizada.';
                    return;
                }
                if (!consent.checked) {
                    voiceForm.querySelector('details').open = true;
                    consent.focus();
                    voiceStatus.textContent = 'Activa el permiso de transcripción para conversar.';
                    return;
                }
                if (active || voiceForm.querySelector('[type=submit]').disabled) return;
                voiceForm.narration?.stop();
                talking = true;
                conversation.textContent = 'Finalizar conversación';
                conversation.setAttribute('aria-pressed', 'true');
                record.click();
            });
            voiceForm.addEventListener('assistant-error', endConversation);
            voiceForm.addEventListener('assistant-answer', ({detail}) => {
                if (!talking) return;
                const token = generation;
                const finished = () => {
                    if (!talking || generation !== token) return;
                    if (detail.review_url) endConversation();
                    else record.click();
                };
                const failed = () => {
                    if (token !== generation) return;
                    endConversation();
                    voiceStatus.textContent = 'Puedes leer la respuesta en el chat. No se pudo reproducir el audio.';
                };
                if (voiceForm.narration) {
                    voiceStatus.textContent = 'Preparando respuesta en voz alta…';
                    voiceForm.narration.say(detail.reply, finished, failed);
                    return;
                }
                const utterance = new SpeechSynthesisUtterance(detail.reply);
                utterance.lang = 'es-HN';
                utterance.onend = finished;
                utterance.onerror = failed;
                voiceStatus.textContent = 'Respondiendo en voz alta…';
                speechSynthesis.speak(utterance);
            });
            window.addEventListener('pagehide', endConversation);
        }
        consent.addEventListener('change', syncVoiceControls);
        onPress(record, async () => {
            if (recorder?.state === 'recording') {
                recorder.stop();
                return;
            }
            if (active !== null || !consent.checked) return;
            const handsFree = talking;
            const token = generation;
            leaving = false;
            active = 'recording';
            syncVoiceControls();
            record.disabled = true;
            voiceStatus.textContent = 'Abriendo el micrófono…';
            let stream;
            try {
                stream = handsFree && conversationStream?.active ? conversationStream
                    : await navigator.mediaDevices.getUserMedia({ audio: { echoCancellation: true, noiseSuppression: true, autoGainControl: true } });
                if (leaving || (handsFree && token !== generation)) {
                    stream.getTracks().forEach(track => track.stop());
                    finishRecording();
                    return;
                }
                if (handsFree) conversationStream = stream;
                stream.getAudioTracks().forEach(track => { track.enabled = true; });
                const chunks = [];
                let failed = false;
                recorder = new MediaRecorder(stream, { mimeType: recorderMime });
                recorder.addEventListener('dataavailable', event => chunks.push(event.data));
                recorder.addEventListener('error', () => {
                    failed = true;
                    voiceStatus.textContent = 'El micrófono interrumpió la grabación. Vuelve a intentarlo.';
                });
                const currentRecorder = recorder;
                const previewAbort = new AbortController();
                if (retryText !== null && retryText === transcript.value) transcript.value = '';
                retryText = null;
                const previousText = transcript.value;
                let previewBusy = false;
                let lastPreview = previousText;
                let previewTimer;
                if (record.dataset.previewUrl) {
                    previewTimer = setInterval(async () => {
                        if (previewBusy || !chunks.length || currentRecorder.state !== 'recording' || transcript.value !== lastPreview) return;
                        previewBusy = true;
                        const data = new FormData();
                        data.append('audio', new Blob(chunks, {type: recorderMime}), 'dictado.' + extensions[recorderMime]);
                        data.append('consent', '1');
                        try {
                            const response = await fetch(record.dataset.previewUrl, {
                                method: 'POST', body: data, signal: previewAbort.signal,
                                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': voiceForm.elements.namedItem('_token').value },
                            });
                            if (!response.ok) return;
                            const result = await response.json();
                            if (currentRecorder.state === 'recording' && result.transcript && transcript.value === lastPreview) {
                                lastPreview = [previousText, result.transcript].filter(Boolean).join(' ').slice(0, transcript.maxLength);
                                transcript.value = lastPreview;
                            }
                        } catch { /* The complete recording is still available. */ }
                        finally { previewBusy = false; }
                    }, 1800);
                }
                recorder.start(450);
                if (handsFree) {
                    meter = new AudioContext();
                    meter.resume().catch(() => {});
                    const analyser = meter.createAnalyser();
                    meter.createMediaStreamSource(stream).connect(analyser);
                    const samples = new Float32Array(analyser.fftSize);
                    let lastSound = 0;
                    meterTimer = setInterval(() => {
                        analyser.getFloatTimeDomainData(samples);
                        const energy = samples.reduce((sum, x) => sum + x * x, 0) / samples.length;
                        if (energy > 0.00014) lastSound = performance.now();
                        if (lastSound && performance.now() - lastSound > 2100 && recorder?.state === 'recording') recorder.stop();
                    }, 100);
                }
                const timer = setTimeout(() => {
                    if (recorder.state === 'recording') recorder.stop();
                }, 25000);
                recorder.addEventListener('stop', async () => {
                    clearTimeout(timer);
                    clearInterval(previewTimer);
                    previewAbort.abort();
                    const edited = transcript.value !== lastPreview;
                    if (handsFree && talking && generation === token && !leaving) {
                        stream.getAudioTracks().forEach(track => { track.enabled = false; });
                    } else {
                        releaseMicrophone(stream);
                    }
                    endMeter();
                    const allowed = !handsFree || (talking && token === generation);
                    let ready = false;
                    if (!failed && allowed && !edited) {
                        ready = await sendRecording(new Blob(chunks, { type: recorderMime }), previousText, lastPreview);
                    } else if (edited) {
                        voiceStatus.textContent = 'Conservé tu edición. Revisa el mensaje y pulsa «Enviar».';
                    }
                    finishRecording();
                    if (handsFree && talking && token === generation) {
                        if (ready) voiceForm.requestSubmit();
                        else endConversation();
                    }
                }, { once: true });
                record.disabled = false;
                record.setAttribute('aria-pressed', 'true');
                record.textContent = 'Detener y transcribir';
                voiceStatus.textContent = 'Grabando… habla con naturalidad. Máximo 25 segundos.';
            } catch (error) {
                if (handsFree) endConversation();
                stream?.getTracks().forEach(track => track.stop());
                voiceStatus.textContent = error.name === 'NotAllowedError'
                    ? 'Permite el micrófono para TUCONTROL en tu navegador.'
                    : 'No se pudo abrir el micrófono. Revisa que esté conectado o escribe el gasto.';
                finishRecording();
            }
        });
        window.addEventListener('pagehide', () => {
            leaving = true;
            pending?.abort();
            if (recorder?.state === 'recording') recorder.stop();
        });
    }

    if (!canDictate && !canRecord) {
        voiceStatus.textContent = 'El dictado web no está disponible aquí. Usa el dictado de Windows o escribe el gasto.';
    }
}

const review = document.querySelector('#revisar');
if (review) {
    review.scrollIntoView({ block: 'start' });
}