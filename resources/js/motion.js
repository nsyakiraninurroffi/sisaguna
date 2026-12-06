/**
 * Modul sistem Motion Design terpusat untuk SisaGuna.
 * Seluruh animasi menghormati prefers-reduced-motion, menghentikan loop saat tab tersembunyi,
 * tidak menyembunyikan konten awal bila JS gagal, dan memakai token durasi & kurva dari app.css.
 */

const DUR_FAST = 160;
const DUR_BASE = 260;
const DUR_SLOW = 420;
const COUNTUP_DUR = 700;
const STAGGER_STEP = 40;
const STAGGER_MAX = 8;

const EASE_OUT = 'cubic-bezier(0.22, 1, 0.36, 1)';
const EASE_SPRING = 'cubic-bezier(0.34, 1.56, 0.64, 1)';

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
 * Memantau visibilitas tab agar animasi berulang berhenti saat tab tersembunyi.
 */
function initVisibilityMotionGuard() {
    const syncVisibilityClass = () => {
        document.documentElement.classList.toggle('sg-tab-hidden', !isTabVisible());
    };

    syncVisibilityClass();
    document.addEventListener('visibilitychange', syncVisibilityClass);
}

/**
 * Stagger kemunculan kartu/baris saat pemuatan pertama (opacity 0->1, translateY 12px->0, jeda 40ms, maks 8 item).
 * Konten tetap terlihat secara default tanpa JS.
 */
function initStaggerEntrance(root = document) {
    const groups = root.querySelectorAll('[data-stagger-group]');
    if (!groups.length || prefersReduced()) return;

    groups.forEach((group) => {
        const items = group.querySelectorAll('[data-stagger-item]');
        items.forEach((item, index) => {
            if (index >= STAGGER_MAX) return;
            animateSafe(
                item,
                [
                    { opacity: 0, transform: 'translateY(12px)' },
                    { opacity: 1, transform: 'translateY(0)' },
                ],
                {
                    duration: DUR_BASE,
                    delay: index * STAGGER_STEP,
                    easing: EASE_OUT,
                }
            );
        });
    });
}

/**
 * Scroll reveal pada section landing page memakai IntersectionObserver (sekali jalan, lalu observer dilepas).
 */
function initScrollReveal() {
    const items = document.querySelectorAll('[data-reveal]');
    if (!items.length || typeof IntersectionObserver === 'undefined') return;

    if (prefersReduced()) return;

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                observer.unobserve(entry.target);
                animateSafe(
                    entry.target,
                    [
                        { opacity: 0, transform: 'translateY(14px)' },
                        { opacity: 1, transform: 'translateY(0)' },
                    ],
                    { duration: DUR_BASE, easing: EASE_OUT }
                );
            });
        },
        { threshold: 0.12, rootMargin: '0px 0px -24px 0px' }
    );

    items.forEach((item) => observer.observe(item));
}

/**
 * Hitung naik angka kartu statistik (0 ke nilai akhir, 700ms ease-out via requestAnimationFrame).
 * Bila prefers-reduced-motion aktif, tampilkan angka akhir langsung.
 */
function initStatCountUp() {
    const els = document.querySelectorAll('[data-countup]');
    if (!els.length || prefersReduced()) return;

    const formatterCache = new Map();
    const formatId = (val, decimals) => {
        if (!formatterCache.has(decimals)) {
            formatterCache.set(
                decimals,
                new Intl.NumberFormat('id-ID', {
                    minimumFractionDigits: decimals,
                    maximumFractionDigits: decimals,
                })
            );
        }
        return formatterCache.get(decimals).format(val);
    };

    els.forEach((el) => {
        const raw = (el.textContent || '').trim();
        const match = raw.match(/^(\d[\d.,]*)(.*)$/);
        if (!match) return;

        const numPart = match[1];
        const suffix = match[2] || '';
        const commaIdx = numPart.indexOf(',');
        const decimals = commaIdx >= 0 ? numPart.length - commaIdx - 1 : 0;
        const target = Number.parseFloat(numPart.replace(/\./g, '').replace(',', '.'));

        if (!Number.isFinite(target) || target === 0) return;

        let startTs = null;

        const tick = (now) => {
            if (!isTabVisible()) {
                el.textContent = raw;
                return;
            }

            if (startTs === null) startTs = now;
            const elapsed = Math.min(1, (now - startTs) / COUNTUP_DUR);
            const eased = 1 - Math.pow(1 - elapsed, 3);
            const current = decimals > 0 ? target * eased : Math.round(target * eased);

            el.textContent = `${formatId(current, decimals)}${suffix}`;

            if (elapsed < 1) {
                window.requestAnimationFrame(tick);
            } else {
                el.textContent = raw;
            }
        };

        window.requestAnimationFrame(tick);
    });
}

