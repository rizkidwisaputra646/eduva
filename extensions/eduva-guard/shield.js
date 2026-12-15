// Runs in the isolated content-script world of the exam tab only.
// A shortcut is an indication, never confirmation that an image/video exists.
globalThis.eduvaShield ??= function createShield(report) {
    const work = document.querySelector("[data-exam-work]");
    if (!work) return { update() {}, stop() {}, setAway() {} };

    const layer = document.createElement("div");
    layer.id = "eduva-screen-shield";
    layer.setAttribute("aria-hidden", "true");
    const sheet = document.createElement("style");
    sheet.textContent = `
        #eduva-screen-shield {
            position: fixed; inset: 0; z-index: 2147483646; pointer-events: none;
            overflow: hidden; user-select: none;
        }
        #eduva-screen-shield canvas { width: 100%; height: 100%; display: block; }
        #eduva-screen-shield[data-cover] {
            background: #20231f; color: #f6f7ef; display: grid; place-items: center;
            font: 600 18px/1.5 system-ui, sans-serif; text-align: center; padding: 20px;
        }
        #eduva-screen-shield[data-cover] canvas { display: none; }
        #eduva-screen-shield[data-cover]::after { content: attr(data-cover); }
        html.eduva-covered [data-exam-work] { opacity: 0 !important; pointer-events: none !important; }
        @media print {
            body > * { display: none !important; }
            body::before { content: "EDUVA Guard · Soal ujian tidak tersedia untuk dicetak."; }
        }`;
    const canvas = document.createElement("canvas");
    layer.append(canvas);
    const recent = new Map();
    const windows = navigator.platform.startsWith("Win");
    const mac = navigator.platform.startsWith("Mac");
    let events, expiry, reveal, refresh, resize, reference, holdUntil = 0, tabAway = false;

    function watermark() {
        const width = canvas.width = window.innerWidth;
        const height = canvas.height = window.innerHeight;
        const ctx = canvas.getContext("2d");
        const clock = new Date().toLocaleTimeString("id-ID", {
            hour: "2-digit", minute: "2-digit", timeZone: "Asia/Jakarta",
        });
        const label = "EDUVA   " + reference + "   ·   " + clock;
        ctx.fillStyle = document.documentElement.classList.contains("dark")
            ? "rgba(230,238,227,.105)" : "rgba(52,73,57,.105)";
        ctx.font = "600 13px monospace";
        ctx.textAlign = "center";
        for (let row = 0; row * 152 < height + 70; row++) {
            for (let x = row % 2 ? 110 : 244; x < width + 110; x += 295) {
                ctx.save();
                ctx.translate(x, 64 + row * 152);
                ctx.rotate(-0.31);
                ctx.fillText(label, 0, 0);
                ctx.restore();
            }
        }
    }

    function render() {
        const away = tabAway || document.hidden || !document.hasFocus();
        const covered = away || Date.now() < holdUntil;
        document.documentElement.classList.toggle("eduva-covered", covered);
        if (covered) {
            layer.dataset.cover = away
                ? "Soal disembunyikan. Kembali ke tab ujian untuk melanjutkan."
                : "Pintasan layar terdeteksi. Soal ditutup sebentar.";
        } else {
            delete layer.dataset.cover;
        }
    }

    function signal(kind) {
        const now = Date.now();
        if (now - (recent.get(kind) || 0) < 2000) return;
        recent.set(kind, now);
        holdUntil = now + 1600;
        render();
        clearTimeout(reveal);
        reveal = setTimeout(render, 1650);
        report(kind);
    }

    function shortcut(e) {
        if (!e.isTrusted || e.repeat) return;
        // Some platforms only deliver PrintScreen on keyup.
        if (e.key === "PrintScreen" || e.code === "PrintScreen") return signal("screenshot");
        if (e.type !== "keydown") return;
        if ((e.ctrlKey || e.metaKey) && e.code === "KeyP" && !e.altKey && !e.shiftKey) {
            e.preventDefault();
            e.stopImmediatePropagation();
            signal("print");
        } else if (e.metaKey && e.shiftKey && ((windows && e.code === "KeyS") ||
            (mac && ["Digit3", "Digit4"].includes(e.code)))) {
            signal("screenshot");
        } else if (mac && e.metaKey && e.shiftKey && e.code === "Digit5") {
            signal("capture_menu");
        } else if (windows && e.metaKey && (e.altKey || e.shiftKey) && e.code === "KeyR") {
            signal("recording");
        }
    }

    function stop() {
        events?.abort();
        events = null;
        clearTimeout(expiry);
        clearTimeout(reveal);
        clearTimeout(resize);
        clearInterval(refresh);
        recent.clear();
        tabAway = false;
        holdUntil = 0;
        layer.remove();
        sheet.remove();
        document.documentElement.classList.remove("eduva-covered");
    }

    function update(active, code) {
        if (!active) return stop();
        clearTimeout(expiry);
        expiry = setTimeout(stop, 8200);
        if (events) return;
        reference = /^[A-F0-9]{8}$/.test(code) ? code : crypto.randomUUID().slice(0, 8).toUpperCase();
        events = new AbortController();
        const options = { capture: true, signal: events.signal };
        document.head.append(sheet);
        document.body.append(layer);
        for (const event of ["blur", "focus"]) {
            window.addEventListener(event, e => { if (e.target === window) render(); }, options);
        }
        document.addEventListener("visibilitychange", render, options);
        window.addEventListener("pagehide", stop, options);
        window.addEventListener("keydown", shortcut, options);
        window.addEventListener("keyup", shortcut, options);
        window.addEventListener("beforeprint", e => { if (e.isTrusted) signal("print"); }, options);
        window.addEventListener("resize", () => {
            clearTimeout(resize);
            resize = setTimeout(watermark, 120);
        }, options);
        refresh = setInterval(watermark, 15000);
        watermark();
        render();
    }

    function setAway(away) {
        tabAway = away;
        if (events) render();
    }
    return { update, stop, setAway };
};
