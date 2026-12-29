/**
 * Asisten SisaGuna di sisi browser.
 * Hanya memanggil rute aplikasi sendiri (CSP connect-src 'self'); Gemini dipanggil dari server.
 * Semua teks dari server dirender lewat textContent/DOM, tidak pernah innerHTML.
 */

const MAKS_RIWAYAT = 6;
const MAKS_TEKS_RIWAYAT = 800;

let riwayat = [];
let ringkasanTerakhir = null;

/** Merender satu baris teks: **tebal** menjadi <strong>, sisanya teks biasa. */
function isiBaris(el, baris) {
    baris.split(/(\*\*[^*]+\*\*)/g).forEach((potong) => {
        if (/^\*\*[^*]+\*\*$/.test(potong)) {
            const tebal = document.createElement('strong');
            tebal.textContent = potong.slice(2, -2);
            el.append(tebal);
        } else if (potong) {
            el.append(document.createTextNode(potong));
        }
    });
}

/** Mengisi wadah dengan paragraf dari teks jawaban (butir "- " atau "* " menjadi "•"). */
function isiTeks(wadah, teks) {
    wadah.replaceChildren();
    teks
        .split(/\n+/)
        .map((baris) => baris.trim().replace(/^[-*]\s+/, '• '))
        .filter(Boolean)
        .forEach((baris) => {
            const p = document.createElement('p');
            isiBaris(p, baris);
            wadah.append(p);
        });
}

async function kirimJson(url, token, badan) {
    const respons = await window.fetch(url, {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': token,
            'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'same-origin',
        body: JSON.stringify(badan ?? {}),
    });

    if (respons.status === 401 || respons.status === 419) {
        window.location.href = '/login';
        throw new Error('sesi');
    }
    if (respons.status === 429) {
        throw new Error('Pelan-pelan ya, Ompi butuh jeda sebentar. Coba lagi sebentar lagi.');
    }
    if (respons.status === 422) {
        const data = await respons.json().catch(() => ({}));
        const pesan = Object.values(data.errors ?? {})[0]?.[0];
        throw new Error(pesan || 'Pertanyaan tidak valid.');
    }
    if (!respons.ok) {
        const data = await respons.json().catch(() => ({}));
        throw new Error(data.pesan || 'Ompi lagi tidak bisa dihubungi. Coba lagi sebentar ya.');
    }

    return respons.json();
}

