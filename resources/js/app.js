import './bootstrap';

document.addEventListener('DOMContentLoaded', () => {
    initMobileMenu();
    initCountdowns();
    initFormSubmitGuards();
});

/**
 * Mengatur menu hamburger responsif yang aksesibel (aria-expanded dan tutup via tombol Esc).
 */
function initMobileMenu() {
    const toggle = document.getElementById('nav-toggle');
    const menu = document.getElementById('mobile-menu');
    if (!toggle || !menu) return;

    const closeMenu = (returnFocus = false) => {
        menu.classList.add('hidden');
        toggle.setAttribute('aria-expanded', 'false');
        toggle.setAttribute('aria-label', 'Buka menu navigasi');
        if (returnFocus) {
            toggle.focus();
        }
    };

    toggle.addEventListener('click', () => {
        const isOpen = toggle.getAttribute('aria-expanded') === 'true';
        if (isOpen) {
            closeMenu(false);
        } else {
            menu.classList.remove('hidden');
            toggle.setAttribute('aria-expanded', 'true');
            toggle.setAttribute('aria-label', 'Tutup menu navigasi');
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
            closeMenu(true);
        }
    });
}

/**
 * Memperbarui hitung mundur sisa waktu setiap 30 detik, mengubah warna di bawah 30 menit,
 * dan menampilkan "Waktu habis" tanpa reload saat batas terlewati.
 */
function initCountdowns() {
    const elements = document.querySelectorAll('.js-countdown');
    if (!elements.length) return;

    const renderAll = () => {
        elements.forEach((el) => {
            const deadlineMs = Date.parse(el.dataset.deadline || '');
            if (Number.isNaN(deadlineMs)) return;

            const diffMs = deadlineMs - Date.now();
            el.classList.remove('text-brand-700', 'text-amber-800', 'text-red-700', 'text-gray-700');

            if (diffMs <= 0) {
                el.textContent = 'Waktu habis';
                el.classList.add('text-red-700');
                return;
            }

            const totalMinutes = Math.floor(diffMs / 60000);
            if (totalMinutes < 30) {
                el.textContent = totalMinutes <= 0 ? 'Kurang dari 1 menit' : `${totalMinutes} menit`;
                el.classList.add('text-amber-800');
                return;
            }

            const hours = Math.floor(totalMinutes / 60);
            const minutes = totalMinutes % 60;
            el.textContent = hours > 0
                ? (minutes > 0 ? `${hours} jam ${minutes} menit` : `${hours} jam`)
                : `${minutes} menit`;
            el.classList.add('text-brand-700');
        });
    };

    renderAll();
    setInterval(renderAll, 30000);
}

/**
 * Mencegah klik ganda pada tombol submit dengan status "Memproses..." serta menampilkan
 * dialog konfirmasi untuk aksi sensitif (tolak & cabut verifikasi).
 */
function initFormSubmitGuards() {
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;

        const submitter = event.submitter instanceof HTMLButtonElement
            ? event.submitter
            : form.querySelector('button[type="submit"]');

        const confirmMessage = submitter?.dataset.confirm || form.dataset.confirm;
        if (confirmMessage && !window.confirm(confirmMessage)) {
            event.preventDefault();
            return;
        }

        if (form.dataset.submitting === 'true') {
            event.preventDefault();
            return;
        }

        form.dataset.submitting = 'true';

        form.querySelectorAll('button[type="submit"]').forEach((btn) => {
            btn.disabled = true;
            btn.setAttribute('aria-disabled', 'true');
        });

        if (submitter && submitter.dataset.loadingText) {
            submitter.textContent = submitter.dataset.loadingText;
        } else if (submitter) {
            submitter.textContent = 'Memproses...';
        }
    });
}
