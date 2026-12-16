/**
 * Runtime Pengalaman Hybrid Alpine Tower Ride + 3D PBR Beranda Departemen PP&P
 *
 * Mendeteksi kemampuan perangkat secara otomatis (high / low / off),
 * memasang AlpineStageController (7 diorama HD) + LogisticsScene (WebGL PBR) + ScrollDirector,
 * menghubungkan interaksi drag-to-orbit, dan menjamin pembersihan penuh (dispose) saat navigasi SPA.
 */
import { initDomDepth } from './dom/depth.js';

const STORAGE_KEY = 'pkt-immersive';

/** @type {WeakMap<HTMLElement, Promise<{ destroy: () => void, scrollTo: (target: string | HTMLElement) => void } | null>>} */
const activeMounts = new WeakMap();

/** @type {boolean | null} */
let cachedWebGLSupport = null;

/**
 * Periksa dukungan WebGL2 atau WebGL1 pada browser.
 *
 * @returns {boolean}
 */
export function hasWebGLSupport() {
    if (cachedWebGLSupport !== null) {
        return cachedWebGLSupport;
    }

    try {
        const probe = document.createElement('canvas');
        const ctx =
            probe.getContext('webgl2', { failIfMajorPerformanceCaveat: false }) ||
            probe.getContext('webgl', { failIfMajorPerformanceCaveat: false }) ||
            probe.getContext('experimental-webgl');

        if (!ctx) {
            cachedWebGLSupport = false;
            return false;
        }

        const loseExt = ctx.getExtension('WEBGL_lose_context');
        if (loseExt) {
            loseExt.loseContext();
        }

        cachedWebGLSupport = true;
        return true;
    } catch {
        cachedWebGLSupport = false;
        return false;
    }
}

/**
 * Tentukan tier kualitas visual secara adaptif.
 *
 * @returns {'off' | 'low' | 'high'}
 */
export function detectQualityTier() {
    if (typeof window === 'undefined') {
        return 'off';
    }

    try {
        const pref = window.localStorage.getItem(STORAGE_KEY);
        if (pref === 'off') {
            return 'off';
        }
    } catch {
        // Abaikan bila localStorage diblokir mode privasi
    }

    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return 'off';
    }

    if (!hasWebGLSupport()) {
        return 'off';
    }

    const mem = typeof navigator.deviceMemory === 'number' ? navigator.deviceMemory : 8;
    const cores = typeof navigator.hardwareConcurrency === 'number' ? navigator.hardwareConcurrency : 8;
    const isCoarsePointer = Boolean(window.matchMedia && window.matchMedia('(pointer: coarse)').matches);

    if (mem <= 4 || cores <= 4 || isCoarsePointer) {
        return 'low';
    }

    return 'high';
}

/**
 * Simpan preferensi pengguna untuk Mode Ringan / Mode 3D.
 *
 * @param {'on' | 'off'} mode
 */
export function setImmersivePreference(mode) {
    try {
        if (mode === 'off') {
            window.localStorage.setItem(STORAGE_KEY, 'off');
        } else {
            window.localStorage.removeItem(STORAGE_KEY);
        }
    } catch {
        // Abaikan bila localStorage tidak tersedia
    }
}

/**
 * Baca apakah pengguna menonaktifkan 3D secara manual.
 *
 * @returns {boolean}
 */
export function isImmersiveDisabledByUser() {
    try {
        return window.localStorage.getItem(STORAGE_KEY) === 'off';
    } catch {
        return false;
    }
}

/**
 * Terapkan kelas status pada elemen <html>.
 *
 * @param {'off' | 'low' | 'high'} tier
 */
function applyTierDocumentClasses(tier) {
    const html = document.documentElement;
    html.classList.remove('immersive-off', 'immersive-active', 'immersive-tier-low', 'immersive-tier-high');

    if (tier === 'off') {
        html.classList.add('immersive-off');
    } else {
        html.classList.add('immersive-active', `immersive-tier-${tier}`);
    }

    window.dispatchEvent(new CustomEvent('pkt-immersive:tier', { detail: tier }));
}

/**
 * Hilangkan veil pemuatan awal secara halus.
 *
 * @param {HTMLElement} root
 */
function dismissLoadingVeil(root) {
    const veil = root.querySelector('[data-immersive-veil]') || document.getElementById('immersive-veil');
    if (veil instanceof HTMLElement) {
        veil.classList.add('is-hidden');
        window.setTimeout(() => {
            veil.setAttribute('hidden', 'hidden');
        }, 480);
    }
}

/**
 * Ganti elemen <canvas> di dalam #immersive-stage agar konteks WebGL baru bersih saat remount.
 *
 * @param {HTMLElement} stage
 * @returns {HTMLCanvasElement}
 */
