/**
 * Perilaku antarmuka SisaGuna: toast, sakelar, hitung mundur, pembaruan daftar mitra,
 * pengaman kirim form, dialog penolakan, dan pratinjau form PIC.
 * Animasi hanya pada toast dan menghormati prefers-reduced-motion.
 */

const DUR_FAST = 200;
const DUR_BASE = 360;

const EASE_OUT = 'cubic-bezier(0.22, 1, 0.36, 1)';

const prefersReduced = () =>
    typeof window !== 'undefined' &&
    window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const isTabVisible = () => document.visibilityState === 'visible';

/**
 * Menjalankan Web Animation API secara aman dengan fallback Reduced Motion (fade 100ms)
 * dan membersihkan will-change segera setelah animasi selesai.
 */
function animateSafe(el, keyframes, options, reducedKeyframes = [{ opacity: 0 }, { opacity: 1 }]) {
    if (!(el instanceof Element) || typeof el.animate !== 'function') {
        return null;
    }

    const reduced = prefersReduced();
    const frames = reduced ? reducedKeyframes : keyframes;
    if (!frames || !frames.length) {
        return null;
    }

    if (el instanceof HTMLElement) {
        el.style.willChange = reduced ? 'opacity' : 'transform, opacity';
    }

    const anim = el.animate(
        frames,
        reduced
            ? { duration: 100, easing: 'linear', fill: 'both' }
            : { fill: 'backwards', ...options }
    );

    const cleanup = () => {
        if (el instanceof HTMLElement) {
            el.style.willChange = '';
        }
    };

    anim.addEventListener('finish', cleanup, { once: true });
    anim.addEventListener('cancel', cleanup, { once: true });

    return anim;
}

/**
 * Toast notifikasi: masuk dengan spring, bar progres 5 detik berhenti saat hover/fokus,
 * keluar dengan fade lebih cepat, dan bisa ditutup lewat tombol atau tombol Esc.
 */
function initToasts() {
    const toasts = Array.from(document.querySelectorAll('[data-toast]'));
    if (!toasts.length) return;

    toasts.forEach((toast) => {
        let dismissTimer = null;
        let remainingMs = 5000;
        let lastResumeMs = Date.now();
        let closed = false;

        const progressEl = toast.querySelector('[data-toast-progress]');
        let progressAnim = null;

        animateSafe(
            toast,
            [
                { opacity: 0, transform: 'translateY(-14px) scale(0.97)' },
                { opacity: 1, transform: 'translateY(0) scale(1)' },
            ],
            { duration: DUR_BASE, easing: EASE_OUT }
        );

        if (progressEl && typeof progressEl.animate === 'function' && !prefersReduced()) {
            progressAnim = progressEl.animate(
                [{ transform: 'scaleX(1)' }, { transform: 'scaleX(0)' }],
                { duration: remainingMs, easing: 'linear', fill: 'forwards' }
            );
        }

        const dismiss = () => {
            if (closed) return;
            closed = true;
            window.clearTimeout(dismissTimer);
            progressAnim?.cancel();

            const out = animateSafe(
                toast,
                [
                    { opacity: 1, transform: 'translateY(0)' },
                    { opacity: 0, transform: 'translateY(-6px)' },
                ],
                { duration: DUR_FAST, easing: EASE_OUT, fill: 'forwards' },
                [{ opacity: 1 }, { opacity: 0 }]
            );

            if (out) {
                out.addEventListener('finish', () => toast.remove(), { once: true });
            } else {
                toast.remove();
            }
        };

        const pauseTimer = () => {
            window.clearTimeout(dismissTimer);
            const elapsed = Date.now() - lastResumeMs;
            remainingMs = Math.max(0, remainingMs - elapsed);
            progressAnim?.pause();
        };

        const startTimer = () => {
            if (closed) return;
            window.clearTimeout(dismissTimer);
            lastResumeMs = Date.now();
            dismissTimer = window.setTimeout(dismiss, Math.max(300, remainingMs));
            progressAnim?.play();
        };

        toast.querySelector('[data-toast-close]')?.addEventListener('click', dismiss);
        toast.addEventListener('mouseenter', pauseTimer);
        toast.addEventListener('mouseleave', startTimer);
        toast.addEventListener('focusin', pauseTimer);
        toast.addEventListener('focusout', startTimer);
        toast._sgDismiss = dismiss;

        startTimer();
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        const activeToasts = document.querySelectorAll('[data-toast]');
        const lastToast = activeToasts[activeToasts.length - 1];
        if (lastToast && typeof lastToast._sgDismiss === 'function') {
            lastToast._sgDismiss();
        }
    });
}

