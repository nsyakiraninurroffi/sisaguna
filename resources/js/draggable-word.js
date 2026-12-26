/**
 * Kata dengan huruf yang bisa diseret (hero beranda).
 *
 * Setiap huruf menjadi benda fisik (Matter.js, dimuat malas setelah first paint). Huruf bisa
 * diseret dengan mouse, digeser dengan sentuhan, ditap (gelombang lompat), disapu kursor, saling
 * bertabrakan (dengan suara sintetis), lalu pulang sendiri ke posisi semula.
 *
 * Dasarnya komponen DraggableWord (E-Security) yang dipindah dari React ke JS biasa agar cocok
 * dengan Blade. Tanpa JS, saat reduced-motion, saat hemat data, atau saat FPS rendah, kata
 * tampil sebagai teks biasa. Markup disiapkan oleh komponen Blade <x-kata-seret>.
 */

// =========================================================================
// Konstanta fisika dan interaksi (mudah disesuaikan)
// =========================================================================
const FIXED_DT = 1000 / 60;
const SUBSTEPS = 2; // 2 substep per frame mencegah huruf menembus saat bergerak cepat
const SUBSTEP_DT = FIXED_DT / SUBSTEPS;

// Pegas pulang dan redaman (sekitar 11% overshoot: membal tetapi cepat tenang)
const SPRING_POS = 0.055;
const DAMP_POS = 0.25;
const SPRING_ANG = 0.075;
const DAMP_ANG = 0.3;

// Respons sentuhan, tap, dan sapuan kursor
const POKE_STAGGER_MS = 22;
const POKE_IMPULSE_Y = 12.5;
const POKE_IMPULSE_X_SELF = 2.8;
const POKE_IMPULSE_X_SIDE = 3.8;
const HOVER_MIN_SPEED = 0.5;
const HOVER_STRENGTH = 0.28;
const HOVER_CAP = 24;
const TOUCH_DRAG_PX = 5;

// Batas kecepatan agar huruf tidak melompati huruf tetangga saat dilempar keras
const MAX_LINEAR_SPEED = 22;
const MAX_ANGULAR_SPEED = 0.28;

// Kategori tabrakan: dinding vs huruf (mode pulang mematikan tabrakan antar-huruf saja)
const CAT_WALL = 0x0001;
const CAT_LETTER = 0x0002;
const MASK_ACTIVE = CAT_WALL | CAT_LETTER;
const MASK_HOMING = CAT_WALL;

// Mode pulang dan pengaman agar huruf tidak pernah macet
const HOMING_IDLE_MS = 500;
const STUCK_PAIR_SPEED = 1.6;
const STUCK_CONFIRM_FRAMES = 3;
const RECOVERY_IDLE_MS = 700;
const RECOVERY_TRIGGER_PX = 2;
const RECOVERY_DURATION_MS = 240;

// Syarat tidur: semua huruf sudah di rumahnya dan hampir diam
const SLEEP_POS_TOL_PX = 0.5;
const SLEEP_ANG_TOL_RAD = (0.5 * Math.PI) / 180;
const SLEEP_SPEED_TOL = 0.08;
const SLEEP_ANG_SPEED_TOL = 0.015;
const SLEEP_STABLE_FRAMES = 8;

const RESIZE_DEBOUNCE_MS = 160;
const LAST_LETTER_TILT_RAD = -0.09;
const MIN_FONT_PX = 28;

// Batas FPS: bila rata-rata 2 detik aktif pertama di bawah ini, huruf menjadi statis permanen
const FALLBACK_FPS = 20;
const FPS_WINDOW_MS = 2000;

const SFX_MASTER_GAIN = 0.25;
const SFX_MAX_PER_SEC = 8;