/**
 * Animasi bar grafik mingguan tumbuh dari bawah (scaleY, transform-origin bottom) secara bertahap.
 */
function initChartBars() {
    const bars = document.querySelectorAll('[data-chart-bar]');
    if (!bars.length || prefersReduced()) return;

    bars.forEach((bar, index) => {
        animateSafe(
            bar,
            [{ transform: 'scaleY(0)' }, { transform: 'scaleY(1)' }],
            {
                duration: DUR_SLOW,
                delay: (index % 8) * STAGGER_STEP,
                easing: EASE_OUT,
            }
        );
    });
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
            { duration: DUR_BASE, easing: EASE_SPRING }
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
 * Menyelaraskan aria-checked dan label teks Aktif/Nonaktif pada setiap komponen x-glass-toggle.
 */
function syncGlassToggleVisual(input) {
    if (!(input instanceof HTMLInputElement)) return;

    const checked = Boolean(input.checked);
    input.setAttribute('aria-checked', checked ? 'true' : 'false');

    const label = input.closest('[data-glass-toggle-label]');
    const stateTextEl = label?.querySelector('[data-toggle-state-text]');
    if (stateTextEl && label instanceof HTMLElement) {
        stateTextEl.textContent = checked
            ? label.dataset.onLabel || 'Aktif'
            : label.dataset.offLabel || 'Nonaktif';
    }
}

/**
 * Menginisialisasi seluruh x-glass-toggle agar memperbarui aria-checked dan teks status saat berubah.
 */
function initGlassToggles() {
    const inputs = document.querySelectorAll('[data-glass-toggle-label] input[role="switch"]');
    if (!inputs.length) return;

    inputs.forEach((input) => {
        if (!(input instanceof HTMLInputElement)) return;
        syncGlassToggleVisual(input);
        input.addEventListener('change', () => syncGlassToggleVisual(input));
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

            let barColorClass = 'bg-brand-600';
            let textColorClass = 'text-brand-700';
            let pct = 100;
            let urgent = false;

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
                    urgent = true;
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
                bar.classList.remove('bg-brand-600', 'bg-amber-500', 'bg-red-600');
                bar.classList.add(barColorClass);
                bar.classList.toggle('sg-pulse-urgent', urgent);
                bar.style.width = `${pct}%`;
                bar.setAttribute('aria-valuenow', String(pct));
            }
        });
    };

    renderAll();
    window.setInterval(() => {
        if (isTabVisible()) renderAll();
    }, 30000);

    return renderAll;
}

/**
 * Memicu animasi pop pada badge jumlah donasi tersedia milik mitra (scale 1 -> 1.25 -> 1).
 */
function popMitraNavBadge() {
    document.querySelectorAll('[data-mitra-available-badge]').forEach((badge) => {
        if (badge.classList.contains('hidden')) return;
        animateSafe(
            badge,
            [
                { transform: 'scale(1)' },
                { transform: 'scale(1.25)' },
                { transform: 'scale(1)' },
            ],
            { duration: DUR_BASE, easing: EASE_SPRING }
        );
    });
}

/**
 * Menggeser keluar kartu donasi yang baru diklaim lalu melepasnya dari DOM.
 */
function slideOutAndRemoveCard(card) {
    if (!(card instanceof HTMLElement)) return;
    const anim = animateSafe(
        card,
        [
            { opacity: 1, transform: 'translateX(0)' },
            { opacity: 0, transform: 'translateX(20px)' },
        ],
        { duration: DUR_BASE, easing: EASE_OUT, fill: 'forwards' },
        [{ opacity: 1 }, { opacity: 0 }]
    );

    if (anim) {
        anim.addEventListener('finish', () => card.remove(), { once: true });
    } else {
        card.remove();
    }
}

/**
 * Sorotan lembut tint hijau 1,2 detik untuk kartu donasi baru dari polling tanpa menggeser scroll.
 */
function highlightNewDonationCard(card) {
    if (!(card instanceof HTMLElement) || prefersReduced()) return;

    const anim = animateSafe(
        card,
        [
            { backgroundColor: 'rgba(22, 91, 60, 0.16)', transform: 'translateY(8px)', opacity: 0.92 },
            { backgroundColor: 'rgba(22, 91, 60, 0.08)', transform: 'translateY(0)', opacity: 1, offset: 0.35 },
            { backgroundColor: 'var(--glass-bg)', transform: 'translateY(0)', opacity: 1 },
        ],
        { duration: 1200, easing: EASE_OUT, fill: 'none' }
    );

    if (!anim) {
        card.style.backgroundColor = '';
    }
}

