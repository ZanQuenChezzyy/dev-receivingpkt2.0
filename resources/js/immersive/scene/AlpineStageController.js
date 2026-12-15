/**
 * Mesin Panggung Scroll-Scrubbed bergaya Alpine Tower Ride
 *
 * Menggerakkan 7 layer diorama 3D arsitektural HD (16:9 WebP) pada timeline T = 0..10
 * dengan rumus true cover (--iw / --ih), pan clamping anti-bocor tepi, proyeksi pin
 * bangunan .alpine-tag pada koordinat (u, v), rolling counter, station rail label,
 * dan garis pendaran cahaya #alpine-trace pada adegan senja/malam.
 */

import { createAlpineFlightEngine } from './AlpineFlightEngine.js';

const IMG_ASPECT_DEFAULT = 16 / 9;

/**
 * Kurva easeInOutQuad identik dengan Alpine Tower Ride.
 *
 * @param {number} x
 * @returns {number}
 */
function easeQuad(x) {
    const t = Math.max(0, Math.min(1, x));
    return t < 0.5 ? 2 * t * t : 1 - Math.pow(-2 * t + 2, 2) / 2;
}

/**
 * Hitung dimensi cover penuh agar gambar selalu mengisi seluruh viewport tanpa celah tepi.
 *
 * @param {number} viewportW
 * @param {number} viewportH
 * @param {number} [imgAspect=16/9]
 * @returns {{ iw: number, ih: number }}
 */
export function computeCoverMetrics(viewportW, viewportH, imgAspect = IMG_ASPECT_DEFAULT) {
    const w = Math.max(1, Number(viewportW) || 1);
    const h = Math.max(1, Number(viewportH) || 1);
    const ar = Math.max(0.1, Number(imgAspect) || IMG_ASPECT_DEFAULT);

    // Tambah overscan 2px proporsional agar subpixel rounding pada 21:9/zoom fraksional tidak menyisakan celah tepi
    const safeW = w + 2;
    const safeH = h + 2;

    if (safeW / safeH > ar) {
        return {
            iw: Math.ceil(safeW),
            ih: Math.ceil(safeW / ar),
        };
    }

    return {
        iw: Math.ceil(safeH * ar),
        ih: Math.ceil(safeH),
    };
}

/**
 * Batasi panX dan panY agar tepi gambar tidak pernah keluar ke dalam viewport.
 *
 * @param {number} panX Fraksi lebar viewport
 * @param {number} panY Fraksi tinggi viewport
 * @param {number} scale Faktor perbesaran layer (>= 1)
 * @param {number} iw Lebar gambar cover (px)
 * @param {number} ih Tinggi gambar cover (px)
 * @param {number} viewportW Lebar viewport (px)
 * @param {number} viewportH Tinggi viewport (px)
 * @returns {{ panX: number, panY: number }}
 */
export function clampLayerPan(panX, panY, scale, iw, ih, viewportW, viewportH) {
    const w = Math.max(1, viewportW);
    const h = Math.max(1, viewportH);
    const sc = Math.max(1, scale);
    const maxPanX = Math.max(0, (iw * sc - w) / (2 * w));
    const maxPanY = Math.max(0, (ih * sc - h) / (2 * h));

    return {
        panX: Math.max(-maxPanX, Math.min(maxPanX, panX)),
        panY: Math.max(-maxPanY, Math.min(maxPanY, panY)),
    };
}

/**
 * Proyeksikan titik (u, v) pada gambar diorama ke koordinat layar (px) dengan batas aman tepi.
 *
 * @param {number} u Koordinat horizontal 0..1 pada gambar
 * @param {number} v Koordinat vertikal 0..1 pada gambar
 * @param {{ scale: number, panX: number, panY: number }} layerState
 * @param {number} iw
 * @param {number} ih
 * @param {number} viewportW
 * @param {number} viewportH
 * @param {number} [tagWidth=160]
 * @returns {{ x: number, y: number }}
 */
export function projectTagToScreen(u, v, layerState, iw, ih, viewportW, viewportH, tagWidth = 160) {
    const x0 = (viewportW - iw) * 0.5 + u * iw;
    const y0 = (viewportH - ih) * 0.5 + v * ih;
    const rawX = viewportW * 0.5 + (x0 - viewportW * 0.5) * layerState.scale + layerState.panX * viewportW;
    const rawY = viewportH * 0.5 + (y0 - viewportH * 0.5) * layerState.scale + layerState.panY * viewportH;

    const halfW = Math.max(36, (tagWidth || 160) * 0.5);
    const minX = Math.min(viewportW * 0.5, halfW + 12);
    const maxX = Math.max(viewportW * 0.5, viewportW - halfW - 12);

    return {
        x: Math.max(minX, Math.min(maxX, rawX)),
        y: Math.max(136, Math.min(viewportH - 44, rawY)),
        rawX,
    };
}

