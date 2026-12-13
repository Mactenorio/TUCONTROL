(() => {
    const lab = document.querySelector('[data-voice-lab]');
    if (!lab) return;
    const record = lab.querySelector('[data-lab-record]');
    const next = lab.querySelector('[data-lab-next]');
    const account = lab.querySelector('select');
    const result = lab.querySelector('output');
    const samples = [
        [300,'trescientos lempiras'], [250,'doscientas cincuenta varas'], [1000,'mil varas'],
        [500,'quinientos lempiras'], [125,'ciento veinticinco lempiras'], [15000,'quince mil lempiras'],
        [50,'cincuenta bolas'], [850,'ochocientos cincuenta lempiras'], [75,'setenta y cinco lempiras'],
        [2000,'dos mil lempiras'], [90,'noventa varas'], [350,'trescientos cincuenta lempiras'],
        [420,'cuatrocientos veinte lempiras'], [600,'seiscientos lempiras'], [120,'ciento veinte lempiras']
    ];
    const sentences = ['Gasté IMPORTE en gasolina con CUENTA.', 'Ayer pagué IMPORTE usando CUENTA.',
        'Me depositaron IMPORTE en CUENTA.', 'Usé CUENTA para pagar IMPORTE.',
        'Perdón, eran IMPORTE y usé CUENTA.'];
    let index = 0;
    let recorder;
    let cancelled = false;
    const scores = new Map();
    const refresh = () => {
        lab.querySelector('[data-lab-phrase]').textContent = (index + 1) + '/15 · ' +
            sentences[index % sentences.length].replace('IMPORTE', samples[index][1]).replace('CUENTA', () => account.value);
    };
    const normalize = s => s.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase().replace(/[^a-z0-9]+/g,' ').trim();
    account.onchange = refresh;
    next.onclick = () => { index = (index + 1) % samples.length; refresh(); };
    refresh();
    const mime = ['audio/webm','audio/mp4','audio/ogg'].find(t => window.MediaRecorder?.isTypeSupported(t));
    if (!mime || !navigator.mediaDevices?.getUserMedia) {
        record.disabled = true;
        result.textContent = 'Este navegador no ofrece grabación compatible.';
        return;
    }
    async function transcribe(url, chunks, signal) {
        const form = new FormData();
        form.append('audio',new Blob(chunks,{type:mime}),'prueba.' + mime.split('/')[1]);
        form.append('consent','1');
        form.append('practice','1');
        const res = await fetch(url,{method:'POST',body:form,signal,
            headers:{Accept:'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content}});
        const data = await res.json();
        if (!res.ok) throw Error(data.message || 'No se pudo transcribir.');
        return data;
    }
    record.onclick = async () => {
        if (recorder?.state === 'recording') { recorder.stop(); return; }
        record.disabled = next.disabled = account.disabled = true;
        const abort = new AbortController();
        let stream, timer, limit;
        const reset = () => {
            clearInterval(timer); clearTimeout(limit); abort.abort();
            stream?.getTracks().forEach(t => t.stop());
            record.disabled = next.disabled = account.disabled = false;
            record.textContent = 'Grabar prueba';
        };
        try {
            stream = await navigator.mediaDevices.getUserMedia({audio:true});
            if (cancelled) { reset(); return; }
            recorder = new MediaRecorder(stream,{mimeType:mime});
            const chunks = [];
            let first = null, busy = false;
            recorder.ondataavailable = e => { if (e.data.size) chunks.push(e.data); };
            recorder.onerror = () => { result.textContent = 'La grabación se interrumpió.'; reset(); };
            const start = performance.now();
            recorder.onstop = async () => {
                clearInterval(timer); clearTimeout(limit); abort.abort();stream.getTracks().forEach(t => t.stop());
                record.disabled = true;
                try {
                    if (cancelled) return;
                    const data = await transcribe(lab.dataset.final,chunks);
                    const heard = normalize(data.transcript);
                    const checks = [Number(data.amount) === samples[index][0],
                        /\b(lempiras?|lps|varas?|bolas?)\b/.test(heard),
                        (' '+heard+' ').includes(' '+normalize(account.value)+' ')];
                    scores.set(index,checks);
                    const totals = checks.map((_,i) => [...scores.values()].filter(row => row[i]).length + '/' + scores.size);
                    result.textContent = 'Se oyó: '+data.transcript+'\nPrimer texto: '+(first === null ? 'solo al terminar' : first+' s')+
                        '\nEsta frase · '+['Monto','Moneda','Cuenta'].map((s,i)=>s+(checks[i]?' ✓':' ✗')).join(' · ')+
                        '\nAciertos · Monto '+totals[0]+' · Moneda '+totals[1]+' · Cuenta '+totals[2];
                } catch(e) { result.textContent = e.message; } finally { reset(); }
            };
            recorder.start(450); record.disabled = false; record.textContent = 'Terminar prueba';
            result.textContent = 'Escuchando…';
            timer = setInterval(async () => {
                if (!chunks.length || busy) return;
                busy = true;
                try {
                    const data = await transcribe(lab.dataset.partial,chunks,abort.signal);
                    if (!abort.signal.aborted && data.transcript) {
                        first ??= ((performance.now()-start)/1000).toFixed(1);
                        result.textContent = data.transcript;
                    }
                } catch { /* Final audio is evaluated independently. */ } finally { busy=false; }
            },2400);
            limit=setTimeout(()=>{if(recorder.state==='recording') recorder.stop();},20000);
        } catch { reset(); result.textContent='No se pudo abrir el micrófono. Revisa el permiso del navegador.'; }
    };
    window.addEventListener('pagehide',()=>{cancelled=true;if(recorder?.state==='recording')recorder.stop();});
    window.addEventListener('pageshow',()=>{cancelled=false;});
})();
