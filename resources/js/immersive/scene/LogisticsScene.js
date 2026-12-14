/**
 * Scene Controller 3D Kompleks Pabrik & Pergudangan Departemen PP&P PKT
 *
 * Mengelola WebGLRenderer, pencahayaan golden-hour / daylight industrial,
 * 7 keyframe kamera sinematik, pointer parallax, dan teardown penuh.
 */
import {
    ACESFilmicToneMapping,
    AmbientLight,
    Color,
    DirectionalLight,
    FogExp2,
    HemisphereLight,
    PerspectiveCamera,
    PointLight,
    Scene,
    SRGBColorSpace,
    Vector3,
    WebGLRenderer,
} from 'three';
import {
    buildAlexOrb,
    buildConveyor,
    buildCrateStacks,
    buildGround,
    buildMaterialCrates,
    buildParticles,
    buildPktPlantComplex,
    buildScannerGate,
    buildUnitBuildings,
    PKT_COLORS,
} from './builders.js';

/**
 * 7 Keyframe Kamera Sinematik menyusuri Pabrik -> 3 Gedung Unit -> Konveyor -> Pos QR -> Material -> ALEX
 */
export const CHAPTER_KEYFRAMES = {
    0: {
        // Hero: panorama sinematik kompleks Pabrik PKT (menara distilasi, tangki silo, flare stack, gudang & truk)
        startPos: [-2.2, 8.2, 18.8],
        endPos: [1.4, 5.2, 13.5],
        startTarget: [-0.8, 3.8, -1.5],
        endTarget: [0.4, 3.2, -5.5],
        startFov: 48,
        endFov: 44,
    },
    1: {
        // #unit-ppp: mengorbit 3 bangunan unit PP&P (Gedung Perencanaan, Hangar Receiving + Truk, Gudang + Forklift)
        startPos: [-9.2, 6.4, -4.5],
        endPos: [9.2, 5.8, -5.2],
        startTarget: [-1.2, 3.0, -17.5],
        endTarget: [1.2, 3.0, -17.5],
        startFov: 46,
        endFov: 45,
    },
    2: {
        // #alur-kerja-ppp: dolly menyusuri konveyor roller 5 stasiun mengikuti palet kargo
        startPos: [-9.2, 5.4, -20.2],
        endPos: [9.2, 5.1, -20.8],
        startTarget: [-7.5, 2.2, -30.2],
        endTarget: [7.5, 2.2, -30.2],
        startFov: 45,
        endFov: 45,
    },
    3: {
        // #fitur-layanan (login): mendekati Gerbang Pemindai QR Pintu Receiving & truk pemeriksaan
        startPos: [-2.0, 4.2, -34.5],
        endPos: [1.5, 3.6, -40.2],
        startTarget: [0, 2.6, -45.5],
        endTarget: [0, 2.6, -46.2],
        startFov: 44,
        endFov: 42,
    },
    4: {
        // #alur-proses (login): kamera aerial tenang & scene diredupkan agar diagram SOP SVG tetap tajam
        startPos: [0, 10.5, -46.5],
        endPos: [0, 11.4, -50.8],
        startTarget: [0, 2.4, -55.5],
        endTarget: [0, 2.2, -57.5],
        startFov: 46,
        endFov: 46,
    },
    5: {
        // #tipe-material: busur pameran 5 model fisik SAP MTART (Roda Gigi, Drum, Karung, Tabung, Silo Pupuk)
        startPos: [-4.6, 3.8, -50.4],
        endPos: [4.6, 3.6, -50.8],
        startTarget: [-0.8, 2.0, -60],
        endTarget: [0.8, 2.0, -60],
        startFov: 42,
        endFov: 42,
    },
    6: {
        // ALEX Spotlight: mendekat ke menara & orb telemetri ALEX
        startPos: [-2.2, 4.0, -63.8],
        endPos: [1.5, 3.15, -66.2],
        startTarget: [3.8, 2.8, -74.5],
        endTarget: [4.3, 2.9, -74.5],
        startFov: 41,
        endFov: 39,
    },
};

function easeInOutCubic(t) {
    const x = Math.max(0, Math.min(1, t));
    return x < 0.5 ? 4 * x * x * x : 1 - Math.pow(-2 * x + 2, 3) / 2;
}

function lerp(a, b, t) {
    return a + (b - a) * t;
}

function getStageSize(canvas) {
    const parent = canvas.parentElement;
    if (parent && parent.clientWidth > 0 && parent.clientHeight > 0) {
        return {
            width: Math.round(parent.clientWidth),
            height: Math.round(parent.clientHeight),
        };
    }

    return {
        width: Math.max(1, window.innerWidth),
        height: Math.max(1, window.innerHeight),
    };
}