/** Suara disintesis dengan osilator Web Audio (tanpa berkas audio), baru dibuat setelah gestur. */
function createSfx(canPlay) {
    let ctx = null;
    let master = null;
    let closed = false;
    const recent = [];
    let lastHoverAt = 0;
    let lastHitAt = 0;
    let lastGrabAt = 0;

    const unlock = () => {
        if (closed || !canPlay()) return false;
        try {
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (!AudioCtx) return false;
            if (!ctx) {
                ctx = new AudioCtx();
                master = ctx.createGain();
                master.gain.setValueAtTime(SFX_MASTER_GAIN, ctx.currentTime);
                master.connect(ctx.destination);
            }
            if (ctx.state === 'suspended') ctx.resume().catch(() => {});
            return true;
        } catch {
            return false;
        }
    };

    const tone = (freq, duration, relVol = 0.45, type = 'sine') => {
        if (closed || !ctx || !master || ctx.state !== 'running' || !canPlay()) return;
        const now = performance.now();
        while (recent.length && now - recent[0] >= 1000) recent.shift();
        if (recent.length >= SFX_MAX_PER_SEC) return;
        recent.push(now);
        try {
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = type;
            osc.frequency.setValueAtTime(freq, ctx.currentTime);
            osc.frequency.exponentialRampToValueAtTime(Math.max(40, freq * 0.45), ctx.currentTime + duration);
            gain.gain.setValueAtTime(Math.max(0.01, relVol), ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + duration);
            osc.connect(gain);
            gain.connect(master);
            osc.onended = () => {
                try {
                    osc.disconnect();
                    gain.disconnect();
                } catch {
                    // Abaikan
                }
            };
            osc.start();
            osc.stop(ctx.currentTime + duration);
        } catch {
            // Kegagalan Web Audio tidak boleh mengganggu pengguna
        }
    };

    return {
        unlock,
        hasContext: () => Boolean(ctx),
        close: () => {
            closed = true;
            if (ctx && typeof ctx.close === 'function') {
                try {
                    ctx.close().catch(() => {});
                } catch {
                    // Abaikan
                }
            }
            ctx = null;
            master = null;
            recent.length = 0;
        },
        poke: (idx) => tone(320 + idx * 35, 0.11, 0.55, 'triangle'),
        grab: () => {
            const now = performance.now();
            if (now - lastGrabAt < 120) return;
            lastGrabAt = now;
            tone(250, 0.06, 0.32, 'sine');
        },
        hover: (speed) => {
            if (speed < 1.2) return;
            const now = performance.now();
            if (now - lastHoverAt < 120) return;
            lastHoverAt = now;
            tone(270 + Math.min(speed * 10, 180), 0.05, Math.min(0.32, speed * 0.025), 'sine');
        },
        hit: (speed) => {
            if (speed < 1.5) return;
            const now = performance.now();
            if (now - lastHitAt < 65) return;
            lastHitAt = now;
            tone(180 + Math.min(speed * 25, 300), 0.07, Math.min(0.6, speed * 0.05), 'sine');
        },
    };
}

/** Pasang semua elemen [data-draggable-word] di halaman. */
export function initDraggableWords() {
    document.querySelectorAll('[data-draggable-word]').forEach((root) => {
        if (root.dataset.dwReady === '1') return;
        root.dataset.dwReady = '1';
        createDraggableWord(root);
    });
}

