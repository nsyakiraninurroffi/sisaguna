/**
 * Maskot "Guna" (daun kecil, karakter orisinal SisaGuna) dalam SVG murni, tanpa pustaka.
 *
 * Hidup:
 *  - bernapas pelan (CSS), berkedip acak, pupil dan badan menoleh mengikuti kursor atau jari
 *  - ganti pose dengan efek digores seperti kartu undian: jalur zigzag menyapu dari atas ke bawah,
 *    pose baru muncul di bekas goresan, serpihan daun beterbangan
 *  - gelembung ucapan (titik mengetik lalu teks)
 * Semua gerak mati bila pengguna meminta gerakan dikurangi (pose berganti seketika).
 */
const POSES = {
    netral: { eyes: 'open', lid: 0, mouth: 'smile', arm: 'rest' },
    sapa: { eyes: 'open', lid: 0, mouth: 'open', arm: 'wave' },
    senang: { eyes: 'happy', lid: 0, mouth: 'big', arm: 'rest' },
    ngantuk: { eyes: 'open', lid: 0.55, mouth: 'flat', arm: 'rest' },
};

const BODY = '#2d8a58';
const INK = '#14281d';
const SCRATCH_MS = 1000;
const FLECK_COLORS = ['#ffffff', '#7ad39d', '#3fa56f', '#ffd166'];
const ZIGZAG = 'M-30 20 L230 36 L-30 66 L230 84 L-30 112 L230 130 L-30 158 L230 176 L-30 204 L230 222 L-30 250';

const reduced = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const mascots = new Map();
let counter = 0;

function eye(cx, uid, lid) {
    return `
        <clipPath id="ce${cx}${uid}"><ellipse cx="${cx}" cy="120" rx="15" ry="17"/></clipPath>
        <ellipse cx="${cx}" cy="120" rx="15" ry="17" fill="#fff"/>
        <g clip-path="url(#ce${cx}${uid})">
            <g class="sg-m-pupil"><circle cx="${cx}" cy="122" r="7.5" fill="${INK}"/><circle cx="${cx + 2.5}" cy="118.5" r="2.2" fill="#fff"/></g>
            <rect class="sg-m-lid" x="${cx - 16}" y="102" width="32" height="36" fill="${BODY}" style="--lid-base:${lid}"/>
        </g>`;
}

function happyEye(cx) {
    return `<path d="M${cx - 15} 124 Q${cx} 104 ${cx + 15} 124" stroke="${INK}" stroke-width="5" stroke-linecap="round" fill="none"/>`;
}

const MOUTHS = {
    smile: `<path d="M88 150 Q100 162 112 150" stroke="${INK}" stroke-width="4" stroke-linecap="round" fill="none"/>`,
    open: `<path d="M90 148 Q100 170 110 148 Z" fill="${INK}"/><path d="M95 158 Q100 164 105 158 Q100 155 95 158Z" fill="#ff8a8a"/>`,
    big: `<path d="M84 146 Q100 172 116 146 Z" fill="${INK}"/><path d="M92 159 Q100 168 108 159 Q100 154 92 159Z" fill="#ff8a8a"/>`,
    flat: `<path d="M92 155 L108 155" stroke="${INK}" stroke-width="4" stroke-linecap="round"/>`,
};

