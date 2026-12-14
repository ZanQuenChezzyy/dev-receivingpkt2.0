/**
 * Entry Vite khusus halaman beranda ("/") — 3D Immersive Experience
 *
 * Hanya dimuat di halaman home agar bundle halaman lain dan Filament tetap ringan.
 */
import {
    detectQualityTier,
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

    /** @type {{ destroy: () => void } | null} */
    let activeHandle = null;
    /** @type {number} */
    let mountGeneration = 0;

    function destroyActive() {
        mountGeneration++;
        if (activeHandle) {
            activeHandle.destroy();
            activeHandle = null;
        }
    }

    function syncToggleButtons() {
        const tier = detectQualityTier();
        const isOff = tier === 'off';
        const isUserOff = isImmersiveDisabledByUser();

        document.querySelectorAll('[data-immersive-toggle]').forEach((btn) => {
            if (!(btn instanceof HTMLElement)) {
                return;
            }
            btn.setAttribute('aria-pressed', isOff ? 'true' : 'false');
            const labelEl = btn.querySelector('[data-immersive-toggle-label]');
            if (labelEl) {
                const labelOff = btn.getAttribute('data-label-off') || 'Mode Ringan';
                const labelOn = btn.getAttribute('data-label-on') || 'Aktifkan 3D';
                labelEl.textContent = isOff ? labelOn : labelOff;
            }
            btn.dataset.userOff = isUserOff ? 'true' : 'false';
        });
    }

    async function mountIfPresent() {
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

        const currentGen = ++mountGeneration;

        if (activeHandle) {
            activeHandle.destroy();
            activeHandle = null;
        }

        const handle = await mountImmersiveHome(root);

        if (currentGen !== mountGeneration) {
            if (handle) {
                handle.destroy();
            }
            return;
        }

        activeHandle = handle;
        syncToggleButtons();
    }

    // Delegasi klik tombol Mode Ringan & Lewati Animasi
    document.addEventListener('click', (event) => {
        const target = event.target;
        if (!(target instanceof Element)) {
            return;
        }

        const toggleBtn = target.closest('[data-immersive-toggle]');
        if (toggleBtn instanceof HTMLElement) {
            event.preventDefault();
            const currentlyOff = detectQualityTier() === 'off';
            setImmersivePreference(currentlyOff ? 'on' : 'off');
            mountIfPresent();
            return;
        }

        const skipBtn = target.closest('[data-immersive-skip]');
        if (skipBtn instanceof HTMLElement) {
            event.preventDefault();
            const mainContent = document.getElementById('hero-bento-main') || document.getElementById('unit-ppp');
            if (mainContent) {
                mainContent.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }
    });

    // Teardown sebelum Livewire mengganti DOM pada navigasi SPA
    document.addEventListener('livewire:navigating', () => {
        destroyActive();
    });

    // Mount ulang bila kembali ke "/" lewat Livewire SPA
    document.addEventListener('livewire:navigated', () => {
        mountIfPresent();
    });

    // Pembersihan saat tab ditutup
    window.addEventListener('beforeunload', () => {
        destroyActive();
    });

    // Pemasangan awal
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', mountIfPresent, { once: true });
    } else {
        mountIfPresent();
    }
})();
