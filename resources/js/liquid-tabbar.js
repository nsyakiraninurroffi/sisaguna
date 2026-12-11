/**
 * Liquid tab bar: lensa kaca yang meluncur di antara tab dengan fisika pegas.
 *
 * Perilaku:
 *  - meluncur dengan pegas yang sedikit memantul seperti kaca (keyframe dari persamaan pegas teredam)
 *  - squash-and-stretch tipis sesuai kecepatan lensa
 *  - press: bar dan lensa membesar, kaca lebih bening (diatur CSS lewat data-pressed)
 *  - drag/scrub: lensa mengikuti jari, rubber-band di tepi, lepas = snap lalu pindah halaman
 *  - lintas halaman: View Transitions (CSS) atau, bila tidak didukung, animasi dari tab lama
 *    lewat sessionStorage
 *  - keyboard: panah kiri/kanan, Home, End. Tanpa JS bar tetap berfungsi sebagai tautan biasa.
 */
const STORAGE_KEY = 'sg-tab-from';
const DRAG_THRESHOLD = 6;
const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
const supportsViewTransitions = typeof window.CSSViewTransitionRule !== 'undefined';

/**
 * Frame animasi untuk lensa dari `from` ke `to` (px): pegas teredam sedikit kurang (zeta 0,66)
 * sehingga melewati tujuan sekitar 6 persen lalu mengendap, seperti kaca yang dilepas.
 * Peregangan (squash) tipis mengikuti kecepatan.
 */
function springFrames(from, to, itemWidth) {
    const zeta = 0.66;
    const omega = 11;
    const omegaD = omega * Math.sqrt(1 - zeta * zeta);
    const duration = 0.9;
    const steps = 56;
    const d0 = from - to;
    const dist = Math.abs(d0);
    const position = (t) =>
        to + d0 * Math.exp(-zeta * omega * t) * (Math.cos(omegaD * t) + ((zeta * omega) / omegaD) * Math.sin(omegaD * t));

    const xs = [];
    for (let i = 0; i <= steps; i++) xs.push(position((i / steps) * duration));
    xs[steps] = to;

    const velocities = xs.map((x, i) => (i === 0 ? 0 : Math.abs(x - xs[i - 1])));
    const vMax = Math.max(...velocities, 0.0001);
    const amplitude = Math.min(0.04 + (0.04 * dist) / Math.max(itemWidth, 1), 0.09);

    return {
        duration: duration * 1000,
        frames: xs.map((x, i) => {
            const k = velocities[i] / vMax;
            const sx = 1 + amplitude * k;
            const sy = 1 - amplitude * 0.45 * k;
            return { transform: `translate3d(${x.toFixed(2)}px, 0, 0) scale(${sx.toFixed(3)}, ${sy.toFixed(3)})` };
        }),
    };
}

function haptic() {
    try {
        if (reduceMotion.matches) return;
        // Aplikasi Capacitor: umpan balik native bila plugin Haptics tersedia, jika tidak getaran peramban
        const native = window.Capacitor?.Plugins?.Haptics;
        if (native?.impact) {
            native.impact({ style: 'LIGHT' });
        } else if (navigator.vibrate) {
            navigator.vibrate(10);
        }
    } catch {
        /* tidak semua perangkat mendukung getaran */
    }
}

