/**
 * Indikator air cair (canvas 2D, tanpa pustaka) untuk "Tingkat Penyelamatan".
 *
 * Simulasi ringan yang terinspirasi simulasi air di app kesehatan:
 *  - permukaan lurus terhadap gravitasi: bila perangkat dimiringkan (DeviceOrientation), air
 *    bergoyang lewat pegas teredam lalu tenang kembali
 *  - medan ketinggian 1-D (64 kolom) membawa riak; sentuhan atau seretan memberi gelombang kecil
 *  - tinggi air naik halus dari kosong ke nilai saat panel terlihat
 *  - gelembung naik dari beberapa titik di dasar, bergoyang, lalu pecah di permukaan dan
 *    meninggalkan buih sesaat
 * Dengan "kurangi gerakan": digambar satu kali, statis, tanpa gelembung.
 */
const COLS = 64;
const reduced = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

function warna(el) {
    const cs = getComputedStyle(el);
    const v = (n, d) => cs.getPropertyValue(n).trim() || d;
    return {
        atas: v('--gauge-top', 'rgb(116 214 160 / 0.9)'),
        bawah: v('--gauge-bottom', 'rgb(22 110 70 / 0.96)'),
        belakang: v('--gauge-back', 'rgb(150 226 186 / 0.55)'),
        sinar: v('--gauge-ray', 'rgb(255 255 255 / 0.07)'),
    };
}

