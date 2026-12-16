/**
 * Scroll Director Sinematik Hybrid Alpine Tower Ride (GSAP ScrollTrigger + Lenis)
 *
 * Menghubungkan progres scroll setiap bab [data-scene-chapter] dan setiap waypoint
 * gedung [data-alpine-stop] ke:
 *  - AlpineStageController (7 diorama HD 16:9, pin bangunan, rolling counter, light trace)
 *  - LogisticsScene (partikel atmosfer, panggung 3D PBR 5 Material ZSP–ZFP & Drone ALEX)
 */
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import Lenis from 'lenis';

gsap.registerPlugin(ScrollTrigger);

const NAVBAR_OFFSET = -88;
const MATERIAL_SEQUENCE = ['ZSP', 'ZRM', 'ZPM', 'ZSM', 'ZFP'];

const DEFAULT_CHAPTER_TITLES = {
    0: 'Drone View PKT',
    1: '3 Unit PP&P',
    2: 'Alur Bisnis',
    3: 'Layanan Receiving',
    4: 'Diagram SOP',
    5: 'Tipe Material 3D',
    6: 'Asisten ALEX',
};

/**
 * Buat Scroll Director untuk halaman beranda.
 *
 * @param {{
 *   root: HTMLElement,
 *   scene: { setChapter: Function, setShowcaseMode?: Function, highlightMaterial?: Function, setDim: Function },
 *   alpineStage?: { setTimeline: Function, setStationMeta: Function, setDim: Function, resize?: Function },
 *   tier: 'low' | 'high'
 * }} opts
 * @returns {{ destroy: () => void, scrollTo: (target: string | HTMLElement) => void }}
 */
