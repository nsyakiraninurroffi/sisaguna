/**
 * Pembaruan langsung (realtime) tanpa library tambahan.
 *
 * Browser menanyakan token versi ringan ke server tiap 5 detik (hanya saat tab terlihat).
 * Bila token berubah, halaman yang ikut serta mengambil ulang kontennya dan mengganti bagian
 * utama secara halus. Halaman daftar donasi mitra cukup diberi tahu lewat event dan memuat
 * daftarnya sendiri. Perubahan yang sedang diketik pengguna tidak pernah ditimpa.
 */
import { initChart } from './pulse';

const INTERVAL_MS = 5000;
const INTERVAL_MAKS_MS = 60000;

function reduced() {
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

/**
 * Perbarui semua lencana jumlah donasi tersedia di navigasi.
 */
function sinkronLencana(total) {
    const angka = Number.isFinite(total) ? Math.max(0, total) : 0;
    const teks = new Intl.NumberFormat('id-ID').format(angka);
    document.querySelectorAll('[data-mitra-available-badge]').forEach((badge) => {
        badge.textContent = teks;
        badge.classList.toggle('hidden', angka <= 0);
        badge.classList.toggle('inline-flex', angka > 0);
    });
}

/**
 * Apakah pengguna sedang berinteraksi di dalam konten (ketik, dialog terbuka, kirim formulir)?
 * Bila ya, penggantian konten ditunda supaya tidak menimpa pekerjaannya.
 */
function sedangDipakai(main) {
    if (document.querySelector('dialog[open]')) return true;
    if (main.querySelector('form[data-submitting="true"]')) return true;
    const aktif = document.activeElement;
    return aktif instanceof HTMLElement && main.contains(aktif) && /^(INPUT|TEXTAREA|SELECT)$/.test(aktif.tagName);
}

/**
 * Salin keadaan terbaru ke elemen yang dipertahankan (mis. kanvas air) tanpa membuatnya ulang.
 */
function sinkronElemenTetap(lama, baru) {
    ['data-value', 'aria-label'].forEach((attr) => {
        const nilai = baru.getAttribute(attr);
        if (nilai !== null && nilai !== lama.getAttribute(attr)) lama.setAttribute(attr, nilai);
    });
    const teksBaru = baru.querySelectorAll('[data-live-text]');
    lama.querySelectorAll('[data-live-text]').forEach((el, i) => {
        if (teksBaru[i]) el.textContent = teksBaru[i].textContent;
    });
}

async function gantiKonten(main, announce) {
    const respons = await window.fetch(window.location.href, {
        headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
        cache: 'no-store',
    });

    // Sesi berakhir atau peran berubah (mis. mitra baru saja diverifikasi): ikuti pengalihan server
    if (respons.redirected && new URL(respons.url).pathname !== window.location.pathname) {
        window.location.href = respons.url;
        return false;
    }
    if (!respons.ok) return false;

    const dokumen = new DOMParser().parseFromString(await respons.text(), 'text/html');
    const baru = dokumen.getElementById('konten-utama');
    if (!baru) return false;

    // Elemen berat (kanvas air) dipindahkan, bukan dibuat ulang
    baru.querySelectorAll('[data-live-keep]').forEach((elBaru) => {
        const lama = main.querySelector(`[data-live-keep="${elBaru.getAttribute('data-live-keep')}"]`);
        if (!lama) return;
        sinkronElemenTetap(lama, elBaru);
        elBaru.replaceWith(lama);
    });

    // Anak langsung langsung terlihat: animasi masuk halaman sudah dimainkan saat pertama dimuat
    Array.from(baru.children).forEach((anak) => anak.setAttribute('data-in', ''));

    main.replaceChildren(...Array.from(baru.childNodes));

    if (!reduced()) {
        main.classList.remove('sg-live-swap');
        void main.offsetWidth;
        main.classList.add('sg-live-swap');
    }

    initChart(main);
    window.dispatchEvent(new CustomEvent('sg:live-updated', { detail: { root: main } }));
    if (announce) announce.textContent = 'Data diperbarui.';
    return true;
}

export function initLive() {
    const config = document.querySelector('[data-live-config]');
    if (!(config instanceof HTMLElement)) return;

    const url = config.dataset.url;
    const mode = config.dataset.mode || 'halaman';
    const main = document.getElementById('konten-utama');
    const announce = document.querySelector('[data-live-announce]');
    const dot = document.querySelector('[data-live-dot]');
    if (!url || !main) return;

    let token = config.dataset.token || '';
    let jeda = INTERVAL_MS;
    let timer = null;
    let sibuk = false;
    let tertunda = false;
    let adaAktivitas = false;

    // Aktivitas nyata pengguna dilaporkan agar batas 30 menit tidak aktif tetap berlaku
    ['pointerdown', 'keydown', 'touchstart', 'wheel'].forEach((nama) =>
        window.addEventListener(nama, () => (adaAktivitas = true), { passive: true }),
    );

    const setDot = (hidup) => dot?.classList.toggle('is-off', !hidup);

    const jadwalkan = (ms = jeda) => {
        window.clearTimeout(timer);
        if (document.hidden) return;
        timer = window.setTimeout(periksa, ms);
    };

    async function perbarui() {
        if (mode === 'daftar') {
            window.dispatchEvent(new CustomEvent('sg:live-change'));
            return;
        }
        if (sedangDipakai(main)) {
            tertunda = true;
            return;
        }
        tertunda = false;
        try {
            await gantiKonten(main, announce);
        } catch {
            // Gagal sesaat tidak masalah: pemeriksaan berikutnya mencoba lagi
        }
    }

    async function periksa() {
        if (sibuk || document.hidden) return;
        sibuk = true;
        try {
            const alamat = new URL(url, window.location.origin);
            if (adaAktivitas) alamat.searchParams.set('aktif', '1');
            adaAktivitas = false;

            const respons = await window.fetch(alamat.toString(), {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                cache: 'no-store',
            });

            if (respons.status === 401 || respons.status === 419) {
                window.location.href = '/login';
                return;
            }
            if (respons.status === 429) {
                const tunggu = Number.parseInt(respons.headers.get('Retry-After') || '0', 10) * 1000;
                jeda = Math.min(Math.max(tunggu, jeda * 2), INTERVAL_MAKS_MS);
                setDot(false);
                return;
            }
            if (!respons.ok) throw new Error('gagal');

            const data = await respons.json();
            jeda = INTERVAL_MS;
            setDot(true);

            if (typeof data.badge === 'number') sinkronLencana(data.badge);

            if (typeof data.token === 'string' && data.token !== token) {
                token = data.token;
                await perbarui();
            } else if (tertunda) {
                await perbarui();
            }
        } catch {
            jeda = Math.min(jeda * 2, INTERVAL_MAKS_MS);
            setDot(false);
        } finally {
            sibuk = false;
            jadwalkan();
        }
    }

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) window.clearTimeout(timer);
        else periksa();
    });

    jadwalkan(1500);
}