/** Menghasilkan SVG satu pose. Dengan `scratch`, seluruh gambar ditutup mask zigzag yang dianimasikan. */
function mascotSvg(pose, scratch = false) {
    const p = POSES[pose] ?? POSES.netral;
    const uid = `m${(counter += 1)}`;
    const eyes = p.eyes === 'happy' ? happyEye(78) + happyEye(122) : eye(78, uid, p.lid) + eye(122, uid, p.lid);
    const arm =
        p.arm === 'wave'
            ? `<g class="sg-m-arm-wave"><ellipse cx="186" cy="118" rx="10" ry="19" transform="rotate(28 186 118)" fill="#2a7f52"/></g>`
            : `<ellipse cx="166" cy="172" rx="10" ry="18" transform="rotate(-24 166 172)" fill="#2a7f52"/>`;
    const cheeks = p.eyes === 'happy' ? 0.6 : 0.42;

    return `
    <svg viewBox="0 0 200 240" aria-hidden="true" focusable="false">
        <defs>
            <linearGradient id="g${uid}" x1="0" y1="0" x2="0.4" y2="1">
                <stop offset="0" stop-color="#4fb67f"/><stop offset="1" stop-color="#1f7a4d"/>
            </linearGradient>
            ${
                scratch
                    ? `<mask id="k${uid}" maskUnits="userSpaceOnUse" x="-40" y="-20" width="280" height="290">
                        <path data-scratch-path d="${ZIGZAG}" fill="none" stroke="#fff" stroke-width="58" stroke-linecap="round" stroke-linejoin="round"/>
                    </mask>`
                    : ''
            }
        </defs>
        <ellipse cx="100" cy="234" rx="52" ry="6" fill="rgb(0 0 0 / 0.16)"/>
        <g ${scratch ? `data-scratch-root mask="url(#k${uid})"` : ''}>
            <g class="sg-m-tilt"><g class="sg-m-breathe">
                <path d="M100 8 C103 2 110 0 116 2" stroke="#1b6b43" stroke-width="6" stroke-linecap="round" fill="none"/>
                <path d="M100 18 C152 52 178 100 171 152 C166 202 136 230 100 230 C64 230 34 202 29 152 C22 100 48 52 100 18Z" fill="url(#g${uid})"/>
                <path d="M100 40 L100 214 M100 90 L72 66 M100 90 L128 66 M100 140 L66 112 M100 140 L134 112" stroke="rgb(255 255 255 / 0.16)" stroke-width="3" stroke-linecap="round" fill="none"/>
                <ellipse cx="62" cy="144" rx="10" ry="7" fill="#ff9a76" opacity="${cheeks}"/>
                <ellipse cx="138" cy="144" rx="10" ry="7" fill="#ff9a76" opacity="${cheeks}"/>
                ${eyes}
                ${MOUTHS[p.mouth]}
                <ellipse cx="34" cy="172" rx="10" ry="18" transform="rotate(24 34 172)" fill="#2a7f52"/>
                ${arm}
            </g></g>
        </g>
        ${scratch ? '<g data-flecks></g>' : ''}
    </svg>`;
}

class Mascot {
    constructor(el) {
        this.el = el;
        this.stage = el.querySelector('[data-mascot-stage]');
        this.bubbleEl = el.querySelector('[data-mascot-bubble]');
        this.pose = el.dataset.pose in POSES ? el.dataset.pose : 'netral';
        this.busy = false;
        this.queue = null;
        this.hideTimer = null;

        this.base = document.createElement('div');
        this.base.className = 'sg-m-layer';
        this.base.innerHTML = mascotSvg(this.pose);
        this.stage.append(this.base);
        this.bubbleEl?.setAttribute('role', 'status');

        this.scheduleBlink();
        if (el.dataset.bubble) this.say(el.dataset.bubble);
    }

    scheduleBlink() {
        setTimeout(
            () => {
                if (!this.el.isConnected) return;
                if (!reduced() && !document.hidden) {
                    this.el.setAttribute('data-blink', '');
                    setTimeout(() => this.el.removeAttribute('data-blink'), 130);
                    // Sesekali kedip dua kali berturut-turut
                    if (Math.random() < 0.25) {
                        setTimeout(() => {
                            this.el.setAttribute('data-blink', '');
                            setTimeout(() => this.el.removeAttribute('data-blink'), 130);
                        }, 320);
                    }
                }
                this.scheduleBlink();
            },
            2800 + Math.random() * 3200,
        );
    }

