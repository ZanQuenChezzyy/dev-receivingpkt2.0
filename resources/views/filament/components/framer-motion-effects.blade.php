<script>
    (function () {
        // =========================================================
        // 1. Apple 3D Parallax Tilt with Mouse Spotlight on Stats Cards
        // =========================================================
        function initStatsSpringPhysics() {
            if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
            if (window.matchMedia && !window.matchMedia('(pointer: fine)').matches) return;

            const cards = document.querySelectorAll('.fi-wi-stats-overview-stat');
            cards.forEach(card => {
                if (card.dataset.springInit) return;
                card.dataset.springInit = 'true';

                card.addEventListener('mousemove', (e) => {
                    const rect = card.getBoundingClientRect();
                    const x = e.clientX - rect.left;
                    const y = e.clientY - rect.top;
                    card.style.setProperty('--mouse-x', `${x}px`);
                    card.style.setProperty('--mouse-y', `${y}px`);

                    // Subtle Apple 3D Tilt
                    const centerX = rect.width / 2;
                    const centerY = rect.height / 2;
                    const rotateX = ((y - centerY) / centerY) * -4;
                    const rotateY = ((x - centerX) / centerX) * 4;

                    card.style.transform = `perspective(800px) rotateX(${rotateX.toFixed(2)}deg) rotateY(${rotateY.toFixed(2)}deg) translateY(-4px) scale(1.012)`;
                });

                card.addEventListener('mouseleave', () => {
                    card.style.transform = '';
                });
            });
        }

        // =========================================================
        // 2. Persistent Cache & Smart Counter (Only on First Load or Actual Value Change)
        // =========================================================
        window.__statValuesCache = window.__statValuesCache || {};
        window.__statPageLoaded = window.__statPageLoaded || false;

        function markPageLoaded() {
            if (window.__statPageLoaded) return;
            setTimeout(() => {
                window.__statPageLoaded = true;
                document.body.classList.add('stats-already-loaded');
            }, 1200);
        }

        function animateValue(container) {
            const numEl = container.querySelector('.fi-stat-num') || container;
            const statKey = numEl.dataset.statKey || container.closest('.fi-wi-stats-overview-stat')?.querySelector('.fi-wi-stats-overview-stat-label')?.textContent?.trim() || container.textContent.trim();
            if (!statKey) return;

            const originalText = numEl.textContent.trim();
            if (!originalText) return;

            let targetNum = numEl.dataset.rawValue ? parseFloat(numEl.dataset.rawValue) : null;
            let prefix = '';
            let suffix = '';

            if (targetNum === null || isNaN(targetNum)) {
                const match = originalText.match(/^([^\d]*)([\d.,]+)(.*)$/);
                if (!match) return;
                prefix = match[1];
                const numStr = match[2];
                suffix = match[3];
                targetNum = parseFloat(numStr.replace(/\./g, '').replace(/,/g, '.'));
            }

            if (isNaN(targetNum) || targetNum < 0) return;

            const prevVal = window.__statValuesCache[statKey];

            // Kasus 1: Pertama kali halaman dimuat (animate from 0)
            if (prevVal === undefined) {
                window.__statValuesCache[statKey] = targetNum;
                if (targetNum === 0) return;
                runCounter(numEl, 0, targetNum, prefix, suffix, originalText);
                return;
            }

            // Kasus 2: Livewire polling rutin (misal tiap 5 detik)
            // Jika nilainya SAMA PERSIS dengan sebelumnya, JANGAN MAINKAN ANIMASI
            if (prevVal === targetNum) {
                return;
            }

            // Kasus 3: Jika data di database BENAR-BENAR BERUBAH
            const oldVal = prevVal;
            window.__statValuesCache[statKey] = targetNum;
            runCounter(numEl, oldVal, targetNum, prefix, suffix, originalText);
        }

        function runCounter(el, fromVal, toVal, prefix, suffix, finalFormattedText) {
            if (el.dataset.animating === 'true') return;
            el.dataset.animating = 'true';

            const duration = 800;
            const startTime = performance.now();

            function formatNumber(val) {
                return Math.round(val).toLocaleString('id-ID');
            }

            function update(now) {
                const elapsed = now - startTime;
                const progress = Math.min(elapsed / duration, 1);
                const easeProgress = 1 - Math.pow(1 - progress, 3.2);
                const currentVal = fromVal + (toVal - fromVal) * easeProgress;

                el.textContent = `${prefix}${formatNumber(currentVal)}${suffix}`;

                if (progress < 1) {
                    requestAnimationFrame(update);
                } else {
                    el.textContent = finalFormattedText;
                    el.dataset.animating = 'false';
                }
            }

            requestAnimationFrame(update);
        }

        function initStatsCounter() {
            const values = document.querySelectorAll('.fi-wi-stats-overview-stat-value');
            values.forEach(v => animateValue(v));
        }

        // =========================================================
        // 3. Universal Modal Focus & Stacking Watchdog
        // =========================================================
        function updateModalActiveState() {
            const hasOpenModal = !!document.querySelector('.fi-modal.fi-modal-open, .fi-modal-open');
            document.body.classList.toggle('has-filament-modal-open', hasOpenModal);
            document.documentElement.classList.toggle('has-filament-modal-open', hasOpenModal);
        }

        const modalObserver = new MutationObserver(() => {
            updateModalActiveState();
        });

        if (document.body) {
            modalObserver.observe(document.body, {
                childList: true,
                subtree: true,
                attributes: true,
                attributeFilter: ['class']
            });
        }

        window.addEventListener('open-modal', () => setTimeout(updateModalActiveState, 20));
        window.addEventListener('close-modal', () => setTimeout(updateModalActiveState, 20));
        window.addEventListener('close-modal-quietly', () => setTimeout(updateModalActiveState, 20));

        // =========================================================
        // 4. Anti-Clipping Viewport-Fixed Positioning for Table Dropdowns
        //    Prevents .fi-dropdown-panel inside overflow-x:auto tables
        //    from being sliced off on bottom rows (Mobile & Desktop)
        // =========================================================
        const activeFixedPanels = new Set();
        let isRepositioningDropdowns = false;

        function resetFixedPanel(panel) {
            if (!panel) return;
            if (!panel.classList.contains('fi-dropdown-viewport-fixed') && !panel.dataset.pktLastPos) {
                activeFixedPanels.delete(panel);
                return;
            }
            isRepositioningDropdowns = true;
            try {
                panel.classList.remove('fi-dropdown-viewport-fixed');
                panel.style.removeProperty('position');
                panel.style.removeProperty('top');
                panel.style.removeProperty('left');
                panel.style.removeProperty('right');
                panel.style.removeProperty('bottom');
                panel.style.removeProperty('transform');
                panel.style.removeProperty('max-height');
                delete panel.dataset.pktLastPos;
                activeFixedPanels.delete(panel);
            } finally {
                isRepositioningDropdowns = false;
            }
        }

        function positionTableDropdownPanel(panel) {
            if (!panel || !panel.isConnected) {
                activeFixedPanels.delete(panel);
                return;
            }

            const isHidden = panel.style.display === 'none' || panel.hasAttribute('x-cloak') || window.getComputedStyle(panel).display === 'none';
            if (isHidden) {
                resetFixedPanel(panel);
                return;
            }

            const dropdown = panel.closest('.fi-dropdown');
            const trigger = dropdown ? dropdown.querySelector('.fi-dropdown-trigger') : null;
            if (!trigger) return;

            const triggerRect = trigger.getBoundingClientRect();
            const vw = window.innerWidth;
            const vh = window.innerHeight;
            const edgePad = 12;
            const gap = 8;

            // Jika trigger sudah tergulir keluar viewport, tutup panel agar tidak melayang di tempat kosong
            if (triggerRect.bottom < 0 || triggerRect.top > vh || triggerRect.right < 0 || triggerRect.left > vw) {
                resetFixedPanel(panel);
                return;
            }

            isRepositioningDropdowns = true;
            try {
                if (!panel.classList.contains('fi-dropdown-viewport-fixed')) {
                    panel.classList.add('fi-dropdown-viewport-fixed');
                }
                panel.style.setProperty('position', 'fixed', 'important');
                panel.style.setProperty('right', 'auto', 'important');
                panel.style.setProperty('bottom', 'auto', 'important');
                panel.style.setProperty('transform', 'none', 'important');

                const panelRect = panel.getBoundingClientRect();
                const panelW = Math.min(panelRect.width || 220, vw - edgePad * 2);
                const panelH = Math.min(panelRect.height || 200, Math.max(160, vh - 96));

                const spaceBelow = vh - triggerRect.bottom - edgePad;
                const spaceAbove = triggerRect.top - edgePad;

                let top;
                let availH;
                if (spaceBelow >= Math.min(panelH, 180) || spaceBelow >= spaceAbove) {
                    top = triggerRect.bottom + gap;
                    availH = Math.max(120, vh - top - edgePad);
                } else {
                    availH = Math.max(120, spaceAbove - gap);
                    const actualH = Math.min(panelH, availH);
                    top = Math.max(edgePad, triggerRect.top - actualH - gap);
                }

                // Sejajarkan ke tepi kanan tombol (cocok untuk kolom aksi di sisi kanan) lalu clamp agar aman di mobile
                let left = triggerRect.right - panelW;
                if (left < edgePad) {
                    left = Math.max(edgePad, triggerRect.left);
                }
                if (left + panelW > vw - edgePad) {
                    left = Math.max(edgePad, vw - panelW - edgePad);
                }

                const rTop = Math.round(top);
                const rLeft = Math.round(left);
                const rMaxH = Math.round(Math.min(384, availH));
                const posKey = `${rTop},${rLeft},${rMaxH}`;

                if (panel.dataset.pktLastPos !== posKey) {
                    panel.style.setProperty('top', `${rTop}px`, 'important');
                    panel.style.setProperty('left', `${rLeft}px`, 'important');
                    panel.style.setProperty('max-height', `${rMaxH}px`, 'important');
                    panel.dataset.pktLastPos = posKey;
                }

                activeFixedPanels.add(panel);
            } finally {
                isRepositioningDropdowns = false;
            }
        }

        function syncAllTableDropdowns() {
            if (isRepositioningDropdowns) return;
            const panels = document.querySelectorAll('.fi-ta-ctn .fi-dropdown-panel');
            panels.forEach((panel) => {
                const isVisible = panel.style.display !== 'none' && !panel.hasAttribute('x-cloak') && window.getComputedStyle(panel).display !== 'none';
                if (isVisible) {
                    positionTableDropdownPanel(panel);
                } else {
                    resetFixedPanel(panel);
                }
            });
        }

        if (!window.__pktTableDropdownWatcherInit) {
            window.__pktTableDropdownWatcherInit = true;

            const dropdownObserver = new MutationObserver((mutations) => {
                if (isRepositioningDropdowns) return;
                let needsSync = false;
                for (const m of mutations) {
                    if (m.target instanceof Element && m.target.classList.contains('fi-dropdown-panel') && m.target.closest('.fi-ta-ctn')) {
                        needsSync = true;
                        break;
                    }
                }
                if (needsSync) {
                    requestAnimationFrame(syncAllTableDropdowns);
                }
            });

            if (document.body) {
                dropdownObserver.observe(document.body, {
                    subtree: true,
                    attributes: true,
                    attributeFilter: ['style', 'class', 'x-cloak'],
                });
            }

            document.addEventListener('click', (e) => {
                if (e.target instanceof Element && e.target.closest('.fi-ta-ctn .fi-dropdown-trigger')) {
                    requestAnimationFrame(() => {
                        syncAllTableDropdowns();
                        setTimeout(syncAllTableDropdowns, 60);
                    });
                }
            }, true);

            document.addEventListener('livewire:navigated', () => {
                Array.from(activeFixedPanels).forEach((panel) => resetFixedPanel(panel));
                activeFixedPanels.clear();
            });

            const repositionActive = () => {
                if (activeFixedPanels.size === 0 || isRepositioningDropdowns) return;
                activeFixedPanels.forEach((panel) => positionTableDropdownPanel(panel));
            };

            window.addEventListener('scroll', repositionActive, { passive: true, capture: true });
            window.addEventListener('resize', repositionActive, { passive: true });
        }

        // =========================================================
        // 4B. Anti-Clipping Top-Layer & Viewport-Fixed Positioning for DatePicker Panels
        //     Promotes open .fi-fo-date-time-picker-panel into the browser Top Layer
        //     (popover="manual") so sibling fields, textareas, modal footers, and
        //     overflow containers can never clip or cover the calendar picker.
        // =========================================================
        const activeFixedDatePickers = new Set();
        let isRepositioningDatePickers = false;

        function hideDatePickerPopover(panel) {
            if (!panel) return;
            try {
                if (typeof panel.hidePopover === 'function' && panel.matches(':popover-open')) {
                    panel.hidePopover();
                }
            } catch (_) {
                // Ignore if element is detached or Popover API is unsupported
            }
            if (panel.hasAttribute('popover')) {
                panel.removeAttribute('popover');
            }
        }

        function resetDatePickerPanel(panel) {
            if (!panel) return;
            const hasPopover = panel.hasAttribute('popover');
            if (!panel.classList.contains('fi-datepicker-viewport-fixed') && !panel.dataset.pktDpPos && !hasPopover) {
                activeFixedDatePickers.delete(panel);
                return;
            }
            isRepositioningDatePickers = true;
            try {
                hideDatePickerPopover(panel);
                panel.classList.remove('fi-datepicker-viewport-fixed');
                panel.style.removeProperty('position');
                panel.style.removeProperty('inset');
                panel.style.removeProperty('margin');
                panel.style.removeProperty('top');
                panel.style.removeProperty('left');
                panel.style.removeProperty('right');
                panel.style.removeProperty('bottom');
                panel.style.removeProperty('transform');
                delete panel.dataset.pktDpPos;
                activeFixedDatePickers.delete(panel);
            } finally {
                isRepositioningDatePickers = false;
            }
        }

        function positionDatePickerPanel(panel) {
            if (!panel || !panel.isConnected) {
                hideDatePickerPopover(panel);
                activeFixedDatePickers.delete(panel);
                return;
            }

            const isHidden = panel.style.display === 'none' || panel.hasAttribute('x-cloak') || window.getComputedStyle(panel).display === 'none';
            if (isHidden) {
                resetDatePickerPanel(panel);
                return;
            }

            const picker = panel.closest('.fi-fo-date-time-picker');
            const trigger = picker || panel.parentElement?.querySelector('.fi-fo-date-time-picker-trigger');
            if (!trigger) return;

            const triggerRect = trigger.getBoundingClientRect();
            const vw = window.innerWidth;
            const vh = window.innerHeight;
            const edgePad = 12;
            const gap = 8;

            if (
                (triggerRect.width === 0 && triggerRect.height === 0) ||
                triggerRect.bottom < 0 ||
                triggerRect.top > vh ||
                triggerRect.right < 0 ||
                triggerRect.left > vw
            ) {
                resetDatePickerPanel(panel);
                return;
            }

            isRepositioningDatePickers = true;
            try {
                if (!panel.classList.contains('fi-datepicker-viewport-fixed')) {
                    panel.classList.add('fi-datepicker-viewport-fixed');
                }

                if (typeof panel.showPopover === 'function') {
                    if (panel.getAttribute('popover') !== 'manual') {
                        panel.setAttribute('popover', 'manual');
                    }
                    try {
                        if (!panel.matches(':popover-open')) {
                            panel.showPopover();
                        }
                    } catch (_) {
                        // Fallback to fixed z-index + ancestor stacking lift
                    }
                }

                panel.style.setProperty('position', 'fixed', 'important');
                panel.style.setProperty('inset', 'auto', 'important');
                panel.style.setProperty('margin', '0', 'important');
                panel.style.setProperty('right', 'auto', 'important');
                panel.style.setProperty('bottom', 'auto', 'important');
                panel.style.setProperty('transform', 'none', 'important');

                const panelRect = panel.getBoundingClientRect();
                const panelW = Math.min(Math.max(panelRect.width || 304, 260), vw - edgePad * 2);
                const panelH = Math.min(Math.max(panelRect.height || 310, 240), vh - edgePad * 2);

                const spaceBelow = vh - triggerRect.bottom - edgePad;
                const spaceAbove = triggerRect.top - edgePad;

                let top;
                if (spaceBelow >= panelH + gap) {
                    top = triggerRect.bottom + gap;
                } else if (spaceAbove >= panelH + gap) {
                    top = triggerRect.top - panelH - gap;
                } else if (spaceBelow >= spaceAbove) {
                    top = Math.max(edgePad, Math.min(triggerRect.bottom + gap, vh - panelH - edgePad));
                } else {
                    top = Math.max(edgePad, triggerRect.top - panelH - gap);
                }

                let left;
                if (vw < 640) {
                    left = Math.max(edgePad, Math.round((vw - panelW) / 2));
                } else {
                    left = triggerRect.left;
                    if (left + panelW > vw - edgePad) {
                        left = Math.max(edgePad, vw - panelW - edgePad);
                    }
                    if (left < edgePad) {
                        left = edgePad;
                    }
                }

                const rTop = Math.round(top);
                const rLeft = Math.round(left);
                const posKey = `${rTop},${rLeft}`;

                if (
                    panel.dataset.pktDpPos !== posKey ||
                    panel.style.top !== `${rTop}px` ||
                    panel.style.left !== `${rLeft}px`
                ) {
                    panel.style.setProperty('top', `${rTop}px`, 'important');
                    panel.style.setProperty('left', `${rLeft}px`, 'important');
                    panel.dataset.pktDpPos = posKey;
                }

                activeFixedDatePickers.add(panel);
            } finally {
                isRepositioningDatePickers = false;
            }
        }

        function resetAllDatePickerPanels() {
            Array.from(activeFixedDatePickers).forEach((panel) => resetDatePickerPanel(panel));
            activeFixedDatePickers.clear();
        }

        function syncAllDatePickerPanels() {
            if (isRepositioningDatePickers) return;
            const panels = document.querySelectorAll('.fi-fo-date-time-picker-panel');
            panels.forEach((panel) => {
                const isVisible = panel.style.display !== 'none' && !panel.hasAttribute('x-cloak') && window.getComputedStyle(panel).display !== 'none';
                if (isVisible) {
                    positionDatePickerPanel(panel);
                } else {
                    resetDatePickerPanel(panel);
                }
            });
        }

        if (!window.__pktDatePickerWatcherInit) {
            window.__pktDatePickerWatcherInit = true;

            const datePickerObserver = new MutationObserver((mutations) => {
                if (isRepositioningDatePickers) return;
                const mutatedPanels = new Set();
                for (const m of mutations) {
                    if (m.target instanceof Element && m.target.classList.contains('fi-fo-date-time-picker-panel')) {
                        mutatedPanels.add(m.target);
                    }
                }
                if (mutatedPanels.size > 0) {
                    mutatedPanels.forEach((panel) => positionDatePickerPanel(panel));
                    requestAnimationFrame(syncAllDatePickerPanels);
                }
            });

            if (document.body) {
                datePickerObserver.observe(document.body, {
                    subtree: true,
                    attributes: true,
                    attributeFilter: ['style', 'class', 'x-cloak'],
                });
            }

            document.addEventListener('click', (e) => {
                if (e.target instanceof Element && e.target.closest('.fi-fo-date-time-picker-trigger')) {
                    requestAnimationFrame(() => {
                        syncAllDatePickerPanels();
                        setTimeout(syncAllDatePickerPanels, 50);
                    });
                }
            }, true);

            window.addEventListener('close-modal', resetAllDatePickerPanels);
            window.addEventListener('close-modal-quietly', resetAllDatePickerPanels);

            document.addEventListener('livewire:navigated', resetAllDatePickerPanels);

            const repositionActiveDatePickers = () => {
                if (activeFixedDatePickers.size === 0 || isRepositioningDatePickers) return;
                activeFixedDatePickers.forEach((panel) => positionDatePickerPanel(panel));
            };

            window.addEventListener('scroll', repositionActiveDatePickers, { passive: true, capture: true });
            window.addEventListener('resize', repositionActiveDatePickers, { passive: true });
        }

        // =========================================================
        // 5. Framer-Motion-Style Interactive Navigation Physics
        //    - Shared-layout sliding hover pill (layoutId) on Topbar
        //    - Magnetic spring pull on Left Icon Rail
        //    - Tactile spring tap & staggered pop-in on Mobile Bottom Nav & Mega Menu
        // =========================================================
        function initNavigationMotion() {
            const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            if (prefersReducedMotion) return;

            const isFinePointer = window.matchMedia && window.matchMedia('(pointer: fine)').matches;

            // 5A. Topbar Mega Menu: Shared-Layout Sliding Hover Pill (layoutId)
            const megaNav = document.querySelector('.pkt-mega-nav');
            if (megaNav && !megaNav.dataset.navMotionInit) {
                megaNav.dataset.navMotionInit = 'true';
                megaNav.style.position = 'relative';

                let indicator = megaNav.querySelector('.pkt-nav-hover-indicator');
                if (!indicator) {
                    indicator = document.createElement('span');
                    indicator.className = 'pkt-nav-hover-indicator';
                    indicator.setAttribute('aria-hidden', 'true');
                    megaNav.prepend(indicator);
                }

                const hideIndicator = () => {
                    indicator.classList.remove('pkt-nav-hover-indicator-visible');
                };

                const moveIndicatorTo = (pill) => {
                    if (!pill || !megaNav.isConnected) return;

                    // Jangan tampilkan ghost indicator di belakang pill yang sudah aktif (oranye) atau sedang terbuka
                    if (pill.classList.contains('pkt-nav-pill-active') || pill.classList.contains('pkt-nav-pill-open')) {
                        hideIndicator();
                        return;
                    }

                    // Hitung posisi relatif terhadap megaNav menggunakan offset agar kebal terhadap transform scale() saat klik
                    let left = 0;
                    let top = 0;
                    let node = pill;
                    while (node && node !== megaNav) {
                        left += node.offsetLeft || 0;
                        top += node.offsetTop || 0;
                        node = node.offsetParent;
                    }

                    indicator.style.width = `${pill.offsetWidth}px`;
                    indicator.style.height = `${pill.offsetHeight}px`;
                    indicator.style.transform = `translate3d(${left}px, ${top}px, 0)`;
                    indicator.classList.add('pkt-nav-hover-indicator-visible');
                };

                if (isFinePointer) {
                    megaNav.querySelectorAll('.pkt-nav-pill').forEach((pill) => {
                        pill.addEventListener('mouseenter', () => moveIndicatorTo(pill));
                        pill.addEventListener('focus', () => moveIndicatorTo(pill));
                        pill.addEventListener('click', hideIndicator);
                    });

                    megaNav.addEventListener('mouseleave', hideIndicator);
                }
            }

            // 5B. Stagger Indices for Mega Menu Items & Mobile Shortcut Tiles
            document.querySelectorAll('.pkt-mega-panel').forEach((panel) => {
                panel.querySelectorAll('.pkt-mega-item').forEach((item, idx) => {
                    item.style.setProperty('--pkt-stagger', String(Math.min(idx, 10)));
                });
            });

            document.querySelectorAll('.pkt-mobile-shortcuts-sheet .pkt-shortcut-tile').forEach((tile, idx) => {
                tile.style.setProperty('--pkt-stagger', String(Math.min(idx, 12)));
            });

            // 5C. Magnetic Spring Pull on Left Icon Rail Buttons (Desktop Fine Pointer)
            if (isFinePointer) {
                document.querySelectorAll('.pkt-rail-btn').forEach((btn) => {
                    if (btn.dataset.magneticInit) return;
                    btn.dataset.magneticInit = 'true';

                    btn.addEventListener('mousemove', (e) => {
                        const rect = btn.getBoundingClientRect();
                        const dx = ((e.clientX - (rect.left + rect.width / 2)) / (rect.width / 2)) * 3.5;
                        const dy = ((e.clientY - (rect.top + rect.height / 2)) / (rect.height / 2)) * 3.5;
                        btn.style.setProperty('--pkt-mag-x', `${dx.toFixed(2)}px`);
                        btn.style.setProperty('--pkt-mag-y', `${dy.toFixed(2)}px`);
                    });

                    btn.addEventListener('mouseleave', () => {
                        btn.style.setProperty('--pkt-mag-x', '0px');
                        btn.style.setProperty('--pkt-mag-y', '0px');
                    });
                });
            }

            // 5D. Universal Spring Tap Feedback (Desktop & Touch Mobile)
            if (!window.__pktNavTapSpringInit) {
                window.__pktNavTapSpringInit = true;

                const springSelector = '.pkt-nav-pill, .pkt-rail-btn, .pkt-dock-slot, .pkt-dock-center-fab, .pkt-shortcut-tile, .pkt-mega-item, .pkt-mobile-search-toggle';

                document.addEventListener('pointerdown', (e) => {
                    if (!(e.target instanceof Element)) return;
                    const target = e.target.closest(springSelector);
                    if (!target) return;

                    target.classList.remove('pkt-spring-bounce');
                    target.classList.add('pkt-spring-pressed');
                }, { passive: true });

                const releaseSpring = (e) => {
                    document.querySelectorAll('.pkt-spring-pressed').forEach((el) => {
                        el.classList.remove('pkt-spring-pressed');
                        el.classList.add('pkt-spring-bounce');
                        window.setTimeout(() => el.classList.remove('pkt-spring-bounce'), 360);
                    });
                };

                document.addEventListener('pointerup', releaseSpring, { passive: true });
                document.addEventListener('pointercancel', releaseSpring, { passive: true });
            }
        }

        // =========================================================
        // 6. Global Capture-Phase Click Handler for User Badges
        //    Routes clicks on any .pkt-member-badge-trigger (across all
        //    tables & relation managers) to /admin/member-profile/{id}
        //    before parent table row <a> or Livewire handlers fire.
        // =========================================================
        if (!window.__pktMemberBadgeClickInit) {
            window.__pktMemberBadgeClickInit = true;

            const memberProfileBaseUrl = @js(rtrim(url('/admin/member-profile'), '/'));

            const resolveMemberProfileUrl = (el) => {
                if (!(el instanceof Element)) return null;
                const trigger = el.closest('.pkt-member-badge-trigger');
                if (!trigger) return null;

                const classAttr = typeof trigger.className === 'string'
                    ? trigger.className
                    : (trigger.getAttribute('class') || '');
                const match = classAttr.match(/\bpkt-member-uid-(\d+)\b/);
                if (!match) return null;

                return `${memberProfileBaseUrl}/${match[1]}`;
            };

            document.addEventListener('click', (e) => {
                if (!(e.target instanceof Element)) return;
                const url = resolveMemberProfileUrl(e.target);
                if (!url) return;

                e.preventDefault();
                e.stopPropagation();
                e.stopImmediatePropagation();

                if (e.ctrlKey || e.metaKey || e.shiftKey) {
                    window.open(url, '_blank');
                } else if (window.Livewire && typeof window.Livewire.navigate === 'function') {
                    window.Livewire.navigate(url);
                } else {
                    window.location.href = url;
                }
            }, true);

            document.addEventListener('auxclick', (e) => {
                if (e.button !== 1 || !(e.target instanceof Element)) return;
                const url = resolveMemberProfileUrl(e.target);
                if (!url) return;

                e.preventDefault();
                e.stopPropagation();
                e.stopImmediatePropagation();
                window.open(url, '_blank');
            }, true);
        }

        // =========================================================
        // 7. GSAP Smooth UI Motion (Notifications Drawer + User Menu)
        //    & Live Topbar Profile Avatar / Badge Sync Without Refresh
        // =========================================================
        const prefersReducedMotionGsap = () =>
            Boolean(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);

        function animateNotificationsDrawer(modal) {
            if (!modal || prefersReducedMotionGsap()) return;
            const g = window.gsap;
            if (!g) return;

            const overlay = modal.querySelector('.fi-modal-close-overlay');
            const win = modal.querySelector('.fi-modal-window');
            if (!win) return;

            const items = win.querySelectorAll('.pkt-no-item, .pkt-no-empty-card');

            if (overlay) {
                g.killTweensOf(overlay);
                g.fromTo(
                    overlay,
                    { opacity: 0 },
                    { opacity: 1, duration: 0.28, ease: 'power2.out', overwrite: true, clearProps: 'opacity' }
                );
            }

            g.killTweensOf(win);
            g.fromTo(
                win,
                { x: 52, opacity: 0, scale: 0.985 },
                {
                    x: 0,
                    opacity: 1,
                    scale: 1,
                    duration: 0.42,
                    ease: 'power3.out',
                    overwrite: true,
                    clearProps: 'transform,opacity',
                }
            );

            if (items.length > 0) {
                g.killTweensOf(items);
                g.fromTo(
                    items,
                    { y: 16, opacity: 0 },
                    {
                        y: 0,
                        opacity: 1,
                        duration: 0.34,
                        stagger: 0.045,
                        delay: 0.08,
                        ease: 'power3.out',
                        overwrite: true,
                        clearProps: 'transform,opacity',
                    }
                );
            }
        }

        function animateUserMenuPanel(panel) {
            if (!panel || prefersReducedMotionGsap()) return;
            const g = window.gsap;
            if (!g) return;

            const hero = panel.querySelector('[data-pkt-user-menu-hero]');
            const menuItems = panel.querySelectorAll('.fi-dropdown-list-item, .fi-theme-switcher');

            g.killTweensOf(panel);
            g.fromTo(
                panel,
                { opacity: 0, y: -12, scale: 0.92, transformOrigin: 'top right' },
                {
                    opacity: 1,
                    y: 0,
                    scale: 1,
                    duration: 0.38,
                    ease: 'power3.out',
                    overwrite: true,
                    clearProps: 'transform,opacity',
                }
            );

            if (hero) {
                g.killTweensOf(hero);
                g.fromTo(
                    hero,
                    { opacity: 0, y: -6 },
                    {
                        opacity: 1,
                        y: 0,
                        duration: 0.3,
                        ease: 'power2.out',
                        overwrite: true,
                        clearProps: 'transform,opacity',
                    }
                );
            }

            if (menuItems.length > 0) {
                g.killTweensOf(menuItems);
                g.fromTo(
                    menuItems,
                    { opacity: 0, y: 8 },
                    {
                        opacity: 1,
                        y: 0,
                        duration: 0.28,
                        stagger: 0.032,
                        delay: 0.05,
                        ease: 'power2.out',
                        overwrite: true,
                        clearProps: 'transform,opacity',
                    }
                );
            }
        }

        function syncGsapOverlays() {
            // 7A. Notifications Slide-Over Drawer
            const notifModals = document.querySelectorAll('.pkt-notifications-modal, .fi-no-database .fi-modal');
            notifModals.forEach((modal) => {
                const isOpen = modal.classList.contains('fi-modal-open');
                if (isOpen && modal.dataset.pktGsapOpen !== '1') {
                    modal.dataset.pktGsapOpen = '1';
                    requestAnimationFrame(() => animateNotificationsDrawer(modal));
                } else if (!isOpen && modal.dataset.pktGsapOpen === '1') {
                    delete modal.dataset.pktGsapOpen;
                }
            });

            // 7B. User Menu Teleported Dropdown Panel
            document.querySelectorAll('.fi-dropdown-panel').forEach((panel) => {
                if (!panel.querySelector('[data-pkt-user-menu-hero]')) return;

                const isVisible =
                    panel.style.display !== 'none' &&
                    !panel.hasAttribute('x-cloak') &&
                    window.getComputedStyle(panel).display !== 'none';

                if (isVisible && panel.dataset.pktUserMenuOpen !== '1') {
                    panel.dataset.pktUserMenuOpen = '1';
                    requestAnimationFrame(() => animateUserMenuPanel(panel));
                } else if (!isVisible && panel.dataset.pktUserMenuOpen === '1') {
                    delete panel.dataset.pktUserMenuOpen;
                }
            });
        }

        if (!window.__pktGsapOverlayWatcherInit) {
            window.__pktGsapOverlayWatcherInit = true;

            const gsapOverlayObserver = new MutationObserver((mutations) => {
                let shouldCheck = false;
                for (const m of mutations) {
                    if (!(m.target instanceof Element)) continue;
                    if (
                        m.target.classList.contains('fi-dropdown-panel') ||
                        m.target.classList.contains('pkt-notifications-modal') ||
                        m.target.classList.contains('fi-modal') ||
                        m.target.closest('.pkt-notifications-modal')
                    ) {
                        shouldCheck = true;
                        break;
                    }
                }
                if (shouldCheck) {
                    syncGsapOverlays();
                }
            });

            if (document.body) {
                gsapOverlayObserver.observe(document.body, {
                    subtree: true,
                    attributes: true,
                    attributeFilter: ['class', 'style', 'x-cloak'],
                });
            }

            // Tactile GSAP bounce on clicking top-right profile photo
            document.addEventListener('pointerdown', (e) => {
                if (!(e.target instanceof Element) || prefersReducedMotionGsap()) return;
                const trigger = e.target.closest('.fi-user-menu-trigger');
                if (!trigger || !window.gsap) return;

                window.gsap.fromTo(
                    trigger,
                    { scale: 0.9 },
                    { scale: 1, duration: 0.36, ease: 'back.out(2.4)', overwrite: 'auto', clearProps: 'transform' }
                );
            }, { passive: true });

            document.addEventListener('click', (e) => {
                if (!(e.target instanceof Element)) return;
                if (e.target.closest('.fi-user-menu-trigger') || e.target.closest('.fi-topbar-database-notifications-btn')) {
                    requestAnimationFrame(() => {
                        syncGsapOverlays();
                        setTimeout(syncGsapOverlays, 45);
                    });
                }
            }, true);

            window.addEventListener('open-modal', (e) => {
                if (e.detail && e.detail.id === 'database-notifications') {
                    requestAnimationFrame(() => {
                        syncGsapOverlays();
                        setTimeout(syncGsapOverlays, 40);
                    });
                }
            });
        }

        // 7C. Instant Topbar Profile Avatar & User Menu Sync on Badge/Profile Save
        if (!window.__pktProfileBadgeSyncInit) {
            window.__pktProfileBadgeSyncInit = true;

            window.addEventListener('pkt-profile-badge-updated', (event) => {
                const detail = event?.detail;
                const payload = detail?.payload
                    ?? (Array.isArray(detail) ? detail[0]?.payload : null)
                    ?? detail;

                if (!payload || typeof payload !== 'object') return;

                if (typeof payload.trigger_avatar_html === 'string') {
                    document.querySelectorAll('[data-pkt-topbar-avatar-slot]').forEach((slot) => {
                        slot.innerHTML = payload.trigger_avatar_html;
                    });
                }

                document.querySelectorAll('.fi-user-menu-trigger').forEach((btn) => {
                    btn.classList.toggle('pkt-dev-avatar-trigger', Boolean(payload.has_animated_dev_ring));

                    if (window.gsap && !prefersReducedMotionGsap()) {
                        window.gsap.killTweensOf(btn);
                        window.gsap.fromTo(
                            btn,
                            { scale: 0.76 },
                            { scale: 1, duration: 0.55, ease: 'elastic.out(1, 0.55)', clearProps: 'transform' }
                        );
                    }
                });

                if (typeof payload.menu_hero_avatar_html === 'string') {
                    document.querySelectorAll('[data-pkt-menu-hero-avatar-slot]').forEach((slot) => {
                        slot.innerHTML = payload.menu_hero_avatar_html;
                    });
                }

                if (typeof payload.menu_roles_html === 'string') {
                    document.querySelectorAll('[data-pkt-menu-roles-slot]').forEach((slot) => {
                        slot.innerHTML = payload.menu_roles_html;
                    });
                }

                if (typeof payload.menu_cover_html === 'string') {
                    document.querySelectorAll('[data-pkt-menu-cover-slot]').forEach((slot) => {
                        slot.innerHTML = payload.menu_cover_html;
                    });
                }

                if (typeof payload.name === 'string' && payload.name.trim() !== '') {
                    document.querySelectorAll('[data-pkt-menu-name]').forEach((el) => {
                        el.textContent = payload.name;
                    });
                }

                if (typeof payload.npk === 'string') {
                    document.querySelectorAll('[data-pkt-menu-npk]').forEach((el) => {
                        if (payload.npk.trim() !== '') {
                            el.textContent = `NPK ${payload.npk.trim()}`;
                            el.classList.remove('hidden');
                        } else {
                            el.textContent = '';
                            el.classList.add('hidden');
                        }
                    });
                }
            });
        }

        function runAll() {
            initStatsSpringPhysics();
            initStatsCounter();
            updateModalActiveState();
            initNavigationMotion();
            markPageLoaded();
        }

        // Lifecycle Attachments
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', runAll);
        } else {
            runAll();
        }

        document.addEventListener('livewire:navigated', () => {
            window.scrollTo({ top: 0, left: 0, behavior: 'instant' });
            window.__statPageLoaded = false;
            document.body.classList.remove('stats-already-loaded');
            setTimeout(runAll, 60);
        });

        document.addEventListener('livewire:init', () => {
            if (window.Livewire && window.Livewire.hook) {
                window.Livewire.hook('morph.updated', () => {
                    setTimeout(runAll, 60);
                });
            }
        });

        // Periodic check for stats cards rendered dynamically
        let checkCount = 0;
        const interval = setInterval(() => {
            runAll();
            checkCount++;
            if (checkCount > 10) clearInterval(interval);
        }, 300);
    })();
</script>
