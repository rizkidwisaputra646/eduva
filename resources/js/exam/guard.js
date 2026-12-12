const extension = 'okdcoekcjjjopclhibeoeelkgefmjckn';

export function connectGuard() {
    const status = document.querySelector('#guard-state');
    if (!status) return;

    const dialog = document.querySelector('#guard-block');
    const endpoint = location.pathname.replace(/kerjakan$/, 'guard');
    const headers = {
        Accept: 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
    };
    let port, lastPing = 0, lastGrant = 0, finished = false, pending;
    let connected = false;

    function render() {
        if (finished) return;
        const running = !!document.querySelector('input[name=instance_id]');
        const fullscreen = running && !document.fullscreenElement;
        const ready = !!port && connected && Date.now() - lastGrant < 7500;
        window.guardReady = ready;
        window.dispatchEvent(new CustomEvent('guard-ready', {detail:ready}));
        status.textContent = ready ? 'EDUVA Guard terhubung' : 'Menunggu EDUVA Guard';
        document.documentElement.classList.toggle('guard-paused', !ready || fullscreen);
        if (ready && !fullscreen) {
            dialog.close();
            return;
        }
        document.querySelector('#guard-help').textContent = (ready
            ? 'Aktifkan layar penuh untuk melanjutkan.'
            : 'Hubungkan EDUVA Guard versi 1.3 dari ikon Chrome. Jika dihapus, pasang kembali dan muat ulang halaman ini.')
            + (running ? ' Timer ujian tetap berjalan.' : '');
        dialog.querySelector('button').hidden = !ready;
        if (!dialog.open) dialog.showModal();
    }

    function pause() {
        const current = port;
        port = null;
        current?.disconnect();
        if (finished) return;
        if (connected) {
            fetch(endpoint+'/disconnect', {method:'POST', headers, keepalive:true}).catch(() => {});
        }
        connected = false;
        lastGrant = 0;
        pending?.(null);
        render();
    }

    function ping() {
        if (finished || !port) return;
        if (Date.now() - lastPing > 2200 || Date.now() - lastGrant > 7500) return pause();
        try { port.postMessage({ping:true}); } catch { pause(); }
    }

    window.addEventListener('eduva-connected', () => {
        if (finished) return;
        lastGrant = Date.now();
        if (port) return ping();
        try {
            const current = chrome.runtime.connect(extension, {name:'exam'});
            port = current;
            lastPing = Date.now();
            current.onDisconnect.addListener(() => {
                void chrome.runtime.lastError;
                if (port === current) pause();
            });
            current.onMessage.addListener(message => {
                if (port !== current) return;
                lastPing = Date.now();
                if (!connected) {
                    connected = true;
                    render();
                }
                if (message.proof) pending?.(message.proof);
            });
            ping();
        } catch { pause(); }
    });

    window.guardStartProof = async () => {
        const current = port;
        if (!current || !window.guardReady || pending) return null;
        try {
            const r = await fetch(endpoint, {method:'POST', headers, signal:AbortSignal.timeout(6000)});
            if (!r.ok) throw Error();
            const {nonce} = await r.json();
            if (port !== current) return null;
            return await new Promise(resolve => {
                const timeout = setTimeout(pause, 6000);
                pending = proof => {
                    clearTimeout(timeout);
                    pending = null;
                    resolve(proof);
                };
                current.postMessage({nonce});
            });
        } catch {
            if (current === port) pause();
            return null;
        }
    };

    const timer = setInterval(ping, 600);
    document.addEventListener('fullscreenchange', render);
    window.addEventListener('eduva-start', render);
    window.addEventListener('eduva-finished', () => {
        finished = true;
        clearInterval(timer);
        port?.disconnect();
        document.documentElement.classList.remove('guard-paused');
        dialog.close();
        status.textContent = 'Pengawasan selesai';
    });
    render();
}
