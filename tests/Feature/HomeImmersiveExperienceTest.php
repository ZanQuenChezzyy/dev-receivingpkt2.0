<?php

use App\Models\User;

test('guest home renders immersive stage and only public scene chapters', function (): void {
    $this->get('/')
        ->assertOk()
        ->assertSee('data-immersive-root', false)
        ->assertSee('id="immersive-stage"', false)
        ->assertSee('data-scene-chapter="0"', false)
        ->assertSee('data-scene-chapter="1"', false)
        ->assertSee('data-scene-chapter="2"', false)
        ->assertSee('data-scene-chapter="5"', false)
        ->assertSee('data-scene-chapter="6"', false)
        ->assertDontSee('data-scene-chapter="3"', false)
        ->assertDontSee('data-scene-chapter="4"', false)
        ->assertSee('Mode Ringan')
        ->assertSee('Lewati Animasi')
        ->assertSee('home-immersive', false);
});

test('authenticated home exposes receiving workflow chapters 3 and 4', function (): void {
    $user = new User(['name' => 'Penguji Beranda']);

    $this->actingAs($user)
        ->get('/')
        ->assertOk()
        ->assertSee('data-scene-chapter="3"', false)
        ->assertSee('data-scene-chapter="4"', false);
});

test('immersive upgrade keeps every existing anchor and tour target', function (): void {
    $user = new User(['name' => 'Penguji Beranda']);
    $response = $this->actingAs($user)->get('/');

    $response->assertOk();

    foreach (['unit-ppp', 'alur-kerja-ppp', 'fitur-layanan', 'alur-proses', 'alur-barang-tolak', 'tipe-material'] as $anchor) {
        $response->assertSee('id="'.$anchor.'"', false);
    }

    $response->assertSee('startAiTour', false);
});

test('immersive assets are not loaded on other frontend pages', function (): void {
    $this->get(route('frontend.vendor.tracking'))
        ->assertOk()
        ->assertDontSee('home-immersive', false)
        ->assertDontSee('id="immersive-stage"', false);
});

test('layout does not trap fixed immersive controls inside main stacking context and avoids noscript style trap for wire:navigate', function (): void {
    $this->get('/')
        ->assertOk()
        ->assertSee('<main class="flex-grow relative">', false)
        ->assertSee('id="immersive-controls"', false)
        ->assertDontSee('<noscript>', false);

    $css = file_get_contents(resource_path('css/immersive.css'));
    expect($css)->not->toContain('contain: strict')
        ->and($css)->toContain('html:not(.immersive-active) .immersive-hero-stage');
});

test('hd alpine diorama webp renders and official npk pelangi texture exist with optimized sizes', function (): void {
    $assets = [
        public_path('images/materials/npk-pelangi.png'),
        public_path('images/immersive/00-pkt-drone-overview.webp'),
        public_path('images/immersive/01-gedung-perencanaan.webp'),
        public_path('images/immersive/02-gedung-pengadaan.webp'),
        public_path('images/immersive/03-gedung-receiving.webp'),
        public_path('images/immersive/04-gedung-pergudangan.webp'),
        public_path('images/immersive/05-gedung-invoicing.webp'),
        public_path('images/immersive/06-pkt-twilight-finale.webp'),
    ];

    foreach ($assets as $assetPath) {
        expect(file_exists($assetPath))->toBeTrue("Missing HD immersive asset: {$assetPath}");

        $size = filesize($assetPath);
        expect($size)->toBeGreaterThan(8 * 1024, "Asset too small: {$assetPath}")
            ->and($size)->toBeLessThan(900 * 1024, "Asset too large: {$assetPath}");
    }
});