    /** Ganti pose. Tanpa gerakan: langsung. Dengan gerakan: digores seperti kartu undian. */
    setPose(name, { instant = false } = {}) {
        if (!(name in POSES)) return;
        if (this.busy) {
            this.queue = name;
            return;
        }
        if (name === this.pose) return;
        this.pose = name;

        if (instant || reduced() || typeof SVGGeometryElement === 'undefined') {
            this.base.innerHTML = mascotSvg(name);
            return;
        }
        this.scratchTo(name);
    }

    scratchTo(name) {
        this.busy = true;
        const top = document.createElement('div');
        top.className = 'sg-m-layer';
        top.innerHTML = mascotSvg(name, true);
        this.stage.append(top);

        const path = top.querySelector('[data-scratch-path]');
        const flecks = top.querySelector('[data-flecks]');
        const length = path.getTotalLength();
        path.style.strokeDasharray = String(length);
        path.style.strokeDashoffset = String(length);

        const start = performance.now();
        const frame = (now) => {
            const t = Math.min((now - start) / SCRATCH_MS, 1);
            const eased = 0.5 - Math.cos(Math.PI * t) / 2; // berangkat dan berhenti pelan
            path.style.strokeDashoffset = String(length * (1 - eased));

            if (t < 1) {
                const pt = path.getPointAtLength(length * eased);
                if (pt.x > 12 && pt.x < 188) this.fleck(flecks, pt.x, pt.y);
                requestAnimationFrame(frame);
                return;
            }
            // Selesai: lapisan baru menjadi dasar, tanpa mask
            top.querySelector('[data-scratch-root]')?.removeAttribute('mask');
            this.base.remove();
            this.base = top;
            setTimeout(() => flecks?.remove(), 600);
            this.busy = false;
            if (this.queue) {
                const next = this.queue;
                this.queue = null;
                this.setPose(next);
            }
        };
        requestAnimationFrame(frame);
    }

    /** Serpihan daun kecil yang terlempar dari ujung goresan lalu memudar. */
    fleck(layer, x, y) {
        if (!layer || Math.random() < 0.45) return;
        const c = document.createElementNS('http://www.w3.org/2000/svg', 'circle');
        c.setAttribute('cx', x.toFixed(1));
        c.setAttribute('cy', y.toFixed(1));
        c.setAttribute('r', (1.4 + Math.random() * 2).toFixed(1));
        c.setAttribute('fill', FLECK_COLORS[Math.floor(Math.random() * FLECK_COLORS.length)]);
        c.setAttribute('class', 'sg-fleck');
        layer.append(c);
        const dx = (Math.random() - 0.5) * 34;
        const dy = 10 + Math.random() * 26;
        const anim = c.animate(
            [
                { transform: 'translate(0, 0)', opacity: 0.95 },
                { transform: `translate(${dx.toFixed(1)}px, ${dy.toFixed(1)}px)`, opacity: 0 },
            ],
            { duration: 520, easing: 'cubic-bezier(0.22, 1, 0.36, 1)' },
        );
        anim.onfinish = () => c.remove();
    }

    /** Gelembung ucapan. `text` = '...' menampilkan titik mengetik. */
    say(text, { hold = 0 } = {}) {
        const b = this.bubbleEl;
        if (!b) return;
        clearTimeout(this.hideTimer);
        b.hidden = false;
        b.removeAttribute('data-hiding');
        if (text === '...') {
            b.innerHTML = '<span class="sg-dots" aria-label="Sedang mengetik"><i></i><i></i><i></i></span>';
        } else {
            b.textContent = text;
        }
        if (hold > 0) this.hideTimer = setTimeout(() => this.hideBubble(), hold);
    }

    hideBubble() {
        const b = this.bubbleEl;
        if (!b || b.hidden) return;
        b.setAttribute('data-hiding', '');
        this.hideTimer = setTimeout(
            () => {
                b.hidden = true;
                b.removeAttribute('data-hiding');
            },
            reduced() ? 0 : 360,
        );
    }