function initTabbar(bar) {
    const track = bar.querySelector('[data-tabbar-track]');
    const lens = bar.querySelector('[data-lens]');
    const items = Array.from(bar.querySelectorAll('[data-tab]'));
    if (!track || !lens || items.length === 0) return;

    const activeIndexAtLoad = items.findIndex((el) => el.getAttribute('aria-current') === 'page');
    let activeIndex = activeIndexAtLoad;
    let anim = null;
    let drag = null;
    let suppressClick = false;

    const currentX = () => new DOMMatrix(getComputedStyle(lens).transform).m41;

    function place(item) {
        lens.style.setProperty('--lens-x', `${item.offsetLeft}px`);
        lens.style.setProperty('--lens-w', `${item.offsetWidth}px`);
    }

    function stopAnim() {
        if (anim) {
            anim.cancel();
            anim = null;
        }
    }

    function markTarget(item) {
        items.forEach((el) => {
            if (el === item) el.setAttribute('data-lens-target', '');
            else el.removeAttribute('data-lens-target');
        });
    }

    /** Pindahkan lensa ke tab dengan pegas. `fromX` default: posisi lensa saat ini. */
    function moveTo(item, { animate = true, fromX = null } = {}) {
        const startX = fromX ?? currentX();
        stopAnim();
        place(item);
        bar.removeAttribute('data-empty');
        if (!animate || reduceMotion.matches) return Promise.resolve();

        const { frames, duration } = springFrames(startX, item.offsetLeft, item.offsetWidth);
        anim = lens.animate(frames, { duration, easing: 'linear' });
        const finished = anim.finished.catch(() => {});
        return finished.then(() => {
            anim = null;
        });
    }

    function nearestIndex(x) {
        let best = 0;
        let bestDist = Infinity;
        items.forEach((el, i) => {
            const dist = Math.abs(el.offsetLeft + el.offsetWidth / 2 - x);
            if (dist < bestDist) {
                best = i;
                bestDist = dist;
            }
        });
        return best;
    }

    /** Rubber-band: di luar batas lensa hanya bergerak sebagian kecil dari jarak jari. */
    function rubber(x, min, max) {
        if (x < min) return min - Math.sqrt(min - x) * 3;
        if (x > max) return max + Math.sqrt(x - max) * 3;
        return x;
    }

    // ---- Keadaan awal ----
    if (activeIndex >= 0) {
        place(items[activeIndex]);
        const from = Number.parseInt(sessionStorage.getItem(STORAGE_KEY) ?? '', 10);
        sessionStorage.removeItem(STORAGE_KEY);
        if (!supportsViewTransitions && !reduceMotion.matches && Number.isInteger(from) && from !== activeIndex && items[from]) {
            moveTo(items[activeIndex], { fromX: items[from].offsetLeft });
        }
    } else {
        bar.setAttribute('data-empty', '');
    }
    bar.setAttribute('data-ready', '');

    new ResizeObserver(() => {
        if (drag || anim) return;
        const target = items[activeIndex] ?? null;
        if (target) place(target);
    }).observe(track);

    // ---- Tekan dan geser ----
    track.addEventListener('pointerdown', (event) => {
        if (event.button !== 0 || !event.isPrimary) return;
        const tab = event.target.closest('[data-tab]');
        if (!tab) return;
        bar.setAttribute('data-pressed', '');
        if (event.pointerType === 'touch') haptic();
        drag = {
            id: event.pointerId,
            startX: event.clientX,
            moved: false,
            offset: 0,
        };
    });

    track.addEventListener('pointermove', (event) => {
        if (!drag || event.pointerId !== drag.id) return;
        const dx = event.clientX - drag.startX;

        if (!drag.moved) {
            if (Math.abs(dx) < DRAG_THRESHOLD || activeIndex < 0) return;
            drag.moved = true;
            stopAnim();
            const lensX = currentX();
            const rect = track.getBoundingClientRect();
            drag.offset = event.clientX - rect.left - lensX;
            try {
                track.setPointerCapture(event.pointerId);
            } catch {
                /* pointer sudah dilepas */
            }
        }

        const rect = track.getBoundingClientRect();
        const lensW = items[activeIndex].offsetWidth;
        const minX = items[0].offsetLeft;
        const maxX = items[items.length - 1].offsetLeft;
        const rawX = event.clientX - rect.left - drag.offset;
        const x = rubber(rawX, minX, maxX);
        lens.style.setProperty('--lens-x', `${x}px`);
        lens.style.setProperty('--lens-w', `${lensW}px`);

        const idx = nearestIndex(x + lensW / 2);
        if (items[idx] && drag.preview !== idx) {
            drag.preview = idx;
            markTarget(items[idx]);
            if (event.pointerType === 'touch') haptic();
        }
    });

    function endPress(event) {
        if (!drag || event.pointerId !== drag.id) return;
        const wasDrag = drag.moved;
        const preview = drag.preview;
        drag = null;
        bar.removeAttribute('data-pressed');
        markTarget(null);
        if (!wasDrag) return;

        suppressClick = true;
        setTimeout(() => (suppressClick = false), 0);

        if (event.type === 'pointercancel') {
            moveTo(items[activeIndex]);
            return;
        }

        const target = items[preview ?? activeIndex];
        const startX = currentX();
        // Lepas: snap dengan pegas lalu aktifkan tab (tautan = pindah halaman, tombol = klik)
        const snap = moveTo(target, { fromX: startX });
        if (target === items[activeIndex]) return;
        if (target.tagName === 'A') {
            sessionStorage.setItem(STORAGE_KEY, String(activeIndex));
            const go = () => {
                window.location.href = target.href;
            };
            reduceMotion.matches ? go() : Promise.race([snap, new Promise((r) => setTimeout(r, 360))]).then(go);
        } else {
            snap.then(() => target.click());
        }
    }

    track.addEventListener('pointerup', endPress);
    track.addEventListener('pointercancel', endPress);

    // ---- Klik dan keyboard ----
    track.addEventListener('click', (event) => {
        if (suppressClick) {
            event.preventDefault();
            event.stopPropagation();
            return;
        }
        const tab = event.target.closest('a[data-tab]');
        if (!tab || activeIndex < 0 || event.defaultPrevented) return;
        const idx = items.indexOf(tab);
        if (idx === activeIndex) return;
        sessionStorage.setItem(STORAGE_KEY, String(activeIndex));
        if (!supportsViewTransitions) moveTo(tab);
    }, true);

    track.addEventListener('keydown', (event) => {
        const tab = event.target.closest('[data-tab]');
        if (!tab) return;
        const i = items.indexOf(tab);
        let next = null;
        if (event.key === 'ArrowRight' || event.key === 'ArrowDown') next = items[(i + 1) % items.length];
        if (event.key === 'ArrowLeft' || event.key === 'ArrowUp') next = items[(i - 1 + items.length) % items.length];
        if (event.key === 'Home') next = items[0];
        if (event.key === 'End') next = items[items.length - 1];
        if (next) {
            event.preventDefault();
            next.focus();
        }
    });

    // ---- Tombol Akun (membuka sheet): lensa ikut pindah selama sheet terbuka ----
    const sheet = document.getElementById('sg-account');
    const accountTab = items.find((el) => el.hasAttribute('data-account-open'));
    if (sheet && accountTab) {
        sheet.addEventListener('close', () => {
            if (activeIndex >= 0) moveTo(items[activeIndex]);
            else bar.setAttribute('data-empty', '');
            accountTab.setAttribute('aria-expanded', 'false');
        });
        accountTab.addEventListener('click', () => {
            moveTo(accountTab);
            accountTab.setAttribute('aria-expanded', 'true');
        });
    }
}

/** Sheet akun: membuka dari tombol mana pun bertanda data-account-open, menutup lewat latar atau tombol. */
function initAccountSheet() {
    const sheet = document.getElementById('sg-account');
    if (!(sheet instanceof HTMLDialogElement)) return;

    document.querySelectorAll('[data-account-open]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!sheet.open) sheet.showModal();
        });
    });
    sheet.querySelectorAll('[data-dialog-close]').forEach((btn) => btn.addEventListener('click', () => sheet.close()));
    sheet.addEventListener('click', (event) => {
        if (event.target === sheet) sheet.close();
    });
}

export function initLiquidTabbar() {
    document.querySelectorAll('[data-liquid-tabbar]').forEach(initTabbar);
    initAccountSheet();
}
