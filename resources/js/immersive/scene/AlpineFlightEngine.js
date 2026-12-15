/**
 * Mesin Pemutar Video Terbang Drone Scroll-Scrubbed bergaya Alpine Tower Ride
 *
 * Memutar 6 klip video MP4 pendek (~4 detik, 1080p, Start Frame -> End Frame) secara
 * frame-accurate maju dan mundur mengikuti progres scroll pada kanvas #alpine-flight.
 *
 * - Mendeteksi klip yang tersedia dari manifest data-flight-clips (0 request 404 bila klip belum diunggah).
 * - Progressive enhancement per klip: cukup unggah flight-0.mp4..flight-5.mp4 ke public/videos/immersive/
 *   dan mesin otomatis mengaktifkan scrub frame HD tanpa perlu mengubah kode apa pun.
 * - Membangun cache ImageBitmap di latar belakang untuk scrub 60 fps mulus di semua browser,
 *   dengan fallback drawImage langsung dari elemen <video> saat cache sedang diisi.
 */

/**
 * Rentang timeline T = 0..10 untuk 6 klip transisi berurutan antar 7 keyframe HD (k=0..6):
 *  - clip 0: 00-pkt-drone-overview -> 01-gedung-perencanaan
 *  - clip 1: 01-gedung-perencanaan -> 02-gedung-pengadaan
 *  - clip 2: 02-gedung-pengadaan   -> 03-gedung-receiving
 *  - clip 3: 03-gedung-receiving   -> 04-gedung-pergudangan
 *  - clip 4: 04-gedung-pergudangan -> 05-gedung-invoicing
 *  - clip 5: 05-gedung-invoicing   -> 06-pkt-twilight-finale
 */
export const FLIGHT_CLIP_SPANS = [
    { clip: 0, start: 0.2, end: 1.32 },
    // #unit-ppp: 01 Perencanaan -> 02 Pengadaan -> 03 Receiving -> 04 Pergudangan
    { clip: 1, start: 1.66, end: 2.02 },
    { clip: 2, start: 2.02, end: 2.38 },
    { clip: 3, start: 2.66, end: 3.34 },
    // #alur-kerja-ppp: 01 -> 02 -> 03 -> 04 -> 05 -> 06 Twilight Finale
    { clip: 1, start: 4.56, end: 5.2 },
    { clip: 2, start: 5.46, end: 6.1 },
    { clip: 3, start: 6.36, end: 7.0 },
    { clip: 4, start: 7.26, end: 7.9 },
    { clip: 5, start: 8.16, end: 8.84 },
];

const EDGE_FADE = 0.08;

/**
 * Tentukan klip dan progres frame (0..1) pada timeline t berdasarkan klip yang tersedia.
 *
 * @param {number} t Timeline 0..10
 * @param {Set<number> | Array<number>} availableClipIds
 * @returns {{ clipIndex: number, progress: number, opacity: number } | null}
 */
export function resolveFlightFrame(t, availableClipIds) {
    const avail = availableClipIds instanceof Set ? availableClipIds : new Set(availableClipIds || []);
    if (avail.size === 0) {
        return null;
    }

    for (let i = 0; i < FLIGHT_CLIP_SPANS.length; i++) {
        const span = FLIGHT_CLIP_SPANS[i];
        if (t >= span.start && t <= span.end && avail.has(span.clip)) {
            const len = Math.max(0.001, span.end - span.start);
            const progress = Math.max(0, Math.min(1, (t - span.start) / len));

            // Fade halus hanya di 8% ujung awal & akhir agar menyatu presisi dengan keyframe WebP
            const inFade = Math.min(1, (t - span.start) / EDGE_FADE);
            const outFade = Math.min(1, (span.end - t) / EDGE_FADE);
            const opacity = Math.max(0, Math.min(1, Math.min(inFade, outFade)));

            return {
                clipIndex: span.clip,
                progress,
                opacity,
            };
        }
    }

    return null;
}

/**
 * Gambar sumber (ImageBitmap atau HTMLVideoElement) secara cover-fit tanpa tepi bocor.
 *
 * @param {CanvasRenderingContext2D} ctx
 * @param {CanvasImageSource} source
 * @param {number} srcW
 * @param {number} srcH
 * @param {number} dstW
 * @param {number} dstH
 */
