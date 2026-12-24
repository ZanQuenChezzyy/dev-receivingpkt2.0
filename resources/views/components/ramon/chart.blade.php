@props([
    'id' => 'ramon-chart-'.uniqid(),
    'type' => 'bar',
    'data' => ['labels' => [], 'datasets' => []],
    'options' => [],
    'height' => '260px',
    'unit' => '',
])

@once
    <script>
        window.pktEnhanceChartOptions = function (baseOptions, type, unit) {
            const opts = baseOptions ? JSON.parse(JSON.stringify(baseOptions)) : {};
            const isCircular = ['doughnut', 'pie', 'polarArea'].includes(type);
            const isHorizontal = opts.indexAxis === 'y';

            opts.responsive = true;
            opts.maintainAspectRatio = false;

            // Animasi masuk & transisi hover halus
            opts.animation = Object.assign({
                duration: 550,
                easing: 'easeOutQuart',
            }, opts.animation || {});

            // Interaksi hover penuh mengikuti sumbu kategori (y untuk horizontal bar, x untuk vertikal)
            opts.interaction = Object.assign(
                isCircular
                    ? { mode: 'nearest', intersect: true }
                    : { mode: 'index', axis: isHorizontal ? 'y' : 'x', intersect: false },
                opts.interaction || {},
            );

            // Kursor pointer saat mengarah ke data
            opts.onHover = function (event, elements) {
                const canvas = event && event.native ? event.native.target : null;
                if (canvas) {
                    canvas.style.cursor = elements && elements.length > 0 ? 'pointer' : 'default';
                }
            };

            // Efek pembesaran halus saat hover pada elemen grafik
            opts.elements = opts.elements || {};
            if (type === 'bar') {
                opts.elements.bar = Object.assign({
                    borderRadius: 9,
                    borderSkipped: false,
                    hoverBorderWidth: 2,
                    hoverBorderColor: 'rgba(244, 121, 32, 0.9)',
                }, opts.elements.bar || {});
            } else if (type === 'line') {
                opts.elements.line = Object.assign({
                    tension: 0.35,
                    borderWidth: 2.5,
                }, opts.elements.line || {});
                opts.elements.point = Object.assign({
                    radius: 4,
                    hoverRadius: 9,
                    hoverBorderWidth: 3,
                    hitRadius: 14,
                }, opts.elements.point || {});
            } else if (isCircular) {
                opts.elements.arc = Object.assign({
                    hoverOffset: 14,
                    borderWidth: 2,
                    borderRadius: 5,
                }, opts.elements.arc || {});
            }

            // Legend rapi dan responsif terhadap tema terang/gelap (color dibiarkan undefined agar adaptif)
            opts.plugins = opts.plugins || {};
            opts.plugins.legend = Object.assign({
                position: 'bottom',
            }, opts.plugins.legend || {});
            opts.plugins.legend.labels = Object.assign({
                usePointStyle: true,
                pointStyle: 'circle',
                boxWidth: 10,
                boxHeight: 10,
                padding: 14,
                font: { size: 11, weight: '600' },
            }, opts.plugins.legend.labels || {});

            // Tooltip kaya informasi & kontras tinggi (adaptif terhadap mode siang/malam)
            const formatNum = (val) => {
                const num = Number(val);
                if (!Number.isFinite(num)) {
                    return String(val ?? '-');
                }
                return num.toLocaleString('id-ID', { maximumFractionDigits: 2 });
            };

            const resolveUnitSuffix = (ctx) => {
                if (unit) {
                    return ' ' + unit;
                }
                const label = String((ctx && ctx.dataset && ctx.dataset.label) || '').toLowerCase();
                if (label.includes('%') || label.includes('persen')) return '%';
                if (label.includes('hari')) return ' hari';
                if (label.includes('miliar') || label.includes('(rp m)')) return ' M';
                if (label.includes('juta')) return ' Jt';
                if (label.includes('ton')) return ' ton';
                if (label.includes('item') || label.includes('sku')) return ' item';
                return '';
            };

            opts.plugins.tooltip = Object.assign({
                enabled: true,
                mode: opts.interaction.mode,
                intersect: opts.interaction.intersect,
                axis: isCircular ? undefined : opts.interaction.axis,
                padding: 12,
                cornerRadius: 12,
                displayColors: true,
                boxWidth: 10,
                boxHeight: 10,
                boxPadding: 6,
                titleMarginBottom: 6,
                bodySpacing: 5,
                caretPadding: 8,
                caretSize: 6,
                backgroundColor: () => document.documentElement.classList.contains('dark')
                    ? 'rgba(15, 23, 42, 0.96)'
                    : 'rgba(255, 255, 255, 0.98)',
                titleColor: () => document.documentElement.classList.contains('dark') ? '#F8FAFC' : '#0F172A',
                bodyColor: () => document.documentElement.classList.contains('dark') ? '#CBD5E1' : '#334155',
                footerColor: () => document.documentElement.classList.contains('dark') ? '#FDBA74' : '#0054A6',
                borderColor: () => document.documentElement.classList.contains('dark')
                    ? 'rgba(244, 121, 32, 0.45)'
                    : 'rgba(0, 84, 166, 0.22)',
                borderWidth: 1,
                titleFont: { size: 12, weight: '700' },
                bodyFont: { size: 11.5, weight: '500' },
                footerFont: { size: 11, weight: '700' },
                callbacks: {
                    label: function (ctx) {
                        const dsLabel = ctx.dataset.label || '';
                        const raw = isCircular
                            ? ctx.parsed
                            : (isHorizontal ? ctx.parsed.x : ctx.parsed.y);
                        const suffix = resolveUnitSuffix(ctx);
                        if (isCircular && ctx.dataset && Array.isArray(ctx.dataset.data)) {
                            const total = ctx.dataset.data.reduce((acc, v) => acc + (Number(v) || 0), 0);
                            const pct = total > 0 ? ((Number(raw) || 0) / total) * 100 : 0;
                            return ` ${ctx.label}: ${formatNum(raw)}${suffix} (${pct.toLocaleString('id-ID', { maximumFractionDigits: 1 })}%)`;
                        }
                        return dsLabel
                            ? ` ${dsLabel}: ${formatNum(raw)}${suffix}`
                            : ` ${formatNum(raw)}${suffix}`;
                    },
                    footer: function (items) {
                        if (isCircular || !items || items.length < 2) {
                            return '';
                        }
                        const sum = items.reduce((acc, it) => {
                            const val = isHorizontal ? it.parsed.x : it.parsed.y;
                            return acc + (Number(val) || 0);
                        }, 0);
                        const hasLineTarget = items.some((it) => String(it.dataset.label || '').toLowerCase().includes('target'));
                        if (hasLineTarget) {
                            return '';
                        }
                        return 'Total: ' + formatNum(sum) + (unit ? ' ' + unit : '');
                    },
                },
            }, opts.plugins.tooltip || {});

            return opts;
        };
    </script>
@endonce

<div
    wire:key="{{ $id }}"
    x-load
    x-load-src="{{ \Filament\Support\Facades\FilamentAsset::getAlpineComponentSrc('chart', 'filament/widgets') }}"
    wire:ignore
    data-chart-type="{{ $type }}"
    x-data="chart({
        cachedData: @js($data),
        options: window.pktEnhanceChartOptions(@js($options), @js($type), @js($unit)),
        type: @js($type),
    })"
    class="fi-wi-chart-canvas-ctn fi-wi-chart-canvas-ctn-no-aspect-ratio relative w-full transition-transform duration-300"
    style="height: {{ $height }};"
>
    <canvas x-ref="canvas" style="width: 100%; height: 100%; max-height: {{ $height }};"></canvas>
    <span x-ref="backgroundColorElement" class="fi-wi-chart-bg-color"></span>
    <span x-ref="borderColorElement" class="fi-wi-chart-border-color"></span>
    <span x-ref="gridColorElement" class="fi-wi-chart-grid-color"></span>
    <span x-ref="textColorElement" class="fi-wi-chart-text-color"></span>
</div>