test('immersive stage renders seven alpine diorama layers, building pin tags, rolling counter, light trace, and controller module', function (): void {
    $response = $this->get('/');

    $response->assertOk()
        ->assertSee('id="alpine-layers"', false)
        ->assertSee('id="alpine-trace"', false)
        ->assertSee('id="alpine-shade"', false)
        ->assertSee('id="alpine-hud"', false)
        ->assertSee('id="alpine-counter"', false)
        ->assertSee('class="alpine-tag"', false)
        ->assertSee('00-pkt-drone-overview.webp', false)
        ->assertSee('01-gedung-perencanaan.webp', false)
        ->assertSee('02-gedung-pengadaan.webp', false)
        ->assertSee('03-gedung-receiving.webp', false)
        ->assertSee('04-gedung-pergudangan.webp', false)
        ->assertSee('05-gedung-invoicing.webp', false)
        ->assertSee('06-pkt-twilight-finale.webp', false)
        ->assertSee('MENARA PRILLING UREA')
        ->assertSee('PINTU ROL RECEIVING')
        ->assertSee('PINTU 3 · GUDANG SP 1/2')
        ->assertDontSee('<noscript>', false);

    for ($k = 0; $k <= 6; $k++) {
        $response->assertSee('data-k="'.$k.'"', false);
    }

    $controllerPath = resource_path('js/immersive/scene/AlpineStageController.js');
    expect(file_exists($controllerPath))->toBeTrue();

    $controllerJs = file_get_contents($controllerPath);
    expect($controllerJs)->toContain('export function computeCoverMetrics')
        ->and($controllerJs)->toContain('export function clampLayerPan')
        ->and($controllerJs)->toContain('export function projectTagToScreen')
        ->and($controllerJs)->toContain('export function createAlpineStage');

    $css = file_get_contents(resource_path('css/immersive.css'));
    expect($css)->toContain('.alpine-layer')
        ->and($css)->toContain('.alpine-tag')
        ->and($css)->toContain('#alpine-counter')
        ->and($css)->toContain('#alpine-trace')
        ->and($css)->toContain('.alpine-waypoint');
});

test('unit ppp and alur kerja sections expose sequential building waypoints and dispatch immersive refresh on tab switches', function (): void {
    $response = $this->get('/');

    $response->assertOk()
        ->assertSee('data-alpine-stop="unit-perencanaan"', false)
        ->assertSee('data-alpine-stop="unit-receiving"', false)
        ->assertSee('data-alpine-stop="unit-pergudangan"', false)
        ->assertSee('data-alpine-stop="flow-1"', false)
        ->assertSee('data-alpine-stop="flow-2"', false)
        ->assertSee('data-alpine-stop="flow-3"', false)
        ->assertSee('data-alpine-stop="flow-4"', false)
        ->assertSee('data-alpine-stop="flow-5"', false)
        ->assertSee('pkt-immersive:refresh', false);
});

test('material showcase and alex chapter expose interactive 3d pbr stage with npk pelangi texture and all six model builders', function (): void {
    $response = $this->get('/');

    $response->assertOk()
        ->assertSee('data-npk-texture="/images/materials/npk-pelangi.png"', false)
        ->assertSee('data-orbit-pad="materials"', false)
        ->assertSee('data-orbit-pad="alex"', false)
        ->assertSee('data-material="ZSP"', false)
        ->assertSee('data-material="ZRM"', false)
        ->assertSee('data-material="ZPM"', false)
        ->assertSee('data-material="ZSM"', false)
        ->assertSee('data-material="ZFP"', false)
        ->assertSee('3D Sparepart')
        ->assertSee('3D Kapal Muatan')
        ->assertSee('3D Karung')
        ->assertSee('3D IBC Tank')
        ->assertSee('3D Pupuk NPK Pelangi')
        ->assertSee('3D Otak AI');

    $modelsPath = resource_path('js/immersive/scene/ShowcaseModels.js');
    expect(file_exists($modelsPath))->toBeTrue();

    $modelsJs = file_get_contents($modelsPath);
    expect($modelsJs)->toContain('export function buildZspSparepart')
        ->and($modelsJs)->toContain('export function buildZrmCargoShip')
        ->and($modelsJs)->toContain('export function buildZpmPackagingSacks')
        ->and($modelsJs)->toContain('export function buildZsmIbcTank')
        ->and($modelsJs)->toContain('export function buildZfpNpkPelangiSack')
        ->and($modelsJs)->toContain('export function buildAlexAiBrain');

    $sceneJs = file_get_contents(resource_path('js/immersive/scene/LogisticsScene.js'));
    expect($sceneJs)->toContain('RoomEnvironment')
        ->and($sceneJs)->toContain('PMREMGenerator')
        ->and($sceneJs)->toContain('setShowcaseMode')
        ->and($sceneJs)->toContain('addOrbitDelta');

    $directorJs = file_get_contents(resource_path('js/immersive/scroll/director.js'));
    expect($directorJs)->toContain('pkt-immersive:refresh')
        ->and($directorJs)->toContain('setTimeline')
        ->and($directorJs)->toContain('setStationMeta');
});

