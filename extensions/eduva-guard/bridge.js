if (
    !globalThis.eduvaGuardLoaded &&
    guardOrigins.has(location.origin) &&
    document.querySelector("[data-guard]")
) {
    globalThis.eduvaGuardLoaded = true;

    const send = (msg) => chrome.runtime.sendMessage(msg);
    let busy = false;

    async function pulse(domain) {
        if (busy && !domain) return;
        busy = true;

        try {
            if (!(await send({ type: "check" }))) return;

            const csrf = document.querySelector(
                'meta[name="csrf-token"]',
            )?.content;
            if (!csrf) throw Error("CSRF token tidak ditemukan.");

            const res = await fetch(
                location.pathname.replace("/kerjakan", "/guard"),
                {
                    method: "POST",
                    headers: {
                        Accept: "application/json",
                        "X-CSRF-TOKEN": csrf,
                    },
                },
            );

            if (!res.ok || res.redirected) {
                throw Error(
                    res.redirected || [401, 419].includes(res.status)
                        ? "Sesi login habis. Masuk lagi ke EDUVA."
                        : "Server menolak koneksi (" +
                              res.status +
                              "). Periksa jadwal dan akses ujian.",
                );
            }

            const { nonce, active, exam } = await res.json();

            const result = await send({
                type: "pulse",
                nonce,
                active,
                exam,
                domain,
            });

            if (result === true) {
                window.dispatchEvent(new Event("eduva-connected"));

                if (document.querySelector('[data-guard="setup"]')) {
                    location.reload();
                }
            } else {
                throw Error(
                    result?.fail
                        ? "Server: " + result.fail
                        : "Verifikasi gagal. Muat ulang tab ujian dan coba lagi.",
                );
            }
        } catch (e) {
            await send({
                type: "error",
                message:
                    e.message.startsWith("Server") ||
                    e.message.startsWith("Sesi") ||
                    e.message.startsWith("CSRF")
                        ? e.message
                        : "Verifikasi gagal. Cek koneksi dan muat ulang tab ujian.",
            }).catch(() => {});
        } finally {
            busy = false;
        }
    }

    chrome.runtime.onMessage.addListener((msg, s, reply) => {
        if (msg.type === "probe") {
            reply({ site: location.origin });
            return;
        }

        if (msg.type === "enable") {
            send(msg)
                .then((ok) => {
                    reply(!!ok);
                    if (ok) pulse();
                })
                .catch(() => reply(false));

            return true;
        }

        if (msg.type === "domain") pulse(msg.domain);
    });

    window.addEventListener("eduva-finished", () => send({ type: "end" }));
    window.addEventListener("eduva-start", () => pulse());

    setInterval(() => pulse(), 2500);
    pulse();
}