/**
 * Pembaruan otomatis daftar donasi mitra setiap 30 detik beserta skeleton >150ms,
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
    const skeletonEl = document.getElementById('mitra-poll-skeleton');
    const reachableToggle = document.getElementById('toggle-reachable-only');
    const autoRefreshToggle = document.getElementById('toggle-auto-refresh');
    const AUTO_REFRESH_KEY = 'sg_mitra_auto_refresh';

    let timerId = null;
    let isFetching = false;
    let lastFetchMs = Date.now();
    let backoffMs = baseIntervalMs;
    let activeController = null;
    let knownTotal = Number.parseInt(
        document.querySelector('[data-mitra-available-badge]')?.textContent?.replace(/\D/g, '') || '0',
        10
    );

    const getCardIds = () =>
        Array.from(listContainer.querySelectorAll('[data-donation-card]'))
            .map((el) => el.getAttribute('data-donation-id'))
            .filter(Boolean);

    const isAutoRefreshEnabled = () => !(autoRefreshToggle instanceof HTMLInputElement) || autoRefreshToggle.checked;

    const setStatusDisplay = (text, active) => {
        if (statusTextEl) statusTextEl.textContent = text;
        if (statusDotEl) {
            statusDotEl.classList.toggle('bg-brand-600', active);
            statusDotEl.classList.toggle('bg-stone-400', !active);
        }
    };

    const setSkeletonVisible = (visible) => {
        if (!skeletonEl) return;
        skeletonEl.classList.toggle('hidden', !visible);
        listContainer.classList.toggle('hidden', visible);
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
        const changed = angka !== knownTotal;
        knownTotal = angka;

        document.querySelectorAll('[data-mitra-available-badge]').forEach((badge) => {
            badge.textContent = formatted;
            badge.classList.toggle('hidden', angka <= 0);
            badge.classList.toggle('inline-flex', angka > 0);
        });

        if (changed) {
            popMitraNavBadge();
        }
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
        const prevIds = new Set(getCardIds());
        const prevScrollY = window.scrollY;
        const skeletonTimer = window.setTimeout(() => setSkeletonVisible(true), 150);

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

            window.clearTimeout(skeletonTimer);
            setSkeletonVisible(false);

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

                listContainer.querySelectorAll('[data-donation-card]').forEach((card) => {
                    const id = card.getAttribute('data-donation-id');
                    if (id && !prevIds.has(id)) {
                        highlightNewDonationCard(card);
                    }
                });
            }

            if (typeof data.total === 'number') {
                syncNavBadges(data.total);
            }

            applyReachableFilter();
            if (typeof renderCountdowns === 'function') renderCountdowns();

            if (window.scrollY !== prevScrollY) {
                window.scrollTo({ top: prevScrollY, behavior: 'auto' });
            }

            setStatusDisplay('Daftar diperbarui otomatis tiap 30 detik.', true);
            if (lastUpdatedEl) {
                lastUpdatedEl.textContent = `Terakhir diperbarui: ${formatJamSekarang()} WIB`;
            }

            scheduleNext(baseIntervalMs);
        } catch (error) {
            window.clearTimeout(skeletonTimer);
            setSkeletonVisible(false);
            if (error?.name !== 'AbortError') {
                scheduleNext(Math.min(backoffMs * 2, 120000));
            }
        } finally {
            isFetching = false;
            activeController = null;
        }
    };

    if (reachableToggle instanceof HTMLInputElement) {
        reachableToggle.addEventListener('change', applyReachableFilter);
        applyReachableFilter();
    }

    if (autoRefreshToggle instanceof HTMLInputElement) {
        try {
            if (window.sessionStorage.getItem(AUTO_REFRESH_KEY) === 'false') {
                autoRefreshToggle.checked = false;
                syncGlassToggleVisual(autoRefreshToggle);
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
                setStatusDisplay('Daftar diperbarui otomatis tiap 30 detik.', true);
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

        setStatusDisplay('Daftar diperbarui otomatis tiap 30 detik.', true);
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

        // Bila mengirim form klaim pada kartu, tandai agar badge pop di tujuan dan beri umpan balik geser ringan
        if (form.action && form.action.includes('/klaim')) {
            const card = form.closest('[data-donation-card]');
            if (card) slideOutAndRemoveCard(card);
            popMitraNavBadge();
        }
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
 * Animasi validasi form: kolom salah bergetar 4px sekali & pesan error fade,
 * serta menampilkan ikon centang halus ketika input yang sudah diisi menjadi valid.
 */
