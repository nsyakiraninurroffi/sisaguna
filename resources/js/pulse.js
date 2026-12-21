/**
 * Interaksi "hidup" untuk kartu dan grafik:
 *  - angka menghitung naik saat terlihat ([data-countup])
 *  - grafik mingguan bisa disentuh atau dipilih keyboard, dengan pembacaan angka di atasnya
 *  - penanda segmen (tema) meluncur ke pilihan aktif
 *  - kartu donasi membesar menjadi halaman detail (View Transitions lintas dokumen)
 * Semua gerak mati bila pengguna meminta gerakan dikurangi.
 */
const reduced = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const easeOut = (t) => 1 - Math.pow(1 - t, 3);

/** Mengurai teks berformat Indonesia: "1.086,0 kg" menjadi { nilai: 1086, desimal: 1, awalan: '', akhiran: ' kg' }. */
function urai(teks) {
    const m = teks.match(/^(\s*)(\d{1,3}(?:\.\d{3})*|\d+)(?:,(\d+))?([\s\S]*)$/);
    if (!m) return null;
    const desimal = m[3]?.length ?? 0;
    return { awalan: m[1], nilai: Number.parseFloat(`${m[2].replace(/\./g, '')}.${m[3] ?? '0'}`), desimal, akhiran: m[4] };
}

function initCountUp() {
    if (reduced()) return;
    const els = Array.from(document.querySelectorAll('[data-countup]'));
    if (!els.length) return;

    const io = new IntersectionObserver(
        (entri) => {
            entri.forEach((e) => {
                if (!e.isIntersecting) return;
                io.unobserve(e.target);
                jalankan(e.target);
            });
        },
        { threshold: 0.4 },
    );

    function jalankan(el) {
        const p = urai(el.textContent ?? '');
        if (!p || !Number.isFinite(p.nilai)) return;
        const fmt = new Intl.NumberFormat('id-ID', { minimumFractionDigits: p.desimal, maximumFractionDigits: p.desimal });
        const akhir = el.textContent;
        const start = performance.now();
        const durasi = 1100;
        const frame = (now) => {
            const t = Math.min((now - start) / durasi, 1);
            el.textContent = t < 1 ? `${p.awalan}${fmt.format(p.nilai * easeOut(t))}${p.akhiran}` : akhir;
            if (t < 1) requestAnimationFrame(frame);
        };
        requestAnimationFrame(frame);
    }

    els.forEach((el) => io.observe(el));
}

/**
 * Mengaktifkan grafik mingguan. Dapat dipanggil ulang untuk bagian halaman yang baru diganti
 * (`root`), sehingga tombol minggu tetap berfungsi setelah pembaruan langsung.
 */
export function initChart(root = document) {
    root.querySelectorAll('[data-chart]').forEach((chart) => {
        const readout = chart.querySelector('[data-chart-readout]');
        const weeks = Array.from(chart.querySelectorAll('[data-week]'));
        const fmt = new Intl.NumberFormat('id-ID');
        if (!weeks.length) return;

        const select = (btn) => {
            weeks.forEach((w) => w.setAttribute('aria-pressed', String(w === btn)));
            if (readout) {
                readout.textContent = `Minggu ${btn.dataset.range}: ${fmt.format(Number(btn.dataset.a))} tersalurkan, ${fmt.format(Number(btn.dataset.b))} didaur ulang, ${fmt.format(Number(btn.dataset.c))} kedaluwarsa.`;
            }
        };
        weeks.forEach((w) => {
            w.addEventListener('click', () => select(w));
            w.addEventListener('pointerenter', (e) => e.pointerType === 'mouse' && select(w));
            w.addEventListener('focus', () => select(w));
        });
        select(weeks[weeks.length - 1]);

        // Batang tumbuh bergantian saat grafik terlihat
        if (!reduced()) {
            new IntersectionObserver(
                (entri, io) => {
                    if (!entri[0].isIntersecting) return;
                    chart.setAttribute('data-in', '');
                    io.disconnect();
                },
                { threshold: 0.3 },
            ).observe(chart);
        } else {
            chart.setAttribute('data-in', '');
        }
    });
}

function initSegments() {
    document.querySelectorAll('.sg-segment').forEach((seg) => {
        const tombol = Array.from(seg.querySelectorAll('button'));
        const sinkron = () => {
            const i = tombol.findIndex((b) => b.getAttribute('aria-pressed') === 'true');
            seg.style.setProperty('--seg-n', String(tombol.length));
            seg.style.setProperty('--seg-i', String(Math.max(i, 0)));
            seg.toggleAttribute('data-empty', i < 0);
        };
        sinkron();
        new MutationObserver(sinkron).observe(seg, { attributes: true, subtree: true, attributeFilter: ['aria-pressed'] });
    });
}

/** Kartu donasi menjadi halaman detail: kartu asal dan elemen detail berbagi nama transisi. */
function initCardZoom() {
    if (!('onpageswap' in window)) return;

    window.addEventListener('pageswap', (e) => {
        if (!e.viewTransition || !e.activation?.entry) return;
        const tujuan = new URL(e.activation.entry.url).pathname;
        const link = Array.from(document.querySelectorAll('a[href]')).find((a) => new URL(a.href, location.href).pathname === tujuan && a.closest('.glass-card'));
        const kartu = link?.closest('.glass-card');
        if (kartu) kartu.style.viewTransitionName = 'sg-zoom';
    });

    window.addEventListener('pagereveal', (e) => {
        if (!e.viewTransition) return;
        const detail = document.querySelector('[data-vt-detail]');
        if (!detail) return;
        detail.style.viewTransitionName = 'sg-zoom';
        e.viewTransition.finished.finally(() => {
            detail.style.viewTransitionName = '';
        });
    });
}

export function initPulse() {
    initCountUp();
    initChart();
    initSegments();
    initCardZoom();
}
