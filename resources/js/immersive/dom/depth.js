/**
 * Lapisan Kedalaman DOM: Directive Alpine (x-tilt, x-reveal), Parallax [data-depth],
 * CTA Magnetik (.immersive-magnetic), dan Sinkronisasi Hover Kartu MTART -> 3D.
 *
 * Seluruh animasi hanya memakai properti GPU (transform & opacity).
 */

let directivesRegistered = false;

function isReducedOrOff() {
    if (document.documentElement.classList.contains('immersive-off')) {
        return true;
    }

    return Boolean(
        window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches
    );
}

function isCoarsePointer() {
    return Boolean(window.matchMedia && window.matchMedia('(pointer: coarse)').matches);
}

/**
 * Daftarkan directive Alpine `x-tilt` dan `x-reveal` sekali saja.
 */
export function registerDepthDirectives() {
    if (directivesRegistered) {
        return;
    }

    const attach = (Alpine) => {
        if (directivesRegistered || !Alpine || typeof Alpine.directive !== 'function') {
            return;
        }
        directivesRegistered = true;

        // 1. x-tilt="{ max: 8 }" — kemiringan 3D halus mengikuti kursor + kilau specular
        Alpine.directive('tilt', (el, { expression }, { evaluate, cleanup }) => {
            if (!(el instanceof HTMLElement)) {
                return;
            }

            let maxDeg = 7;
            if (expression) {
                try {
                    const opts = evaluate(expression);
                    if (opts && typeof opts.max === 'number') {
                        maxDeg = Math.max(1, Math.min(16, opts.max));
                    }
                } catch {
                    // Gunakan default bila ekspresi tidak valid
                }
            }

            el.classList.add('immersive-tilt-card');

            let rafId = null;

            const onPointerMove = (event) => {
                if (isReducedOrOff() || isCoarsePointer()) {
                    return;
                }

                const rect = el.getBoundingClientRect();
                if (rect.width <= 0 || rect.height <= 0) {
                    return;
                }

                const relX = (event.clientX - rect.left) / rect.width;
                const relY = (event.clientY - rect.top) / rect.height;
                const rotY = (relX - 0.5) * 2 * maxDeg;
                const rotX = (0.5 - relY) * 2 * maxDeg;

                if (rafId !== null) {
                    window.cancelAnimationFrame(rafId);
                }

                rafId = window.requestAnimationFrame(() => {
                    el.style.transform = `perspective(960px) rotateX(${rotX.toFixed(2)}deg) rotateY(${rotY.toFixed(2)}deg) translate3d(0, -3px, 6px)`;
                    el.style.setProperty('--tilt-x', `${(relX * 100).toFixed(1)}%`);
                    el.style.setProperty('--tilt-y', `${(relY * 100).toFixed(1)}%`);
                    el.classList.add('is-tilting');
                });
            };

            const onPointerLeave = () => {
                if (rafId !== null) {
                    window.cancelAnimationFrame(rafId);
                    rafId = null;
                }
                el.style.transform = '';
                el.classList.remove('is-tilting');
            };

            el.addEventListener('pointermove', onPointerMove, { passive: true });
            el.addEventListener('pointerleave', onPointerLeave, { passive: true });

            cleanup(() => {
                if (rafId !== null) {
                    window.cancelAnimationFrame(rafId);
                }
                el.removeEventListener('pointermove', onPointerMove);
                el.removeEventListener('pointerleave', onPointerLeave);
                el.style.transform = '';
                el.classList.remove('is-tilting', 'immersive-tilt-card');
            });
        });

        // 2. x-reveal="{ delay: 80 }" — masuk berdimensi Z saat memasuki viewport (sekali),
        // lalu bersihkan kelas reveal agar tidak bentrok dengan transisi hover x-tilt.
        Alpine.directive('reveal', (el, { expression }, { evaluate, cleanup }) => {
            if (!(el instanceof HTMLElement)) {
                return;
            }

            let delayMs = 0;
            if (expression) {
                try {
                    const opts = evaluate(expression);
                    if (opts && typeof opts.delay === 'number') {
                        delayMs = Math.max(0, Math.min(800, opts.delay));
                    }
                } catch {
                    // Abaikan bila ekspresi kosong
                }
            }

            if (isReducedOrOff() || typeof IntersectionObserver !== 'function') {
                el.classList.add('is-revealed');
                return;
            }

            el.style.setProperty('--reveal-delay', `${delayMs}ms`);
            el.classList.add('immersive-reveal-init');

            let finishTimer = null;

            const finalizeReveal = () => {
                el.classList.remove('immersive-reveal-init');
                el.style.removeProperty('--reveal-delay');
                if (finishTimer) {
                    window.clearTimeout(finishTimer);
                    finishTimer = null;
                }
            };

            const triggerReveal = () => {
                el.classList.add('is-revealed');
                const onTransitionEnd = (ev) => {
                    if (ev.target === el && ev.propertyName === 'transform') {
                        el.removeEventListener('transitionend', onTransitionEnd);
                        finalizeReveal();
                    }
                };
                el.addEventListener('transitionend', onTransitionEnd);
                finishTimer = window.setTimeout(() => {
                    el.removeEventListener('transitionend', onTransitionEnd);
                    finalizeReveal();
                }, delayMs + 820);
            };

            const rect = el.getBoundingClientRect();
            if (rect.top < window.innerHeight * 0.96) {
                window.requestAnimationFrame(triggerReveal);
                cleanup(() => {
                    if (finishTimer) {
                        window.clearTimeout(finishTimer);
                    }
                    finalizeReveal();
                });
                return;
            }

            const observer = new IntersectionObserver(
                (entries) => {
                    entries.forEach((entry) => {
                        if (entry.isIntersecting) {
                            triggerReveal();
                            observer.unobserve(el);
                        }
                    });
                },
                { threshold: 0.06, rootMargin: '0px 0px -28px 0px' }
            );

            observer.observe(el);

            cleanup(() => {
                observer.disconnect();
                if (finishTimer) {
                    window.clearTimeout(finishTimer);
                }
                finalizeReveal();
                el.classList.add('is-revealed');
            });
        });
    };

    if (window.Alpine) {
        attach(window.Alpine);
    } else {
        document.addEventListener('alpine:init', () => attach(window.Alpine), { once: true });
    }
}