/**
 * Menyelaraskan aria-checked dan label teks Aktif/Nonaktif pada setiap komponen x-toggle.
 */
function syncToggleVisual(input) {
    if (!(input instanceof HTMLInputElement)) return;

    const checked = Boolean(input.checked);
    input.setAttribute('aria-checked', checked ? 'true' : 'false');

    const label = input.closest('[data-toggle-label]');
    const stateTextEl = label?.querySelector('[data-toggle-state-text]');
    if (stateTextEl && label instanceof HTMLElement) {
        stateTextEl.textContent = checked
            ? label.dataset.onLabel || 'Aktif'
            : label.dataset.offLabel || 'Nonaktif';
    }
}

/**
 * Menginisialisasi seluruh x-toggle agar memperbarui aria-checked dan teks status saat berubah.
 */
function initToggles() {
    const inputs = document.querySelectorAll('[data-toggle-label] input[role="switch"]');
    if (!inputs.length) return;

    inputs.forEach((input) => {
        if (!(input instanceof HTMLInputElement)) return;
        syncToggleVisual(input);
        input.addEventListener('change', () => syncToggleVisual(input));
    });
}

/**
 * Memperbarui hitung mundur sisa waktu serta indikator progres (hijau, kuning, merah, denyut lembut < 30 mnt).
 */
function initCountdowns() {
    const renderAll = () => {
        const countdownEls = document.querySelectorAll('.js-countdown');
        if (!countdownEls.length) return;

        const nowMs = Date.now();

        countdownEls.forEach((el) => {
            const deadlineMs = Date.parse(el.dataset.deadline || '');
            if (Number.isNaN(deadlineMs)) return;

            const startMs = Date.parse(el.dataset.start || '');
            const diffMs = deadlineMs - nowMs;
            const card = el.closest('[data-countdown-wrapper]') || el.parentElement;
            const bar = card ? card.querySelector('.js-progress-bar') : null;

            el.classList.remove('text-brand-700', 'text-amber-700', 'text-amber-800', 'text-red-700');

            let barColorClass = 'bg-solid';
            let textColorClass = 'text-brand-700';
            let pct = 100;

            if (!Number.isNaN(startMs) && deadlineMs > startMs) {
                pct = Math.max(0, Math.min(100, Math.round((diffMs / (deadlineMs - startMs)) * 100)));
            }

            if (diffMs <= 0) {
                el.textContent = 'Waktu habis';
                textColorClass = 'text-red-700';
                barColorClass = 'bg-red-600';
                pct = 0;
            } else {
                const totalMinutes = Math.floor(diffMs / 60000);
                const hours = Math.floor(totalMinutes / 60);
                const minutes = totalMinutes % 60;

                if (totalMinutes < 30) {
                    el.textContent = totalMinutes <= 0 ? 'Kurang dari 1 menit' : `${totalMinutes} menit`;
                    textColorClass = 'text-red-700';
                    barColorClass = 'bg-red-600';
                } else if (totalMinutes < 90) {
                    el.textContent =
                        hours > 0
                            ? minutes > 0
                                ? `${hours} jam ${minutes} menit`
                                : `${hours} jam`
                            : `${minutes} menit`;
                    textColorClass = 'text-amber-800';
                    barColorClass = 'bg-amber-500';
                } else {
                    el.textContent =
                        hours > 0
                            ? minutes > 0
                                ? `${hours} jam ${minutes} menit`
                                : `${hours} jam`
                            : `${minutes} menit`;
                }
            }

            el.classList.add(textColorClass);

            if (bar) {
                bar.classList.remove('bg-solid', 'bg-amber-500', 'bg-red-600');
                bar.classList.add(barColorClass);
                bar.style.width = `${pct}%`;
                bar.setAttribute('aria-valuenow', String(pct));
            }
        });
    };

    renderAll();
    window.setInterval(() => {
        if (isTabVisible()) renderAll();
    }, 30000);

    // Hitung ulang segera setelah bagian halaman diganti oleh pembaruan langsung
    window.addEventListener('sg:live-updated', renderAll);

    return renderAll;
}

