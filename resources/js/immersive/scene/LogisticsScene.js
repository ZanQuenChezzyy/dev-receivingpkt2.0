/**
 * Scene Controller 3D Prosedural Beranda Departemen PP&P
 *
 * Mengelola WebGLRenderer, kamera sinematik dengan 7 keyframe bab,
 * pencahayaan adaptif tema terang/gelap, pointer parallax, dan teardown penuh.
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
    buildHeroLandmark,
    buildMaterialCrates,
    buildParticles,
    buildScannerGate,
    buildUnitTowers,
    PKT_COLORS,
} from './builders.js';

/**
 * 7 Keyframe Sinematik untuk Bab 0..6
 */
export const CHAPTER_KEYFRAMES = {
    0: {
        // Hero: kamera turun menuju monumen ring logistik PKT dengan depth koridor yang jelas
        startPos: [0, 5.8, 13.6],
        endPos: [0, 4.0, 9.8],
        startTarget: [0, 3.6, -2.5],
        endTarget: [0, 3.2, -7.5],
        startFov: 48,
        endFov: 44,
    },
    1: {
        // #unit-ppp: mengorbit 3 menara unit (Perencanaan, Receiving, Pergudangan)
        startPos: [-8.2, 6.2, -3.2],
        endPos: [8.2, 5.4, -4.4],
        startTarget: [-1.5, 3.3, -16],
        endTarget: [1.5, 3.4, -16],
        startFov: 45,
        endFov: 44,
    },
    2: {
        // #alur-kerja-ppp: mengikuti peti bergerak melintasi 5 stasiun konveyor
        startPos: [-8.8, 5.2, -19.5],
        endPos: [8.8, 4.9, -20.2],
        startTarget: [-7.5, 2.1, -29.8],
        endTarget: [7.5, 2.1, -29.8],
        startFov: 45,
        endFov: 45,
    },
    3: {
        // #fitur-layanan (login): meluncur mendekati gerbang pemindai QR
        startPos: [-1.8, 4.1, -34.2],
        endPos: [1.4, 3.5, -40.2],
        startTarget: [0, 2.8, -45.5],
        endTarget: [0, 2.7, -46.5],
        startFov: 44,
        endFov: 42,
    },
    4: {
        // #alur-proses (login): kamera menjauh & meredup agar diagram SOP SVG mudah dibaca
        startPos: [0, 9.2, -46.5],
        endPos: [0, 10.4, -50.8],
        startTarget: [0, 2.4, -55.5],
        endTarget: [0, 2.2, -57.5],
        startFov: 46,
        endFov: 46,
    },
    5: {
        // #tipe-material: busur pameran 5 peti MTART ZSP..ZFP
        startPos: [-4.4, 3.9, -50.2],
        endPos: [4.4, 3.7, -50.6],
        startTarget: [-0.8, 2.1, -60],
        endTarget: [0.8, 2.1, -60],
        startFov: 42,
        endFov: 42,
    },
    6: {
        // ALEX Spotlight: mendekat ke orb ALEX yang mengarah ke chatbot pojok kanan bawah
        startPos: [-2.2, 3.9, -63.8],
        endPos: [1.5, 3.05, -66.2],
        startTarget: [3.8, 2.65, -74.5],
        endTarget: [4.3, 2.75, -74.5],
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
    renderer.toneMappingExposure = isDark ? 1.15 : 1.05;
    renderer.outputColorSpace = SRGBColorSpace;
    renderer.shadowMap.enabled = tier === 'high';

    const initialSize = getStageSize(canvas);
    let lastWidth = initialSize.width;
    let lastHeight = initialSize.height;
    renderer.setSize(lastWidth, lastHeight, false);

    const scene = new Scene();
    const bgColor = new Color(isDark ? 0x0d1117 : 0xe6eaef);
    scene.fog = new FogExp2(bgColor.getHex(), isDark ? 0.015 : 0.013);

    const camera = new PerspectiveCamera(48, lastWidth / lastHeight, 0.1, 160);
    camera.position.set(0, 5.8, 13.6);

    // Pencahayaan korporat adaptif
    const hemiLight = new HemisphereLight(
        isDark ? 0x93c5fd : 0xffffff,
        isDark ? 0x0d1117 : 0xcbd5e1,
        isDark ? 0.95 : 1.35
    );
    scene.add(hemiLight);

    const ambientLight = new AmbientLight(isDark ? 0x1e293b : 0xf8fafc, isDark ? 0.45 : 0.55);
    scene.add(ambientLight);

    const keyLight = new DirectionalLight(0xffffff, isDark ? 1.2 : 1.45);
    keyLight.position.set(14, 24, 16);
    if (tier === 'high') {
        keyLight.castShadow = true;
        keyLight.shadow.mapSize.set(1024, 1024);
    }
    scene.add(keyLight);

    const orangeAccentLight = new PointLight(PKT_COLORS.orange, isDark ? 3.2 : 1.8, 38, 1.4);
    orangeAccentLight.position.set(-4, 6, -18);
    scene.add(orangeAccentLight);

    const blueAccentLight = new PointLight(PKT_COLORS.blueBright, isDark ? 3.4 : 1.9, 44, 1.4);
    blueAccentLight.position.set(6, 7, -46);
    scene.add(blueAccentLight);

    // Bangun dunia prosedural
    const ground = buildGround(isDark);
    const heroLandmark = buildHeroLandmark();
    const crateStacks = buildCrateStacks(tier === 'high' ? 84 : 36, isDark);
    const unitTowers = buildUnitTowers();
    const conveyor = buildConveyor(5);
    const scannerGate = buildScannerGate();
    const materialCrates = buildMaterialCrates();
    const alexOrb = buildAlexOrb();
    const particles = buildParticles(tier === 'high' ? 2500 : 600, isDark);

    scene.add(
        ground.group,
        heroLandmark.group,
        crateStacks.mesh,
        unitTowers.group,
        conveyor.group,
        scannerGate.group,
        materialCrates.group,
        alexOrb.group,
        particles.points
    );

    // State kamera & animasi
    let currentChapter = 0;
    let currentProgress = 0;
    let conveyorProgress = 0;
    let towerProgress = 0;

    const desiredCamPos = new Vector3(0, 9.5, 17.5);
    const desiredLookAt = new Vector3(0, 4.2, -3.5);
    const currentLookAt = new Vector3(0, 4.2, -3.5);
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

        // Pointer parallax halus (maks ~0.15 rad rotasi relatif)
        smoothPointerX += (pointerX - smoothPointerX) * damp;
        smoothPointerY += (pointerY - smoothPointerY) * damp;

        const targetPosX = desiredCamPos.x + smoothPointerX * 1.15;
        const targetPosY = desiredCamPos.y + smoothPointerY * 0.65;
        const targetPosZ = desiredCamPos.z;

        camera.position.x += (targetPosX - camera.position.x) * damp;
        camera.position.y += (targetPosY - camera.position.y) * damp;
        camera.position.z += (targetPosZ - camera.position.z) * damp;

        currentLookAt.x += (desiredLookAt.x + smoothPointerX * 0.35 - currentLookAt.x) * damp;
        currentLookAt.y += (desiredLookAt.y + smoothPointerY * 0.25 - currentLookAt.y) * damp;
        currentLookAt.z += (desiredLookAt.z - currentLookAt.z) * damp;

        if (Math.abs(camera.fov - desiredFov) > 0.02) {
            camera.fov += (desiredFov - camera.fov) * damp;
            camera.updateProjectionMatrix();
        }

        camera.lookAt(currentLookAt);

        // Redupkan kanvas halus (misal pada Bab 4 diagram SOP)
        if (Math.abs(currentDim - desiredDim) > 0.004) {
            currentDim += (desiredDim - currentDim) * damp;
            applyDimStyle(currentDim);
        }

        // Update animasi prosedural tiap objek
        heroLandmark.update(elapsed);
        unitTowers.update(elapsed, towerProgress);
        conveyor.update(elapsed, conveyorProgress);
        scannerGate.update(elapsed);
        materialCrates.update(elapsed, dt);
        alexOrb.update(elapsed);
        particles.update(elapsed);

        renderer.render(scene, camera);
    }

    function doResize(force = false) {
        if (disposed) {
            return;
        }
        const size = getStageSize(canvas);
        // Pada perangkat sentuh mobile, abaikan perubahan tinggi kecil (< 140px) akibat address bar iOS Safari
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
                towerProgress = currentProgress;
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
            scene.fog = new FogExp2(hex, isDark ? 0.015 : 0.013);
            renderer.toneMappingExposure = isDark ? 1.15 : 1.05;

            hemiLight.color.setHex(isDark ? 0x93c5fd : 0xffffff);
            hemiLight.groundColor.setHex(isDark ? 0x0d1117 : 0xcbd5e1);
            hemiLight.intensity = isDark ? 0.95 : 1.35;

            ambientLight.color.setHex(isDark ? 0x1e293b : 0xf8fafc);
            ambientLight.intensity = isDark ? 0.45 : 0.55;

            keyLight.intensity = isDark ? 1.2 : 1.45;
            orangeAccentLight.intensity = isDark ? 3.2 : 1.8;
            blueAccentLight.intensity = isDark ? 3.4 : 1.9;

            ground.setTheme(isDark);
            crateStacks.setTheme(isDark);
            particles.setTheme(isDark);
        },

        highlightMaterial(code) {
            materialCrates.setHighlight(code || null);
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