export function createScrollDirector({ root, scene, alpineStage, tier }) {
    const sections = Array.from(root.querySelectorAll('[data-scene-chapter]')).filter(
        (el) => el instanceof HTMLElement
    );
    const waypoints = Array.from(root.querySelectorAll('[data-alpine-stop]')).filter(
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
    function scrollTo(target, opts = {}) {
        const immediate = Boolean(opts && opts.immediate);
        const el = typeof target === 'string' ? document.querySelector(target) : target;
        if (!(el instanceof HTMLElement)) {
            return;
        }

        if (immediate) {
            if (lenis && typeof lenis.resize === 'function') {
                lenis.resize();
            }
            const top = Math.max(0, Math.round(el.getBoundingClientRect().top + window.scrollY + NAVBAR_OFFSET));
            window.scrollTo({ top, behavior: 'auto' });
            if (lenis) {
                lenis.scrollTo(top, { immediate: true, force: true });
            }
            ScrollTrigger.update();
            return;
        }

        if (lenis) {
            lenis.scrollTo(el, { offset: NAVBAR_OFFSET });
        } else {
            const top = el.getBoundingClientRect().top + window.scrollY + NAVBAR_OFFSET;
            window.scrollTo({ top: Math.max(0, top), behavior: 'smooth' });
        }
    }

    function setBothDim(amount) {
        if (scene && typeof scene.setDim === 'function') {
            scene.setDim(amount);
        }
        if (alpineStage && typeof alpineStage.setDim === 'function') {
            alpineStage.setDim(amount);
        }
    }

    function setAlpineMeta(meta) {
        if (alpineStage && typeof alpineStage.setStationMeta === 'function') {
            alpineStage.setStationMeta(meta);
        }
    }

    function setAlpineTime(t) {
        if (scene && typeof scene.setTimeline === 'function') {
            scene.setTimeline(t);
        }
        if (alpineStage && typeof alpineStage.setTimeline === 'function') {
            alpineStage.setTimeline(t);
        }
    }

    // Bangun indikator bab vertikal (Station Rail sisi kanan, desktop)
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
    let userPickedMaterial = null;
    let lastAutoMaterial = 'ZSP';
    /** @type {Set<number>} */
    const activeAuthDimChapters = new Set();

    function syncAuthDim() {
        setBothDim(activeAuthDimChapters.size > 0 ? 0.8 : 0);
    }

    function syncMaterialHud(code) {
        const idx = Math.max(0, MATERIAL_SEQUENCE.indexOf(code));
        setAlpineMeta({
            eyebrow: 'STANDAR MTART SAP',
            word: code,
            num: `0${idx + 1}`,
            railLabel: code,
            statValue: `${idx + 1} / 5`,
            statLabel: 'MATERIAL 3D',
        });
    }

    const onManualMaterialPick = (event) => {
        if (event.detail && MATERIAL_SEQUENCE.includes(event.detail)) {
            userPickedMaterial = event.detail;
            lastAutoMaterial = event.detail;
            syncMaterialHud(event.detail);
        }
    };
    window.addEventListener('pkt-immersive:material-pick', onManualMaterialPick);
    cleanups.push(() => window.removeEventListener('pkt-immersive:material-pick', onManualMaterialPick));

    function setActiveChapterUI(chapterIndex) {
        activeChapterIndex = chapterIndex;
        dotButtons.forEach((btn, idx) => {
            const isActive = idx === chapterIndex;
            btn.classList.toggle('is-active', isActive);
            btn.setAttribute('aria-current', isActive ? 'step' : 'false');
        });
    }

    // 1. Trigger per [data-alpine-stop] (3 Unit Kerja + 5 Tahap Alur Bisnis)
    waypoints.forEach((stopEl) => {
        const centerT = Number(stopEl.getAttribute('data-stop-t'));
        if (Number.isNaN(centerT)) {
            return;
        }

        const meta = {
            eyebrow: stopEl.getAttribute('data-stop-eyebrow') || 'DEPARTEMEN PP&P',
            word: stopEl.getAttribute('data-stop-word') || 'STASIUN',
            num: stopEl.getAttribute('data-stop-num') || '01',
            railLabel: stopEl.getAttribute('data-stop-rail') || 'GEDUNG',
            statValue: stopEl.getAttribute('data-stop-stat') || '',
            statLabel: stopEl.getAttribute('data-stop-stat-label') || '',
        };

        const st = ScrollTrigger.create({
            trigger: stopEl,
            start: 'top 78%',
            end: 'bottom 22%',
            onEnter: () => {
                if (stopEl.offsetParent === null) {
                    return;
                }
                setBothDim(0);
                if (scene && typeof scene.setShowcaseMode === 'function') {
                    scene.setShowcaseMode('ambient');
                }
                setAlpineMeta(meta);
            },
            onEnterBack: () => {
                if (stopEl.offsetParent === null) {
                    return;
                }
                setBothDim(0);
                if (scene && typeof scene.setShowcaseMode === 'function') {
                    scene.setShowcaseMode('ambient');
                }
                setAlpineMeta(meta);
            },
            onUpdate: (self) => {
                if (!self.isActive || stopEl.offsetParent === null) {
                    return;
                }
                const mappedT = centerT - 0.45 + self.progress * 0.9;
                setAlpineTime(mappedT);
            },
        });

        triggers.push(st);
    });

    // 2. Trigger per section [data-scene-chapter]
    sections.forEach((sectionEl) => {
        const chapterIndex = Number(sectionEl.getAttribute('data-scene-chapter'));
        if (Number.isNaN(chapterIndex)) {
            return;
        }

        const isDimmedAuthSection = chapterIndex === 3 || chapterIndex === 4;

        const st = ScrollTrigger.create({
            trigger: sectionEl,
            start: chapterIndex === 0 ? 'top top' : chapterIndex === 6 ? 'top 82%' : 'top 54%',
            end: chapterIndex === 6 ? 'bottom bottom' : 'bottom 46%',
            onEnter: () => {
                setActiveChapterUI(chapterIndex);
                if (chapterIndex === 0) {
                    setBothDim(0);
                    scene.setChapter(0, 0);
                    setAlpineMeta({
                        eyebrow: 'KOMPLEKS PKT BONTANG',
                        word: 'DRONE VIEW',
                        num: '00',
                        railLabel: 'PANORAMA',
                        statValue: '3 UNIT',
                        statLabel: 'DEPT. PP&P',
                    });
                } else if (isDimmedAuthSection) {
                    activeAuthDimChapters.add(chapterIndex);
                    scene.setChapter(chapterIndex, 0);
                    syncAuthDim();
                    setAlpineTime(8.66);
                    setAlpineMeta({
                        eyebrow: 'STANDAR OPERASIONAL',
                        word: chapterIndex === 3 ? 'RECEIVING' : 'SOP BAGAN',
                        num: chapterIndex === 3 ? '03' : '04',
                        railLabel: chapterIndex === 3 ? 'LAYANAN' : 'SOP 7 UNIT',
                        statValue: '16 BERKAS',
                        statLabel: 'MITRAKU',
                    });
                } else if (chapterIndex === 5) {
                    userPickedMaterial = null;
                    setBothDim(0);
                    document.getElementById('alpine-counter')?.classList.add('is-hidden-for-cards');
                    scene.setChapter(5, 0);
                    if (typeof scene.setShowcaseMode === 'function') {
                        scene.setShowcaseMode('materials');
                    }
                    setAlpineTime(8.88);
                    syncMaterialHud(lastAutoMaterial);
                } else if (chapterIndex === 6) {
                    setBothDim(0);
                    document.getElementById('alpine-counter')?.classList.remove('is-hidden-for-cards');
                    scene.setChapter(6, 0);
                    if (typeof scene.setShowcaseMode === 'function') {
                        scene.setShowcaseMode('alex');
                    }
                    setAlpineTime(9.62);
                    setAlpineMeta({
                        eyebrow: 'ASISTEN AI LOGISTIK PKT',
                        word: 'OTAK AI',
                        num: 'AI',
                        railLabel: 'ALEX',
                        statValue: 'ONLINE',
                        statLabel: 'ASISTEN AI',
                    });
                }
            },
            onEnterBack: () => {
                setActiveChapterUI(chapterIndex);
                if (chapterIndex === 0) {
                    setBothDim(0);
                    document.getElementById('alpine-counter')?.classList.remove('is-hidden-for-cards');
                    scene.setChapter(0, 0);
                    setAlpineMeta({
                        eyebrow: 'KOMPLEKS PKT BONTANG',
                        word: 'DRONE VIEW',
                        num: '00',
                        railLabel: 'PANORAMA',
                        statValue: '3 UNIT',
                        statLabel: 'DEPT. PP&P',
                    });
                } else if (isDimmedAuthSection) {
                    activeAuthDimChapters.add(chapterIndex);
                    document.getElementById('alpine-counter')?.classList.remove('is-hidden-for-cards');
                    scene.setChapter(chapterIndex, 0);
                    syncAuthDim();
                    setAlpineTime(8.66);
                    setAlpineMeta({
                        eyebrow: 'STANDAR OPERASIONAL',
                        word: chapterIndex === 3 ? 'RECEIVING' : 'SOP BAGAN',
                        num: chapterIndex === 3 ? '03' : '04',
                        railLabel: chapterIndex === 3 ? 'LAYANAN' : 'SOP 7 UNIT',
                        statValue: '16 BERKAS',
                        statLabel: 'MITRAKU',
                    });
                } else if (chapterIndex === 5) {
                    userPickedMaterial = null;
                    setBothDim(0);
                    document.getElementById('alpine-counter')?.classList.add('is-hidden-for-cards');
                    scene.setChapter(5, 0);
                    if (typeof scene.setShowcaseMode === 'function') {
                        scene.setShowcaseMode('materials');
                    }
                    syncMaterialHud(lastAutoMaterial);
                } else if (chapterIndex === 6) {
                    setBothDim(0);
                    document.getElementById('alpine-counter')?.classList.remove('is-hidden-for-cards');
                    scene.setChapter(6, 0);
                    if (typeof scene.setShowcaseMode === 'function') {
                        scene.setShowcaseMode('alex');
                    }
                    setAlpineTime(9.62);
                    setAlpineMeta({
                        eyebrow: 'ASISTEN AI LOGISTIK PKT',
                        word: 'OTAK AI',
                        num: 'AI',
                        railLabel: 'ALEX',
                        statValue: 'ONLINE',
                        statLabel: 'ASISTEN AI',
                    });
                }
            },
            onLeave: () => {
                if (chapterIndex === 5) {
                    document.getElementById('alpine-counter')?.classList.remove('is-hidden-for-cards');
                }
                if (isDimmedAuthSection) {
                    activeAuthDimChapters.delete(chapterIndex);
                    syncAuthDim();
                }
            },
            onLeaveBack: () => {
                if (chapterIndex === 5) {
                    document.getElementById('alpine-counter')?.classList.remove('is-hidden-for-cards');
                }
                if (isDimmedAuthSection) {
                    activeAuthDimChapters.delete(chapterIndex);
                    syncAuthDim();
                }
            },
            onUpdate: (self) => {
                sectionEl.style.setProperty('--chapter-progress', self.progress.toFixed(4));
                if (!self.isActive) {
                    return;
                }

                if (activeChapterIndex !== chapterIndex) {
                    setActiveChapterUI(chapterIndex);
                }

                if (chapterIndex === 0) {
                    setBothDim(0);
                    setAlpineTime(self.progress * 0.96);
                } else if (isDimmedAuthSection) {
                    activeAuthDimChapters.add(chapterIndex);
                    syncAuthDim();
                } else if (chapterIndex === 2) {
                    const visibleFlow = sectionEl.querySelector('[data-alpine-stop="flow-1"]');
                    if (visibleFlow instanceof HTMLElement && visibleFlow.offsetParent === null) {
                        setBothDim(0.35);
                        setAlpineTime(8.02);
                    } else {
                        setBothDim(0);
                    }
                } else if (chapterIndex === 5) {
                    setBothDim(0);
                    setAlpineTime(8.72 + self.progress * 0.5);

                    if (!userPickedMaterial) {
                        const matIndex = Math.min(
                            MATERIAL_SEQUENCE.length - 1,
                            Math.floor(self.progress * MATERIAL_SEQUENCE.length)
                        );
                        const code = MATERIAL_SEQUENCE[matIndex];
                        if (code !== lastAutoMaterial) {
                            lastAutoMaterial = code;
                            if (typeof scene.highlightMaterial === 'function') {
                                scene.highlightMaterial(code);
                            }
                            window.dispatchEvent(new CustomEvent('pkt-immersive:material-sync', { detail: code }));
                            syncMaterialHud(code);
                        }
                    }
                } else if (chapterIndex === 6) {
                    setBothDim(0);
                    setAlpineTime(9.45 + self.progress * 0.55);
                }
            },
        });

        triggers.push(st);
    });

    setActiveChapterUI(activeChapterIndex);
    scene.setChapter(activeChapterIndex, 0);
    setAlpineTime(0);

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

    const onCustomScroll = (event) => {
        if (!event.detail) {
            return;
        }
        if (typeof event.detail === 'object' && event.detail.target) {
            scrollTo(event.detail.target, { immediate: Boolean(event.detail.immediate) });
        } else {
            scrollTo(event.detail);
        }
    };
    window.addEventListener('pkt-immersive:scroll-to', onCustomScroll);
    cleanups.push(() => window.removeEventListener('pkt-immersive:scroll-to', onCustomScroll));

    // Jeda Lenis selama tur Shepherd.js berjalan
    const originalStartAiTour = typeof window.startAiTour === 'function' ? window.startAiTour : null;
    /** @type {MutationObserver | null} */
    let shepherdObserver = null;
    /** @type {number | null} */
    let shepherdFallbackTimer = null;

    if (lenis && originalStartAiTour) {
        const wrappedStartAiTour = function (...args) {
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

    // Refresh ScrollTrigger saat tinggi halaman berubah atau tab Alpine berpindah
    let refreshTimer = null;
    const scheduleRefresh = () => {
        if (refreshTimer) {
            window.clearTimeout(refreshTimer);
        }
        refreshTimer = window.setTimeout(() => {
            if (lenis && typeof lenis.resize === 'function') {
                lenis.resize();
            }
            ScrollTrigger.refresh();
            if (alpineStage && typeof alpineStage.resize === 'function') {
                alpineStage.resize();
            }
        }, 120);
    };

    window.addEventListener('pkt-immersive:refresh', scheduleRefresh);
    cleanups.push(() => window.removeEventListener('pkt-immersive:refresh', scheduleRefresh));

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
    }, 220);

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
