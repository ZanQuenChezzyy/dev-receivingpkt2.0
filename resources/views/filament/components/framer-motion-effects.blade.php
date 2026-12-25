<script>
    (function initPktLiquidGlassCharts() {
        const parseColorToRgba = (color, alpha) => {
            if (!color || typeof color !== 'string') {
                return `rgba(0, 84, 166, ${alpha})`;
            }
            const trimmed = color.trim();
            const rgbaMatch = trimmed.match(/^rgba?\(\s*([\d.]+)\s*,\s*([\d.]+)\s*,\s*([\d.]+)(?:\s*,\s*([\d.]+))?\s*\)$/i);
            if (rgbaMatch) {
                return `rgba(${rgbaMatch[1]}, ${rgbaMatch[2]}, ${rgbaMatch[3]}, ${alpha})`;
            }
            const hexMatch = trimmed.match(/^#([0-9a-f]{3}|[0-9a-f]{6})$/i);
            if (hexMatch) {
                let hex = hexMatch[1];
                if (hex.length === 3) {
                    hex = hex.split('').map((c) => c + c).join('');
                }
                const num = parseInt(hex, 16);
                const r = (num >> 16) & 255;
                const g = (num >> 8) & 255;
                const b = num & 255;
                return `rgba(${r}, ${g}, ${b}, ${alpha})`;
            }
            return trimmed;
        };

        const formatIdNumber = (val, maxDecimals = 2) => {
            const num = Number(val);
            if (!Number.isFinite(num)) {
                return String(val ?? '-');
            }
            return num.toLocaleString('id-ID', { maximumFractionDigits: maxDecimals });
        };

        const resolveDatasetUnit = (unit, label) => {
            if (unit) {
                return unit;
            }
            const lower = String(label || '').toLowerCase();
            if (lower.includes('%') || lower.includes('persen')) return '%';
            if (lower.includes('hari')) return 'hari';
            if (lower.includes('miliar') || lower.includes('(rp m)')) return 'M';
            if (lower.includes('juta')) return 'Jt';
            if (lower.includes('ton')) return 'ton';
            if (lower.includes('lembar') || lower.includes('lbr')) return 'lbr';
            if (lower.includes('item') || lower.includes('sku')) return 'item';
            return '';
        };

        const formatCompactValue = (val, unit) => {
            const num = Number(val);
            if (!Number.isFinite(num)) return '';
            const abs = Math.abs(num);
            if (abs >= 1_000_000_000) {
                return formatIdNumber(num / 1_000_000_000, 1) + ' M';
            }
            if (abs >= 1_000_000) {
                return formatIdNumber(num / 1_000_000, 1) + ' Jt';
            }
            if (unit === '%') {
                return formatIdNumber(num, 1) + '%';
            }
            return formatIdNumber(num, abs >= 100 ? 0 : 1);
        };

        const isDarkMode = () => document.documentElement.classList.contains('dark');

        // External Liquid Glass Tooltip Handler
        window.pktGlassTooltipHandler = function (context) {
            const { chart, tooltip } = context;
            const canvas = chart && chart.canvas ? chart.canvas : null;
            if (!canvas) {
                return;
            }
            const host = canvas.closest('.pkt-chart-glass-stage') || canvas.parentElement;
            if (!host) {
                return;
            }

            let tooltipEl = host.querySelector('.pkt-chart-glass-tooltip');
            if (!tooltipEl) {
                tooltipEl = document.createElement('div');
                tooltipEl.className = 'pkt-chart-glass-tooltip';
                tooltipEl.setAttribute('aria-hidden', 'true');
                host.appendChild(tooltipEl);
            }

            if (!tooltip || tooltip.opacity === 0 || !tooltip.dataPoints || tooltip.dataPoints.length === 0) {
                tooltipEl.classList.remove('is-visible');
                return;
            }

            const chartType = chart.config.type;
            const isCircular = ['doughnut', 'pie', 'polarArea'].includes(chartType);
            const isHorizontal = chart.options && chart.options.indexAxis === 'y';
            const unitAttr = (canvas.closest('[data-chart-unit]')?.getAttribute('data-chart-unit') || '').trim();

            const titleText = (tooltip.title && tooltip.title.length > 0)
                ? tooltip.title.join(' • ')
                : (tooltip.dataPoints[0]?.label || '');

            let rowsHtml = '';
            let targetVal = null;
            let actualVal = null;
            let sumVal = 0;

            tooltip.dataPoints.forEach((dp) => {
                const ds = dp.dataset || {};
                const dsLabel = ds.label || dp.label || 'Nilai';
                const rawVal = isCircular
                    ? dp.parsed
                    : (isHorizontal ? dp.parsed.x : dp.parsed.y);
                const numericVal = Number(rawVal) || 0;
                sumVal += numericVal;

                const lowerLabel = String(dsLabel).toLowerCase();
                if (lowerLabel.includes('target')) {
                    targetVal = numericVal;
                } else if (actualVal === null) {
                    actualVal = numericVal;
                }

                const unitSuffix = resolveDatasetUnit(unitAttr, dsLabel);
                const formattedSuffix = unitSuffix === '%' ? '%' : (unitSuffix ? ' ' + unitSuffix : '');

                let valueStr = formatIdNumber(numericVal, 2) + formattedSuffix;
                if (isCircular && Array.isArray(ds.data)) {
                    const total = ds.data.reduce((acc, v) => acc + (Number(v) || 0), 0);
                    const pct = total > 0 ? (numericVal / total) * 100 : 0;
                    valueStr = `${formatIdNumber(numericVal, 0)}${formattedSuffix} (${formatIdNumber(pct, 1)}%)`;
                }

                const colorCandidate = Array.isArray(ds.backgroundColor)
                    ? ds.backgroundColor[dp.dataIndex]
                    : (dp.element?.options?.backgroundColor || ds.borderColor || ds.backgroundColor || '#0054A6');
                const swatchColor = typeof colorCandidate === 'string'
                    ? colorCandidate
                    : (ds.borderColor && typeof ds.borderColor === 'string' ? ds.borderColor : '#0054A6');

                rowsHtml += `
                    <div class="pkt-chart-tt-row">
                        <span class="pkt-chart-tt-label">
                            <span class="pkt-chart-tt-swatch" style="background:${swatchColor}; box-shadow:0 0 8px ${parseColorToRgba(swatchColor, 0.7)};"></span>
                            <span>${String(dsLabel).replace(/</g, '&lt;')}</span>
                        </span>
                        <span class="pkt-chart-tt-val">${valueStr}</span>
                    </div>
                `;
            });

            let footerHtml = '';
            if (!isCircular && tooltip.dataPoints.length >= 2) {
                const suffixUnit = unitAttr === '%' ? '%' : (unitAttr ? ' ' + unitAttr : '');
                if (targetVal !== null && targetVal > 0 && actualVal !== null) {
                    const ratio = (actualVal / targetVal) * 100;
                    footerHtml = `<div class="pkt-chart-tt-footer"><span>Capaian vs Target</span><span>${formatIdNumber(ratio, 1)}%</span></div>`;
                } else {
                    footerHtml = `<div class="pkt-chart-tt-footer"><span>Total</span><span>${formatIdNumber(sumVal, 2)}${suffixUnit}</span></div>`;
                }
            }

            tooltipEl.innerHTML = `
                <div class="pkt-chart-tt-title">${String(titleText).replace(/</g, '&lt;')}</div>
                <div class="pkt-chart-tt-body">${rowsHtml}</div>
                ${footerHtml}
            `;

            tooltipEl.classList.add('is-visible');

            const canvasRect = canvas.getBoundingClientRect();
            const hostRect = host.getBoundingClientRect();
            const tipWidth = tooltipEl.offsetWidth || 190;
            const tipHeight = tooltipEl.offsetHeight || 72;

            let left = (canvasRect.left - hostRect.left) + tooltip.caretX;
            let top = (canvasRect.top - hostRect.top) + tooltip.caretY - tipHeight - 14;

            // Keep horizontally inside the glass stage
            const minLeft = 10;
            const maxLeft = Math.max(minLeft, host.clientWidth - tipWidth - 10);
            left = Math.min(maxLeft, Math.max(minLeft, left - tipWidth / 2));

            // Flip below caret if near the top edge
            if (top < 8) {
                top = Math.min(
                    Math.max(8, host.clientHeight - tipHeight - 8),
                    (canvasRect.top - hostRect.top) + tooltip.caretY + 14,
                );
            }

            tooltipEl.style.transform = `translate3d(${Math.round(left)}px, ${Math.round(top)}px, 0)`;
        };

        // Custom Liquid Glass Chart.js Plugin
        const pktLiquidGlassPlugin = {
            id: 'pktLiquidGlass',
            beforeDatasetsDraw(chart) {
                const { ctx, chartArea, data, config, options } = chart;
                if (!chartArea) {
                    return;
                }
                const dark = isDarkMode();
                const type = config.type;
                const isHorizontal = options && options.indexAxis === 'y';
                const isCircular = ['doughnut', 'pie', 'polarArea'].includes(type);

                // 1. Apply luminous gradients to bars & solid lines (once per layout size / theme)
                const gradKey = `${Math.round(chartArea.width)}x${Math.round(chartArea.height)}:${dark ? 'd' : 'l'}`;
                if (chart.$pktGradKey !== gradKey) {
                    chart.$pktGradKey = gradKey;
                    (data.datasets || []).forEach((ds) => {
                        const dsType = ds.type || type;
                        if (dsType === 'bar') {
                            if (!ds.$pktOrigBg) {
                                ds.$pktOrigBg = Array.isArray(ds.backgroundColor)
                                    ? ds.backgroundColor.slice()
                                    : ds.backgroundColor;
                            }
                            const orig = ds.$pktOrigBg;
                            const makeBarGrad = (col) => {
                                if (typeof col !== 'string') return col;
                                const g = isHorizontal
                                    ? ctx.createLinearGradient(chartArea.left, 0, chartArea.right, 0)
                                    : ctx.createLinearGradient(0, chartArea.top, 0, chartArea.bottom);
                                if (isHorizontal) {
                                    g.addColorStop(0, parseColorToRgba(col, dark ? 0.58 : 0.65));
                                    g.addColorStop(1, parseColorToRgba(col, dark ? 0.96 : 0.94));
                                } else {
                                    g.addColorStop(0, parseColorToRgba(col, dark ? 0.98 : 0.96));
                                    g.addColorStop(0.68, parseColorToRgba(col, dark ? 0.80 : 0.78));
                                    g.addColorStop(1, parseColorToRgba(col, dark ? 0.42 : 0.50));
                                }
                                return g;
                            };
                            ds.backgroundColor = Array.isArray(orig) ? orig.map(makeBarGrad) : makeBarGrad(orig);
                            ds.borderColor = Array.isArray(orig)
                                ? orig.map((c) => parseColorToRgba(c, dark ? 0.85 : 0.55))
                                : parseColorToRgba(orig, dark ? 0.85 : 0.55);
                            ds.borderWidth = 1.5;
                            ds.hoverBorderWidth = 2.5;
                            ds.hoverBorderColor = dark ? 'rgba(255, 255, 255, 0.92)' : 'rgba(15, 23, 42, 0.65)';
                        } else if (dsType === 'line' && !(Array.isArray(ds.borderDash) && ds.borderDash.length > 0)) {
                            const lineColor = typeof ds.borderColor === 'string' ? ds.borderColor : '#0054A6';
                            if (ds.fill !== false || (data.datasets || []).length <= 3) {
                                const areaGrad = ctx.createLinearGradient(0, chartArea.top, 0, chartArea.bottom);
                                areaGrad.addColorStop(0, parseColorToRgba(lineColor, dark ? 0.28 : 0.22));
                                areaGrad.addColorStop(1, parseColorToRgba(lineColor, 0.01));
                                ds.backgroundColor = areaGrad;
                                ds.fill = true;
                            }
                        }
                    });
                }

                // 2. Draw subtle Liquid Glass hover spotlight band & dashed guide line
                if (!isCircular && chart.tooltip && chart.tooltip.opacity > 0 && chart.tooltip.dataPoints && chart.tooltip.dataPoints.length > 0) {
                    const first = chart.tooltip.dataPoints[0];
                    const scale = isHorizontal ? chart.scales.y : chart.scales.x;
                    if (scale && first.dataIndex !== undefined) {
                        const center = scale.getPixelForValue(first.dataIndex);
                        const bandSize = Math.max(
                            18,
                            isHorizontal
                                ? chartArea.height / Math.max(1, (data.labels || []).length)
                                : chartArea.width / Math.max(1, (data.labels || []).length),
                        ) * 0.86;

                        ctx.save();
                        const bandGrad = isHorizontal
                            ? ctx.createLinearGradient(chartArea.left, 0, chartArea.right, 0)
                            : ctx.createLinearGradient(0, chartArea.top, 0, chartArea.bottom);
                        if (dark) {
                            bandGrad.addColorStop(0, 'rgba(255, 255, 255, 0.03)');
                            bandGrad.addColorStop(0.5, 'rgba(244, 121, 32, 0.09)');
                            bandGrad.addColorStop(1, 'rgba(255, 255, 255, 0.03)');
                        } else {
                            bandGrad.addColorStop(0, 'rgba(0, 84, 166, 0.02)');
                            bandGrad.addColorStop(0.5, 'rgba(0, 84, 166, 0.075)');
                            bandGrad.addColorStop(1, 'rgba(0, 84, 166, 0.02)');
                        }
                        ctx.fillStyle = bandGrad;

                        if (isHorizontal) {
                            ctx.beginPath();
                            const y = Math.max(chartArea.top, center - bandSize / 2);
                            const h = Math.min(chartArea.bottom - y, bandSize);
                            ctx.roundRect ? ctx.roundRect(chartArea.left, y, chartArea.width, h, 8) : ctx.rect(chartArea.left, y, chartArea.width, h);
                            ctx.fill();
                        } else {
                            ctx.beginPath();
                            const x = Math.max(chartArea.left, center - bandSize / 2);
                            const w = Math.min(chartArea.right - x, bandSize);
                            ctx.roundRect ? ctx.roundRect(x, chartArea.top, w, chartArea.height, 10) : ctx.rect(x, chartArea.top, w, chartArea.height);
                            ctx.fill();
                        }

                        ctx.setLineDash([4, 4]);
                        ctx.strokeStyle = dark ? 'rgba(244, 121, 32, 0.35)' : 'rgba(0, 84, 166, 0.28)';
                        ctx.lineWidth = 1;
                        ctx.beginPath();
                        if (isHorizontal) {
                            ctx.moveTo(chartArea.left, center);
                            ctx.lineTo(chartArea.right, center);
                        } else {
                            ctx.moveTo(center, chartArea.top);
                            ctx.lineTo(center, chartArea.bottom);
                        }
                        ctx.stroke();
                        ctx.restore();
                    }
                }
            },
            afterDatasetsDraw(chart) {
                const { ctx, chartArea, data, config, options } = chart;
                if (!chartArea) {
                    return;
                }
                const dark = isDarkMode();
                const type = config.type;
                const isHorizontal = options && options.indexAxis === 'y';
                const unitAttr = (chart.canvas?.closest('[data-chart-unit]')?.getAttribute('data-chart-unit') || '').trim();

                // 1. Dynamic center readout for Doughnut charts
                if (type === 'doughnut') {
                    const ds = (data.datasets || [])[0];
                    if (!ds || !Array.isArray(ds.data) || ds.data.length === 0) {
                        return;
                    }
                    const total = ds.data.reduce((acc, v) => acc + (Number(v) || 0), 0);
                    const centerX = (chartArea.left + chartArea.right) / 2;
                    const centerY = (chartArea.top + chartArea.bottom) / 2;

                    let mainText = formatIdNumber(total, 0);
                    let subText = 'Total ' + (unitAttr || 'Data');
                    if (chart.tooltip && chart.tooltip.opacity > 0 && chart.tooltip.dataPoints && chart.tooltip.dataPoints.length > 0) {
                        const dp = chart.tooltip.dataPoints[0];
                        const val = Number(dp.parsed) || 0;
                        const pct = total > 0 ? (val / total) * 100 : 0;
                        mainText = formatIdNumber(pct, 1) + '%';
                        subText = String(dp.label || '').slice(0, 18);
                    }

                    ctx.save();
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'middle';
                    ctx.fillStyle = dark ? '#F8FAFC' : '#0F172A';
                    ctx.font = '800 22px "Plus Jakarta Sans", system-ui, sans-serif';
                    ctx.fillText(mainText, centerX, centerY - 8);
                    ctx.fillStyle = dark ? '#94A3B8' : '#475569';
                    ctx.font = '600 11px "Plus Jakarta Sans", system-ui, sans-serif';
                    ctx.fillText(subText, centerX, centerY + 14);
                    ctx.restore();
                    return;
                }

                // 2. Crisp direct value labels for compact bar charts & horizontal PIC charts
                if (type === 'bar') {
                    const barDatasets = (data.datasets || []).filter((d) => (d.type || 'bar') === 'bar');
                    const labelCount = (data.labels || []).length;
                    const shouldDrawVertical = !isHorizontal && barDatasets.length === 1 && labelCount > 0 && labelCount <= 8;
                    const shouldDrawHorizontal = isHorizontal && barDatasets.length >= 1 && barDatasets.length <= 2 && labelCount > 0 && labelCount <= 10;

                    if (!shouldDrawVertical && !shouldDrawHorizontal) {
                        return;
                    }

                    ctx.save();
                    ctx.font = '700 10.5px "Plus Jakarta Sans", system-ui, sans-serif';
                    ctx.fillStyle = dark ? '#E2E8F0' : '#1E293B';

                    (data.datasets || []).forEach((ds, dsIdx) => {
                        if ((ds.type || 'bar') !== 'bar') return;
                        if (shouldDrawHorizontal && dsIdx > 0) return;
                        const meta = chart.getDatasetMeta(dsIdx);
                        if (!meta || meta.hidden) return;
                        const unit = resolveDatasetUnit(unitAttr, ds.label);

                        meta.data.forEach((barEl, idx) => {
                            const val = Number(ds.data[idx]);
                            if (!Number.isFinite(val) || val === 0) return;
                            const label = formatCompactValue(val, unit);
                            if (isHorizontal) {
                                ctx.textAlign = 'left';
                                ctx.textBaseline = 'middle';
                                const textX = Math.min(chartArea.right - 2, barEl.x + 6);
                                if (textX + ctx.measureText(label).width <= chart.width - 4) {
                                    ctx.fillText(label, textX, barEl.y);
                                }
                            } else {
                                ctx.textAlign = 'center';
                                ctx.textBaseline = 'bottom';
                                const textY = Math.max(chartArea.top + 11, barEl.y - 6);
                                ctx.fillText(label, barEl.x, textY);
                            }
                        });
                    });
                    ctx.restore();
                }
            },
        };

        window.filamentChartJsPlugins = window.filamentChartJsPlugins || [];
        if (!window.filamentChartJsPlugins.some((p) => p && p.id === 'pktLiquidGlass')) {
            window.filamentChartJsPlugins.push(pktLiquidGlassPlugin);
        }
    })();

    window.pktEnhanceChartOptions = function (baseOptions, type, unit) {
        const opts = baseOptions ? JSON.parse(JSON.stringify(baseOptions)) : {};
        const isCircular = ['doughnut', 'pie', 'polarArea'].includes(type);
        const isHorizontal = opts.indexAxis === 'y';

        opts.responsive = true;
        opts.maintainAspectRatio = false;
        opts.layout = Object.assign({
            padding: isCircular
                ? { top: 6, right: 8, bottom: 4, left: 8 }
                : (isHorizontal
                    ? { top: 4, right: 34, bottom: 2, left: 2 }
                    : { top: 20, right: 8, bottom: 2, left: 4 }),
        }, opts.layout || {});

        opts.animation = Object.assign({
            duration: 620,
            easing: 'easeOutQuart',
        }, opts.animation || {});

        opts.interaction = Object.assign(
            isCircular
                ? { mode: 'nearest', intersect: true }
                : { mode: 'index', axis: isHorizontal ? 'y' : 'x', intersect: false },
            opts.interaction || {},
        );

        opts.onHover = function (event, elements) {
            const canvas = event && event.native ? event.native.target : null;
            if (canvas) {
                canvas.style.cursor = elements && elements.length > 0 ? 'pointer' : 'default';
            }
        };

        opts.elements = opts.elements || {};
        if (type === 'bar') {
            opts.elements.bar = Object.assign({
                borderRadius: 10,
                borderSkipped: false,
                hoverBorderWidth: 2.5,
            }, opts.elements.bar || {});
        } else if (type === 'line') {
            opts.elements.line = Object.assign({
                tension: 0.36,
                borderWidth: 2.75,
                borderCapStyle: 'round',
            }, opts.elements.line || {});
            opts.elements.point = Object.assign({
                radius: 4,
                hoverRadius: 9,
                hoverBorderWidth: 3,
                hitRadius: 16,
            }, opts.elements.point || {});
        } else if (isCircular) {
            opts.elements.arc = Object.assign({
                hoverOffset: 16,
                borderWidth: 2.5,
                borderRadius: 6,
            }, opts.elements.arc || {});
            opts.cutout = opts.cutout || '64%';
        }

        // Crisp theme-aware scales (subtle dashed lines, zero tick hairlines, legible bold labels)
        if (!isCircular) {
            opts.scales = opts.scales || {};
            const gridColorFn = () => document.documentElement.classList.contains('dark')
                ? 'rgba(148, 163, 184, 0.14)'
                : 'rgba(15, 23, 42, 0.08)';
            const tickColorFn = () => document.documentElement.classList.contains('dark')
                ? '#CBD5E1'
                : '#334155';
            const titleColorFn = () => document.documentElement.classList.contains('dark')
                ? '#94A3B8'
                : '#475569';

            ['x', 'y'].forEach((axis) => {
                opts.scales[axis] = opts.scales[axis] || {};
                const isValAxis = (isHorizontal && axis === 'x') || (!isHorizontal && axis === 'y');
                opts.scales[axis].border = Object.assign({ display: false }, opts.scales[axis].border || {});
                opts.scales[axis].grid = Object.assign(
                    {
                        display: isValAxis,
                        color: gridColorFn,
                        tickLength: 0,
                        lineWidth: 1,
                        drawTicks: false,
                    },
                    opts.scales[axis].grid || {},
                );
                opts.scales[axis].grid.color = gridColorFn;
                opts.scales[axis].grid.tickLength = 0;

                opts.scales[axis].ticks = Object.assign(
                    {
                        padding: 8,
                        font: {
                            family: '"Plus Jakarta Sans", system-ui, sans-serif',
                            size: isValAxis ? 11 : 11.5,
                            weight: isValAxis ? '600' : '700',
                        },
                    },
                    opts.scales[axis].ticks || {},
                );
                opts.scales[axis].ticks.color = tickColorFn;

                if (opts.scales[axis].title && opts.scales[axis].title.display) {
                    opts.scales[axis].title.color = titleColorFn;
                    opts.scales[axis].title.font = {
                        family: '"Plus Jakarta Sans", system-ui, sans-serif',
                        size: 11,
                        weight: '700',
                    };
                }
            });
        }

        // Clean legible legend
        opts.plugins = opts.plugins || {};
        opts.plugins.legend = Object.assign({
            position: 'bottom',
        }, opts.plugins.legend || {});
        opts.plugins.legend.labels = Object.assign(
            {
                usePointStyle: true,
                pointStyle: 'circle',
                boxWidth: 9,
                boxHeight: 9,
                padding: 16,
                font: {
                    family: '"Plus Jakarta Sans", system-ui, sans-serif',
                    size: 11.5,
                    weight: '700',
                },
            },
            opts.plugins.legend.labels || {},
        );
        opts.plugins.legend.labels.color = () => document.documentElement.classList.contains('dark')
            ? '#E2E8F0'
            : '#1E293B';

        // Use external CSS Liquid Glass tooltip
        opts.plugins.tooltip = {
            enabled: false,
            external: window.pktGlassTooltipHandler,
            mode: opts.interaction.mode,
            intersect: opts.interaction.intersect,
            axis: isCircular ? undefined : opts.interaction.axis,
        };

        return opts;
    };

    window.pktExecPresentation = window.pktExecPresentation || function (wire) {
        return {
            autoPlay: false,
            progress: 0,
            timer: null,
            isFs: !!document.fullscreenElement,
            isDark: document.documentElement.classList.contains('dark'),
            fsHandler: null,
            toggleTheme() {
                const next = document.documentElement.classList.contains('dark') ? 'light' : 'dark';
                if (window.Alpine && typeof Alpine.store === 'function' && Alpine.store('theme') !== undefined) {
                    Alpine.store('theme', next);
                }
                if (next === 'dark') {
                    document.documentElement.classList.add('dark');
                    document.cookie = 'theme=dark; path=/; max-age=31536000; SameSite=Lax';
                    localStorage.setItem('theme', 'dark');
                    this.isDark = true;
                } else {
                    document.documentElement.classList.remove('dark');
                    document.cookie = 'theme=light; path=/; max-age=31536000; SameSite=Lax';
                    localStorage.setItem('theme', 'light');
                    this.isDark = false;
                }
                this.$nextTick(() => window.dispatchEvent(new Event('resize')));
            },
            toggleFullscreen() {
                if (!document.fullscreenElement) {
                    document.documentElement.requestFullscreen?.()
                        .then(() => { this.isFs = true; })
                        .catch(() => {});
                } else {
                    document.exitFullscreen?.()
                        .then(() => { this.isFs = false; })
                        .catch(() => {});
                }
            },
            toggleAutoPlay() {
                this.autoPlay = !this.autoPlay;
                this.progress = 0;
                if (this.timer) {
                    clearInterval(this.timer);
                    this.timer = null;
                }
                if (this.autoPlay) {
                    this.timer = setInterval(() => {
                        this.progress += 2;
                        if (this.progress >= 100) {
                            this.progress = 0;
                            wire.nextPresentationSlide();
                        }
                    }, 200);
                }
            },
            beforeExit() {
                if (this.timer) {
                    clearInterval(this.timer);
                    this.timer = null;
                }
                this.autoPlay = false;
                if (document.fullscreenElement) {
                    document.exitFullscreen?.().catch(() => {});
                }
                document.body.classList.remove('overflow-hidden');
            },
            exit() {
                this.beforeExit();
                wire.closePresentation();
            },
            init() {
                document.body.classList.add('overflow-hidden');
                this.fsHandler = () => {
                    this.isFs = !!document.fullscreenElement;
                };
                document.addEventListener('fullscreenchange', this.fsHandler);
                this.$nextTick(() => window.dispatchEvent(new Event('resize')));
            },
            destroy() {
                document.body.classList.remove('overflow-hidden');
                if (this.fsHandler) {
                    document.removeEventListener('fullscreenchange', this.fsHandler);
                    this.fsHandler = null;
                }
                if (this.timer) {
                    clearInterval(this.timer);
                    this.timer = null;
                }
            },
        };
    };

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
        // 3. Universal Modal Focus & Stacking Watchdog (Filtered & RAF-Coalesced)
        // =========================================================
        let modalStateRaf = 0;

        function updateModalActiveState() {
            const hasOpenModal = !!document.querySelector('.fi-modal.fi-modal-open, .fi-modal-open');
            document.body.classList.toggle('has-filament-modal-open', hasOpenModal);
            document.documentElement.classList.toggle('has-filament-modal-open', hasOpenModal);
        }

        function scheduleModalStateCheck() {
            if (modalStateRaf) return;
            modalStateRaf = requestAnimationFrame(() => {
                modalStateRaf = 0;
                updateModalActiveState();
            });
        }

        const isModalRelevantNode = (node) => {
            if (!(node instanceof Element)) return false;
            return node.classList.contains('fi-modal')
                || node.classList.contains('fi-modal-open')
                || !!node.querySelector?.('.fi-modal');
        };

        const modalObserver = new MutationObserver((mutations) => {
            for (const m of mutations) {
                if (m.type === 'attributes') {
                    if (m.target instanceof Element && (m.target.classList.contains('fi-modal') || m.target.classList.contains('fi-modal-open'))) {
                        scheduleModalStateCheck();
                        return;
                    }
                } else if (m.type === 'childList') {
                    for (const n of m.addedNodes) {
                        if (isModalRelevantNode(n)) {
                            scheduleModalStateCheck();
                            return;
                        }
                    }
                    for (const n of m.removedNodes) {
                        if (isModalRelevantNode(n)) {
                            scheduleModalStateCheck();
                            return;
                        }
                    }
                }
            }
        });

        if (document.documentElement) {
            modalObserver.observe(document.documentElement, {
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

            if (document.documentElement) {
                dropdownObserver.observe(document.documentElement, {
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
                panel.style.removeProperty('--pkt-dp-top');
                panel.style.removeProperty('--pkt-dp-left');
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
                    panel.style.getPropertyValue('--pkt-dp-top') !== `${rTop}px` ||
                    panel.style.getPropertyValue('--pkt-dp-left') !== `${rLeft}px`
                ) {
                    panel.style.setProperty('--pkt-dp-top', `${rTop}px`);
                    panel.style.setProperty('--pkt-dp-left', `${rLeft}px`);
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

            if (document.documentElement) {
                datePickerObserver.observe(document.documentElement, {
                    subtree: true,
                    attributes: true,
                    attributeFilter: ['style', 'class', 'x-cloak'],
                });
            }

            document.addEventListener('click', (e) => {
                if (e.target instanceof Element && e.target.closest('.fi-fo-date-time-picker-trigger')) {
                    requestAnimationFrame(() => {
                        syncAllDatePickerPanels();
                        setTimeout(syncAllDatePickerPanels, 40);
                        setTimeout(syncAllDatePickerPanels, 140);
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

                const springSelector = '.pkt-nav-pill, .pkt-rail-btn, .pkt-dock-slot, .pkt-dock-center-fab, .pkt-shortcut-tile, .pkt-mega-item, .pkt-mobile-search-toggle, .fi-user-menu-trigger, .fi-topbar-database-notifications-btn';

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

            const memberProfileBaseUrl = @js(rtrim(url('/'.trim((string) (filament()->getCurrentPanel()?->getPath() ?: 'receiving'), '/').'/member-profile'), '/'));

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
        // 7. Live Topbar Profile Avatar & User Menu Sync Without Refresh
        //    (Framer-Motion-Style Elastic Spring Pop on Badge Update)
        // =========================================================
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
                    btn.classList.remove('pkt-avatar-badge-pop');
                    void btn.offsetWidth;
                    btn.classList.add('pkt-avatar-badge-pop');
                    window.setTimeout(() => btn.classList.remove('pkt-avatar-badge-pop'), 520);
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
                    requestAnimationFrame(() => initProfilePerformanceObservers());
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

        // =========================================================
        // 7B. Global Ctrl+K / Cmd+K Shortcut Capture Handler
        //     Prevents Chrome/Edge default address-bar Google search
        //     and reliably focuses Filament Global Search on desktop & mobile.
        // =========================================================
        if (!window.__pktGlobalSearchShortcutInit) {
            window.__pktGlobalSearchShortcutInit = true;

            window.addEventListener('keydown', (e) => {
                if (!(e.ctrlKey || e.metaKey) || e.altKey || e.shiftKey) return;
                const key = String(e.key || '').toLowerCase();
                if (key !== 'k' && e.code !== 'KeyK') return;

                const searchInput = document.querySelector('.fi-global-search-field input[type="search"], .fi-global-search-field input');
                if (!searchInput) return;

                e.preventDefault();
                e.stopPropagation();

                const mobileToggle = document.querySelector('.pkt-mobile-search-toggle');
                const topbarCtn = document.querySelector('.pkt-topbar-ctn');
                if (
                    mobileToggle &&
                    topbarCtn &&
                    window.getComputedStyle(mobileToggle).display !== 'none' &&
                    !topbarCtn.classList.contains('pkt-mobile-search-open')
                ) {
                    mobileToggle.click();
                    window.setTimeout(() => {
                        searchInput.focus();
                        if (typeof searchInput.select === 'function') {
                            searchInput.select();
                        }
                    }, 40);
                    return;
                }

                searchInput.focus();
                if (typeof searchInput.select === 'function') {
                    searchInput.select();
                }
            }, true);
        }

        // =========================================================
        // 8. Profile Performance Runtime:
        //    - Off-main-thread progressive animated cover decode (poster first)
        //    - Automatic pause/unload of animated covers & badge FX when offscreen or tab hidden
        // =========================================================
        const BLANK_COVER_PIXEL = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';
        const decodedCoverCache = new Set();
        let fxScopeObserver = null;
        let coverVisibilityObserver = null;

        function activateAnimatedCover(imgEl) {
            if (!imgEl || !imgEl.isConnected || document.hidden) return;
            if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

            const src = imgEl.getAttribute('data-pkt-animated-cover');
            if (!src) return;

            const rect = imgEl.getBoundingClientRect();
            if (rect.width === 0 || rect.height === 0) return;

            imgEl.dataset.pktCoverWantActive = '1';

            if (imgEl.getAttribute('src') === src) {
                imgEl.classList.add('pkt-cover-loaded');
                return;
            }

            if (decodedCoverCache.has(src)) {
                imgEl.src = src;
                imgEl.classList.add('pkt-cover-loaded');
                return;
            }

            if (imgEl.dataset.pktCoverLoading === src) return;
            imgEl.dataset.pktCoverLoading = src;

            const preloader = new Image();
            preloader.decoding = 'async';
            preloader.src = src;

            const finish = () => {
                if (imgEl.dataset.pktCoverLoading === src) {
                    delete imgEl.dataset.pktCoverLoading;
                }
                decodedCoverCache.add(src);

                if (!imgEl.isConnected || document.hidden || imgEl.dataset.pktCoverWantActive !== '1') {
                    return;
                }

                imgEl.src = src;
                requestAnimationFrame(() => {
                    if (imgEl.dataset.pktCoverWantActive === '1') {
                        imgEl.classList.add('pkt-cover-loaded');
                    }
                });
            };

            const fail = () => {
                if (imgEl.dataset.pktCoverLoading === src) {
                    delete imgEl.dataset.pktCoverLoading;
                }
            };

            if (typeof preloader.decode === 'function') {
                preloader.decode().then(finish).catch(() => {
                    if (preloader.complete && preloader.naturalWidth > 0) {
                        finish();
                    } else {
                        preloader.onload = finish;
                        preloader.onerror = fail;
                    }
                });
            } else {
                preloader.onload = finish;
                preloader.onerror = fail;
            }
        }

        function deactivateAnimatedCover(imgEl) {
            if (!imgEl) return;
            imgEl.dataset.pktCoverWantActive = '0';
            imgEl.classList.remove('pkt-cover-loaded');
            if (imgEl.getAttribute('src') !== BLANK_COVER_PIXEL) {
                imgEl.src = BLANK_COVER_PIXEL;
            }
        }

        function initProfilePerformanceObservers() {
            if (!('IntersectionObserver' in window)) {
                document.querySelectorAll('img[data-pkt-animated-cover]').forEach((img) => {
                    const src = img.getAttribute('data-pkt-animated-cover');
                    if (src && img.getAttribute('src') !== src) {
                        img.src = src;
                        img.classList.add('pkt-cover-loaded');
                    }
                });
                return;
            }

            if (!fxScopeObserver) {
                fxScopeObserver = new IntersectionObserver((entries) => {
                    for (const entry of entries) {
                        entry.target.classList.toggle('pkt-fx-paused', !entry.isIntersecting);
                    }
                }, { rootMargin: '80px 0px', threshold: 0.01 });
            }

            document.querySelectorAll('.pkt-fx-scope').forEach((scope) => {
                if (scope.dataset.pktFxObserved === '1') return;
                scope.dataset.pktFxObserved = '1';
                fxScopeObserver.observe(scope);
            });

            if (!coverVisibilityObserver) {
                coverVisibilityObserver = new IntersectionObserver((entries) => {
                    for (const entry of entries) {
                        const img = entry.target;
                        if (entry.isIntersecting && entry.boundingClientRect.width > 0 && !document.hidden) {
                            activateAnimatedCover(img);
                        } else {
                            deactivateAnimatedCover(img);
                        }
                    }
                }, { rootMargin: '60px 0px', threshold: 0.01 });
            }

            document.querySelectorAll('img[data-pkt-animated-cover]').forEach((img) => {
                if (img.dataset.pktCoverObserved === '1') return;
                img.dataset.pktCoverObserved = '1';
                coverVisibilityObserver.observe(img);
            });
        }

        if (!window.__pktProfilePerfLifecycleInit) {
            window.__pktProfilePerfLifecycleInit = true;

            document.addEventListener('visibilitychange', () => {
                document.documentElement.classList.toggle('pkt-page-hidden', document.hidden);
                document.querySelectorAll('img[data-pkt-animated-cover]').forEach((img) => {
                    if (document.hidden) {
                        deactivateAnimatedCover(img);
                    } else {
                        const rect = img.getBoundingClientRect();
                        const inViewport = rect.width > 0 && rect.height > 0 && rect.bottom > -60 && rect.top < window.innerHeight + 60;
                        if (inViewport) {
                            activateAnimatedCover(img);
                        }
                    }
                });
            });

            document.addEventListener('click', (e) => {
                if (!(e.target instanceof Element)) return;
                if (e.target.closest('.fi-user-menu-trigger')) {
                    window.setTimeout(() => {
                        initProfilePerformanceObservers();
                        document.querySelectorAll('[data-pkt-menu-cover-slot] img[data-pkt-animated-cover]').forEach((img) => {
                            const rect = img.getBoundingClientRect();
                            if (rect.width > 0 && rect.height > 0) {
                                activateAnimatedCover(img);
                            } else {
                                deactivateAnimatedCover(img);
                            }
                        });
                    }, 45);
                }
            }, { passive: true });
        }

        function runAll() {
            initStatsSpringPhysics();
            initStatsCounter();
            updateModalActiveState();
            initNavigationMotion();
            initProfilePerformanceObservers();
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

        let morphDebounceTimer = null;
        function registerLivewireMorphObserver() {
            if (window.__pktMorphObserverRegistered) return;
            if (!window.Livewire || !window.Livewire.hook) return;
            window.__pktMorphObserverRegistered = true;

            window.Livewire.hook('morph.updated', () => {
                if (morphDebounceTimer) {
                    clearTimeout(morphDebounceTimer);
                }
                morphDebounceTimer = setTimeout(() => {
                    morphDebounceTimer = null;
                    runAll();
                }, 60);
            });
        }

        registerLivewireMorphObserver();
        document.addEventListener('livewire:init', registerLivewireMorphObserver);

        // Periodic check for stats cards rendered dynamically (only when stats exist)
        let checkCount = 0;
        const interval = setInterval(() => {
            if (document.querySelector('.fi-wi-stats-overview-stat')) {
                initStatsSpringPhysics();
                initStatsCounter();
            }
            checkCount++;
            if (checkCount > 6) clearInterval(interval);
        }, 350);
    })();
</script>
