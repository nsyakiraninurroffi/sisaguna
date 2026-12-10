/**
 * Panel langit: pagi (biru dan persik), siang, dan sore (biru tua dan merah muda).
 * Fase awal mengikuti jam perangkat. Memilih fase menggerakkan matahari dan bulan di sepanjang
 * busur dengan gerak tenang, memudarkan langit, dan mengganti pose maskot (digores).
 */
import { getMascot } from './mascot';

const MODES = {
    pagi: { sun: 0.16, moon: -0.35, pose: 'sapa', sapa: 'Selamat pagi! Mari selamatkan sisa MBG.' },
    siang: { sun: 0.5, moon: -0.35, pose: 'senang', sapa: 'Siang! Sisa MBG masih bisa jadi guna.' },
    sore: { sun: 0.98, moon: 0.34, pose: 'ngantuk', sapa: 'Sore ini pun, sisa MBG tetap bisa disalurkan.' },
};

const reduced = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const ease = (t) => (t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2);

function modeDariJam(jam) {
    if (jam >= 5 && jam < 11) return 'pagi';
    if (jam >= 11 && jam < 15) return 'siang';
    return 'sore';
}

function initScene(scene) {
    const sun = scene.querySelector('[data-sun]');
    const moon = scene.querySelector('[data-moon]');
    const chips = Array.from(scene.querySelectorAll('[data-sky-chip]'));
    const mascot = getMascot(scene.querySelector('[data-mascot]'));
    const state = { sun: 0, moon: -0.35 };
    let raf = 0;

    /** Posisi di busur: t=0 kiri horizon, t=0.5 puncak, t=1 kanan horizon. */
    function place(el, t) {
        const w = scene.clientWidth;
        const h = scene.clientHeight;
        const size = el.offsetWidth;
        const x = w * (0.08 + 0.84 * t) - size / 2;
        const y = h * (0.64 - 0.5 * Math.sin(Math.PI * t)) - size / 2;
        el.style.transform = `translate3d(${x.toFixed(1)}px, ${y.toFixed(1)}px, 0)`;
    }
    const draw = () => {
        place(sun, state.sun);
        place(moon, state.moon);
    };

    function travel(toSun, toMoon) {
        cancelAnimationFrame(raf);
        if (reduced()) {
            state.sun = toSun;
            state.moon = toMoon;
            draw();
            return;
        }
        const from = { ...state };
        const start = performance.now();
        const duration = 1400;
        const step = (now) => {
            const k = ease(Math.min((now - start) / duration, 1));
            state.sun = from.sun + (toSun - from.sun) * k;
            state.moon = from.moon + (toMoon - from.moon) * k;
            draw();
            if (k < 1) raf = requestAnimationFrame(step);
        };
        raf = requestAnimationFrame(step);
    }

    function setMode(mode, { first = false, user = false } = {}) {
        const m = MODES[mode];
        scene.dataset.mode = mode;
        chips.forEach((c) => c.setAttribute('aria-pressed', String(c.dataset.skyChip === mode)));

        if (first) {
            state.sun = m.sun;
            state.moon = m.moon;
            draw();
        } else {
            travel(m.sun, m.moon);
        }

        if (!mascot) return;
        let teks = m.sapa;
        if (mode === 'sore' && !user) {
            const jam = new Date().getHours();
            if (jam >= 18 || jam < 5) teks = 'Selamat malam. Sisa MBG tetap bisa disalurkan.';
        }
        // Salam pembuka muncul sebentar setelah halaman terbuka, agar gerakannya terlihat
        const jalan = () => {
            mascot.setPose(m.pose);
            mascot.say(teks, { hold: 7000 });
        };
        first ? setTimeout(jalan, 900) : jalan();
    }

    chips.forEach((c) => c.addEventListener('click', () => setMode(c.dataset.skyChip, { user: true })));
    new ResizeObserver(draw).observe(scene);

    setMode(modeDariJam(new Date().getHours()), { first: true });
}

export function initSky() {
    document.querySelectorAll('[data-sky-scene]').forEach(initScene);
}