test('whole-branch review hardening covers auth dimming, tab scroll guard, tag z-order, clean webgl disposal, and mode ringan orbit fallback', function (): void {
    $user = new User(['name' => 'Penguji Review']);
    $response = $this->actingAs($user)->get('/');

    $response->assertOk()
        ->assertSee('id="alpine-tags-layer"', false)
        ->assertSee('alpine-orbit-only', false)
        ->assertSee("target: '#alur-kerja-ppp', immediate: true", false);

    $homeBlade = file_get_contents(resource_path('views/livewire/frontend/home.blade.php'));
    expect($homeBlade)->toContain('id="fitur-layanan"')
        ->and($homeBlade)->toContain('alpine-section-banner');

    $alpineJs = file_get_contents(resource_path('js/immersive/scene/AlpineStageController.js'));
    expect($alpineJs)->toContain('ResizeObserver')
        ->and($alpineJs)->toContain('document.fonts')
        ->and($alpineJs)->toContain('Math.max(136');

    $modelsJs = file_get_contents(resource_path('js/immersive/scene/ShowcaseModels.js'));
    expect($modelsJs)->not->toContain('transmission:')
        ->and($modelsJs)->toContain('Math.max(0, Math.sin(u * Math.PI))');

    $sceneJs = file_get_contents(resource_path('js/immersive/scene/LogisticsScene.js'));
    expect($sceneJs)->toContain('new Set')
        ->and($sceneJs)->toContain('scene.clear()')
        ->and($sceneJs)->toContain('renderer.forceContextLoss()');

    $depthJs = file_get_contents(resource_path('js/immersive/dom/depth.js'));
    expect($depthJs)->not->toContain("querySelectorAll('[data-material]')");

    $directorJs = file_get_contents(resource_path('js/immersive/scroll/director.js'));
    expect($directorJs)->toContain('syncAuthDim')
        ->and($directorJs)->toContain('lenis.resize()');

    $entryJs = file_get_contents(resource_path('js/home-immersive.js'));
    expect($entryJs)->toContain("event.detail === 'off'")
        ->and($entryJs)->not->toContain("addEventListener('beforeunload'")
        ->and($entryJs)->toContain("addEventListener('pagehide'");

    $css = file_get_contents(resource_path('css/immersive.css'));
    expect($css)->toContain('#alpine-tags-layer')
        ->and($css)->toContain('.alpine-orbit-only')
        ->and($css)->toContain('.alpine-layer[data-k="0"]');
});

test('alpine flight video engine supports scroll-scrubbed mp4 clips over hd diorama stills with editorial glass ui', function (): void {
    $response = $this->get('/');

    $response->assertOk()
        ->assertSee('id="alpine-flight"', false)
        ->assertSee('data-flight-clips=', false);

    $flightEnginePath = resource_path('js/immersive/scene/AlpineFlightEngine.js');
    expect(file_exists($flightEnginePath))->toBeTrue('Missing AlpineFlightEngine.js');

    $flightJs = file_get_contents($flightEnginePath);
    expect($flightJs)->toContain('export const FLIGHT_CLIP_SPANS')
        ->and($flightJs)->toContain('export function resolveFlightFrame')
        ->and($flightJs)->toContain('export function createAlpineFlightEngine');

    $stageControllerJs = file_get_contents(resource_path('js/immersive/scene/AlpineStageController.js'));
    expect($stageControllerJs)->toContain('createAlpineFlightEngine');

    $sceneJs = file_get_contents(resource_path('js/immersive/scene/LogisticsScene.js'));
    expect($sceneJs)->toContain('alpha: true')
        ->and($sceneJs)->not->toContain('buildPktCampusWorld');

    $css = file_get_contents(resource_path('css/immersive.css'));
    expect($css)->toContain('#alpine-flight')
        ->and($css)->toContain('alpine-editorial-hero');
});

test('alur kerja panel uses balanced bento grid in lite mode while keeping 3d waypoint layout intact', function (): void {
    $response = $this->get('/');

    $response->assertOk()
        ->assertSee('alpine-flow-item--flow-1', false)
        ->assertSee('alpine-flow-item--flow-3', false)
        ->assertSee('alpine-flow-item--flow-5', false)
        ->assertSee('alpine-flow-steps', false)
        ->assertSee('alpine-light-accent', false);

    $css = file_get_contents(resource_path('css/immersive.css'));
    expect($css)->toContain('grid-template-columns: repeat(12, minmax(0, 1fr));')
        ->and($css)->toContain('html:not(.immersive-active) .alpine-flow-stack .alpine-flow-item--flow-3')
        ->and($css)->toContain('html.immersive-active .alpine-light-accent')
        ->and($css)->toContain('html.immersive-active .alpine-flow-stack');
});
