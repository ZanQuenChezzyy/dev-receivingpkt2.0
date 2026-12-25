@props([
    'id' => 'ramon-chart-'.uniqid(),
    'type' => 'bar',
    'data' => ['labels' => [], 'datasets' => []],
    'options' => [],
    'height' => '260px',
    'unit' => '',
])

<div class="pkt-chart-glass-stage relative rounded-[20px] p-3 sm:p-4">
    <div
        wire:key="{{ $id }}"
        x-load
        x-load-src="{{ \Filament\Support\Facades\FilamentAsset::getAlpineComponentSrc('chart', 'filament/widgets') }}"
        wire:ignore
        data-chart-type="{{ $type }}"
        data-chart-unit="{{ $unit }}"
        x-data="chart({
            cachedData: @js($data),
            options: typeof window.pktEnhanceChartOptions === 'function'
                ? window.pktEnhanceChartOptions(@js($options), @js($type), @js($unit))
                : @js($options),
            type: @js($type),
        })"
        class="fi-wi-chart-canvas-ctn fi-wi-chart-canvas-ctn-no-aspect-ratio relative w-full"
        style="height: {{ $height }};"
    >
        <canvas x-ref="canvas" style="width: 100%; height: 100%; max-height: {{ $height }};"></canvas>
        <span x-ref="backgroundColorElement" class="fi-wi-chart-bg-color"></span>
        <span x-ref="borderColorElement" class="fi-wi-chart-border-color"></span>
        <span x-ref="gridColorElement" class="fi-wi-chart-grid-color"></span>
        <span x-ref="textColorElement" class="fi-wi-chart-text-color"></span>
    </div>
</div>