/**
 * Keyframes [t, opacity, scale, panX, panY] untuk 7 diorama 3D HD pada timeline T = 0..10:
 *  - 0.00..1.00: Drone View Pabrik PKT (k=0)
 *  - 1.00..2.00: Unit 1 Gedung Perencanaan (k=1)
 *  - 2.00..3.00: Unit 2 Gedung Receiving (k=3)
 *  - 3.00..4.00: Unit 3 Gedung Pergudangan (k=4)
 *  - 4.00..4.90: Alur 1/5 Perencanaan (k=1)
 *  - 4.90..5.80: Alur 2/5 Pengadaan (k=2)
 *  - 5.80..6.70: Alur 3/5 Penerimaan (k=3)
 *  - 6.70..7.60: Alur 4/5 Pergudangan (k=4)
 *  - 7.60..8.50: Alur 5/5 Invoicing & Evaluasi (k=5)
 *  - 8.50..10.0: Twilight Finale (k=6) untuk 5 Tipe Material & ALEX
 */
const LAYER_KEYFRAMES = {
    0: [
        [0.0, 1.0, 1.02, 0.0, 0.0],
        [0.65, 1.0, 1.08, -0.02, -0.01],
        [0.98, 1.0, 1.24, -0.05, -0.04],
        [1.22, 0.0, 1.32, -0.07, -0.05],
    ],
    1: [
        [0.95, 0.0, 1.14, 0.04, 0.02],
        [1.18, 1.0, 1.05, 0.01, 0.0],
        [1.82, 1.0, 1.14, -0.02, -0.015],
        [2.16, 0.0, 1.22, -0.04, -0.03],
        [3.82, 0.0, 1.16, 0.03, 0.02],
        [4.06, 1.0, 1.06, 0.0, 0.0],
        [4.74, 1.0, 1.15, -0.02, -0.015],
        [5.04, 0.0, 1.22, -0.04, -0.02],
    ],
    2: [
        [4.76, 0.0, 1.16, -0.04, 0.02],
        [5.02, 1.0, 1.05, 0.0, 0.0],
        [5.64, 1.0, 1.14, 0.02, -0.015],
        [5.94, 0.0, 1.22, 0.04, -0.02],
    ],
    3: [
        [1.86, 0.0, 1.15, -0.04, 0.02],
        [2.12, 1.0, 1.04, 0.0, 0.0],
        [2.82, 1.0, 1.13, 0.02, -0.015],
        [3.16, 0.0, 1.22, 0.04, -0.02],
        [5.66, 0.0, 1.15, -0.04, 0.02],
        [5.92, 1.0, 1.05, 0.0, 0.0],
        [6.54, 1.0, 1.14, 0.02, -0.015],
        [6.84, 0.0, 1.22, 0.04, -0.02],
    ],
    4: [
        [2.86, 0.0, 1.15, 0.04, 0.02],
        [3.12, 1.0, 1.04, 0.0, 0.0],
        [3.78, 1.0, 1.13, -0.02, -0.015],
        [4.08, 0.0, 1.22, -0.04, -0.02],
        [6.56, 0.0, 1.15, 0.04, 0.02],
        [6.82, 1.0, 1.05, 0.0, 0.0],
        [7.44, 1.0, 1.14, -0.02, -0.015],
        [7.74, 0.0, 1.22, -0.04, -0.02],
    ],
    5: [
        [7.46, 0.0, 1.15, 0.04, 0.02],
        [7.72, 1.0, 1.05, 0.0, 0.0],
        [8.34, 1.0, 1.14, -0.02, -0.015],
        [8.66, 0.0, 1.22, -0.03, -0.02],
    ],
    6: [
        [8.36, 0.0, 1.14, -0.02, 0.01],
        [8.68, 1.0, 1.06, 0.0, 0.0],
        [9.35, 1.0, 1.03, 0.0, 0.0],
        [10.0, 1.0, 1.0, 0.0, 0.0],
    ],
};

/**
 * Titik fokus horizontal bangunan pada layar portrait agar subjek gedung selalu di tengah frame.
 */