function initGauge(root) {
    const canvas = root.querySelector('canvas');
    const ctx = canvas?.getContext('2d');
    if (!ctx) return;

    const bacaTarget = () => Math.max(0, Math.min(100, Number.parseFloat(root.dataset.value ?? '0'))) / 100;
    let target = bacaTarget();
    const seeps = [0.24, 0.52, 0.78];
    const h = new Float32Array(COLS);
    const v = new Float32Array(COLS);
    const bubbles = [];
    const foam = [];
    let level = 0;
    let started = false;
    let visible = false;
    let raf = 0;
    let last = 0;
    let phase = 0;
    let tiltTarget = 0;
    let tilt = 0;
    let tiltVel = 0;
    let spawn = 0;
    let W = 0;
    let H = 0;
    let dpr = 1;
    let colors = warna(root);

    function resize() {
        dpr = Math.min(window.devicePixelRatio || 1, 2);
        W = root.clientWidth;
        H = root.clientHeight;
        canvas.width = Math.round(W * dpr);
        canvas.height = Math.round(H * dpr);
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        if (!raf) draw();
    }

    const surfaceY = (x, i) => {
        const base = H * (1 - level);
        const wave = Math.sin(x * 0.045 + phase) * 2.2 + Math.sin(x * 0.11 - phase * 1.3) * 1.1;
        return base + h[i] + wave + tilt * (x - W / 2);
    };

    function poke(x, strength) {
        const c = Math.round((x / W) * (COLS - 1));
        for (let k = -3; k <= 3; k++) {
            const i = c + k;
            if (i >= 0 && i < COLS) v[i] += strength * Math.exp(-(k * k) / 3);
        }
    }

    function step(dt) {
        if (started) level += (target - level) * (1 - Math.exp(-dt * 1.6));
        phase += dt * 0.9;

        // Pegas teredam: miring = kembali ke 0 dengan sedikit goyang
        const k = 26;
        const c = 4.2;
        tiltVel += (-k * (tilt - tiltTarget) - c * tiltVel) * dt;
        tilt += tiltVel * dt;

        // Medan ketinggian: tetangga menarik, redaman menenangkan
        for (let i = 0; i < COLS; i++) {
            const l = h[Math.max(i - 1, 0)];
            const r = h[Math.min(i + 1, COLS - 1)];
            v[i] += (l + r - 2 * h[i]) * 14 * dt - h[i] * 2.2 * dt;
            v[i] *= Math.exp(-dt * 1.8);
        }
        for (let i = 0; i < COLS; i++) h[i] += v[i] * dt * 60;
        // Penghalusan tipis supaya riak tidak bergerigi seperti es
        for (let i = 1; i < COLS - 1; i++) h[i] = h[i] * 0.5 + (h[i - 1] + h[i + 1]) * 0.25;

        // Gelembung
        spawn -= dt;
        if (spawn <= 0 && level > 0.12) {
            spawn = 0.5 + Math.random() * 0.9;
            const r = 2 + Math.random() * 3.2;
            bubbles.push({ x: W * (seeps[Math.floor(Math.random() * seeps.length)] + (Math.random() - 0.5) * 0.06), y: H - 4, r, ph: Math.random() * 6.28 });
        }
        for (let i = bubbles.length - 1; i >= 0; i--) {
            const b = bubbles[i];
            b.y -= (14 + b.r * 9) * dt; // kecepatan akhir naik sesuai jari-jari
            b.ph += dt * 3;
            b.x += Math.sin(b.ph) * 0.35;
            const idx = Math.max(0, Math.min(COLS - 1, Math.round((b.x / W) * (COLS - 1))));
            if (b.y <= surfaceY(b.x, idx)) {
                v[idx] += b.r * 0.06;
                if (Math.random() < 0.6) foam.push({ x: b.x, r: b.r * 0.8, life: 0.7 });
                bubbles.splice(i, 1);
            }
        }
        for (let i = foam.length - 1; i >= 0; i--) {
            foam[i].life -= dt;
            if (foam[i].life <= 0) foam.splice(i, 1);
        }
    }

    function path(offset, amp) {
        ctx.beginPath();
        ctx.moveTo(0, H);
        for (let x = 0; x <= W; x += 3) {
            const i = Math.max(0, Math.min(COLS - 1, Math.round((x / W) * (COLS - 1))));
            ctx.lineTo(x, surfaceY(x, i) + Math.sin(x * 0.06 + phase * 0.7 + offset) * amp);
        }
        ctx.lineTo(W, H);
        ctx.closePath();
    }

    function draw() {
        ctx.clearRect(0, 0, W, H);
        if (level <= 0.002) return;

        // Gelombang belakang (lebih terang), lalu gelombang depan dengan gradasi kedalaman
        path(1.7, 3.2);
        ctx.fillStyle = colors.belakang;
        ctx.fill();

        path(0, 0);
        const g = ctx.createLinearGradient(0, H * (1 - level), 0, H);
        g.addColorStop(0, colors.atas);
        g.addColorStop(1, colors.bawah);
        ctx.fillStyle = g;
        ctx.fill();

        // Berkas cahaya tipis di bawah permukaan
        ctx.save();
        ctx.clip();
        ctx.fillStyle = colors.sinar;
        for (let n = 0; n < 3; n++) {
            const x0 = W * (0.15 + n * 0.3) + Math.sin(phase * 0.5 + n) * 14;
            ctx.beginPath();
            ctx.moveTo(x0, 0);
            ctx.lineTo(x0 + 26, 0);
            ctx.lineTo(x0 + 6, H);
            ctx.lineTo(x0 - 30, H);
            ctx.closePath();
            ctx.fill();
        }
        ctx.restore();

        // Garis kilau di permukaan
        ctx.beginPath();
        for (let x = 0; x <= W; x += 3) {
            const i = Math.max(0, Math.min(COLS - 1, Math.round((x / W) * (COLS - 1))));
            const y = surfaceY(x, i);
            if (x === 0) ctx.moveTo(x, y);
            else ctx.lineTo(x, y);
        }
        ctx.strokeStyle = 'rgb(255 255 255 / 0.6)';
        ctx.lineWidth = 1.5;
        ctx.stroke();

        // Gelembung dan buih
        ctx.lineWidth = 1;
        for (const b of bubbles) {
            ctx.beginPath();
            ctx.arc(b.x, b.y, b.r, 0, 6.2832);
            ctx.fillStyle = 'rgb(255 255 255 / 0.16)';
            ctx.fill();
            ctx.strokeStyle = 'rgb(255 255 255 / 0.5)';
            ctx.stroke();
            ctx.beginPath();
            ctx.arc(b.x - b.r * 0.35, b.y - b.r * 0.35, b.r * 0.25, 0, 6.2832);
            ctx.fillStyle = 'rgb(255 255 255 / 0.7)';
            ctx.fill();
        }
        for (const f of foam) {
            const i = Math.max(0, Math.min(COLS - 1, Math.round((f.x / W) * (COLS - 1))));
            ctx.beginPath();
            ctx.arc(f.x, surfaceY(f.x, i) - 1, f.r, 0, 6.2832);
            ctx.fillStyle = `rgb(255 255 255 / ${(f.life * 0.8).toFixed(2)})`;
            ctx.fill();
        }
    }

    function loop(now) {
        raf = 0;
        if (!visible || document.hidden) return;
        const dt = Math.min((now - last) / 1000, 0.05);
        last = now;
        step(dt);
        draw();
        raf = requestAnimationFrame(loop);
    }

    function play() {
        if (raf || reduced()) return;
        last = performance.now();
        raf = requestAnimationFrame(loop);
    }

    // Tinggi awal statis untuk "kurangi gerakan"
    if (reduced()) {
        level = target;
        started = true;
    }

    new ResizeObserver(resize).observe(root);
    resize();

    new IntersectionObserver(
        ([e]) => {
            visible = e.isIntersecting;
            if (visible) {
                started = true;
                play();
            }
        },
        { threshold: 0.25 },
    ).observe(root);
    document.addEventListener('visibilitychange', () => document.hidden || play());

    // Sentuhan dan seretan memberi gelombang kecil
    let dragging = false;
    const pos = (e) => e.clientX - root.getBoundingClientRect().left;
    root.addEventListener('pointerdown', (e) => {
        dragging = true;
        poke(pos(e), 1.4);
    });
    root.addEventListener('pointermove', (e) => {
        if (dragging) poke(pos(e), 0.35);
    });
    ['pointerup', 'pointercancel', 'pointerleave'].forEach((n) => root.addEventListener(n, () => (dragging = false)));

    // Kemiringan perangkat (hanya bila tidak perlu izin khusus, mis. Android)
    if (!reduced() && 'DeviceOrientationEvent' in window && typeof window.DeviceOrientationEvent.requestPermission !== 'function') {
        window.addEventListener(
            'deviceorientation',
            (e) => {
                if (e.gamma == null) return;
                tiltTarget = Math.max(-0.5, Math.min(0.5, (e.gamma * Math.PI) / 180)) * -0.6;
            },
            { passive: true },
        );
    }

    // Nilai baru dari pembaruan langsung: permukaan air naik atau turun perlahan ke target baru
    new MutationObserver(() => {
        target = bacaTarget();
        if (reduced()) {
            level = target;
            draw();
        } else {
            started = true;
            play();
        }
    }).observe(root, { attributes: true, attributeFilter: ['data-value'] });

    // Warna ikut tema
    new MutationObserver(() => {
        colors = warna(root);
        if (!raf) draw();
    }).observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });
}

export function initLiquid() {
    document.querySelectorAll('[data-gauge]').forEach(initGauge);
}
