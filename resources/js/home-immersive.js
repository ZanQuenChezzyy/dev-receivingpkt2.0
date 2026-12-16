/**
 * Entry Vite khusus halaman beranda ("/") — 3D Immersive Experience
 *
 * Hanya dimuat di halaman home agar bundle halaman lain dan Filament tetap ringan.
 */
import {
    detectQualityTier,
    hasWebGLSupport,
    isImmersiveDisabledByUser,
    mountImmersiveHome,
    setImmersivePreference,
} from './immersive/runtime.js';
import { registerDepthDirectives } from './immersive/dom/depth.js';

(function initHomeImmersiveEntry() {
    if (window.__pktImmersiveHomeInitialized) {
        return;
    }
    window.__pktImmersiveHomeInitialized = true;

    // Daftarkan directive Alpine (x-tilt, x-reveal)
    registerDepthDirectives();

    /** @type {{ destroy: () => void, scrollTo?: (target: string | HTMLElement) => void } | null} */
    let activeHandle = null;
    /** @type {HTMLElement | null} */
    let activeRoot = null;
    /** @type {HTMLElement | null} */
    let mountingRoot = null;
    /** @type {number} */
    let mountGeneration = 0;

    function destroyActive() {
        mountGeneration++;
        mountingRoot = null;
        activeRoot = null;
        if (activeHandle) {
            activeHandle.destroy();
            activeHandle = null;
        }
    }

    function syncToggleButtons() {
        const webglSupported = hasWebGLSupport();
        document.documentElement.classList.toggle('immersive-unsupported', !webglSupported);

        const tier = detectQualityTier();
        const isOff = tier === 'off' || document.documentElement.classList.contains('immersive-off');
        const isUserOff = isImmersiveDisabledByUser();

        document.querySelectorAll('[data-immersive-toggle]').forEach((btn) => {
            if (!(btn instanceof HTMLElement)) {
                return;
            }
            const labelEl = btn.querySelector('[data-immersive-toggle-label]');
            const labelOff = btn.getAttribute('data-label-off') || 'Mode Ringan';
            const labelOn = btn.getAttribute('data-label-on') || 'Aktifkan 3D';
            if (labelEl) {
                labelEl.textContent = isOff ? labelOn : labelOff;
            }
            btn.setAttribute('aria-label', isOff ? labelOn : labelOff);
            btn.dataset.userOff = isUserOff ? 'true' : 'false';
        });
    }

    /**
     * Pasang runtime 3D bila [data-immersive-root] ada di DOM.
     *
     * @param {{ force?: boolean }} [options]
     */
    async function mountIfPresent(options = {}) {
        const force = Boolean(options.force);
        const root = document.querySelector('[data-immersive-root]');

        if (!(root instanceof HTMLElement)) {
            destroyActive();
            document.documentElement.classList.remove(
                'immersive-active',
                'immersive-tier-low',
                'immersive-tier-high'
            );
            return;
        }

        // Cegah race condition saat Livewire memicu livewire:navigated tepat setelah cold load
        if (!force && (root === activeRoot || root === mountingRoot)) {
            syncToggleButtons();
            return;
        }

        const currentGen = ++mountGeneration;
        mountingRoot = root;

        if (activeHandle) {
            activeHandle.destroy();
            activeHandle = null;
            activeRoot = null;
        }

        const handle = await mountImmersiveHome(root);

        if (currentGen !== mountGeneration || !document.body.contains(root)) {
            if (handle) {
                handle.destroy();
            }
            if (mountingRoot === root) {
                mountingRoot = null;
            }
            return;
        }

        mountingRoot = null;
        activeHandle = handle;
        activeRoot = handle ? root : null;
        syncToggleButtons();
    }

    // Sinkronkan tombol bila runtime melakukan fallback (misal webglcontextlost)
    window.addEventListener('pkt-immersive:tier', (event) => {
        if (event.detail === 'off' || detectQualityTier() === 'off') {
            activeHandle = null;
            activeRoot = null;
            mountingRoot = null;
        }
        syncToggleButtons();
    });

    // Delegasi klik tombol Mode Ringan & Lewati Animasi
    document.addEventListener('click', (event) => {
        const target = event.target;
        if (!(target instanceof Element)) {
            return;
        }

        const toggleBtn = target.closest('[data-immersive-toggle]');
        if (toggleBtn instanceof HTMLElement) {
            event.preventDefault();
            if (!hasWebGLSupport()) {
                return;
            }
            const currentlyOff = detectQualityTier() === 'off';
            setImmersivePreference(currentlyOff ? 'on' : 'off');
            mountIfPresent({ force: true });
            return;
        }

        const skipBtn = target.closest('[data-immersive-skip]');
        if (skipBtn instanceof HTMLElement) {
            event.preventDefault();
            const heroBento = document.getElementById('hero-bento-main');
            const mainContent =
                heroBento && heroBento.offsetParent !== null
                    ? heroBento
                    : document.getElementById('unit-ppp');
            if (mainContent) {
                if (activeHandle && typeof activeHandle.scrollTo === 'function') {
                    activeHandle.scrollTo(mainContent);
                } else {
                    const top = mainContent.getBoundingClientRect().top + window.scrollY - 88;
                    window.scrollTo({ top: Math.max(0, top), behavior: 'smooth' });
                }
            }
        }
    });

    // Teardown sebelum Livewire mengganti DOM pada navigasi SPA
    document.addEventListener('livewire:navigating', () => {
        destroyActive();
        document.documentElement.classList.remove(
            'immersive-active',
            'immersive-tier-low',
            'immersive-tier-high'
        );
    });

    // Mount ulang bila kembali ke "/" lewat Livewire SPA
    document.addEventListener('livewire:navigated', () => {
        mountIfPresent();
    });

    // Pembersihan hanya saat halaman benar-benar keluar dari tampilan (bukan saat beforeunload,
    // karena beforeunload berjalan sebelum halaman baru/login selesai dimuat dan membuat layar berkedip putih)
    window.addEventListener('pagehide', (event) => {
        if (!event.persisted) {
            destroyActive();
        }
    });

    // Pemasangan awal
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => mountIfPresent(), { once: true });
    } else {
        mountIfPresent();
    }
})();
