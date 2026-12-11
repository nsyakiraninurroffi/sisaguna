/**
 * Animasi masuk halaman: blok konten utama muncul bergantian (naik halus + memudar)
 * saat memasuki layar. Memakai token durasi dan easing yang sama dengan komponen lain.
 * Kelas `sg-reveal` dipasang skrip di <head> hanya bila pengguna tidak meminta gerakan dikurangi.
 * Bila JS gagal, CSS memunculkan konten sendiri setelah 2,5 detik (failsafe).
 */
export function initReveal() {
    if (!document.documentElement.classList.contains('sg-reveal')) {
        return;
    }

    const blok = Array.from(document.querySelectorAll('#konten-utama > *'));
    if (!blok.length) {
        return;
    }

    if (!('IntersectionObserver' in window)) {
        blok.forEach((el) => el.setAttribute('data-in', ''));
        return;
    }

    const pengamat = new IntersectionObserver(
        (entri) => {
            let urutan = 0;
            entri.forEach((e) => {
                if (!e.isIntersecting) {
                    return;
                }
                // Jeda bertingkat hanya untuk blok yang muncul bersamaan (maksimal 5 langkah).
                e.target.style.setProperty('--sg-delay', `${Math.min(urutan, 5) * 90}ms`);
                e.target.setAttribute('data-in', '');
                pengamat.unobserve(e.target);
                urutan += 1;
            });
        },
        { threshold: 0.06, rootMargin: '0px 0px -6% 0px' },
    );

    blok.forEach((el) => pengamat.observe(el));
}