function initChat(dialog) {
    const form = dialog.querySelector('[data-asisten-form]');
    const input = dialog.querySelector('[data-asisten-input]');
    const log = dialog.querySelector('[data-asisten-log]');
    const kirim = dialog.querySelector('[data-asisten-kirim]');
    const saran = dialog.querySelector('[data-asisten-saran]');
    if (!(form instanceof HTMLFormElement) || !input || !log || !kirim) return;

    const token = () => form.querySelector('input[name="_token"]')?.value ?? '';
    const reduced = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const gulir = () => log.scrollTo({ top: log.scrollHeight, behavior: reduced() ? 'auto' : 'smooth' });

    function tambahPesan(peran, teks, opsi = {}) {
        const el = document.createElement('div');
        el.className = 'sg-asisten-msg';
        el.dataset.peran = peran;
        if (opsi.galat) el.setAttribute('data-galat', '');
        isiTeks(el, teks);
        log.append(el);
        gulir();
        return el;
    }

    function tampilkanMengetik() {
        const el = document.createElement('div');
        el.className = 'sg-asisten-msg';
        el.dataset.peran = 'model';
        el.setAttribute('role', 'status');
        el.setAttribute('aria-label', 'Sedang menyusun jawaban');
        el.innerHTML = '<span class="sg-asisten-mengetik" aria-hidden="true"><i></i><i></i><i></i></span>';
        log.append(el);
        gulir();
        return el;
    }

    function aturTinggi() {
        input.style.height = 'auto';
        input.style.height = `${Math.min(input.scrollHeight, 128)}px`;
    }

    async function tanya(pertanyaan) {
        const teks = pertanyaan.trim();
        if (teks.length < 2 || kirim.disabled) return;

        saran?.remove();
        tambahPesan('user', teks);
        input.value = '';
        aturTinggi();
        kirim.disabled = true;
        input.disabled = true;
        dialog.dataset.sibuk = 'true';
        const mengetik = tampilkanMengetik();

        try {
            const data = await kirimJson(form.action, token(), {
                pertanyaan: teks,
                riwayat: riwayat.map((g) => ({ peran: g.peran, teks: g.teks.slice(0, MAKS_TEKS_RIWAYAT) })),
            });
            mengetik.remove();
            tambahPesan('model', String(data.jawaban ?? ''));
            riwayat.push({ peran: 'user', teks }, { peran: 'model', teks: String(data.jawaban ?? '') });
            riwayat = riwayat.slice(-MAKS_RIWAYAT);
        } catch (galat) {
            mengetik.remove();
            if (galat.message !== 'sesi') tambahPesan('model', galat.message, { galat: true });
        } finally {
            delete dialog.dataset.sibuk;
            kirim.disabled = false;
            input.disabled = false;
            input.focus();
        }
    }

    // Tombol kirim bertipe button (bukan submit) supaya pengaman kirim-form global tidak mengganti isinya
    kirim.addEventListener('click', () => tanya(input.value));
    form.addEventListener('submit', (event) => event.preventDefault());

    // Enter mengirim, Shift+Enter baris baru
    input.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
            event.preventDefault();
            tanya(input.value);
        }
    });
    input.addEventListener('input', aturTinggi);

    dialog.querySelectorAll('[data-asisten-saran-item]').forEach((tombol) =>
        tombol.addEventListener('click', () => tanya(tombol.textContent ?? '')),
    );
}

/** Tombol "Ringkasan AI" di dashboard admin. Hasil dipertahankan saat konten diganti pembaruan langsung. */
function initRingkasan(dialog) {
    const token = () => dialog.querySelector('input[name="_token"]')?.value ?? '';

    function pasang() {
        const tombol = document.querySelector('[data-asisten-ringkasan]');
        const kartu = document.querySelector('[data-asisten-ringkasan-hasil]');
        if (!(tombol instanceof HTMLElement) || !kartu) return;

        const tampil = (data) => {
            const isi = kartu.querySelector('[data-asisten-ringkasan-isi]');
            if (isi) isiTeks(isi, data.ringkasan);
            kartu.hidden = false;
        };

        if (ringkasanTerakhir) tampil(ringkasanTerakhir);

        tombol.addEventListener('click', async () => {
            if (tombol.hasAttribute('disabled')) return;
            const labelAsli = tombol.textContent;
            tombol.setAttribute('disabled', '');
            tombol.textContent = 'Ompi menyusun...';
            try {
                const data = await kirimJson(tombol.dataset.url ?? '', token(), {});
                ringkasanTerakhir = data;
                tampil(data);
            } catch (galat) {
                if (galat.message !== 'sesi') {
                    ringkasanTerakhir = null;
                    tampil({ ringkasan: galat.message });
                }
            } finally {
                tombol.removeAttribute('disabled');
                tombol.textContent = labelAsli;
            }
        });
    }

    pasang();
    window.addEventListener('sg:live-updated', pasang);
}

export function initAsisten() {
    const dialog = document.getElementById('sg-asisten');
    if (!(dialog instanceof HTMLDialogElement)) return;

    document.querySelectorAll('[data-asisten-open]').forEach((tombol) =>
        tombol.addEventListener('click', () => {
            if (!dialog.open) dialog.showModal();
            dialog.querySelector('[data-asisten-input]')?.focus();
        }),
    );
    dialog.querySelectorAll('[data-dialog-close]').forEach((tombol) => tombol.addEventListener('click', () => dialog.close()));
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) dialog.close();
    });

    initChat(dialog);
    initRingkasan(dialog);
}
