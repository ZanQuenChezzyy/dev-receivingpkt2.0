/**
 * Runtime Pengalaman 3D Beranda Departemen PP&P
 *
 * Mendeteksi kemampuan perangkat secara otomatis (high / low / off),
 * memuat modul WebGL + GSAP + Lenis secara dinamis setelah first paint,
 * dan menjamin pembersihan penuh (dispose) saat navigasi Livewire SPA.
 */

const STORAGE_KEY = 'pkt-immersive';

/** @type {WeakMap<HTMLElement, Promise<{ destroy: () => void } | null>>} */
const activeMounts = new WeakMap();

/**
 * Periksa dukungan WebGL2 atau WebGL1 pada browser.
 *
 * @returns {boolean}
 */
export function hasWebGLSupport() {
    try {
        const probe = document.createElement('canvas');
        const ctx =
            probe.getContext('webgl2', { failIfMajorPerformanceCaveat: false }) ||
            probe.getContext('webgl', { failIfMajorPerformanceCaveat: false }) ||
            probe.getContext('experimental-webgl');

        if (!ctx) {
            return false;
        }

        const loseExt = ctx.getExtension('WEBGL_lose_context');
        if (loseExt) {
            loseExt.loseContext();
        }

        return true;
    } catch {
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
 * Terapkan kelas status pada elemen <html> dan sembunyikan veil pemuatan.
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
 * @returns {Promise<{ destroy: () => void } | null>}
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

        // Pastikan root masih terpasang di DOM (belum ditinggalkan saat navigasi cepat)
        if (!document.body.contains(root)) {
            return null;
        }

        const stage = document.getElementById('immersive-stage');
        const canvas = stage ? stage.querySelector('canvas') : null;
        if (!(canvas instanceof HTMLCanvasElement)) {
            applyTierDocumentClasses('off');
            dismissLoadingVeil(root);
            return null;
        }

        let scene = null;
        let director = null;
        let depthController = null;
        let destroyed = false;

        /** @type {Array<() => void>} */
        const cleanups = [];

        try {
            const [sceneModule, directorModule, depthModule] = await Promise.all([
                import('./scene/LogisticsScene.js'),
                import('./scroll/director.js'),
                import('./dom/depth.js'),
            ]);

            if (destroyed || !document.body.contains(root)) {
                return null;
            }

            const isDark = document.documentElement.classList.contains('dark');
            scene = sceneModule.createLogisticsScene(canvas, { tier, isDark });

            if (!scene) {
                applyTierDocumentClasses('off');
                dismissLoadingVeil(root);
                return null;
            }

            // Mulai loop render dan pasang scroll director
            scene.start();
            director = directorModule.createScrollDirector({ root, scene, tier });

            // Pasang interaksi DOM tambahan (parallax data-depth, CTA magnetik, highlight MTART)
            if (typeof depthModule.initDomDepth === 'function') {
                depthController = depthModule.initDomDepth({ root, scene, tier });
            }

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
                    if (!scene) {
                        return;
                    }
                    const nx = (event.clientX / Math.max(window.innerWidth, 1)) * 2 - 1;
                    const ny = -((event.clientY / Math.max(window.innerHeight, 1)) * 2 - 1);
                    scene.setPointer(nx, ny);
                };
                window.addEventListener('pointermove', onPointerMove, { passive: true });
                cleanups.push(() => window.removeEventListener('pointermove', onPointerMove));
            }

            // Dengarkan event sorotan peti MTART
            const onMaterialHighlight = (event) => {
                if (scene) {
                    scene.highlightMaterial(event.detail ?? null);
                }
            };
            window.addEventListener('pkt-immersive:material', onMaterialHighlight);
            cleanups.push(() => window.removeEventListener('pkt-immersive:material', onMaterialHighlight));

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
            if (depthController && typeof depthController.destroy === 'function') {
                depthController.destroy();
            }
            if (director && typeof director.destroy === 'function') {
                director.destroy();
            }
            if (scene && typeof scene.dispose === 'function') {
                scene.dispose();
            }
            applyTierDocumentClasses('off');
            dismissLoadingVeil(root);
            return null;
        }

        const handle = {
            destroy() {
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

                if (scene && typeof scene.dispose === 'function') {
                    scene.dispose();
                }
                scene = null;

                activeMounts.delete(root);
            },
        };

        return handle;
    })();

    activeMounts.set(root, mountPromise);

    return mountPromise;
}