/**
 * Pembaruan otomatis daftar donasi mitra (langsung saat token berubah, jadwal cadangan 30 detik) beserta skeleton >150ms,
 * sorotan item baru, filter client "Hanya yang sempat dijangkau", dan switch "Perbarui otomatis".
 */
function initMitraDonationsPolling(renderCountdowns) {
    const wrapper = document.getElementById('mitra-donations-live');
    const listContainer = document.getElementById('mitra-donations-container');
    if (!wrapper || !listContainer) return;

    const feedUrl = wrapper.dataset.feedUrl;
    if (!feedUrl) return;

    const baseIntervalMs = Math.max(10000, Number.parseInt(wrapper.dataset.pollInterval || '30000', 10) || 30000);
    const currentPage = wrapper.dataset.currentPage || '1';
    const statusTextEl = document.getElementById('mitra-poll-status');
    const statusDotEl = document.getElementById('mitra-poll-dot');
    const lastUpdatedEl = document.getElementById('mitra-last-updated');
    const reachableToggle = document.getElementById('toggle-reachable-only');
    const autoRefreshToggle = document.getElementById('toggle-auto-refresh');
    const AUTO_REFRESH_KEY = 'sg_mitra_auto_refresh';

    let timerId = null;
    let isFetching = false;
    let lastFetchMs = Date.now();
    let backoffMs = baseIntervalMs;
    let activeController = null;

    const isAutoRefreshEnabled = () => !(autoRefreshToggle instanceof HTMLInputElement) || autoRefreshToggle.checked;

    const setStatusDisplay = (text, active) => {
        if (statusTextEl) statusTextEl.textContent = text;
        if (statusDotEl) {
            statusDotEl.classList.toggle('bg-solid', active);
            statusDotEl.classList.toggle('bg-stone-400', !active);
        }
    };

    const applyReachableFilter = () => {
        const onlyReachable = reachableToggle instanceof HTMLInputElement && reachableToggle.checked;
        const cards = listContainer.querySelectorAll('[data-donation-card]');
        let visibleCount = 0;

        cards.forEach((card) => {
            const isReachable = card.getAttribute('data-reachable') === 'true';
            const shouldHide = onlyReachable && !isReachable;
            card.classList.toggle('hidden', shouldHide);
            if (!shouldHide) visibleCount += 1;
        });

        const emptyFilterEl = document.getElementById('mitra-reachable-empty');
        if (emptyFilterEl) {
            const showFilterEmpty = onlyReachable && cards.length > 0 && visibleCount === 0;
            emptyFilterEl.classList.toggle('hidden', !showFilterEmpty);
        }
    };

    const formatJamSekarang = () => {
        const now = new Date();
        const jam = String(now.getHours()).padStart(2, '0');
        const menit = String(now.getMinutes()).padStart(2, '0');
        const detik = String(now.getSeconds()).padStart(2, '0');
        return `${jam}:${menit}:${detik}`;
    };

    const syncNavBadges = (total) => {
        const angka = Number.isFinite(total) ? Math.max(0, total) : 0;
        const formatted = new Intl.NumberFormat('id-ID').format(angka);

        document.querySelectorAll('[data-mitra-available-badge]').forEach((badge) => {
            badge.textContent = formatted;
            badge.classList.toggle('hidden', angka <= 0);
            badge.classList.toggle('inline-flex', angka > 0);
        });

    };

    const clearTimer = () => {
        if (timerId !== null) {
            window.clearTimeout(timerId);
            timerId = null;
        }
    };

    const scheduleNext = (delayMs = backoffMs) => {
        clearTimer();
        if (!isAutoRefreshEnabled() || !isTabVisible()) return;
        timerId = window.setTimeout(pollFeed, delayMs);
    };

    const pollFeed = async () => {
        if (!isAutoRefreshEnabled() || !isTabVisible() || isFetching) return;

        if (listContainer.querySelector('form[data-submitting="true"]')) {
            scheduleNext(baseIntervalMs);
            return;
        }

        isFetching = true;
        activeController = new AbortController();
        const prevScrollY = window.scrollY;

        try {
            const url = new URL(feedUrl, window.location.origin);
            if (currentPage !== '1') {
                url.searchParams.set('page', currentPage);
            }

            const response = await window.fetch(url.toString(), {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
                signal: activeController.signal,
            });


            if (response.status === 429) {
                const retryHeader = Number.parseInt(response.headers.get('Retry-After') || '0', 10);
                backoffMs = Math.max(retryHeader > 0 ? retryHeader * 1000 : backoffMs * 2, baseIntervalMs);
                setStatusDisplay('Pembaruan otomatis dijeda sementara untuk menghormati batas permintaan.', false);
                scheduleNext(Math.min(backoffMs, 120000));
                return;
            }

            if (!response.ok) {
                scheduleNext(Math.min(backoffMs * 2, 120000));
                return;
            }

            const data = await response.json();
            lastFetchMs = Date.now();
            backoffMs = baseIntervalMs;

            if (typeof data.html === 'string') {
                listContainer.innerHTML = data.html;
            }

            if (typeof data.total === 'number') {
                syncNavBadges(data.total);
            }

            applyReachableFilter();
            if (typeof renderCountdowns === 'function') renderCountdowns();

            if (window.scrollY !== prevScrollY) {
                window.scrollTo({ top: prevScrollY, behavior: 'auto' });
            }

            setStatusDisplay('Daftar diperbarui langsung saat ada perubahan.', true);
            if (lastUpdatedEl) {
                lastUpdatedEl.textContent = `Terakhir diperbarui: ${formatJamSekarang()} WIB`;
            }

            scheduleNext(baseIntervalMs);
        } catch (error) {
            if (error?.name !== 'AbortError') {
                scheduleNext(Math.min(backoffMs * 2, 120000));
            }
        } finally {
            isFetching = false;
            activeController = null;
        }
    };

    // Token pembaruan langsung berubah: ambil daftar terbaru sekarang, tanpa menunggu jadwal 30 detik
    window.addEventListener('sg:live-change', () => {
        if (isAutoRefreshEnabled()) pollFeed();
    });

    if (reachableToggle instanceof HTMLInputElement) {
        reachableToggle.addEventListener('change', applyReachableFilter);
        applyReachableFilter();
    }

    if (autoRefreshToggle instanceof HTMLInputElement) {
        try {
            if (window.sessionStorage.getItem(AUTO_REFRESH_KEY) === 'false') {
                autoRefreshToggle.checked = false;
                syncToggleVisual(autoRefreshToggle);
            }
        } catch {
            // Abaikan bila sessionStorage dibatasi
        }

        autoRefreshToggle.addEventListener('change', () => {
            const aktif = isAutoRefreshEnabled();
            try {
                window.sessionStorage.setItem(AUTO_REFRESH_KEY, aktif ? 'true' : 'false');
            } catch {
                // Abaikan bila sessionStorage dibatasi
            }

            if (!aktif) {
                clearTimer();
                activeController?.abort();
                setStatusDisplay('Pembaruan otomatis dimatikan.', false);
            } else {
                setStatusDisplay('Daftar diperbarui langsung saat ada perubahan.', true);
                scheduleNext(baseIntervalMs);
            }
        });

        if (!isAutoRefreshEnabled()) {
            setStatusDisplay('Pembaruan otomatis dimatikan.', false);
        }
    }

    document.addEventListener('visibilitychange', () => {
        if (!isAutoRefreshEnabled()) return;

        if (!isTabVisible()) {
            clearTimer();
            activeController?.abort();
            setStatusDisplay('Pembaruan otomatis dijeda saat tab tidak terlihat.', false);
            return;
        }

        setStatusDisplay('Daftar diperbarui langsung saat ada perubahan.', true);
        const elapsed = Date.now() - lastFetchMs;
        if (elapsed >= baseIntervalMs) {
            pollFeed();
        } else {
            scheduleNext(Math.max(5000, baseIntervalMs - elapsed));
        }
    });

    window.addEventListener('pagehide', () => {
        clearTimer();
        activeController?.abort();
    });

    if (isAutoRefreshEnabled()) {
        scheduleNext(baseIntervalMs);
    }
}