/**
 * Buat SceneController untuk kanvas WebGL beranda.
 *
 * @param {HTMLCanvasElement} canvas
 * @param {{ tier: 'low' | 'high', isDark: boolean, onContextLost?: () => void }} opts
 */
export function createLogisticsScene(canvas, opts) {
    const tier = opts?.tier === 'high' ? 'high' : 'low';
    const onContextLostCallback = typeof opts?.onContextLost === 'function' ? opts.onContextLost : null;
    let isDark = Boolean(opts?.isDark);
    const isCoarsePointer = Boolean(window.matchMedia && window.matchMedia('(pointer: coarse)').matches);

    const renderer = new WebGLRenderer({
        canvas,
        antialias: tier === 'high',
        alpha: true,
        powerPreference: 'high-performance',
    });

    const maxDpr = tier === 'high' ? 2 : 1.25;
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, maxDpr));
    renderer.toneMapping = ACESFilmicToneMapping;
    renderer.toneMappingExposure = isDark ? 1.15 : 1.06;
    renderer.outputColorSpace = SRGBColorSpace;
    renderer.shadowMap.enabled = tier === 'high';

    const initialSize = getStageSize(canvas);
    let lastWidth = initialSize.width;
    let lastHeight = initialSize.height;
    renderer.setSize(lastWidth, lastHeight, false);

    const scene = new Scene();
    const bgColor = new Color(isDark ? 0x0d1117 : 0xe6eaef);
    scene.fog = new FogExp2(bgColor.getHex(), isDark ? 0.0135 : 0.0115);

    const camera = new PerspectiveCamera(48, lastWidth / lastHeight, 0.1, 180);
    camera.position.set(-2.2, 8.2, 18.8);

    // Pencahayaan golden-hour / arsitektural industri PKT
    const hemiLight = new HemisphereLight(
        isDark ? 0x93c5fd : 0xf8fafc,
        isDark ? 0x0d1117 : 0x94a3b8,
        isDark ? 0.95 : 1.45
    );
    scene.add(hemiLight);

    const ambientLight = new AmbientLight(isDark ? 0x1e293b : 0xffffff, isDark ? 0.5 : 0.55);
    scene.add(ambientLight);

    // Cahaya matahari hangat keemasan (menyerupai pencahayaan senja kompleks pabrik PKT di Bontang)
    const keyLight = new DirectionalLight(isDark ? 0xffd6a5 : 0xfff7ed, isDark ? 1.35 : 1.65);
    keyLight.position.set(-18, 22, 18);
    if (tier === 'high') {
        keyLight.castShadow = true;
        keyLight.shadow.mapSize.set(1024, 1024);
    }
    scene.add(keyLight);

    // Rim light biru sejuk dari sisi kanan untuk kontras baja & kaca
    const rimLight = new DirectionalLight(PKT_COLORS.blueBright, isDark ? 0.85 : 0.55);
    rimLight.position.set(16, 14, -10);
    scene.add(rimLight);

    // Cahaya lokal flare stack & pos receiving
    const flareLight = new PointLight(PKT_COLORS.orange, isDark ? 4.2 : 1.8, 36, 1.4);
    flareLight.position.set(10.5, 13.5, -4.5);
    scene.add(flareLight);

    const receivingLight = new PointLight(PKT_COLORS.orange, isDark ? 3.2 : 1.5, 34, 1.4);
    receivingLight.position.set(0, 5.5, -15.5);
    scene.add(receivingLight);

    const materialLight = new PointLight(PKT_COLORS.blueBright, isDark ? 3.4 : 1.8, 36, 1.4);
    materialLight.position.set(0, 6.5, -55);
    scene.add(materialLight);

    // Bangun dunia 3D Kompleks Pabrik & Logistik PKT
    const ground = buildGround(isDark);
    const plantComplex = buildPktPlantComplex(isDark);
    const logisticsYard = buildCrateStacks(tier === 'high' ? 80 : 32, isDark);
    const unitBuildings = buildUnitBuildings(isDark);
    const conveyor = buildConveyor(5);
    const scannerGate = buildScannerGate();
    const materialShowcase = buildMaterialCrates();
    const alexHub = buildAlexOrb();
    const particles = buildParticles(tier === 'high' ? 1800 : 480, isDark);

    scene.add(
        ground.group,
        plantComplex.group,
        logisticsYard.mesh,
        unitBuildings.group,
        conveyor.group,
        scannerGate.group,
        materialShowcase.group,
        alexHub.group,
        particles.points
    );

    // State kamera & animasi
    let currentChapter = 0;
    let currentProgress = 0;
    let conveyorProgress = 0;
    let unitProgress = 0;

    const desiredCamPos = new Vector3(-2.2, 8.2, 18.8);
    const desiredLookAt = new Vector3(-0.8, 3.8, -1.5);
    const currentLookAt = new Vector3(-0.8, 3.8, -1.5);
    let desiredFov = 48;

    let pointerX = 0;
    let pointerY = 0;
    let smoothPointerX = 0;
    let smoothPointerY = 0;

    let desiredDim = 0;
    let currentDim = 0;

    let rafId = null;
    let running = false;
    let isPageHidden = document.hidden;
    let isCanvasVisible = true;
    let lastTimestamp = 0;
    let elapsed = 0;
    let resizeTimer = null;
    let disposed = false;

    function applyDimStyle(amount) {
        const clamped = Math.max(0, Math.min(1, amount));
        canvas.style.opacity = String(1 - clamped * 0.72);
    }

    function updateDesiredCamera() {
        const kf = CHAPTER_KEYFRAMES[currentChapter] || CHAPTER_KEYFRAMES[0];
        const eased = easeInOutCubic(currentProgress);

        desiredCamPos.set(
            lerp(kf.startPos[0], kf.endPos[0], eased),
            lerp(kf.startPos[1], kf.endPos[1], eased),
            lerp(kf.startPos[2], kf.endPos[2], eased)
        );
        desiredLookAt.set(
            lerp(kf.startTarget[0], kf.endTarget[0], eased),
            lerp(kf.startTarget[1], kf.endTarget[1], eased),
            lerp(kf.startTarget[2], kf.endTarget[2], eased)
        );
        desiredFov = lerp(kf.startFov, kf.endFov, eased);
    }

    function renderFrame(timestamp) {
        if (!running || disposed) {
            return;
        }

        rafId = window.requestAnimationFrame(renderFrame);

        if (isPageHidden || !isCanvasVisible) {
            lastTimestamp = timestamp;
            return;
        }

        const dt = lastTimestamp ? Math.min((timestamp - lastTimestamp) / 1000, 0.05) : 0.016;
        lastTimestamp = timestamp;
        elapsed += dt;

        const damp = Math.min(1, dt * 5.2);

        // Pointer parallax halus
        smoothPointerX += (pointerX - smoothPointerX) * damp;
        smoothPointerY += (pointerY - smoothPointerY) * damp;

        const targetPosX = desiredCamPos.x + smoothPointerX * 1.25;
        const targetPosY = desiredCamPos.y + smoothPointerY * 0.65;
        const targetPosZ = desiredCamPos.z;

        camera.position.x += (targetPosX - camera.position.x) * damp;
        camera.position.y += (targetPosY - camera.position.y) * damp;
        camera.position.z += (targetPosZ - camera.position.z) * damp;

        currentLookAt.x += (desiredLookAt.x + smoothPointerX * 0.4 - currentLookAt.x) * damp;
        currentLookAt.y += (desiredLookAt.y + smoothPointerY * 0.25 - currentLookAt.y) * damp;
        currentLookAt.z += (desiredLookAt.z - currentLookAt.z) * damp;

        if (Math.abs(camera.fov - desiredFov) > 0.02) {
            camera.fov += (desiredFov - camera.fov) * damp;
            camera.updateProjectionMatrix();
        }

        camera.lookAt(currentLookAt);

        if (Math.abs(currentDim - desiredDim) > 0.004) {
            currentDim += (desiredDim - currentDim) * damp;
            applyDimStyle(currentDim);
        }

        // Animasi dunia industri
        plantComplex.update(elapsed);
        unitBuildings.update(elapsed, unitProgress);
        conveyor.update(elapsed, conveyorProgress);
        scannerGate.update(elapsed);
        materialShowcase.update(elapsed, dt);
        alexHub.update(elapsed);
        particles.update(elapsed);

        flareLight.intensity = (isDark ? 4.0 : 1.7) + Math.sin(elapsed * 14) * 0.6;

        renderer.render(scene, camera);
    }

    function doResize(force = false) {
        if (disposed) {
            return;
        }
        const size = getStageSize(canvas);
        if (!force && isCoarsePointer && size.width === lastWidth && Math.abs(size.height - lastHeight) < 140) {
            return;
        }
        lastWidth = size.width;
        lastHeight = size.height;
        camera.aspect = lastWidth / lastHeight;
        camera.updateProjectionMatrix();
        renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, maxDpr));
        renderer.setSize(lastWidth, lastHeight, false);
    }

    function onResizeDebounced() {
        if (resizeTimer) {
            window.clearTimeout(resizeTimer);
        }
        resizeTimer = window.setTimeout(() => doResize(false), 150);
    }

    function onVisibilityChange() {
        isPageHidden = document.hidden;
    }

    function onContextLost(event) {
        event.preventDefault();
        stop();
        if (onContextLostCallback) {
            onContextLostCallback();
        } else {
            document.documentElement.classList.remove('immersive-active', 'immersive-tier-high', 'immersive-tier-low');
            document.documentElement.classList.add('immersive-off');
        }
    }

    window.addEventListener('resize', onResizeDebounced, { passive: true });
    document.addEventListener('visibilitychange', onVisibilityChange);
    canvas.addEventListener('webglcontextlost', onContextLost, false);

    let intersectionObserver = null;
    if (typeof IntersectionObserver === 'function') {
        intersectionObserver = new IntersectionObserver(
            (entries) => {
                if (entries[0]) {
                    isCanvasVisible = entries[0].isIntersecting;
                }
            },
            { threshold: 0.01 }
        );
        intersectionObserver.observe(canvas);
    }

    function start() {
        if (running || disposed) {
            return;
        }
        running = true;
        lastTimestamp = 0;
        rafId = window.requestAnimationFrame(renderFrame);
    }

    function stop() {
        running = false;
        if (rafId !== null) {
            window.cancelAnimationFrame(rafId);
            rafId = null;
        }
    }

    function disposeObjectTree(rootObj) {
        rootObj.traverse((node) => {
            if (node.geometry && typeof node.geometry.dispose === 'function') {
                node.geometry.dispose();
            }
            if (node.material) {
                const mats = Array.isArray(node.material) ? node.material : [node.material];
                mats.forEach((m) => {
                    if (m.map && typeof m.map.dispose === 'function') {
                        m.map.dispose();
                    }
                    if (typeof m.dispose === 'function') {
                        m.dispose();
                    }
                });
            }
        });
    }

    updateDesiredCamera();
    applyDimStyle(0);

    return {
        setChapter(index, progress) {
            currentChapter = index;
            currentProgress = Math.max(0, Math.min(1, progress));
            if (index === 1) {
                unitProgress = currentProgress;
            }
            if (index === 2) {
                conveyorProgress = currentProgress;
            }
            updateDesiredCamera();
        },

        setPointer(x, y) {
            pointerX = Math.max(-1, Math.min(1, x));
            pointerY = Math.max(-1, Math.min(1, y));
        },

        setTheme(dark) {
            isDark = Boolean(dark);
            const hex = isDark ? 0x0d1117 : 0xe6eaef;
            scene.fog = new FogExp2(hex, isDark ? 0.0135 : 0.0115);
            renderer.toneMappingExposure = isDark ? 1.15 : 1.06;

            hemiLight.color.setHex(isDark ? 0x93c5fd : 0xf8fafc);
            hemiLight.groundColor.setHex(isDark ? 0x0d1117 : 0x94a3b8);
            hemiLight.intensity = isDark ? 0.95 : 1.45;

            ambientLight.color.setHex(isDark ? 0x1e293b : 0xffffff);
            ambientLight.intensity = isDark ? 0.5 : 0.55;

            keyLight.color.setHex(isDark ? 0xffd6a5 : 0xfff7ed);
            keyLight.intensity = isDark ? 1.35 : 1.65;
            rimLight.intensity = isDark ? 0.85 : 0.55;
            receivingLight.intensity = isDark ? 3.2 : 1.5;
            materialLight.intensity = isDark ? 3.4 : 1.8;

            ground.setTheme(isDark);
            plantComplex.setTheme(isDark);
            logisticsYard.setTheme(isDark);
            unitBuildings.setTheme(isDark);
            particles.setTheme(isDark);
        },

        highlightMaterial(code) {
            materialShowcase.setHighlight(code || null);
        },

        setDim(amount) {
            desiredDim = Math.max(0, Math.min(1, Number(amount) || 0));
        },

        resize() {
            doResize(true);
        },

        start,
        stop,

        dispose() {
            if (disposed) {
                return;
            }
            disposed = true;
            stop();

            if (resizeTimer) {
                window.clearTimeout(resizeTimer);
                resizeTimer = null;
            }

            window.removeEventListener('resize', onResizeDebounced);
            document.removeEventListener('visibilitychange', onVisibilityChange);
            canvas.removeEventListener('webglcontextlost', onContextLost);

            if (intersectionObserver) {
                intersectionObserver.disconnect();
                intersectionObserver = null;
            }

            disposeObjectTree(scene);
            renderer.dispose();
            canvas.style.opacity = '';
        },
    };
}