const LAYER_PORTRAIT_FOCUS = {
    0: 0.56,
    1: 0.60,
    2: 0.42,
    3: 0.44,
    4: 0.56,
    5: 0.62,
    6: 0.66,
};

/**
 * Evaluasi keyframe layer pada waktu t.
 *
 * @param {Array<[number, number, number, number, number]>} keys
 * @param {number} t
 * @returns {{ opacity: number, scale: number, panX: number, panY: number }}
 */
function sampleLayerKeys(keys, t) {
    if (!keys || keys.length === 0) {
        return { opacity: 0, scale: 1, panX: 0, panY: 0 };
    }

    const first = keys[0];
    if (t <= first[0]) {
        return {
            opacity: first[0] === 0 ? first[1] : 0,
            scale: first[2],
            panX: first[3],
            panY: first[4],
        };
    }

    const last = keys[keys.length - 1];
    if (t >= last[0]) {
        return {
            opacity: last[0] >= 10 ? last[1] : 0,
            scale: last[2],
            panX: last[3],
            panY: last[4],
        };
    }

    for (let i = 0; i < keys.length - 1; i++) {
        const a = keys[i];
        const b = keys[i + 1];
        if (t >= a[0] && t <= b[0]) {
            const span = Math.max(0.0001, b[0] - a[0]);
            const f = easeQuad((t - a[0]) / span);
            return {
                opacity: a[1] + (b[1] - a[1]) * f,
                scale: a[2] + (b[2] - a[2]) * f,
                panX: a[3] + (b[3] - a[3]) * f,
                panY: a[4] + (b[4] - a[4]) * f,
            };
        }
    }

    return { opacity: 0, scale: 1, panX: 0, panY: 0 };
}

/**
 * Parsing jendela aktif tag (mis. "1.15-1.92,4.12-4.82").
 *
 * @param {HTMLElement} tagEl
 * @returns {Array<[number, number]>}
 */
function parseTagWindows(tagEl) {
    const raw = tagEl.getAttribute('data-windows');
    if (raw) {
        return raw
            .split(',')
            .map((segment) => segment.split('-').map((n) => Number(n.trim())))
            .filter((pair) => pair.length === 2 && !Number.isNaN(pair[0]) && !Number.isNaN(pair[1]));
    }

    const tIn = Number(tagEl.getAttribute('data-in'));
    const tOut = Number(tagEl.getAttribute('data-out'));
    if (!Number.isNaN(tIn) && !Number.isNaN(tOut)) {
        return [[tIn, tOut]];
    }

    return [];
}

/**
 * Animasi roller slot (teks lama meluncur keluar, teks baru masuk dari arah scroll).
 *
 * @param {HTMLElement | null} container
 * @param {string} nextText
 * @param {number} direction 1 = turun, -1 = naik
 * @param {boolean} instant
 */
function rollSlotText(container, nextText, direction, instant) {
    if (!(container instanceof HTMLElement)) {
        return;
    }

    const currentText = container.dataset.currentValue ?? container.textContent?.trim() ?? '';
    if (currentText === nextText) {
        return;
    }
    container.dataset.currentValue = nextText;

    if (instant) {
        container.innerHTML = '';
        const span = document.createElement('span');
        span.textContent = nextText;
        container.appendChild(span);
        return;
    }

    const dir = direction >= 0 ? 1 : -1;
    const oldSpans = Array.from(container.querySelectorAll('span'));
    const fresh = document.createElement('span');
    fresh.textContent = nextText;
    fresh.style.transform = `translateY(${dir * 100}%)`;
    fresh.style.opacity = '0';
    container.appendChild(fresh);

    window.requestAnimationFrame(() => {
        window.requestAnimationFrame(() => {
            fresh.style.transform = 'translateY(0%)';
            fresh.style.opacity = '1';
            oldSpans.forEach((old) => {
                old.style.transform = `translateY(${-dir * 100}%)`;
                old.style.opacity = '0';
                window.setTimeout(() => {
                    if (old.parentNode === container) {
                        old.remove();
                    }
                }, 340);
            });
        });
    });
}

/**
 * Buat controller panggung Alpine Tower Ride untuk #immersive-stage & #alpine-hud.
 *
 * @param {HTMLElement} stageEl
 * @param {{ reducedMotion?: boolean }} [opts]
 */