/**
 * Mengunci tombol saat form dikirim (spinner + lebar tetap agar tidak melompat),
 * menukar kartu klaim saat diklaim, dan mengelola <dialog id="sg-confirm-dialog"> aksesibel.
 */
function initFormSubmitGuards() {
    const confirmDialog = document.getElementById('sg-confirm-dialog');
    const confirmMessageEl = document.getElementById('sg-confirm-message');
    const confirmAcceptBtn = document.getElementById('sg-confirm-accept');
    const confirmCancelBtn = document.getElementById('sg-confirm-cancel');

    let pendingForm = null;
    let pendingSubmitter = null;

    const closeConfirmDialog = (confirmed) => {
        if (!(confirmDialog instanceof HTMLDialogElement)) return;

        const targetForm = pendingForm;
        const targetSubmitter = pendingSubmitter;
        pendingForm = null;
        pendingSubmitter = null;

        if (confirmDialog.open) {
            confirmDialog.close(confirmed ? 'confirm' : 'cancel');
        }

        if (confirmed && targetForm instanceof HTMLFormElement) {
            targetForm.dataset.confirmed = 'true';
            if (typeof targetForm.requestSubmit === 'function') {
                targetForm.requestSubmit(targetSubmitter || undefined);
            } else {
                targetForm.submit();
            }
        } else if (targetSubmitter instanceof HTMLElement) {
            targetSubmitter.focus();
        }
    };

    if (confirmDialog instanceof HTMLDialogElement) {
        confirmAcceptBtn?.addEventListener('click', () => closeConfirmDialog(true));
        confirmCancelBtn?.addEventListener('click', () => closeConfirmDialog(false));
        confirmDialog.addEventListener('click', (event) => {
            if (event.target === confirmDialog) {
                closeConfirmDialog(false);
            }
        });
        confirmDialog.addEventListener('cancel', () => {
            const targetSubmitter = pendingSubmitter;
            pendingForm = null;
            pendingSubmitter = null;
            window.requestAnimationFrame(() => {
                if (targetSubmitter instanceof HTMLElement) {
                    targetSubmitter.focus();
                }
            });
        });
    }

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;

        const submitter =
            event.submitter instanceof HTMLButtonElement
                ? event.submitter
                : form.querySelector('button[type="submit"]');

        const confirmMessage = submitter?.dataset.confirm || form.dataset.confirm;
        if (confirmMessage && form.dataset.confirmed !== 'true') {
            event.preventDefault();

            if (confirmDialog instanceof HTMLDialogElement && typeof confirmDialog.showModal === 'function') {
                pendingForm = form;
                pendingSubmitter = submitter;
                if (confirmMessageEl) confirmMessageEl.textContent = confirmMessage;
                confirmDialog.showModal();
                confirmCancelBtn?.focus();
            } else if (window.confirm(confirmMessage)) {
                form.dataset.confirmed = 'true';
                if (typeof form.requestSubmit === 'function') {
                    form.requestSubmit(submitter || undefined);
                } else {
                    form.submit();
                }
            }
            return;
        }

        delete form.dataset.confirmed;

        if (form.dataset.submitting === 'true') {
            event.preventDefault();
            return;
        }

        form.dataset.submitting = 'true';

        if (submitter) {
            const rect = submitter.getBoundingClientRect();
            if (rect.width > 0) {
                submitter.style.minWidth = `${Math.ceil(rect.width)}px`;
            }
            const loadingText = submitter.dataset.loadingText || 'Memproses...';
            submitter.setAttribute('aria-busy', 'true');
            submitter.innerHTML = `<span class="sg-spinner" aria-hidden="true"></span><span>${loadingText}</span>`;
        }

        form.querySelectorAll('button[type="submit"]').forEach((btn) => {
            btn.disabled = true;
            btn.setAttribute('aria-disabled', 'true');
        });
    });
}