function ensureFreshCanvas(stage) {
    const existing = stage.querySelector('canvas[data-webgl-canvas]');
    const fresh = document.createElement('canvas');
    fresh.setAttribute('data-webgl-canvas', '');
    if (existing) {
        existing.replaceWith(fresh);
    } else {
        stage.appendChild(fresh);
    }
    return fresh;
}

/**
 * Tunggu idle singkat agar tidak menghambat First Contentful Paint / LCP.
 *
 * @returns {Promise<void>}
 */
function waitForIdlePaint() {
    return new Promise((resolve) => {
        if (typeof window.requestIdleCallback === 'function') {
            window.requestIdleCallback(() => resolve(), { timeout: 140 });
        } else {
            window.requestAnimationFrame(() => window.setTimeout(resolve, 16));
        }
    });
}

/**
 * Pasang pengalaman 3D pada root beranda secara idempoten.
 *
 * @param {HTMLElement} root
 * @returns {Promise<{ destroy: () => void, scrollTo: (target: string | HTMLElement) => void } | null>}
 */
export function mountImmersiveHome(root) {
    if (!(root instanceof HTMLElement)) {
        return Promise.resolve(null);
    }

    if (activeMounts.has(root)) {
        return activeMounts.get(root);
    }

    const mountPromise = (async () => {
        const tier = detectQualityTier();
        applyTierDocumentClasses(tier);

        if (tier === 'off') {
            dismissLoadingVeil(root);
            return null;
        }

        await waitForIdlePaint();

        if (!document.body.contains(root)) {
            return null;
        }

        const stage = document.getElementById('immersive-stage');
        if (!(stage instanceof HTMLElement)) {
            applyTierDocumentClasses('off');
            dismissLoadingVeil(root);
            return null;
        }

        const canvas = ensureFreshCanvas(stage);

        let alpineStage = null;
        let scene = null;
        let director = null;
        let depthController = null;
        let destroyed = false;

        /** @type {Array<() => void>} */
        const cleanups = [];

        const teardown = () => {
            if (destroyed) {
                return;
            }
            destroyed = true;

            cleanups.forEach((fn) => {
                try {
                    fn();
                } catch {
                    // Abaikan error saat teardown
                }
            });
            cleanups.length = 0;

            if (depthController && typeof depthController.destroy === 'function') {
                depthController.destroy();
            }
            depthController = null;

            if (director && typeof director.destroy === 'function') {
                director.destroy();
            }
            director = null;

            if (alpineStage && typeof alpineStage.destroy === 'function') {
                alpineStage.destroy();
            }
            alpineStage = null;

            if (scene && typeof scene.dispose === 'function') {
                scene.dispose();
            }
            scene = null;

            activeMounts.delete(root);
        };

        try {
            const [alpineModule, sceneModule, directorModule] = await Promise.all([
                import('./scene/AlpineStageController.js'),
                import('./scene/LogisticsScene.js'),
                import('./scroll/director.js'),
            ]);

            if (destroyed || !document.body.contains(root)) {
                return null;
            }

            const isDark = document.documentElement.classList.contains('dark');
            const npkNode = root.querySelector('[data-npk-texture]');
            const npkTextureUrl =
                npkNode instanceof HTMLElement
                    ? npkNode.getAttribute('data-npk-texture') || '/images/materials/npk-pelangi.png'
                    : '/images/materials/npk-pelangi.png';

            alpineStage = alpineModule.createAlpineStage(stage, { reducedMotion: false });

            const materialsPad = root.querySelector('[data-orbit-pad="materials"]');
            const alexPad = root.querySelector('[data-orbit-pad="alex"]');

            scene = sceneModule.createLogisticsScene(canvas, {
                tier,
                isDark,
                npkTextureUrl,
                homeStage: stage,
                materialsPad: materialsPad instanceof HTMLElement ? materialsPad : null,
                alexPad: alexPad instanceof HTMLElement ? alexPad : null,
                onContextLost: () => {
                    teardown();
                    ensureFreshCanvas(stage);
                    applyTierDocumentClasses('off');
                },
            });

            if (!scene) {
                teardown();
                applyTierDocumentClasses('off');
                dismissLoadingVeil(root);
                return null;
            }

            scene.start();
            director = directorModule.createScrollDirector({ root, scene, alpineStage, tier });
            depthController = initDomDepth({ root, scene, tier });

            // Sinkronkan perubahan tema terang/gelap secara real-time
            const themeObserver = new MutationObserver(() => {
                if (scene) {
                    scene.setTheme(document.documentElement.classList.contains('dark'));
                }
            });
            themeObserver.observe(document.documentElement, {
                attributes: true,
                attributeFilter: ['class'],
            });
            cleanups.push(() => themeObserver.disconnect());

            // Parallax pointer pada perangkat non-touch
            const isFinePointer = window.matchMedia && window.matchMedia('(pointer: fine)').matches;
            if (isFinePointer) {
                const onPointerMove = (event) => {
                    const nx = (event.clientX / Math.max(window.innerWidth, 1)) * 2 - 1;
                    const ny = -((event.clientY / Math.max(window.innerHeight, 1)) * 2 - 1);
                    if (scene) {
                        scene.setPointer(nx, ny);
                    }
                    if (alpineStage && typeof alpineStage.setPointer === 'function') {
                        alpineStage.setPointer(nx, ny);
                    }
                };
                window.addEventListener('pointermove', onPointerMove, { passive: true });
                cleanups.push(() => window.removeEventListener('pointermove', onPointerMove));
            }

            // Interaksi Drag-to-Orbit pada panggung 3D (#tipe-material & ALEX)
            root.querySelectorAll('[data-orbit-pad]').forEach((pad) => {
                if (!(pad instanceof HTMLElement)) {
                    return;
                }
                const padKind = pad.getAttribute('data-orbit-pad');
                let dragging = false;
                let lastX = 0;
                let lastY = 0;

                const onDown = (ev) => {
                    if (scene && (padKind === 'materials' || padKind === 'alex')) {
                        scene.setShowcaseMode(padKind, true);
                    }
                    if (ev.target instanceof Element && ev.target.closest('button, a')) {
                        return;
                    }
                    dragging = true;
                    lastX = ev.clientX;
                    lastY = ev.clientY;
                    if (typeof pad.setPointerCapture === 'function') {
                        try {
                            pad.setPointerCapture(ev.pointerId);
                        } catch {
                            // Abaikan bila pointer capture tidak didukung
                        }
                    }
                };
                const onMove = (ev) => {
                    if (!dragging || !scene) {
                        return;
                    }
                    const dx = ev.clientX - lastX;
                    const dy = ev.clientY - lastY;
                    lastX = ev.clientX;
                    lastY = ev.clientY;
                    scene.addOrbitDelta(dx, dy);
                };
                const onUp = () => {
                    dragging = false;
                };

                pad.addEventListener('pointerdown', onDown);
                pad.addEventListener('pointermove', onMove);
                pad.addEventListener('pointerup', onUp);
                pad.addEventListener('pointercancel', onUp);
                pad.addEventListener('pointerleave', onUp);

                cleanups.push(() => {
                    pad.removeEventListener('pointerdown', onDown);
                    pad.removeEventListener('pointermove', onMove);
                    pad.removeEventListener('pointerup', onUp);
                    pad.removeEventListener('pointercancel', onUp);
                    pad.removeEventListener('pointerleave', onUp);
                });
            });

            // Dengarkan event sorotan / pemilihan model 3D MTART
            const onMaterialEvent = (event) => {
                if (scene && event.detail) {
                    scene.setShowcaseMode('materials', true);
                    scene.highlightMaterial(event.detail);
                }
            };
            window.addEventListener('pkt-immersive:material', onMaterialEvent);
            window.addEventListener('pkt-immersive:material-pick', onMaterialEvent);
            cleanups.push(() => {
                window.removeEventListener('pkt-immersive:material', onMaterialEvent);
                window.removeEventListener('pkt-immersive:material-pick', onMaterialEvent);
            });

            // Dukungan parameter debug ?chapter=N untuk melompat cepat saat inspeksi
            const params = new URLSearchParams(window.location.search);
            const chapterParam = params.get('chapter');
            if (chapterParam !== null && /^\d+$/.test(chapterParam)) {
                const targetChapter = root.querySelector(`[data-scene-chapter="${chapterParam}"]`);
                if (targetChapter instanceof HTMLElement && director) {
                    window.requestAnimationFrame(() => {
                        director.scrollTo(targetChapter);
                    });
                }
            }

            dismissLoadingVeil(root);
        } catch (err) {
            console.warn('[PKT 3D] Fallback ke mode statis:', err);
            teardown();
            applyTierDocumentClasses('off');
            dismissLoadingVeil(root);
            return null;
        }

        return {
            destroy: teardown,
            scrollTo(target) {
                if (director && typeof director.scrollTo === 'function') {
                    director.scrollTo(target);
                }
            },
        };
    })().then(
        (handle) => {
            if (!handle) {
                activeMounts.delete(root);
            }
            return handle;
        },
        () => {
            activeMounts.delete(root);
            return null;
        }
    );

    activeMounts.set(root, mountPromise);

    return mountPromise;
}