function initFormValidationMotion() {
    const triggerShake = (el) => {
        if (!(el instanceof HTMLElement) || prefersReduced()) return;
        el.classList.remove('sg-field-shake');
        void el.offsetWidth;
        el.classList.add('sg-field-shake');
        el.addEventListener('animationend', () => el.classList.remove('sg-field-shake'), { once: true });
    };

    const syncValidBadge = (input) => {
        if (!(input instanceof HTMLInputElement || input instanceof HTMLTextAreaElement)) return;
        const wrap = input.closest('[data-input-wrap]');
        const badge = wrap?.querySelector('[data-valid-indicator]');
        if (!badge) return;

        const isValid =
            input.dataset.touched === 'true' &&
            input.getAttribute('aria-invalid') !== 'true' &&
            input.value.trim() !== '' &&
            input.checkValidity();

        badge.classList.toggle('opacity-100', isValid);
        badge.classList.toggle('scale-100', isValid);
        badge.classList.toggle('opacity-0', !isValid);
        badge.classList.toggle('scale-75', !isValid);
    };

    // Getar sekali saat kembali dari validasi server
    document.querySelectorAll('[aria-invalid="true"]').forEach((field) => {
        triggerShake(field);
    });

    document.addEventListener(
        'invalid',
        (event) => {
            triggerShake(event.target);
        },
        true
    );

    document.addEventListener(
        'blur',
        (event) => {
            const target = event.target;
            if (target instanceof HTMLInputElement || target instanceof HTMLTextAreaElement) {
                target.dataset.touched = 'true';
                if (!target.checkValidity()) {
                    triggerShake(target);
                }
                syncValidBadge(target);
            }
        },
        true
    );

    document.addEventListener('input', (event) => {
        const target = event.target;
        if (target instanceof HTMLInputElement || target instanceof HTMLTextAreaElement) {
            if (target.dataset.touched === 'true') {
                syncValidBadge(target);
            }
        }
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

    let lastRouteState = null;

    const pad = (val) => String(val).padStart(2, '0');
    const toLocalDateTimeValue = (date) =>
        `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;

    const formatReadableWib = (date) =>
        `${pad(date.getDate())}/${pad(date.getMonth() + 1)}/${date.getFullYear()} ${pad(date.getHours())}:${pad(date.getMinutes())} WIB`;

    const revealPanel = (el) => {
        if (!(el instanceof HTMLElement)) return;
        animateSafe(
            el,
            [
                { opacity: 0, transform: 'translateY(8px)' },
                { opacity: 1, transform: 'translateY(0)' },
            ],
            { duration: DUR_FAST, easing: EASE_OUT }
        );
    };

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
        const routeKey = masukDistribusi ? 'distribusi' : 'daur_ulang';

        previewBox.classList.remove('border-brand-200', 'bg-brand-50', 'border-accent-200', 'bg-accent-50');
        previewBadge.classList.remove('bg-brand-700', 'text-white', 'bg-accent-600');

        if (lastRouteState !== null && lastRouteState !== routeKey) {
            animateSafe(previewBox, [{ opacity: 0.72 }, { opacity: 1 }], {
                duration: DUR_FAST,
                easing: EASE_OUT,
            });
        }
        lastRouteState = routeKey;

        if (masukDistribusi) {
            previewBox.classList.add('border-brand-200', 'bg-brand-50');
            previewBadge.classList.add('bg-brand-700', 'text-white');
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
            previewBadge.classList.add('bg-accent-600', 'text-white');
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
            revealPanel(isKemasan ? expiryDateField : cookedAtField);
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
            revealPanel(photoPreviewWrap);
        });
    }

    clearPhotoBtn?.addEventListener('click', resetPhotoPreview);
    syncItemTypeFields(false);
}

/**
 * Menggerakkan ilustrasi SVG pada komponen empty-state agar muncul pelan saat dimuat.
 */
function initEmptyStateMotion() {
    if (prefersReduced()) return;
    document.querySelectorAll('[data-empty-svg]').forEach((el) => {
        animateSafe(
            el,
            [
                { opacity: 0, transform: 'translateY(10px)' },
                { opacity: 1, transform: 'translateY(0)' },
            ],
            { duration: DUR_SLOW, easing: EASE_OUT }
        );
    });
}

/**
 * Inisialisasi terpadu seluruh sistem motion design SisaGuna.
 */
export function initMotion() {
    initVisibilityMotionGuard();
    initToasts();
    initGlassToggles();
    initStaggerEntrance();
    initScrollReveal();
    initStatCountUp();
    initChartBars();
    const renderCountdowns = initCountdowns();
    initMitraDonationsPolling(renderCountdowns);
    initFormSubmitGuards();
    initRejectBottomSheet();
    initFormValidationMotion();
    initPicDonationMotion();
    initEmptyStateMotion();
}