function createDraggableWord(root) {
    const container = root.querySelector('[data-dw-word]');
    if (!container) return;

    const spans = [...container.querySelectorAll('span[data-dw-char="1"]')];
    if (spans.length === 0) return;

    const maxFont = Number(root.dataset.dwMaxFont) || 260;
    const soundEnabled = root.dataset.dwSound !== 'off';
    const forceStatic = root.dataset.dwStatic === '1';
    const motionQuery = typeof window.matchMedia === 'function' ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;
    const saveData = Boolean(navigator.connection && navigator.connection.saveData);

    let lowFps = false; // diset sekali bila FPS rendah, lalu statis permanen
    let teardown = null; // fungsi pembersih fisika yang sedang berjalan
    let startToken = 0; // membatalkan start yang tertunda bila status berubah

    const isStatic = () => forceStatic || saveData || lowFps || Boolean(motionQuery && motionQuery.matches);

    const setMode = (mode) => {
        root.dataset.physicsMode = mode;
    };

    /** Ukuran font mengikuti lebar induk: diukur pada 100px lalu diskalakan, dibatasi maxFont. */
    const fitFont = () => {
        if (container.classList.contains('is-physics')) return;
        const avail = root.clientWidth || window.innerWidth - 32;
        container.style.fontSize = '100px';
        const natural = container.scrollWidth || 1;
        const px = Math.max(MIN_FONT_PX, Math.min(maxFont, Math.floor((100 * avail) / natural) - 1));
        container.style.fontSize = `${px}px`;
    };

    const resetLetters = () => {
        container.classList.remove('is-physics', 'is-animating');
        container.classList.add('is-static');
        container.style.width = '';
        container.style.height = '';
        delete container.dataset.homingMode;
        spans.forEach((s) => {
            s.style.transform = '';
            s.classList.remove('is-grabbed');
        });
    };

    /** Mulai atau hentikan fisika sesuai kondisi saat ini (reduced-motion bisa berubah kapan saja). */
    const refresh = () => {
        if (isStatic()) {
            startToken++;
            if (teardown) {
                teardown();
                teardown = null;
            }
            resetLetters();
            fitFont();
            setMode('static');
            root.dataset.fallbackReason = forceStatic ? 'forced' : motionQuery && motionQuery.matches ? 'reduced-motion' : saveData ? 'save-data' : 'low-fps';
            return;
        }
        if (teardown) return;
        root.dataset.fallbackReason = '';
        setMode('loading');
        const token = ++startToken;
        // Tunggu first paint, lalu muat Matter.js agar tidak menghambat render pertama
        requestAnimationFrame(() => {
            setTimeout(() => {
                if (token !== startToken) return;
                startPhysics(token);
            }, 0);
        });
    };

    async function startPhysics(token) {
        let Matter;
        try {
            const mod = await import('matter-js');
            Matter = mod.default || mod;
        } catch {
            // Gagal memuat: kata tetap tampil sebagai teks biasa
            setMode('static');
            return;
        }
        if (token !== startToken) return;

        const { Engine, Bodies, Body, Composite, Constraint, Events } = Matter;
        const measureCtx = document.createElement('canvas').getContext('2d');

        let cancelled = false;
        let engine = null;
        let letters = [];
        let constraints = [];
        let walls = [];
        let dragState = null;
        let pendingTouch = null;
        let lastPointer = null;
        let isAwake = false;
        let isVisible = true;
        let isTabActive = !document.hidden;
        let settleFrames = 0;
        let rafId = null;
        let lastTime = 0;
        let acc = 0;
        let lastInputAt = performance.now();
        let lastImmediateStepAt = 0;
        let isHomingMode = false;
        let stuckPairFrames = 0;
        let recoveryTween = null;
        let lastWidth = Math.round(root.clientWidth || window.innerWidth);
        let sfx = null;
        const waveTimers = new Set();

        // Pemantauan FPS selama 2 detik aktif pertama
        let fpsChecked = false;
        let fpsActiveMs = 0;
        let fpsFrames = 0;
        let fpsPrevNow = 0;

        const canPlaySound = () => soundEnabled && !cancelled && isVisible && isTabActive && !document.hidden;

        const unlockAudio = () => {
            if (!canPlaySound()) return;
            if (!sfx) sfx = createSfx(canPlaySound);
            sfx.unlock();
        };

        const clearWaveTimers = () => {
            waveTimers.forEach((id) => clearTimeout(id));
            waveTimers.clear();
        };

        const setHomingMode = (enabled) => {
            if (isHomingMode === enabled) return;
            isHomingMode = enabled;
            stuckPairFrames = 0;
            const mask = enabled ? MASK_HOMING : MASK_ACTIVE;
            for (const l of letters) {
                l.body.collisionFilter.mask = mask;
                if (enabled && l.body.positionImpulse) {
                    l.body.positionImpulse.x = 0;
                    l.body.positionImpulse.y = 0;
                }
            }
            container.dataset.homingMode = enabled ? '1' : '0';
        };

        const MAX_LINEAR_SPEED_SQ = MAX_LINEAR_SPEED * MAX_LINEAR_SPEED;
        const clampMotion = (body) => {
            const vel = Body.getVelocity(body);
            const spdSq = vel.x * vel.x + vel.y * vel.y;
            if (spdSq > MAX_LINEAR_SPEED_SQ) {
                const scale = MAX_LINEAR_SPEED / Math.sqrt(spdSq);
                Body.setVelocity(body, { x: vel.x * scale, y: vel.y * scale });
            }
            const angVel = Body.getAngularVelocity(body);
            if (Math.abs(angVel) > MAX_ANGULAR_SPEED) {
                Body.setAngularVelocity(body, Math.sign(angVel) * MAX_ANGULAR_SPEED);
            }
        };

        const stepPhysicsFrame = () => {
            for (let s = 0; s < SUBSTEPS; s++) Engine.update(engine, SUBSTEP_DT);
        };

        const stopLoop = () => {
            if (rafId !== null) {
                cancelAnimationFrame(rafId);
                rafId = null;
            }
            container.classList.remove('is-animating');
            fpsPrevNow = 0;
        };

        const ensureLoop = () => {
            if (cancelled || rafId !== null || !isAwake || !isVisible || !isTabActive) return;
            container.classList.add('is-animating');
            lastTime = performance.now();
            fpsPrevNow = lastTime;
            rafId = requestAnimationFrame(loop);
        };

        const wake = (immediateStep = false, restoreCollision = true) => {
            if (cancelled) return;
            const now = performance.now();
            const wasSleeping = !isAwake || rafId === null;
            lastInputAt = now;
            recoveryTween = null;
            if (restoreCollision && isHomingMode) setHomingMode(false);
            isAwake = true;
            settleFrames = 0;
            // Satu langkah sinkron hanya saat bangun dari tidur agar respons secepat satu frame
            if (immediateStep && wasSleeping && engine && isVisible && isTabActive && now - lastImmediateStepAt >= 16) {
                lastImmediateStepAt = now;
                stepPhysicsFrame();
                syncDOM();
                acc = 0;
                lastTime = now;
            }
            ensureLoop();
        };

        function syncDOM() {
            for (const l of letters) {
                const { x, y } = l.body.position;
                const a = l.body.angle;
                if (Math.abs(x - l.domX) < 0.01 && Math.abs(y - l.domY) < 0.01 && Math.abs(a - l.domA) < 0.0002) {
                    continue;
                }
                l.domX = x;
                l.domY = y;
                l.domA = a;
                l.span.style.transform = `translate3d(${x.toFixed(2)}px, ${y.toFixed(2)}px, 0) rotate(${a.toFixed(4)}rad) translate3d(${-l.cx}px, ${-l.cy}px, 0)`;
            }
        }

        function isWithinHomeTolerance() {
            for (const l of letters) {
                const b = l.body;
                if (
                    Math.abs(b.position.x - l.hx) > SLEEP_POS_TOL_PX ||
                    Math.abs(b.position.y - l.hy) > SLEEP_POS_TOL_PX ||
                    Math.abs(b.angle - l.ha) > SLEEP_ANG_TOL_RAD
                ) {
                    return false;
                }
            }
            return true;
        }

        function isSettled() {
            if (!isWithinHomeTolerance()) return false;
            for (const l of letters) {
                if (l.body.speed > SLEEP_SPEED_TOL || Math.abs(l.body.angularVelocity) > SLEEP_ANG_SPEED_TOL) {
                    return false;
                }
            }
            return true;
        }

        function hasStuckSwappedPair() {
            for (let i = 0; i < letters.length - 1; i++) {
                const a = letters[i];
                for (let j = i + 1; j < letters.length; j++) {
                    const b = letters[j];
                    if (
                        a.body.position.x > b.body.position.x + 2 &&
                        a.body.speed < STUCK_PAIR_SPEED &&
                        b.body.speed < STUCK_PAIR_SPEED
                    ) {
                        return true;
                    }
                }
            }
            return false;
        }

        function setup() {
            if (cancelled) return;
            clearWaveTimers();
            stopLoop();
            dragState = null;
            pendingTouch = null;
            recoveryTween = null;
            isHomingMode = false;
            stuckPairFrames = 0;
            container.dataset.homingMode = '0';

            if (engine) {
                Events.off(engine);
                Engine.clear(engine);
            }

            container.classList.remove('is-physics');
            container.style.width = '';
            container.style.height = '';
            spans.forEach((s) => {
                s.style.transform = '';
                s.classList.remove('is-grabbed');
            });

            fitFont();

            const cRect = container.getBoundingClientRect();
            const computed = getComputedStyle(container);
            if (measureCtx) {
                measureCtx.font = `${computed.fontWeight} ${computed.fontSize} ${computed.fontFamily}`;
            }

            const rects = spans.map((s) => {
                const r = s.getBoundingClientRect();
                return { x: r.left - cRect.left, y: r.top - cRect.top, w: r.width, h: r.height };
            });

            // Kunci ukuran kontainer agar tata letak tidak runtuh saat huruf dilepas dari alur teks
            container.style.width = `${cRect.width}px`;
            container.style.height = `${cRect.height}px`;

            engine = Engine.create({
                gravity: { x: 0, y: 0 },
                positionIterations: 5,
                velocityIterations: 4,
            });
            engine.timing.lastDelta = SUBSTEP_DT;

            const rawBoxes = spans.map((span, idx) => {
                const r = rects[idx];
                const metrics = measureCtx ? measureCtx.measureText(span.textContent) : null;
                const glyphW = metrics ? metrics.actualBoundingBoxLeft + metrics.actualBoundingBoxRight || r.w : r.w;
                const glyphH = metrics ? metrics.actualBoundingBoxAscent + metrics.actualBoundingBoxDescent || r.h * 0.75 : r.h * 0.75;

                const cx = r.w / 2;
                const cy = r.h / 2;
                const hx = r.x + cx;
                const hy = r.y + cy;
                const w = Math.max(6, glyphW * 0.9);
                const h = Math.max(6, glyphH * 0.94);
                const ha = idx === spans.length - 1 ? LAST_LETTER_TILT_RAD : 0;
                const projW = ha === 0 ? w : Math.abs(w * Math.cos(ha)) + Math.abs(h * Math.sin(ha));
                return { span, cx, cy, hx, hy, ha, w, h, projW };
            });

            // Pastikan huruf bertetangga tidak bersentuhan di posisi asal agar bisa tidur dengan bersih
            for (let i = 0; i < rawBoxes.length - 1; i++) {
                const a = rawBoxes[i];
                const b = rawBoxes[i + 1];
                const dx = b.hx - a.hx;
                const sumHalf = a.projW / 2 + b.projW / 2;
                if (dx > 4 && sumHalf > dx - 2.5) {
                    const scale = Math.max(0.7, (dx - 2.5) / sumHalf);
                    a.w = Math.max(6, a.w * scale);
                    a.projW *= scale;
                    b.w = Math.max(6, b.w * scale);
                    b.projW *= scale;
                }
            }

            letters = rawBoxes.map((box, idx) => {
                const { span, cx, cy, hx, hy, ha, w, h } = box;
                const body = Bodies.rectangle(hx, hy, w, h, {
                    chamfer: { radius: Math.min(w, h) * 0.28, quality: 2 },
                    density: 0.002,
                    frictionAir: 0.018,
                    friction: 0.08,
                    restitution: 0.35,
                    slop: 0.02,
                    collisionFilter: { group: 0, category: CAT_LETTER, mask: MASK_ACTIVE },
                });
                Body.setAngle(body, ha);
                body.plugin.letterIdx = idx;
                return { span, body, cx, cy, hx, hy, ha, w, h, domX: NaN, domY: NaN, domA: NaN };
            });

            constraints = [];
            for (let i = 0; i < letters.length - 1; i++) {
                const a = letters[i];
                const b = letters[i + 1];
                constraints.push(
                    Constraint.create({
                        bodyA: a.body,
                        bodyB: b.body,
                        length: Math.hypot(b.hx - a.hx, b.hy - a.hy),
                        stiffness: 0.0022,
                        damping: 0.02,
                    })
                );
            }

            // Dinding statis mengelilingi viewport (dihitung sekali pada posisi scroll saat ini)
            const pad = 200;
            const left = -cRect.left;
            const top = -cRect.top;
            const vw = window.innerWidth;
            const vh = window.innerHeight;
            const wallOpts = {
                isStatic: true,
                collisionFilter: { group: 0, category: CAT_WALL, mask: CAT_LETTER },
            };
            walls = [
                Bodies.rectangle(left + vw / 2, top - pad / 2, vw + pad * 2, pad, wallOpts),
                Bodies.rectangle(left + vw / 2, top + vh + pad / 2, vw + pad * 2, pad, wallOpts),
                Bodies.rectangle(left - pad / 2, top + vh / 2, pad, vh + pad * 2, wallOpts),
                Bodies.rectangle(left + vw + pad / 2, top + vh / 2, pad, vh + pad * 2, wallOpts),
            ];

            Composite.add(engine.world, [...letters.map((l) => l.body), ...constraints, ...walls]);

            // Pegas pulang buatan sendiri (bukan Constraint) agar terasa membal tetapi cepat tenang
            Events.on(engine, 'beforeUpdate', () => {
                if (recoveryTween) return;
                const stepScale = 1 / SUBSTEPS;
                for (const l of letters) {
                    const grabbed = dragState && dragState.letter === l;
                    const kPos = (grabbed ? SPRING_POS * 0.08 : SPRING_POS) * stepScale;
                    const dPos = DAMP_POS * stepScale;
                    const kAng = (grabbed ? SPRING_ANG * 0.15 : SPRING_ANG) * stepScale;
                    const dAng = DAMP_ANG * stepScale;

                    const vel = Body.getVelocity(l.body);
                    Body.setVelocity(l.body, {
                        x: vel.x + (kPos * (l.hx - l.body.position.x) - dPos * vel.x),
                        y: vel.y + (kPos * (l.hy - l.body.position.y) - dPos * vel.y),
                    });

                    const angVel = Body.getAngularVelocity(l.body);
                    Body.setAngularVelocity(l.body, angVel + (kAng * (l.ha - l.body.angle) - dAng * angVel));
                }
            });

            Events.on(engine, 'afterUpdate', () => {
                if (recoveryTween) return;
                for (const l of letters) clampMotion(l.body);
            });

            Events.on(engine, 'collisionStart', (ev) => {
                if (!canPlaySound() || !sfx) return;
                let maxRelSq = 0;
                for (const { bodyA, bodyB } of ev.pairs) {
                    const vA = Body.getVelocity(bodyA);
                    const vB = Body.getVelocity(bodyB);
                    const dvx = vA.x - vB.x;
                    const dvy = vA.y - vB.y;
                    const relSq = dvx * dvx + dvy * dvy;
                    if (relSq > maxRelSq) maxRelSq = relSq;
                }
                if (maxRelSq >= 2.25) sfx.hit(Math.sqrt(maxRelSq));
            });

            container.classList.remove('is-static');
            container.classList.add('is-physics');
            syncDOM();
            setMode('active');
            wake();
        }

        function pokeWave(centerIdx) {
            const dir = Math.sign(Math.random() - 0.5) || 1;
            lastInputAt = performance.now();
            recoveryTween = null;
            const applyPoke = (l, idx) => {
                if (cancelled || !engine) return;
                if (idx === centerIdx && canPlaySound() && sfx) sfx.poke(idx);
                const dist = Math.abs(idx - centerIdx);
                const falloff = Math.exp(-dist * 0.75);
                const vel = Body.getVelocity(l.body);
                Body.setVelocity(l.body, {
                    x:
                        vel.x +
                        (idx === centerIdx
                            ? dir * POKE_IMPULSE_X_SELF
                            : Math.sign(idx - centerIdx) * POKE_IMPULSE_X_SIDE * falloff),
                    y: vel.y - POKE_IMPULSE_Y * falloff,
                });
                Body.setAngularVelocity(
                    l.body,
                    Body.getAngularVelocity(l.body) +
                        (idx === centerIdx ? dir * 0.1 : Math.sign(idx - centerIdx) * 0.035 * falloff)
                );
                clampMotion(l.body);
                wake(idx === centerIdx);
            };

            letters.forEach((l, idx) => {
                const dist = Math.abs(idx - centerIdx);
                if (dist === 0) {
                    applyPoke(l, idx);
                    return;
                }
                const tid = setTimeout(() => {
                    waveTimers.delete(tid);
                    applyPoke(l, idx);
                }, dist * POKE_STAGGER_MS);
                waveTimers.add(tid);
            });
        }

        const getPos = (e) => {
            const r = container.getBoundingClientRect();
            return { x: e.clientX - r.left, y: e.clientY - r.top };
        };

        const startGrab = (letter, idx, pos, pointerId, pointerType, timestamp) => {
            if (!engine) return;
            const c = Constraint.create({
                pointA: { ...pos },
                bodyB: letter.body,
                pointB: { x: pos.x - letter.body.position.x, y: pos.y - letter.body.position.y },
                length: 0,
                stiffness: 0.28,
                damping: 0.12,
            });
            Composite.add(engine.world, c);
            dragState = { letter, c, idx, t: timestamp, sx: pos.x, sy: pos.y, moved: 0, id: pointerId };
            letter.span.classList.add('is-grabbed');
            if (pointerType === 'mouse' && typeof letter.span.setPointerCapture === 'function') {
                try {
                    letter.span.setPointerCapture(pointerId);
                } catch {
                    // Abaikan jika browser menolak pointer capture
                }
            }
            if (canPlaySound() && sfx) sfx.grab();
            wake(true);
        };

        const onDown = (e) => {
            const span = e.target.closest('span[data-dw-char="1"]');
            const idx = spans.indexOf(span);
            if (idx === -1 || !letters[idx]) return;

            const pos = getPos(e);
            unlockAudio();

            if (e.pointerType === 'mouse') {
                if (e.button !== 0) return;
                e.preventDefault();
                startGrab(letters[idx], idx, pos, e.pointerId, e.pointerType, performance.now());
            } else {
                // Sentuhan: jangan preventDefault agar scroll vertikal tetap lancar
                lastInputAt = performance.now();
                pendingTouch = { letter: letters[idx], idx, id: e.pointerId, t: lastInputAt, sx: pos.x, sy: pos.y };
            }
        };

        const onMove = (e) => {
            const pos = getPos(e);
            if (pendingTouch && e.pointerId === pendingTouch.id) {
                const adx = Math.abs(pos.x - pendingTouch.sx);
                const ady = Math.abs(pos.y - pendingTouch.sy);
                if (ady > TOUCH_DRAG_PX + 2 && ady > adx) {
                    // Gerakan vertikal diserahkan ke browser (scroll)
                    pendingTouch = null;
                    return;
                }
                if (adx > TOUCH_DRAG_PX && adx >= ady) {
                    const pt = pendingTouch;
                    pendingTouch = null;
                    startGrab(pt.letter, pt.idx, pos, pt.id, e.pointerType, pt.t);
                }
            }

            if (dragState && e.pointerId === dragState.id) {
                dragState.c.pointA.x = pos.x;
                dragState.c.pointA.y = pos.y;
                dragState.moved = Math.max(dragState.moved, Math.hypot(pos.x - dragState.sx, pos.y - dragState.sy));
                wake(true);
            } else if (e.pointerType === 'mouse') {
                const dx = lastPointer ? pos.x - lastPointer.x : e.movementX || 0;
                const dy = lastPointer ? pos.y - lastPointer.y : e.movementY || 0;
                const speed = Math.hypot(dx, dy);
                if (speed > HOVER_MIN_SPEED) {
                    let nudged = false;
                    for (const l of letters) {
                        if (
                            Math.abs(pos.x - l.body.position.x) < l.w * 0.56 &&
                            Math.abs(pos.y - l.body.position.y) < l.h * 0.56
                        ) {
                            const f = Math.min(1, HOVER_CAP / speed) * HOVER_STRENGTH;
                            const vel = Body.getVelocity(l.body);
                            Body.setVelocity(l.body, { x: vel.x + dx * f, y: vel.y + dy * f });
                            Body.setAngularVelocity(
                                l.body,
                                Body.getAngularVelocity(l.body) + dx * f * 0.004 * Math.sign(pos.y - l.body.position.y || 1)
                            );
                            clampMotion(l.body);
                            nudged = true;
                        }
                    }
                    if (nudged) {
                        if (canPlaySound() && sfx) sfx.hover(speed);
                        wake(true);
                    }
                }
            }
            lastPointer = pos;
        };

        const onUp = (e) => {
            if (pendingTouch && e.pointerId === pendingTouch.id) {
                const pt = pendingTouch;
                pendingTouch = null;
                if (e.type === 'pointerup' && performance.now() - pt.t < 260) pokeWave(pt.idx);
                return;
            }
            if (!dragState || e.pointerId !== dragState.id) return;
            const { letter, c, idx, t, moved } = dragState;
            if (engine) Composite.remove(engine.world, c);
            letter.span.classList.remove('is-grabbed');
            dragState = null;
            clampMotion(letter.body);
            if (e.type === 'pointerup' && moved < 10 && performance.now() - t < 260) pokeWave(idx);
            wake(true);
        };

        function loop(now) {
            rafId = null;
            if (cancelled || !engine || !isAwake || !isVisible || !isTabActive) return;

            // Ukur FPS nyata pada 2 detik aktif pertama (abaikan frame outlier > 250 ms)
            if (!fpsChecked) {
                if (fpsPrevNow > 0) {
                    const rawDt = now - fpsPrevNow;
                    if (rawDt > 0 && rawDt < 250) {
                        fpsActiveMs += rawDt;
                        fpsFrames += 1;
                    }
                    if (fpsActiveMs >= FPS_WINDOW_MS && fpsFrames >= 10) {
                        fpsChecked = true;
                        if ((fpsFrames * 1000) / fpsActiveMs < FALLBACK_FPS) {
                            lowFps = true;
                            refresh();
                            return;
                        }
                    }
                }
                fpsPrevNow = now;
            }

            const dt = Math.min(34, Math.max(0, now - lastTime));
            lastTime = now;

            // Mode pulang: tabrakan antar-huruf dimatikan sementara bila idle atau ada pasangan tertukar yang macet
            if (!recoveryTween && !dragState && waveTimers.size === 0) {
                if (!isHomingMode && !isWithinHomeTolerance()) {
                    if (now - lastInputAt >= HOMING_IDLE_MS) {
                        setHomingMode(true);
                    } else if (hasStuckSwappedPair()) {
                        if (++stuckPairFrames >= STUCK_CONFIRM_FRAMES) setHomingMode(true);
                    } else {
                        stuckPairFrames = 0;
                    }
                } else if (isHomingMode && isWithinHomeTolerance()) {
                    setHomingMode(false);
                }
            } else {
                stuckPairFrames = 0;
            }

            // Pengaman wajib: tanpa input >= 700 ms dan masih ada huruf > 2 px dari asal, tween langsung pulang
            if (!recoveryTween && !dragState && waveTimers.size === 0 && now - lastInputAt >= RECOVERY_IDLE_MS) {
                let needsRecovery = false;
                for (const l of letters) {
                    if (
                        Math.hypot(l.body.position.x - l.hx, l.body.position.y - l.hy) > RECOVERY_TRIGGER_PX ||
                        Math.abs(l.body.angle - l.ha) > 0.035
                    ) {
                        needsRecovery = true;
                        break;
                    }
                }
                if (needsRecovery) {
                    setHomingMode(true);
                    recoveryTween = {
                        startAt: now,
                        from: letters.map((l) => ({ x: l.body.position.x, y: l.body.position.y, angle: l.body.angle })),
                    };
                }
            }

            if (recoveryTween) {
                const progress = Math.min(1, (now - recoveryTween.startAt) / RECOVERY_DURATION_MS);
                const eased = 1 - Math.pow(1 - progress, 3);
                letters.forEach((l, idx) => {
                    const start = recoveryTween.from[idx];
                    Body.setPosition(l.body, {
                        x: start.x + (l.hx - start.x) * eased,
                        y: start.y + (l.hy - start.y) * eased,
                    });
                    Body.setAngle(l.body, start.angle + (l.ha - start.angle) * eased);
                    Body.setVelocity(l.body, { x: 0, y: 0 });
                    Body.setAngularVelocity(l.body, 0);
                });
                if (progress >= 1) {
                    recoveryTween = null;
                    setHomingMode(false);
                    acc = 0;
                }
                syncDOM();
            } else {
                acc += dt;
                // Maksimal satu langkah tetap per frame agar perangkat lambat tidak masuk spiral frame ganda
                if (acc >= FIXED_DT) {
                    stepPhysicsFrame();
                    acc = Math.min(acc - FIXED_DT, FIXED_DT * 0.5);
                }
                if (isHomingMode && isWithinHomeTolerance()) setHomingMode(false);
                syncDOM();
            }

            // Tidur ketat: semua huruf dipaku di posisi asal, loop berhenti (CPU nol saat diam)
            if (!dragState && !recoveryTween && waveTimers.size === 0 && isSettled()) {
                if (++settleFrames >= SLEEP_STABLE_FRAMES) {
                    setHomingMode(false);
                    letters.forEach((l) => {
                        Body.setPosition(l.body, { x: l.hx, y: l.hy });
                        Body.setAngle(l.body, l.ha);
                        Body.setVelocity(l.body, { x: 0, y: 0 });
                        Body.setAngularVelocity(l.body, 0);
                    });
                    syncDOM();
                    isAwake = false;
                    container.classList.remove('is-animating');
                    fpsPrevNow = 0;
                    return;
                }
            } else {
                settleFrames = 0;
            }

            rafId = requestAnimationFrame(loop);
        }

        let resizeTimer = null;
        const onResize = () => {
            const nextW = Math.round(root.clientWidth || window.innerWidth);
            if (Math.abs(nextW - lastWidth) < 4) return;
            lastWidth = nextW;
            if (resizeTimer !== null) clearTimeout(resizeTimer);
            resizeTimer = setTimeout(() => {
                resizeTimer = null;
                setup();
            }, RESIZE_DEBOUNCE_MS);
        };

        const onVisibilityChange = () => {
            isTabActive = !document.hidden;
            if (!isTabActive) stopLoop();
            else if (isAwake && isVisible) ensureLoop();
        };

        let observer = null;
        if (typeof IntersectionObserver === 'function') {
            observer = new IntersectionObserver(
                (entries) => {
                    isVisible = Boolean(entries[0] && entries[0].isIntersecting);
                    if (!isVisible) stopLoop();
                    else if (isAwake && isTabActive) ensureLoop();
                },
                { threshold: 0.05 }
            );
            observer.observe(root);
        }

        const onPageGesture = () => {
            unlockAudio();
            if (sfx && sfx.hasContext()) {
                window.removeEventListener('pointerdown', onPageGesture, true);
                window.removeEventListener('touchstart', onPageGesture, true);
                window.removeEventListener('keydown', onPageGesture, true);
            }
        };

        container.addEventListener('pointerdown', onDown);
        window.addEventListener('pointerdown', onPageGesture, { capture: true, passive: true });
        window.addEventListener('touchstart', onPageGesture, { capture: true, passive: true });
        window.addEventListener('keydown', onPageGesture, { capture: true, passive: true });
        window.addEventListener('pointermove', onMove, { passive: true });
        window.addEventListener('pointerup', onUp);
        window.addEventListener('pointercancel', onUp);
        window.addEventListener('resize', onResize, { passive: true });
        document.addEventListener('visibilitychange', onVisibilityChange);

        teardown = () => {
            cancelled = true;
            clearWaveTimers();
            if (resizeTimer !== null) clearTimeout(resizeTimer);
            stopLoop();
            if (observer) observer.disconnect();
            container.removeEventListener('pointerdown', onDown);
            window.removeEventListener('pointerdown', onPageGesture, true);
            window.removeEventListener('touchstart', onPageGesture, true);
            window.removeEventListener('keydown', onPageGesture, true);
            window.removeEventListener('pointermove', onMove);
            window.removeEventListener('pointerup', onUp);
            window.removeEventListener('pointercancel', onUp);
            window.removeEventListener('resize', onResize);
            document.removeEventListener('visibilitychange', onVisibilityChange);
            if (engine) {
                Events.off(engine);
                Engine.clear(engine);
                engine = null;
            }
            if (sfx) {
                sfx.close();
                sfx = null;
            }
        };

        // Font web wajib siap sebelum huruf diukur, kalau tidak posisi asal salah
        const family = getComputedStyle(container).fontFamily;
        const weight = getComputedStyle(container).fontWeight;
        const fontsReady = document.fonts
            ? Promise.all([document.fonts.load(`${weight} 64px ${family}`).catch(() => {}), document.fonts.ready])
            : Promise.resolve();
        fontsReady.then(() => {
            if (!cancelled) setup();
        });
    }

    // Pantau perubahan preferensi reduced-motion secara dinamis
    if (motionQuery) {
        if (typeof motionQuery.addEventListener === 'function') motionQuery.addEventListener('change', refresh);
        else if (typeof motionQuery.addListener === 'function') motionQuery.addListener(refresh);
    }

    // Ukuran awal yang pas sebelum fisika siap, dan saat lebar jendela berubah dalam mode statis
    fitFont();
    let fitTimer = null;
    window.addEventListener(
        'resize',
        () => {
            if (fitTimer !== null) clearTimeout(fitTimer);
            fitTimer = setTimeout(() => {
                if (!container.classList.contains('is-physics')) fitFont();
            }, RESIZE_DEBOUNCE_MS);
        },
        { passive: true }
    );

    refresh();
}