/**
 * Inisialisasi parallax [data-depth], CTA magnetik, dan highlight peti MTART 3D.
 *
 * @param {{ root: HTMLElement, scene: { highlightMaterial: Function }, tier: 'low' | 'high' }} opts
 * @returns {{ destroy: () => void }}
 */
export function initDomDepth({ root, scene, tier }) {
    /** @type {Array<() => void>} */
    const cleanups = [];

    // 1. Parallax berlapis untuk elemen [data-depth="0.1..0.6"]
    const depthNodes = Array.from(root.querySelectorAll('[data-depth]')).filter(
        (el) => el instanceof HTMLElement
    );

    if (depthNodes.length > 0 && !isReducedOrOff()) {
        const multiplier = tier === 'high' ? 48 : 22;
        let rafPending = false;

        const updateParallax = () => {
            rafPending = false;
            if (isReducedOrOff()) {
                return;
            }

            const vh = Math.max(window.innerHeight, 1);
            const halfVh = vh * 0.5;

            depthNodes.forEach((el) => {
                const depth = Number(el.getAttribute('data-depth')) || 0;
                if (depth === 0) {
                    return;
                }

                const rect = el.getBoundingClientRect();
                if (rect.bottom < -120 || rect.top > vh + 120) {
                    return;
                }

                const centerOffset = (rect.top + rect.height * 0.5 - halfVh) / halfVh;
                const clamped = Math.max(-1.2, Math.min(1.2, centerOffset));
                const shiftY = -clamped * depth * multiplier;

                el.style.transform = `translate3d(0, ${shiftY.toFixed(2)}px, 0)`;
            });
        };

        const onScroll = () => {
            if (!rafPending) {
                rafPending = true;
                window.requestAnimationFrame(updateParallax);
            }
        };

        window.addEventListener('scroll', onScroll, { passive: true });
        window.requestAnimationFrame(updateParallax);

        cleanups.push(() => {
            window.removeEventListener('scroll', onScroll);
            depthNodes.forEach((el) => {
                el.style.transform = '';
            });
        });
    }

    // 2. CTA Magnetik (.immersive-magnetic) pada perangkat pointer halus
    const magneticNodes = Array.from(root.querySelectorAll('.immersive-magnetic')).filter(
        (el) => el instanceof HTMLElement
    );

    if (magneticNodes.length > 0 && !isCoarsePointer()) {
        magneticNodes.forEach((btn) => {
            const onMove = (event) => {
                if (isReducedOrOff()) {
                    return;
                }
                const rect = btn.getBoundingClientRect();
                const dx = ((event.clientX - (rect.left + rect.width / 2)) / (rect.width / 2)) * 6;
                const dy = ((event.clientY - (rect.top + rect.height / 2)) / (rect.height / 2)) * 6;
                btn.style.transform = `translate3d(${Math.max(-6, Math.min(6, dx)).toFixed(1)}px, ${Math.max(-6, Math.min(6, dy)).toFixed(1)}px, 0)`;
            };

            const onLeave = () => {
                btn.style.transform = '';
            };

            btn.addEventListener('pointermove', onMove, { passive: true });
            btn.addEventListener('pointerleave', onLeave, { passive: true });

            cleanups.push(() => {
                btn.removeEventListener('pointermove', onMove);
                btn.removeEventListener('pointerleave', onLeave);
                btn.style.transform = '';
            });
        });
    }

    // 3. Hover / fokus kartu MTART (#tipe-material) menyorot peti 3D yang sesuai
    const materialCards = Array.from(root.querySelectorAll('[data-material]')).filter(
        (el) => el instanceof HTMLElement
    );

    materialCards.forEach((card) => {
        const code = card.getAttribute('data-material');
        if (!code) {
            return;
        }

        const onActivate = () => {
            if (scene && typeof scene.highlightMaterial === 'function') {
                scene.highlightMaterial(code);
            }
            window.dispatchEvent(new CustomEvent('pkt-immersive:material', { detail: code }));
        };

        const onDeactivate = () => {
            if (scene && typeof scene.highlightMaterial === 'function') {
                scene.highlightMaterial(null);
            }
            window.dispatchEvent(new CustomEvent('pkt-immersive:material', { detail: null }));
        };

        card.addEventListener('pointerenter', onActivate, { passive: true });
        card.addEventListener('pointerleave', onDeactivate, { passive: true });
        card.addEventListener('focusin', onActivate);
        card.addEventListener('focusout', onDeactivate);

        cleanups.push(() => {
            card.removeEventListener('pointerenter', onActivate);
            card.removeEventListener('pointerleave', onDeactivate);
            card.removeEventListener('focusin', onActivate);
            card.removeEventListener('focusout', onDeactivate);
        });
    });

    return {
        destroy() {
            cleanups.forEach((fn) => {
                try {
                    fn();
                } catch {
                    // Abaikan error pembersihan
                }
            });
            cleanups.length = 0;
        },
    };
}
