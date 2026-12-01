import './bootstrap';

document.addEventListener('DOMContentLoaded', () => {
    initToasts();
    const renderCountdowns = initCountdowns();
    initMitraDonationsPolling(renderCountdowns);
    initFormSubmitGuards();
    initPasswordToggles();
    initDemoAccountChips();
    initPicDonationForm();
});

/**
 * Menampilkan toast notifikasi yang dapat ditutup manual dan hilang otomatis setelah 5 detik.
 */
function initToasts() {
    const toasts = document.querySelectorAll('[data-toast]');
    if (!toasts.length) return;

    toasts.forEach((toast) => {
        let dismissTimer = null;

        const dismiss = () => {
            toast.classList.add('opacity-0', 'translate-y-1');
            window.setTimeout(() => {
                toast.remove();
            }, 180);
        };

        const startTimer = () => {
            window.clearTimeout(dismissTimer);
            dismissTimer = window.setTimeout(dismiss, 5000);
        };

        const closeBtn = toast.querySelector('[data-toast-close]');
        if (closeBtn) {
            closeBtn.addEventListener('click', dismiss);
        }

        toast.addEventListener('mouseenter', () => window.clearTimeout(dismissTimer));
        toast.addEventListener('mouseleave', startTimer);
        toast.addEventListener('focusin', () => window.clearTimeout(dismissTimer));
        toast.addEventListener('focusout', startTimer);

        startTimer();
    });
}

/**
 * Memperbarui hitung mundur sisa waktu serta indikator progres (hijau, kuning, merah)
 * setiap 30 detik dan menampilkan "Waktu habis" tanpa reload saat batas terlewati.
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
                    el.textContent = hours > 0
                        ? (minutes > 0 ? `${hours} jam ${minutes} menit` : `${hours} jam`)
                        : `${minutes} menit`;
                    textColorClass = 'text-amber-800';
                    barColorClass = 'bg-amber-500';
                } else {
                    el.textContent = hours > 0
                        ? (minutes > 0 ? `${hours} jam ${minutes} menit` : `${hours} jam`)
                        : `${minutes} menit`;
                }
            }

            el.classList.add(textColorClass);

            if (bar) {
                bar.classList.remove('bg-brand-600', 'bg-amber-500', 'bg-red-600');
                bar.classList.add(barColorClass);
                bar.style.width = `${pct}%`;
                bar.setAttribute('aria-valuenow', String(pct));
            }
        });
    };

    renderAll();
    window.setInterval(renderAll, 30000);

    return renderAll;
}

/**
 * Memuat ulang daftar donasi mitra setiap 30 detik secara otomatis tanpa reload penuh,
 * berhenti ketika tab tersembunyi, dan menghormati respons pembatasan laju (429).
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
    const lastUpdatedEl = document.getElementById('mitra-last-updated');

    let timerId = null;
    let isFetching = false;
    let lastFetchMs = Date.now();
    let backoffMs = baseIntervalMs;
    let activeController = null;

    const formatJamSekarang = () => {
        const now = new Date();
        const jam = String(now.getHours()).padStart(2, '0');
        const menit = String(now.getMinutes()).padStart(2, '0');
        const detik = String(now.getSeconds()).padStart(2, '0');

        return `${jam}:${menit}:${detik}`;
    };

    const syncNavBadges = (total) => {
        const badges = document.querySelectorAll('[data-mitra-available-badge]');
        const angka = Number.isFinite(total) ? Math.max(0, total) : 0;
        const formatted = new Intl.NumberFormat('id-ID').format(angka);

        badges.forEach((badge) => {
            badge.textContent = formatted;
            if (angka > 0) {
                badge.classList.remove('hidden');
                badge.classList.add('inline-flex');
            } else {
                badge.classList.add('hidden');
                badge.classList.remove('inline-flex');
            }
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

        if (document.visibilityState !== 'visible') {
            return;
        }

        timerId = window.setTimeout(pollFeed, delayMs);
    };

    const pollFeed = async () => {
        if (document.visibilityState !== 'visible' || isFetching) {
            return;
        }

        // Jangan memicu permintaan bila ada form di daftar yang sedang dikirim
        if (listContainer.querySelector('form[data-submitting="true"]')) {
            scheduleNext(baseIntervalMs);
            return;
        }

        isFetching = true;
        activeController = new AbortController();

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
                if (statusTextEl) {
                    statusTextEl.textContent = 'Pembaruan otomatis dijeda sementara untuk menghormati batas permintaan.';
                }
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

            if (typeof renderCountdowns === 'function') {
                renderCountdowns();
            }

            if (statusTextEl) {
                statusTextEl.textContent = 'Daftar diperbarui otomatis tiap 30 detik.';
            }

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

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'hidden') {
            clearTimer();
            if (activeController) {
                activeController.abort();
            }
            if (statusTextEl) {
                statusTextEl.textContent = 'Pembaruan otomatis dijeda saat tab tidak terlihat.';
            }
            return;
        }

        if (statusTextEl) {
            statusTextEl.textContent = 'Daftar diperbarui otomatis tiap 30 detik.';
        }

        const elapsed = Date.now() - lastFetchMs;
        if (elapsed >= baseIntervalMs) {
            pollFeed();
        } else {
            scheduleNext(Math.max(5000, baseIntervalMs - elapsed));
        }
    });

    window.addEventListener('pagehide', () => {
        clearTimer();
        if (activeController) {
            activeController.abort();
        }
    });

    scheduleNext(baseIntervalMs);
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

        if (submitter) {
            submitter.textContent = submitter.dataset.loadingText || 'Memproses...';
        }
    });
}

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

/**
 * Interaksi cepat form input donasi PIC:
 * - Sinkronisasi jenis makanan (makanan_matang vs kemasan)
 * - Tombol cepat jam matang (1, 2, 3 jam lalu)
 * - Stepper porsi (- / +)
 * - Pratinjau foto sebelum unggah
 * - Ringkasan jalur LIVE meniru aturan BGN dari server (validasi final tetap di server)
 */
