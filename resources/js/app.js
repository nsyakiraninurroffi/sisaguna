import './bootstrap';
import { initMotion } from './motion';
import { initTheme } from './theme';
import { initLiquidTabbar } from './liquid-tabbar';
import { initPwa } from './pwa';
import { initReveal } from './reveal';
import { initMascots } from './mascot';
import { initSky } from './sky';
import { initPulse } from './pulse';
import { initLiquid } from './liquid';
import { initLive } from './live';
import { initDraggableWords } from './draggable-word';
import { initAsisten } from './asisten';

document.addEventListener('DOMContentLoaded', () => {
    initTheme();
    initPwa();
    initLiquidTabbar();
    initMotion();
    initReveal();
    initMascots();
    initSky();
    initPulse();
    initLiquid();
    initLive();
    initDraggableWords();
    initAsisten();
    initPasswordToggles();
    initDemoAccountChips();
});

/**
 * Mengaktifkan tombol tampilkan/sembunyikan kata sandi pada halaman login.
 */
function initPasswordToggles() {
    document.querySelectorAll('[data-password-toggle]').forEach((btn) => {
        const targetId = btn.getAttribute('aria-controls');
        const input = targetId ? document.getElementById(targetId) : null;
        if (!(input instanceof HTMLInputElement)) return;

        const iconShow = btn.querySelector('[data-eye-show]');
        const iconHide = btn.querySelector('[data-eye-hide]');

        btn.addEventListener('click', () => {
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            btn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
            btn.setAttribute('aria-label', isHidden ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');

            if (iconShow && iconHide) {
                iconShow.classList.toggle('hidden', isHidden);
                iconHide.classList.toggle('hidden', !isHidden);
            }
        });
    });
}

/**
 * Mengisi otomatis email dan kata sandi saat chip akun demo diklik pada APP_ENV=local.
 */
function initDemoAccountChips() {
    const chips = document.querySelectorAll('[data-demo-email]');
    if (!chips.length) return;

    const emailInput = document.getElementById('email');
    const passwordInput = document.getElementById('password');
    const statusText = document.getElementById('demo-chip-status');

    if (!(emailInput instanceof HTMLInputElement) || !(passwordInput instanceof HTMLInputElement)) {
        return;
    }

    chips.forEach((chip) => {
        chip.addEventListener('click', () => {
            const demoEmail = chip.dataset.demoEmail || '';
            const demoPassword = chip.dataset.demoPassword || 'password';
            const demoLabel = chip.dataset.demoLabel || demoEmail;

            emailInput.value = demoEmail;
            passwordInput.value = demoPassword;
            // Beri tahu maskot (dan pendengar lain) bahwa kolom email berubah
            emailInput.dispatchEvent(new Event('input', { bubbles: true }));

            chips.forEach((item) => {
                item.classList.remove('border-brand-700', 'bg-brand-100', 'ring-2', 'ring-brand-700/20');
            });
            chip.classList.add('border-brand-700', 'bg-brand-100', 'ring-2', 'ring-brand-700/20');

            if (statusText) {
                statusText.textContent = `Akun ${demoLabel} (${demoEmail}) siap dipakai. Klik tombol Masuk.`;
                statusText.classList.remove('hidden');
            }

            emailInput.focus();
        });
    });
}
