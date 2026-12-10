/**
 * PWA: pendaftaran service worker dan tombol "Pasang aplikasi".
 * Android/Chrome memakai prompt bawaan. iOS Safari tidak punya prompt, jadi ditampilkan panduan.
 */
let promptPasang = null;

function sudahTerpasang() {
    return window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
}

function perbaruiTombol() {
    const terpasang = sudahTerpasang();
    const ios = /iphone|ipad|ipod/i.test(window.navigator.userAgent) && !window.MSStream;

    document.querySelectorAll('[data-pwa-install]').forEach((el) => {
        el.classList.toggle('hidden', terpasang || promptPasang === null);
    });
    document.querySelectorAll('[data-pwa-ios-guide]').forEach((el) => {
        el.classList.toggle('hidden', terpasang || !ios);
    });
    document.querySelectorAll('[data-pwa-installed]').forEach((el) => {
        el.classList.toggle('hidden', !terpasang);
    });
}

export function initPwa() {
    if ('serviceWorker' in navigator && (window.isSecureContext || location.hostname === 'localhost')) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {
                /* gagal mendaftar tidak mengganggu aplikasi */
            });
        });
    }

    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        promptPasang = event;
        perbaruiTombol();
    });

    window.addEventListener('appinstalled', () => {
        promptPasang = null;
        perbaruiTombol();
    });

    document.querySelectorAll('[data-pwa-install]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            if (!promptPasang) return;
            promptPasang.prompt();
            await promptPasang.userChoice;
            promptPasang = null;
            perbaruiTombol();
        });
    });

    perbaruiTombol();
}