/**
 * Mengelola bottom sheet mobile (<dialog id="sg-reject-sheet">) untuk aksi penolakan serah terima klaim.
 */
function initRejectBottomSheet() {
    const sheet = document.getElementById('sg-reject-sheet');
    if (!(sheet instanceof HTMLDialogElement)) return;

    const form = document.getElementById('sg-reject-sheet-form');
    const menuLabel = document.getElementById('sg-reject-sheet-menu');
    const reasonInput = document.getElementById('sg-reject-sheet-reason');
    const closeBtn = document.getElementById('sg-reject-sheet-close');
    let lastTrigger = null;

    const closeSheet = () => {
        if (sheet.open) sheet.close();
        if (lastTrigger instanceof HTMLElement) {
            lastTrigger.focus();
            lastTrigger = null;
        }
    };

    document.addEventListener('click', (event) => {
        const trigger = event.target instanceof Element ? event.target.closest('[data-open-reject-sheet]') : null;
        if (!(trigger instanceof HTMLElement)) return;

        lastTrigger = trigger;
        const actionUrl = trigger.dataset.action || '';
        const menuName = trigger.dataset.menuName || '';

        if (form instanceof HTMLFormElement && actionUrl) {
            form.action = actionUrl;
            delete form.dataset.confirmed;
            delete form.dataset.submitting;
        }
        if (menuLabel) menuLabel.textContent = menuName;
        if (reasonInput instanceof HTMLInputElement) reasonInput.value = '';

        if (typeof sheet.showModal === 'function') {
            sheet.showModal();
            reasonInput?.focus();
        }
    });

    closeBtn?.addEventListener('click', closeSheet);
    sheet.addEventListener('click', (event) => {
        if (event.target === sheet) closeSheet();
    });
    sheet.addEventListener('cancel', () => {
        window.requestAnimationFrame(() => {
            if (lastTrigger instanceof HTMLElement) {
                lastTrigger.focus();
                lastTrigger = null;
            }
        });
    });
}