    look(px, py, tilt) {
        this.el.style.setProperty('--px', px.toFixed(2));
        this.el.style.setProperty('--py', py.toFixed(2));
        this.el.style.setProperty('--tilt', tilt.toFixed(2));
    }
}

export const getMascot = (el) => mascots.get(el) ?? null;

/** Nama singkat dari email untuk sapaan: "budi.santoso@x" menjadi "Budi", maksimal 12 huruf. */
function namaDariEmail(email) {
    const lokal = email.split('@')[0].replace(/[._\-+0-9]+/g, ' ').trim();
    const kata = (lokal.split(/\s+/)[0] || 'teman').toLowerCase();
    const nama = kata.charAt(0).toUpperCase() + kata.slice(1);
    return nama.length > 12 ? `${nama.slice(0, 12)}…` : nama;
}

function bindLogin(list) {
    const form = document.querySelector('form[data-mascot-form]');
    if (!form) return;
    const email = form.querySelector('input[name="email"]');
    const password = form.querySelector('input[name="password"]');
    let timer = null;
    const each = (fn) => list.forEach(fn);

    if (form.hasAttribute('data-mascot-error')) {
        each((m) => {
            m.setPose('ngantuk', { instant: true });
            m.say('Hmm, coba cek lagi ya.');
        });
    }

    email?.addEventListener('input', () => {
        each((m) => m.say('...'));
        clearTimeout(timer);
        timer = setTimeout(() => {
            const nilai = email.value.trim();
            if (nilai.length >= 3) {
                each((m) => {
                    m.setPose('sapa');
                    m.say(`Hai, ${namaDariEmail(nilai)}!`);
                });
            } else {
                each((m) => {
                    m.setPose('netral');
                    m.hideBubble();
                });
            }
        }, 900);
    });

    password?.addEventListener('focus', () => {
        each((m) => {
            m.el.setAttribute('data-shy', '');
            m.say('Aku tidak mengintip.');
        });
    });
    password?.addEventListener('blur', () => {
        each((m) => {
            m.el.removeAttribute('data-shy');
            m.hideBubble();
        });
    });
    form.addEventListener('submit', () => {
        each((m) => {
            m.setPose('senang');
            m.say('Sebentar ya…');
        });
    });
}

function trackPointer() {
    if (reduced()) return;
    let pending = false;
    let last = null;

    const update = () => {
        pending = false;
        if (!last) return;
        mascots.forEach((m) => {
            if (!m.el.isConnected || m.el.hasAttribute('data-shy')) return;
            const r = m.stage.getBoundingClientRect();
            if (r.width === 0 || r.bottom < 0 || r.top > window.innerHeight) return;
            const nx = Math.max(-1, Math.min(1, (last.x - (r.left + r.width / 2)) / (window.innerWidth * 0.35)));
            const ny = Math.max(-1, Math.min(1, (last.y - (r.top + r.height * 0.45)) / (window.innerHeight * 0.35)));
            m.look(nx * 5, ny * 4, nx * 3);
        });
    };
    const onMove = (e) => {
        last = { x: e.clientX, y: e.clientY };
        if (!pending) {
            pending = true;
            requestAnimationFrame(update);
        }
    };
    window.addEventListener('pointermove', onMove, { passive: true });
    window.addEventListener('pointerdown', onMove, { passive: true });
    document.addEventListener('mouseleave', () => {
        last = null;
        mascots.forEach((m) => m.look(0, 0, 0));
    });
}

export function initMascots() {
    const found = Array.from(document.querySelectorAll('[data-mascot]'));
    if (!found.length) return;
    found.forEach((el) => mascots.set(el, new Mascot(el)));
    trackPointer();
    bindLogin(found.filter((el) => el.dataset.mascotBind === 'login').map((el) => mascots.get(el)));
}
