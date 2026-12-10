/**
 * Pengaturan tampilan: tema terang/gelap/sistem dan mode "Kaca solid".
 * Nilai awal sudah dipasang oleh skrip inline di <head> (views/partials/head.blade.php)
 * supaya tidak ada kilatan tema. Berkas ini hanya mengurus interaksi setelah halaman dimuat.
 */
const THEME_KEY = 'sg-theme';
const GLASS_KEY = 'sg-glass';
const META_COLOR = { light: '#eef6f0', dark: '#09110d' };

const root = document.documentElement;
const media = window.matchMedia('(prefers-color-scheme: dark)');

function safeGet(key, fallback) {
    try {
        return window.localStorage.getItem(key) || fallback;
    } catch {
        return fallback;
    }
}

function safeSet(key, value) {
    try {
        window.localStorage.setItem(key, value);
    } catch {
        /* penyimpanan diblokir: preferensi hanya berlaku di halaman ini */
    }
}

function resolveTheme(pref) {
    return pref === 'dark' || (pref === 'system' && media.matches) ? 'dark' : 'light';
}

export function applyTheme(pref) {
    const theme = resolveTheme(pref);
    root.dataset.theme = theme;
    root.dataset.themePref = pref;

    const meta = document.querySelector('meta[name="theme-color"]');
    if (meta) meta.setAttribute('content', META_COLOR[theme]);

    document.querySelectorAll('[data-theme-set]').forEach((btn) => {
        btn.setAttribute('aria-pressed', btn.dataset.themeSet === pref ? 'true' : 'false');
    });

    document.querySelectorAll('[data-theme-cycle]').forEach((btn) => {
        btn.setAttribute('aria-label', theme === 'dark' ? 'Ganti ke mode terang' : 'Ganti ke mode gelap');
        btn.setAttribute('title', theme === 'dark' ? 'Mode terang' : 'Mode gelap');
    });
}

function applyGlass(solid) {
    if (solid) {
        root.dataset.glass = 'solid';
        root.classList.remove('sg-refract');
    } else {
        delete root.dataset.glass;
    }

    document.querySelectorAll('[data-glass-toggle]').forEach((input) => {
        input.checked = solid;
    });
}

export function initTheme() {
    applyTheme(safeGet(THEME_KEY, 'system'));
    applyGlass(safeGet(GLASS_KEY, 'auto') === 'solid');

    document.querySelectorAll('[data-theme-set]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const pref = btn.dataset.themeSet || 'system';
            safeSet(THEME_KEY, pref);
            applyTheme(pref);
        });
    });

    // Tombol cepat di header: terang <-> gelap (mengabaikan "sistem" supaya hasilnya selalu terlihat)
    document.querySelectorAll('[data-theme-cycle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const next = root.dataset.theme === 'dark' ? 'light' : 'dark';
            safeSet(THEME_KEY, next);
            applyTheme(next);
        });
    });

    document.querySelectorAll('[data-glass-toggle]').forEach((input) => {
        input.addEventListener('change', () => {
            safeSet(GLASS_KEY, input.checked ? 'solid' : 'auto');
            applyGlass(input.checked);
        });
    });

    // Ikuti perubahan tema sistem selama pilihan pengguna masih "sistem"
    media.addEventListener('change', () => {
        if (safeGet(THEME_KEY, 'system') === 'system') applyTheme('system');
    });
}