/**
 * Menginisialisasi pratinjau foto, stepper porsi, transisi antar tipe makanan, dan ringkasan jalur LIVE form PIC.
 */
function initPicDonationMotion() {
    const form = document.getElementById('pic-donation-form');
    if (!(form instanceof HTMLFormElement)) return;

    const maxMenit = Number.parseInt(form.dataset.maxMenit || '240', 10);
    let kondisiDistribusi = ['tersegel'];
    try {
        const parsed = JSON.parse(form.dataset.kondisiDistribusi || '["tersegel"]');
        if (Array.isArray(parsed)) kondisiDistribusi = parsed;
    } catch {
        kondisiDistribusi = ['tersegel'];
    }

    const itemRadios = form.querySelectorAll('input[name="item_type"]');
    const conditionRadios = form.querySelectorAll('input[name="food_condition"]');
    const cookedAtField = document.getElementById('cooked-at-field');
    const expiryDateField = document.getElementById('expiry-date-field');
    const cookedAtInput = document.getElementById('cooked_at');
    const expiryDateInput = document.getElementById('expiry_date');
    const portionsInput = document.getElementById('portions');
    const declarationBox = document.getElementById('declaration-box');
    const declarationNote = document.getElementById('declaration-requirement-note');

    const previewBox = document.getElementById('live-route-preview');
    const previewBadge = document.getElementById('live-route-badge');
    const previewTitle = document.getElementById('live-route-title');
    const previewReason = document.getElementById('live-route-reason');
    const previewDeadline = document.getElementById('live-route-deadline');

    const pad = (val) => String(val).padStart(2, '0');
    const toLocalDateTimeValue = (date) =>
        `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;

    const formatReadableWib = (date) =>
        `${pad(date.getDate())}/${pad(date.getMonth() + 1)}/${date.getFullYear()} ${pad(date.getHours())}:${pad(date.getMinutes())} WIB`;

    const updateLiveSummary = () => {
        if (!previewBox || !previewBadge || !previewTitle || !previewReason || !previewDeadline) return;

        const selectedItem = form.querySelector('input[name="item_type"]:checked')?.value || 'makanan_matang';
        const selectedKondisi = form.querySelector('input[name="food_condition"]:checked')?.value || 'tersegel';
        const now = new Date();

        let batasAman = null;
        let lewatBatas = false;

        if (selectedItem === 'kemasan') {
            if (expiryDateInput instanceof HTMLInputElement && expiryDateInput.value) {
                const [yr, mo, dy] = expiryDateInput.value.split('-').map((n) => Number.parseInt(n, 10));
                if (yr && mo && dy) {
                    batasAman = new Date(yr, mo - 1, dy, 23, 59, 59, 999);
                    lewatBatas = now.getTime() > batasAman.getTime();
                }
            }
        } else if (cookedAtInput instanceof HTMLInputElement && cookedAtInput.value) {
            const cookedDate = new Date(cookedAtInput.value);
            if (!Number.isNaN(cookedDate.getTime())) {
                batasAman = new Date(cookedDate.getTime() + maxMenit * 60000);
                lewatBatas = now.getTime() > batasAman.getTime();
            }
        }

        const kondisiBoleh = kondisiDistribusi.includes(selectedKondisi);
        const masukDistribusi = kondisiBoleh && batasAman !== null && !lewatBatas;

        previewBox.classList.remove('border-brand-200', 'bg-brand-50', 'border-accent-200', 'bg-accent-50');
        previewBadge.classList.remove('bg-solid', 'text-on-solid', 'text-white', 'bg-accent-solid');

        if (masukDistribusi) {
            previewBox.classList.add('border-brand-200', 'bg-brand-50');
            previewBadge.classList.add('bg-solid', 'text-on-solid');
            previewBadge.textContent = 'Perkiraan Jalur: Distribusi';
            previewTitle.textContent = 'Layak disalurkan untuk konsumsi mitra/panti';

            const sisaMenit = Math.max(0, Math.floor((batasAman.getTime() - now.getTime()) / 60000));
            previewReason.textContent =
                selectedItem === 'kemasan'
                    ? 'Kemasan masih tersegel dan belum melewati tanggal kedaluwarsa.'
                    : `Ompreng masih tersegel dan belum melewati batas ${Math.floor(maxMenit / 60)} jam sejak matang.`;
            previewDeadline.textContent = `Batas aman hingga ${formatReadableWib(batasAman)} (sekitar ${sisaMenit} menit tersisa).`;

            if (declarationBox) declarationBox.classList.replace('border-cream-200', 'border-brand-200');
            if (declarationNote) {
                declarationNote.textContent = 'Wajib dicentang karena estimasi donasi masuk jalur Distribusi.';
                declarationNote.classList.add('text-brand-800', 'font-semibold');
            }
        } else {
            previewBox.classList.add('border-accent-200', 'bg-accent-50');
            previewBadge.classList.add('bg-accent-solid', 'text-white');
            previewBadge.textContent = 'Perkiraan Jalur: Daur Ulang';
            previewTitle.textContent = 'Dialihkan ke mitra pakan/kompos (non-konsumsi)';

            if (!kondisiBoleh && lewatBatas) {
                previewReason.textContent = `Kondisi ${selectedKondisi} (tidak tersegel) serta sudah melewati batas aman waktu.`;
            } else if (!kondisiBoleh) {
                previewReason.textContent =
                    selectedKondisi === 'dibuka'
                        ? 'Ompreng/kemasan sudah dibuka sehingga dialihkan ke daur ulang.'
                        : 'Makanan sudah disajikan sehingga tidak dapat didistribusikan untuk konsumsi.';
            } else if (batasAman === null) {
                previewReason.textContent = 'Lengkapi jam matang atau tanggal kedaluwarsa untuk melihat batas waktu.';
            } else {
                previewReason.textContent =
                    selectedItem === 'kemasan'
                        ? 'Tanggal kedaluwarsa kemasan sudah terlewat.'
                        : `Sudah melewati batas ${Math.floor(maxMenit / 60)} jam sejak makanan matang.`;
            }

            previewDeadline.textContent = 'Mitra daur ulang mendapat jendela pengambilan 24 jam setelah dicatat.';

            if (declarationBox) declarationBox.classList.replace('border-brand-200', 'border-cream-200');
            if (declarationNote) {
                declarationNote.textContent = 'Opsional untuk jalur Daur Ulang (tidak wajib dicentang).';
                declarationNote.classList.remove('text-brand-800', 'font-semibold');
            }
        }
    };

    const syncItemTypeFields = (animateChange = false) => {
        const selected = form.querySelector('input[name="item_type"]:checked');
        const isKemasan = selected instanceof HTMLInputElement && selected.value === 'kemasan';

        if (cookedAtField) cookedAtField.classList.toggle('hidden', isKemasan);
        if (expiryDateField) expiryDateField.classList.toggle('hidden', !isKemasan);

        if (cookedAtInput instanceof HTMLInputElement) {
            cookedAtInput.disabled = isKemasan;
            cookedAtInput.required = !isKemasan;
        }
        if (expiryDateInput instanceof HTMLInputElement) {
            expiryDateInput.disabled = !isKemasan;
            expiryDateInput.required = isKemasan;
        }

        if (animateChange) {
        }

        updateLiveSummary();
    };

    itemRadios.forEach((radio) => radio.addEventListener('change', () => syncItemTypeFields(true)));
    conditionRadios.forEach((radio) => radio.addEventListener('change', updateLiveSummary));

    if (cookedAtInput) {
        cookedAtInput.addEventListener('input', updateLiveSummary);
        cookedAtInput.addEventListener('change', updateLiveSummary);
    }
    if (expiryDateInput) {
        expiryDateInput.addEventListener('input', updateLiveSummary);
        expiryDateInput.addEventListener('change', updateLiveSummary);
    }

    form.querySelectorAll('[data-hours-ago]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!(cookedAtInput instanceof HTMLInputElement)) return;
            const hoursAgo = Number.parseFloat(btn.dataset.hoursAgo || '1');
            const targetTime = new Date(Date.now() - hoursAgo * 3600 * 1000);
            cookedAtInput.value = toLocalDateTimeValue(targetTime);

            form.querySelectorAll('[data-hours-ago]').forEach((item) => {
                item.classList.remove('border-brand-700', 'bg-brand-100', 'text-brand-900');
            });
            btn.classList.add('border-brand-700', 'bg-brand-100', 'text-brand-900');
            updateLiveSummary();
        });
    });

    form.querySelectorAll('[data-portion-step]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!(portionsInput instanceof HTMLInputElement)) return;
            const step = Number.parseInt(btn.dataset.portionStep || '1', 10);
            const current = Number.parseInt(portionsInput.value || '0', 10);
            const safeCurrent = Number.isNaN(current) ? 0 : current;
            portionsInput.value = String(Math.max(1, Math.min(1000, safeCurrent + step)));
        });
    });

    const photoInput = document.getElementById('photo');
    const photoPreviewWrap = document.getElementById('photo-preview-wrap');
    const photoPreviewImg = document.getElementById('photo-preview-img');
    const photoFileName = document.getElementById('photo-file-name');
    const photoEmptyPrompt = document.getElementById('photo-empty-prompt');
    const clearPhotoBtn = document.getElementById('photo-clear-btn');
    let activeObjectUrl = null;

    const resetPhotoPreview = () => {
        if (activeObjectUrl) {
            URL.revokeObjectURL(activeObjectUrl);
            activeObjectUrl = null;
        }
        if (photoInput instanceof HTMLInputElement) photoInput.value = '';
        if (photoPreviewImg instanceof HTMLImageElement) photoPreviewImg.removeAttribute('src');
        if (photoPreviewWrap) photoPreviewWrap.classList.add('hidden');
        if (photoEmptyPrompt) photoEmptyPrompt.classList.remove('hidden');
    };

    if (photoInput instanceof HTMLInputElement && photoPreviewWrap && photoPreviewImg instanceof HTMLImageElement) {
        photoInput.addEventListener('change', () => {
            const file = photoInput.files?.[0];
            if (!file) {
                resetPhotoPreview();
                return;
            }

            if (activeObjectUrl) URL.revokeObjectURL(activeObjectUrl);
            activeObjectUrl = URL.createObjectURL(file);
            photoPreviewImg.src = activeObjectUrl;
            if (photoFileName) photoFileName.textContent = file.name;
            photoPreviewWrap.classList.remove('hidden');
            if (photoEmptyPrompt) photoEmptyPrompt.classList.add('hidden');
        });
    }

    clearPhotoBtn?.addEventListener('click', resetPhotoPreview);
    syncItemTypeFields(false);
}

/**
 * Inisialisasi terpadu seluruh sistem motion design SisaGuna.
 */
export function initMotion() {
    initToasts();
    initToggles();
    const renderCountdowns = initCountdowns();
    initMitraDonationsPolling(renderCountdowns);
    initFormSubmitGuards();
    initRejectBottomSheet();
    initPicDonationMotion();
}