function drawCover(ctx, source, srcW, srcH, dstW, dstH) {
    if (!srcW || !srcH || !dstW || !dstH) {
        return;
    }
    const scale = Math.max(dstW / srcW, dstH / srcH);
    const drawW = srcW * scale;
    const drawH = srcH * scale;
    const dx = (dstW - drawW) * 0.5;
    const dy = (dstH - drawH) * 0.5;
    ctx.drawImage(source, dx, dy, drawW, drawH);
}

/**
 * Buat AlpineFlightEngine untuk kanvas #alpine-flight.
 *
 * @param {HTMLCanvasElement | null} canvasEl
 * @param {Array<{ index: number, url: string }>} clipsManifest
 */
export function createAlpineFlightEngine(canvasEl, clipsManifest = []) {
    if (!(canvasEl instanceof HTMLCanvasElement) || !Array.isArray(clipsManifest) || clipsManifest.length === 0) {
        return {
            hasClips: false,
            renderAt() {
                return false;
            },
            resize() {},
            destroy() {},
        };
    }

    const ctx = canvasEl.getContext('2d', { alpha: false });
    if (!ctx) {
        return {
            hasClips: false,
            renderAt() {
                return false;
            },
            resize() {},
            destroy() {},
        };
    }

    const isSmallScreen = Math.min(window.innerWidth, window.innerHeight) < 820;
    const maxCachedFrames = isSmallScreen ? 42 : 72;

    /** @type {Set<number>} */
    const availableClips = new Set();
    /** @type {Map<number, { video: HTMLVideoElement, duration: number, ready: boolean, frames: Array<ImageBitmap | null>, extracting: boolean, lastSeek: number }>} */
    const clipStore = new Map();

    let destroyed = false;
    let lastDrawnKey = '';
    let canvasW = Math.max(1, window.innerWidth);
    let canvasH = Math.max(1, window.innerHeight);

    function syncCanvasSize() {
        const dpr = Math.min(window.devicePixelRatio || 1, isSmallScreen ? 1.25 : 1.5);
        canvasW = Math.max(1, Math.round((canvasEl.clientWidth || window.innerWidth) * dpr));
        canvasH = Math.max(1, Math.round((canvasEl.clientHeight || window.innerHeight) * dpr));
        if (canvasEl.width !== canvasW || canvasEl.height !== canvasH) {
            canvasEl.width = canvasW;
            canvasEl.height = canvasH;
            lastDrawnKey = '';
        }
    }

    /**
     * Ekstrak sampel frame ke ImageBitmap cache secara bertahap agar scrub mundur/maju instan 60fps.
     *
     * @param {number} clipIdx
     */
    async function warmClipFrames(clipIdx) {
        const entry = clipStore.get(clipIdx);
        if (!entry || !entry.ready || entry.extracting || destroyed || typeof createImageBitmap !== 'function') {
            return;
        }
        entry.extracting = true;

        const targetW = isSmallScreen ? 1280 : 1600;
        const targetH = isSmallScreen ? 720 : 900;

        const scratch = document.createElement('canvas');
        scratch.width = targetW;
        scratch.height = targetH;
        const sCtx = scratch.getContext('2d');
        if (!sCtx) {
            entry.extracting = false;
            return;
        }

        const total = maxCachedFrames;
        entry.frames = new Array(total).fill(null);

        for (let i = 0; i < total; i++) {
            if (destroyed) {
                break;
            }
            const frac = total > 1 ? i / (total - 1) : 0;
            const seekTime = Math.min(Math.max(0.01, frac * entry.duration), Math.max(0.02, entry.duration - 0.04));

            const ok = await new Promise((resolve) => {
                let done = false;
                const finish = (res) => {
                    if (done) {
                        return;
                    }
                    done = true;
                    entry.video.removeEventListener('seeked', onSeeked);
                    window.clearTimeout(timer);
                    resolve(res);
                };
                const onSeeked = () => finish(true);
                const timer = window.setTimeout(() => finish(false), 600);
                entry.video.addEventListener('seeked', onSeeked, { once: true });
                try {
                    entry.video.currentTime = seekTime;
                } catch {
                    finish(false);
                }
            });

            if (ok && !destroyed && entry.video.videoWidth > 0) {
                sCtx.drawImage(entry.video, 0, 0, targetW, targetH);
                try {
                    const bmp = await createImageBitmap(scratch);
                    if (destroyed) {
                        bmp.close();
                        break;
                    }
                    entry.frames[i] = bmp;
                } catch {
                    // Fallback ke direct video draw bila bitmap gagal
                }
            }
        }

        entry.extracting = false;
    }

    // Muat klip secara terurut (2 klip awal dulu, lalu sisanya di latar belakang)
    clipsManifest.forEach((item) => {
        if (typeof item?.index !== 'number' || !item?.url) {
            return;
        }
        availableClips.add(item.index);

        const video = document.createElement('video');
        video.src = item.url;
        video.muted = true;
        video.playsInline = true;
        video.preload = 'auto';
        video.crossOrigin = 'anonymous';

        const entry = {
            video,
            duration: 4.0,
            ready: false,
            frames: [],
            extracting: false,
            lastSeek: -1,
        };
        clipStore.set(item.index, entry);

        video.addEventListener(
            'loadeddata',
            () => {
                if (destroyed) {
                    return;
                }
                entry.duration = Number.isFinite(video.duration) && video.duration > 0 ? video.duration : 4.0;
                entry.ready = true;
                // Jadwalkan pemanasan cache frame secara non-blocking
                window.setTimeout(() => {
                    warmClipFrames(item.index);
                }, 250 + item.index * 550);
            },
            { once: true }
        );
        video.load();
    });

    syncCanvasSize();

    return {
        hasClips: availableClips.size > 0,
        renderAt(t, dimAmount = 0) {
            if (destroyed || availableClips.size === 0 || dimAmount > 0.35) {
                canvasEl.style.opacity = '0';
                return false;
            }

            const resolved = resolveFlightFrame(t, availableClips);
            if (!resolved) {
                canvasEl.style.opacity = '0';
                return false;
            }

            const entry = clipStore.get(resolved.clipIndex);
            if (!entry || !entry.ready) {
                canvasEl.style.opacity = '0';
                return false;
            }

            let drew = false;
            if (entry.frames.length > 0) {
                const idx = Math.round(resolved.progress * (entry.frames.length - 1));
                let bmp = entry.frames[idx];
                if (!bmp) {
                    // Cari tetangga terdekat dalam radius 5 frame (pola Alpine Tower Ride)
                    for (let d = 1; d <= 5 && !bmp; d++) {
                        bmp = entry.frames[idx - d] || entry.frames[idx + d] || null;
                    }
                }
                if (bmp) {
                    const key = `${resolved.clipIndex}:${idx}:${canvasW}x${canvasH}`;
                    if (key !== lastDrawnKey) {
                        drawCover(ctx, bmp, bmp.width, bmp.height, canvasW, canvasH);
                        lastDrawnKey = key;
                    }
                    drew = true;
                }
            }

            if (!drew && entry.video.videoWidth > 0) {
                const targetSec = resolved.progress * entry.duration;
                if (!entry.extracting && Math.abs(targetSec - entry.lastSeek) > 0.04) {
                    entry.lastSeek = targetSec;
                    try {
                        entry.video.currentTime = targetSec;
                    } catch {
                        // Abaikan bila belum siap seek
                    }
                }
                drawCover(ctx, entry.video, entry.video.videoWidth, entry.video.videoHeight, canvasW, canvasH);
                drew = true;
            }

            if (drew) {
                const effectiveOpacity = resolved.opacity * (1 - dimAmount * 0.78);
                canvasEl.style.opacity = effectiveOpacity.toFixed(3);
                return effectiveOpacity > 0.65;
            }

            canvasEl.style.opacity = '0';
            return false;
        },
        resize() {
            syncCanvasSize();
        },
        destroy() {
            destroyed = true;
            clipStore.forEach((entry) => {
                entry.frames.forEach((bmp) => {
                    if (bmp && typeof bmp.close === 'function') {
                        bmp.close();
                    }
                });
                entry.frames = [];
                entry.video.pause();
                entry.video.removeAttribute('src');
                entry.video.load();
            });
            clipStore.clear();
            availableClips.clear();
            canvasEl.style.opacity = '0';
        },
    };
}