function initPicDonationForm() {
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
    const toLocalDateTimeValue = (date) => {
        return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
    };

    const formatReadableWib = (date) => {
        return `${pad(date.getDate())}/${pad(date.getMonth() + 1)}/${date.getFullYear()} ${pad(date.getHours())}:${pad(date.getMinutes())} WIB`;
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

        previewBox.classList.remove(
            'border-brand-200',
            'bg-brand-50',
            'border-accent-200',
            'bg-accent-50'
        );
        previewBadge.classList.remove(
            'bg-brand-700',
            'text-white',
            'bg-accent-600'
        );

        if (masukDistribusi) {
            previewBox.classList.add('border-brand-200', 'bg-brand-50');
            previewBadge.classList.add('bg-brand-700', 'text-white');
            previewBadge.textContent = 'Perkiraan Jalur: Distribusi';
            previewTitle.textContent = 'Layak disalurkan untuk konsumsi mitra/panti';

            const sisaMenit = Math.max(0, Math.floor((batasAman.getTime() - now.getTime()) / 60000));
            previewReason.textContent = selectedItem === 'kemasan'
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
                previewReason.textContent = selectedKondisi === 'dibuka'
                    ? 'Ompreng/kemasan sudah dibuka sehingga dialihkan ke daur ulang.'
                    : 'Makanan sudah disajikan sehingga tidak dapat didistribusikan untuk konsumsi.';
            } else if (batasAman === null) {
                previewReason.textContent = 'Lengkapi jam matang atau tanggal kedaluwarsa untuk melihat batas waktu.';
            } else {
                previewReason.textContent = selectedItem === 'kemasan'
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

    const syncItemTypeFields = () => {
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

        updateLiveSummary();
    };

    itemRadios.forEach((radio) => radio.addEventListener('change', syncItemTypeFields));
    conditionRadios.forEach((radio) => radio.addEventListener('change', updateLiveSummary));

    if (cookedAtInput) {
        cookedAtInput.addEventListener('input', updateLiveSummary);
        cookedAtInput.addEventListener('change', updateLiveSummary);
    }
    if (expiryDateInput) {
        expiryDateInput.addEventListener('input', updateLiveSummary);
        expiryDateInput.addEventListener('change', updateLiveSummary);
    }

    // Tombol cepat jam matang ("1 jam lalu", "2 jam lalu", "3 jam lalu")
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

    // Stepper porsi (- / +)
    form.querySelectorAll('[data-portion-step]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!(portionsInput instanceof HTMLInputElement)) return;
            const step = Number.parseInt(btn.dataset.portionStep || '1', 10);
            const current = Number.parseInt(portionsInput.value || '0', 10);
            const safeCurrent = Number.isNaN(current) ? 0 : current;
            const nextVal = Math.max(1, Math.min(1000, safeCurrent + step));
            portionsInput.value = String(nextVal);
        });
    });

    // Pratinjau foto saat dipilih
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

    if (clearPhotoBtn) {
        clearPhotoBtn.addEventListener('click', resetPhotoPreview);
    }

    syncItemTypeFields();
}
