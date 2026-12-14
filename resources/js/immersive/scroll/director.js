/**
 * Scroll Director Sinematik (GSAP ScrollTrigger + Lenis)
 *
 * Memetakan setiap section [data-scene-chapter] ke progres kamera 3D,
 * menyinkronkan indikator bab di sisi kanan, dan menjaga kompatibilitas
 * anchor link serta tur Shepherd.js.
 */
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import Lenis from 'lenis';

gsap.registerPlugin(ScrollTrigger);

const NAVBAR_OFFSET = -88;

const DEFAULT_CHAPTER_TITLES = {
    0: 'Beranda',
    1: '3 Unit PP&P',
    2: 'Alur Bisnis',
    3: 'Layanan Receiving',
    4: 'Diagram SOP',
    5: 'Tipe Material',
    6: 'Asisten ALEX',
};

/**
 * Buat Scroll Director untuk halaman beranda.
 *
 * @param {{ root: HTMLElement, scene: { setChapter: Function, setDim: Function }, tier: 'low' | 'high' }} opts
 * @returns {{ destroy: () => void, scrollTo: (target: string | HTMLElement) => void }}
 */
export function createScrollDirector({ root, scene, tier }) {
    const sections = Array.from(root.querySelectorAll('[data-scene-chapter]')).filter(
        (el) => el instanceof HTMLElement
    );

    /** @type {Array<ScrollTrigger>} */
    const triggers = [];
    /** @type {Array<() => void>} */
    const cleanups = [];

    const html = document.documentElement;
    const hadScrollSmooth = html.classList.contains('scroll-smooth');
    const isFinePointer = Boolean(window.matchMedia && window.matchMedia('(pointer: fine)').matches);

    /** @type {Lenis | null} */
    let lenis = null;
    /** @type {((time: number) => void) | null} */
    let tickerFn = null;

    if (tier === 'high' && isFinePointer) {
        html.classList.remove('scroll-smooth');

        lenis = new Lenis({
            duration: 1.15,
            easing: (t) => Math.min(1, 1.001 - Math.pow(2, -10 * t)),
            smoothWheel: true,
            touchMultiplier: 1.5,
        });

        lenis.on('scroll', ScrollTrigger.update);

        tickerFn = (time) => {
            if (lenis) {
                lenis.raf(time * 1000);
            }
        };
        gsap.ticker.add(tickerFn);
        gsap.ticker.lagSmoothing(0);
    }

    /**
     * Scroll ke elemen atau selector target dengan memperhitungkan tinggi navbar.
     *
     * @param {string | HTMLElement} target
     */
    function scrollTo(target) {
        const el = typeof target === 'string' ? document.querySelector(target) : target;
        if (!(el instanceof HTMLElement)) {
            return;
        }

        if (lenis) {
            lenis.scrollTo(el, { offset: NAVBAR_OFFSET });
        } else {
            const top = el.getBoundingClientRect().top + window.scrollY + NAVBAR_OFFSET;
            window.scrollTo({ top: Math.max(0, top), behavior: 'smooth' });
        }
    }

    // Bangun indikator bab vertikal (sisi kanan, desktop)
    const rail = document.querySelector('[data-chapter-rail]');
    /** @type {Map<number, HTMLButtonElement>} */
    const dotButtons = new Map();

    if (rail instanceof HTMLElement) {
        rail.innerHTML = '';

        sections.forEach((sectionEl, orderIdx) => {
            const chapterIndex = Number(sectionEl.getAttribute('data-scene-chapter'));
            if (Number.isNaN(chapterIndex)) {
                return;
            }

            const title =
                sectionEl.getAttribute('data-scene-title') ||
                DEFAULT_CHAPTER_TITLES[chapterIndex] ||
                `Bab ${orderIdx + 1}`;

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'immersive-chapter-dot';
            btn.setAttribute('data-chapter-dot', String(chapterIndex));
            btn.setAttribute('aria-label', `Bab ${orderIdx + 1}: ${title}`);
            btn.setAttribute('title', `Bab ${orderIdx + 1} · ${title}`);

            const label = document.createElement('span');
            label.className = 'immersive-chapter-label';
            label.textContent = title;

            const pip = document.createElement('span');
            pip.className = 'immersive-chapter-pip';

            btn.appendChild(label);
            btn.appendChild(pip);

            const onDotClick = () => scrollTo(sectionEl);
            btn.addEventListener('click', onDotClick);
            cleanups.push(() => btn.removeEventListener('click', onDotClick));

            rail.appendChild(btn);
            dotButtons.set(chapterIndex, btn);
        });
    }

    let activeChapterIndex = sections.length > 0 ? Number(sections[0].getAttribute('data-scene-chapter')) || 0 : 0;
    let sopSectionActive = false;

    function setActiveChapterUI(chapterIndex) {
        activeChapterIndex = chapterIndex;
        dotButtons.forEach((btn, idx) => {
            const isActive = idx === chapterIndex;
            btn.classList.toggle('is-active', isActive);
            btn.setAttribute('aria-current', isActive ? 'step' : 'false');
        });
    }

    // Buat satu ScrollTrigger per section berdasarkan nilai data-scene-chapter
    sections.forEach((sectionEl) => {
        const chapterIndex = Number(sectionEl.getAttribute('data-scene-chapter'));
        if (Number.isNaN(chapterIndex)) {
            return;
        }

        const isSopSection = sectionEl.id === 'alur-proses' || chapterIndex === 4;

        const st = ScrollTrigger.create({
            trigger: sectionEl,
            start: chapterIndex === 0 ? 'top top' : 'top 52%',
            end: chapterIndex === 0 ? 'bottom 48%' : 'bottom 48%',
            onEnter: () => {
                setActiveChapterUI(chapterIndex);
                if (isSopSection) {
                    sopSectionActive = true;
                    scene.setDim(0.75);
                }
            },
            onEnterBack: () => {
                setActiveChapterUI(chapterIndex);
                if (isSopSection) {
                    sopSectionActive = true;
                    scene.setDim(0.75);
                }
            },
            onLeave: () => {
                if (isSopSection) {
                    sopSectionActive = false;
                    scene.setDim(0);
                }
            },
            onLeaveBack: () => {
                if (isSopSection) {
                    sopSectionActive = false;
                    scene.setDim(0);
                }
            },
            onUpdate: (self) => {
                sectionEl.style.setProperty('--chapter-progress', self.progress.toFixed(4));
                if (self.isActive) {
                    scene.setChapter(chapterIndex, self.progress);
                    if (activeChapterIndex !== chapterIndex) {
                        setActiveChapterUI(chapterIndex);
                    }
                    scene.setDim(sopSectionActive || isSopSection ? 0.75 : 0);
                }
            },
        });

        triggers.push(st);
    });

    setActiveChapterUI(activeChapterIndex);
    scene.setChapter(activeChapterIndex, 0);

    // Intersep klik anchor internal (#unit-ppp, /#unit-ppp, /#alur-proses, dll.) pada halaman yang sama
    const onAnchorClick = (event) => {
        const target = event.target;
        if (!(target instanceof Element)) {
            return;
        }

        const link = target.closest('a[href*="#"]');
        if (!(link instanceof HTMLAnchorElement)) {
            return;
        }

        let parsed;
        try {
            parsed = new URL(link.href, window.location.origin);
        } catch {
            return;
        }

        if (
            parsed.origin !== window.location.origin ||
            parsed.pathname !== window.location.pathname ||
            parsed.hash.length <= 1
        ) {
            return;
        }

        const targetEl = document.querySelector(parsed.hash);
        if (!(targetEl instanceof HTMLElement)) {
            return;
        }

        event.preventDefault();
        scrollTo(targetEl);
    };
    document.addEventListener('click', onAnchorClick);
    cleanups.push(() => document.removeEventListener('click', onAnchorClick));

    // Dengarkan event custom scroll dari tombol interaktif (mis. #alur-barang-tolak)
    const onCustomScroll = (event) => {
        if (event.detail) {
            scrollTo(event.detail);
        }
    };
    window.addEventListener('pkt-immersive:scroll-to', onCustomScroll);
    cleanups.push(() => window.removeEventListener('pkt-immersive:scroll-to', onCustomScroll));

    // Jeda Lenis selama tur Shepherd.js berjalan dengan pengaman sawTourActive + timeout
    const originalStartAiTour = typeof window.startAiTour === 'function' ? window.startAiTour : null;
    /** @type {MutationObserver | null} */
    let shepherdObserver = null;
    /** @type {number | null} */
    let shepherdFallbackTimer = null;

    if (lenis && originalStartAiTour) {
        const wrappedStartAiTour = function (...args) {
            // Jangan hentikan Lenis bila Shepherd gagal dimuat
            if (typeof window.Shepherd === 'undefined') {
                return originalStartAiTour.apply(this, args);
            }

            if (lenis) {
                lenis.stop();
            }

            if (shepherdObserver) {
                shepherdObserver.disconnect();
            }
            if (shepherdFallbackTimer) {
                window.clearTimeout(shepherdFallbackTimer);
            }

            let sawTourActive = false;

            const resumeLenis = () => {
                if (shepherdFallbackTimer) {
                    window.clearTimeout(shepherdFallbackTimer);
                    shepherdFallbackTimer = null;
                }
                if (shepherdObserver) {
                    shepherdObserver.disconnect();
                    shepherdObserver = null;
                }
                if (lenis) {
                    lenis.start();
                }
            };

            shepherdObserver = new MutationObserver(() => {
                const isTourActive =
                    document.body.classList.contains('shepherd-active') ||
                    document.querySelector('.shepherd-element') !== null;

                if (isTourActive) {
                    sawTourActive = true;
                    if (shepherdFallbackTimer) {
                        window.clearTimeout(shepherdFallbackTimer);
                        shepherdFallbackTimer = null;
                    }
                } else if (sawTourActive) {
                    resumeLenis();
                }
            });

            shepherdObserver.observe(document.body, {
                attributes: true,
                attributeFilter: ['class'],
                childList: true,
            });

            // Pengaman: bila tur tidak pernah muncul dalam 1.5 detik, aktifkan Lenis kembali
            shepherdFallbackTimer = window.setTimeout(() => {
                if (!sawTourActive) {
                    resumeLenis();
                }
            }, 1500);

            return originalStartAiTour.apply(this, args);
        };

        window.startAiTour = wrappedStartAiTour;
        cleanups.push(() => {
            if (window.startAiTour === wrappedStartAiTour) {
                window.startAiTour = originalStartAiTour;
            }
            if (shepherdFallbackTimer) {
                window.clearTimeout(shepherdFallbackTimer);
                shepherdFallbackTimer = null;
            }
            if (shepherdObserver) {
                shepherdObserver.disconnect();
                shepherdObserver = null;
            }
        });
    }

    // Refresh ScrollTrigger saat tinggi halaman berubah (misal saat tab Alpine berpindah)
    let refreshTimer = null;
    const scheduleRefresh = () => {
        if (refreshTimer) {
            window.clearTimeout(refreshTimer);
        }
        refreshTimer = window.setTimeout(() => {
            ScrollTrigger.refresh();
        }, 180);
    };

    const resizeObserver =
        typeof ResizeObserver === 'function'
            ? new ResizeObserver(() => {
                  scheduleRefresh();
              })
            : null;
    if (resizeObserver) {
        resizeObserver.observe(root);
        cleanups.push(() => resizeObserver.disconnect());
    }

    const initRefreshId = window.setTimeout(() => {
        ScrollTrigger.refresh();
    }, 250);

    return {
        scrollTo,
        destroy() {
            window.clearTimeout(initRefreshId);
            if (refreshTimer) {
                window.clearTimeout(refreshTimer);
                refreshTimer = null;
            }

            cleanups.forEach((fn) => {
                try {
                    fn();
                } catch {
                    // Abaikan error saat pembersihan
                }
            });
            cleanups.length = 0;

            triggers.forEach((st) => st.kill());
            triggers.length = 0;

            if (tickerFn) {
                gsap.ticker.remove(tickerFn);
                tickerFn = null;
            }

            if (lenis) {
                lenis.destroy();
                lenis = null;
            }

            if (hadScrollSmooth) {
                html.classList.add('scroll-smooth');
            }

            if (rail instanceof HTMLElement) {
                rail.innerHTML = '';
            }
            dotButtons.clear();
        },
    };
}