export function createAlpineStage(stageEl, opts = {}) {
    const reducedMotion = Boolean(opts.reducedMotion);
    const layersWrap = stageEl.querySelector('#alpine-layers');
    const flightCanvas = stageEl.querySelector('#alpine-flight');
    const traceEl = stageEl.querySelector('#alpine-trace');
    const tagsLayerEl = document.getElementById('alpine-tags-layer') || document.getElementById('alpine-hud');

    /** @type {Array<{ index: number, url: string }>} */
    let flightManifest = [];
    try {
        const rawClips = stageEl.getAttribute('data-flight-clips');
        if (rawClips) {
            const parsed = JSON.parse(rawClips);
            if (Array.isArray(parsed)) {
                flightManifest = parsed;
            }
        }
    } catch {
        flightManifest = [];
    }

    const flightEngine = createAlpineFlightEngine(flightCanvas, flightManifest);

    const counterEl = document.getElementById('alpine-counter');
    const counterEyebrow = document.getElementById('alpine-counter-eyebrow');
    const counterWord = document.getElementById('alpine-counter-word');
    const counterNum = document.getElementById('alpine-counter-num');
    const railLabelEl = document.getElementById('alpine-rail-label');
    const railStatEl = document.getElementById('alpine-rail-stat');
    const railStatValue = document.getElementById('alpine-rail-stat-value');
    const railStatLabel = document.getElementById('alpine-rail-stat-label');

    /** @type {Map<number, HTMLElement>} */
    const layerElements = new Map();
    if (layersWrap) {
        layersWrap.querySelectorAll('.alpine-layer[data-k]').forEach((el) => {
            if (el instanceof HTMLElement) {
                const k = Number(el.getAttribute('data-k'));
                if (!Number.isNaN(k)) {
                    layerElements.set(k, el);
                }
            }
        });
    }

    /** @type {Array<{ el: HTMLElement, k: number, u: number, v: number, windows: Array<[number, number]>, width: number }>} */
    const tags = [];
    if (tagsLayerEl) {
        tagsLayerEl.querySelectorAll('.alpine-tag').forEach((el) => {
            if (!(el instanceof HTMLElement)) {
                return;
            }
            const k = Number(el.getAttribute('data-k'));
            const u = Number(el.getAttribute('data-u'));
            const v = Number(el.getAttribute('data-v'));
            if (Number.isNaN(k) || Number.isNaN(u) || Number.isNaN(v)) {
                return;
            }
            tags.push({
                el,
                k,
                u,
                v,
                windows: parseTagWindows(el),
                width: Math.max(120, el.offsetWidth || 180),
            });
        });
    }

    let viewportW = Math.max(1, window.innerWidth);
    let viewportH = Math.max(1, window.innerHeight);
    let coverMetrics = computeCoverMetrics(viewportW, viewportH, IMG_ASPECT_DEFAULT);

    let targetT = 0;
    let curT = 0;
    let lastDir = 1;
    let targetDim = 0;
    let curDim = 0;
    let pointerX = 0;
    let pointerY = 0;
    let smoothPointerX = 0;
    let smoothPointerY = 0;
    let rafId = null;
    let destroyed = false;

    function measureStage() {
        viewportW = Math.max(1, stageEl.clientWidth || window.innerWidth);
        viewportH = Math.max(1, stageEl.clientHeight || window.innerHeight);
        coverMetrics = computeCoverMetrics(viewportW, viewportH, IMG_ASPECT_DEFAULT);
        stageEl.style.setProperty('--iw', `${coverMetrics.iw}px`);
        stageEl.style.setProperty('--ih', `${coverMetrics.ih}px`);

        tags.forEach((tag) => {
            const labelSpan = tag.el.querySelector('span');
            if (labelSpan instanceof HTMLElement && labelSpan.offsetWidth > 0) {
                tag.width = labelSpan.offsetWidth;
            }
        });
    }

    function renderFrame(t) {
        const aspectRatio = viewportW / viewportH;
        const isNarrowScreen = aspectRatio < 0.85;
        const flightOn = flightEngine.renderAt(t, curDim);

        /** @type {Map<number, { opacity: number, scale: number, panX: number, panY: number }>} */
        const activeLayerStates = new Map();

        layerElements.forEach((el, k) => {
            const sampled = sampleLayerKeys(LAYER_KEYFRAMES[k], t);
            let panX = sampled.panX - smoothPointerX * 0.012;
            const panY = sampled.panY + smoothPointerY * 0.008;

            // Fokus horizontal pada layar portrait agar bangunan utama tetap di frame
            if (isNarrowScreen && coverMetrics.iw * sampled.scale > viewportW * 1.15) {
                const focus = LAYER_PORTRAIT_FOCUS[k] ?? 0.5;
                panX += ((0.5 - focus) * coverMetrics.iw * sampled.scale) / viewportW;
            }

            const clamped = clampLayerPan(
                panX,
                panY,
                sampled.scale,
                coverMetrics.iw,
                coverMetrics.ih,
                viewportW,
                viewportH
            );

            const effectiveOpacity = sampled.opacity * (1 - curDim * 0.78);
            const state = {
                opacity: sampled.opacity,
                scale: sampled.scale,
                panX: clamped.panX,
                panY: clamped.panY,
            };
            activeLayerStates.set(k, state);

            if (effectiveOpacity <= 0.002) {
                el.style.opacity = '0';
                el.style.visibility = 'hidden';
            } else {
                el.style.visibility = 'visible';
                el.style.opacity = effectiveOpacity.toFixed(4);
                const tx = (clamped.panX * viewportW).toFixed(2);
                const ty = (clamped.panY * viewportH).toFixed(2);
                el.style.transform = `translate3d(${tx}px, ${ty}px, 0) scale(${sampled.scale.toFixed(4)})`;
            }
        });

        // Proyeksikan pin bangunan .alpine-tag mengikuti koordinat (u, v) layer aktif
        const hideTagsForDim = curDim > 0.35;
        tags.forEach((tag) => {
            const layerState = activeLayerStates.get(tag.k);
            const inWindow = tag.windows.some(([start, end]) => t >= start && t <= end);
            let offscreenPortrait = false;

            if (layerState && layerState.opacity > 0.05) {
                const pos = projectTagToScreen(
                    tag.u,
                    tag.v,
                    layerState,
                    coverMetrics.iw,
                    coverMetrics.ih,
                    viewportW,
                    viewportH,
                    tag.width
                );
                offscreenPortrait = isNarrowScreen && (pos.rawX < -24 || pos.rawX > viewportW + 24);
                tag.el.style.left = `${pos.x.toFixed(1)}px`;
                tag.el.style.top = `${pos.y.toFixed(1)}px`;
            }

            const shouldShow =
                !flightOn &&
                !hideTagsForDim &&
                !offscreenPortrait &&
                inWindow &&
                Boolean(layerState && layerState.opacity > 0.45);
            tag.el.classList.toggle('is-shown', shouldShow);
        });

        // Garis pendaran cahaya vertikal #alpine-trace pada adegan penutup malam (k=6, t >= 9.15)
        if (traceEl instanceof HTMLElement) {
            const finaleState = activeLayerStates.get(6);
            const traceProgress = Math.max(0, Math.min(1, (t - 9.15) / 0.85));
            if (finaleState && finaleState.opacity > 0.3 && traceProgress > 0.01 && curDim < 0.35) {
                const topPt = projectTagToScreen(
                    0.752,
                    0.46,
                    finaleState,
                    coverMetrics.iw,
                    coverMetrics.ih,
                    viewportW,
                    viewportH,
                    24
                );
                const bottomPt = projectTagToScreen(
                    0.752,
                    0.73,
                    finaleState,
                    coverMetrics.iw,
                    coverMetrics.ih,
                    viewportW,
                    viewportH,
                    24
                );
                const h = Math.max(36, bottomPt.y - topPt.y);
                traceEl.style.left = `${topPt.x.toFixed(1)}px`;
                traceEl.style.top = `${topPt.y.toFixed(1)}px`;
                traceEl.style.height = `${h.toFixed(1)}px`;
                traceEl.style.opacity = Math.min(1, traceProgress * 2.4).toFixed(3);
                traceEl.style.transform = `scaleY(${easeQuad(traceProgress).toFixed(4)})`;
            } else {
                traceEl.style.opacity = '0';
                traceEl.style.transform = 'scaleY(0)';
            }
        }

        if (counterEl instanceof HTMLElement) {
            counterEl.classList.toggle('is-dimmed', hideTagsForDim);
        }
    }

    function scheduleTick() {
        if (destroyed || rafId !== null) {
            return;
        }
        rafId = window.requestAnimationFrame(tick);
    }

    function tick() {
        rafId = null;
        if (destroyed) {
            return;
        }

        if (reducedMotion) {
            curT = targetT;
            curDim = targetDim;
            renderFrame(curT);
            return;
        }

        const dt = targetT - curT;
        const dd = targetDim - curDim;
        const dpx = pointerX - smoothPointerX;
        const dpy = pointerY - smoothPointerY;

        if (Math.abs(dt) < 0.0006) {
            curT = targetT;
        } else {
            curT += dt * 0.11;
        }

        if (Math.abs(dd) < 0.002) {
            curDim = targetDim;
        } else {
            curDim += dd * 0.12;
        }

        if (Math.abs(dpx) < 0.002) {
            smoothPointerX = pointerX;
        } else {
            smoothPointerX += dpx * 0.08;
        }

        if (Math.abs(dpy) < 0.002) {
            smoothPointerY = pointerY;
        } else {
            smoothPointerY += dpy * 0.08;
        }

        renderFrame(curT);

        if (curT !== targetT || curDim !== targetDim || smoothPointerX !== pointerX || smoothPointerY !== pointerY) {
            scheduleTick();
        }
    }

    const syncLayoutImmediate = () => {
        if (destroyed) {
            return;
        }
        measureStage();
        flightEngine.resize();
        renderFrame(curT);
    };

    const onWindowResize = () => {
        syncLayoutImmediate();
    };
    window.addEventListener('resize', onWindowResize, { passive: true });

    const stageResizeObserver =
        typeof ResizeObserver === 'function'
            ? new ResizeObserver(() => {
                  syncLayoutImmediate();
              })
            : null;
    if (stageResizeObserver) {
        stageResizeObserver.observe(stageEl);
    }

    const vv = window.visualViewport;
    if (vv) {
        vv.addEventListener('resize', syncLayoutImmediate, { passive: true });
    }

    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(() => {
            syncLayoutImmediate();
        });
    }

    measureStage();
    renderFrame(0);

    return {
        setTimeline(t) {
            const clamped = Math.max(0, Math.min(10, Number(t) || 0));
            if (Math.abs(clamped - targetT) > 0.0005) {
                lastDir = clamped >= targetT ? 1 : -1;
            }
            targetT = clamped;
            if (reducedMotion) {
                curT = clamped;
                renderFrame(curT);
            } else {
                scheduleTick();
            }
        },
        setStationMeta(meta) {
            if (!meta || typeof meta !== 'object') {
                return;
            }

            if (typeof meta.eyebrow === 'string') {
                rollSlotText(counterEyebrow, meta.eyebrow, lastDir, reducedMotion);
            }
            if (counterWord instanceof HTMLElement && typeof meta.word === 'string') {
                counterWord.textContent = meta.word;
            }
            if (typeof meta.num === 'string') {
                rollSlotText(counterNum, meta.num, lastDir, reducedMotion);
            }
            if (typeof meta.railLabel === 'string') {
                rollSlotText(railLabelEl, meta.railLabel, lastDir, reducedMotion);
            }
            if (railStatEl instanceof HTMLElement) {
                const hasStat = Boolean(meta.statValue);
                railStatEl.classList.toggle('is-shown', hasStat);
                if (hasStat) {
                    if (railStatValue instanceof HTMLElement) {
                        railStatValue.textContent = meta.statValue;
                    }
                    if (railStatLabel instanceof HTMLElement) {
                        railStatLabel.textContent = meta.statLabel || '';
                    }
                }
            }
        },
        setPointer(nx, ny) {
            pointerX = Math.max(-1, Math.min(1, Number(nx) || 0));
            pointerY = Math.max(-1, Math.min(1, Number(ny) || 0));
            if (!reducedMotion) {
                scheduleTick();
            }
        },
        setDim(amount) {
            targetDim = Math.max(0, Math.min(1, Number(amount) || 0));
            if (reducedMotion) {
                curDim = targetDim;
                renderFrame(curT);
            } else {
                scheduleTick();
            }
        },
        resize() {
            measureStage();
            flightEngine.resize();
            renderFrame(curT);
        },
        destroy() {
            destroyed = true;
            flightEngine.destroy();
            if (rafId !== null) {
                window.cancelAnimationFrame(rafId);
                rafId = null;
            }
            if (stageResizeObserver) {
                stageResizeObserver.disconnect();
            }
            if (vv) {
                vv.removeEventListener('resize', syncLayoutImmediate);
            }
            window.removeEventListener('resize', onWindowResize);
            layerElements.forEach((el) => {
                el.style.opacity = '';
                el.style.visibility = '';
                el.style.transform = '';
            });
            tags.forEach((tag) => {
                tag.el.classList.remove('is-shown');
                tag.el.style.left = '';
                tag.el.style.top = '';
            });
            if (traceEl instanceof HTMLElement) {
                traceEl.style.opacity = '0';
                traceEl.style.transform = '';
            }
        },
    };
}
