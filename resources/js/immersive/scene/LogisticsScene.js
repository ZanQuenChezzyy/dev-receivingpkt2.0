/**
 * Scene Controller WebGL Three.js PBR untuk Hybrid Alpine Tower Ride Beranda PKT
 *
 * - Pencahayaan studio PBR menggunakan RoomEnvironment + PMREMGenerator + ACESFilmicToneMapping.
 * - Mode 'ambient' (Bab 0–4): partikel atmosfer halus di atas 7 diorama HD tanpa menutupi gedung.
 * - Mode 'materials' (Bab 5): panggung pedestal interaktif 5 Tipe Material SAP (ZSP, ZRM, ZPM, ZSM, ZFP + npk-pelangi.png).
 * - Mode 'alex' (Bab 6): panggung interaktif 3D Drone Inspeksi & Inti Telemetri ALEX.
 * - Mendukung drag-to-orbit (addOrbitDelta) dan teardown bersih penuh pada dispose().
 */
import {
    ACESFilmicToneMapping,
    AmbientLight,
    BufferAttribute,
    BufferGeometry,
    CylinderGeometry,
    DirectionalLight,
    Group,
    HemisphereLight,
    Mesh,
    MeshStandardMaterial,
    PerspectiveCamera,
    PMREMGenerator,
    PointLight,
    Points,
    PointsMaterial,
    Scene,
    SRGBColorSpace,
    TorusGeometry,
    Vector3,
    WebGLRenderer,
} from 'three';
import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';
import {
    buildAlexDrone,
    buildZfpNpkPelangiSack,
    buildZpmPackagingSacks,
    buildZrmCargoShip,
    buildZsmIbcTank,
    buildZspSparepart,
    PKT_PALETTE,
} from './ShowcaseModels.js';

const MATERIAL_CODES = ['ZSP', 'ZRM', 'ZPM', 'ZSM', 'ZFP'];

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
 * Bangun partikel atmosfer halus yang tidak mengganggu keterbacaan diorama HD.
 *
 * @param {number} count
 * @returns {{ points: Points, update: (elapsed: number) => void }}
 */
function buildAmbientParticles(count) {
    const positions = new Float32Array(count * 3);
    for (let i = 0; i < count; i++) {
        positions[i * 3] = (Math.random() - 0.5) * 18;
        positions[i * 3 + 1] = (Math.random() - 0.5) * 10;
        positions[i * 3 + 2] = (Math.random() - 0.5) * 10 - 2;
    }

    const geo = new BufferGeometry();
    geo.setAttribute('position', new BufferAttribute(positions, 3));
    const mat = new PointsMaterial({
        color: 0xe0f2fe,
        size: 0.045,
        transparent: true,
        opacity: 0.42,
        depthWrite: false,
    });

    const points = new Points(geo, mat);
    return {
        points,
        update(elapsed) {
            points.rotation.y = elapsed * 0.018;
            points.position.y = Math.sin(elapsed * 0.25) * 0.16;
        },
    };
}

/**
 * Bangun pedestal pameran industri bercahaya untuk menopang model 3D.
 *
 * @returns {{ group: Group, ring: Mesh }}
 */
function buildShowcasePedestal() {
    const group = new Group();

    const base = new Mesh(
        new CylinderGeometry(1.75, 1.92, 0.16, 48),
        new MeshStandardMaterial({
            color: 0x0f1f3d,
            metalness: 0.72,
            roughness: 0.28,
        })
    );
    base.position.y = -0.09;

    const topPlate = new Mesh(
        new CylinderGeometry(1.62, 1.66, 0.04, 48),
        new MeshStandardMaterial({
            color: 0x1e3a6d,
            metalness: 0.65,
            roughness: 0.22,
        })
    );
    topPlate.position.y = 0.01;

    const ring = new Mesh(
        new TorusGeometry(1.68, 0.022, 12, 64),
        new MeshStandardMaterial({
            color: PKT_PALETTE.orange,
            emissive: PKT_PALETTE.orange,
            emissiveIntensity: 1.15,
            roughness: 0.2,
        })
    );
    ring.rotation.x = Math.PI * 0.5;
    ring.position.y = 0.025;

    const outerHalo = new Mesh(
        new TorusGeometry(1.94, 0.012, 10, 64),
        new MeshStandardMaterial({
            color: PKT_PALETTE.blueBright,
            emissive: PKT_PALETTE.blueBright,
            emissiveIntensity: 0.65,
            transparent: true,
            opacity: 0.55,
        })
    );
    outerHalo.rotation.x = Math.PI * 0.5;
    outerHalo.position.y = -0.08;

    group.add(base, topPlate, ring, outerHalo);
    return { group, ring };
}

/**
 * Buat SceneController PBR untuk kanvas WebGL beranda.
 *
 * @param {HTMLCanvasElement} canvas
 * @param {{ tier: 'low' | 'high', isDark: boolean, npkTextureUrl?: string, onContextLost?: () => void }} opts
 */
export function createLogisticsScene(canvas, opts) {
    const tier = opts?.tier === 'high' ? 'high' : 'low';
    const onContextLostCallback = typeof opts?.onContextLost === 'function' ? opts.onContextLost : null;
    const npkTextureUrl = opts?.npkTextureUrl || '/images/materials/npk-pelangi.png';
    let isDark = Boolean(opts?.isDark);

    const renderer = new WebGLRenderer({
        canvas,
        antialias: tier === 'high',
        alpha: true,
        powerPreference: 'high-performance',
    });

    const maxDpr = tier === 'high' ? 1.75 : 1.25;
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, maxDpr));
    renderer.toneMapping = ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.12;
    renderer.outputColorSpace = SRGBColorSpace;
    renderer.setClearColor(0x000000, 0);

    const initialSize = getStageSize(canvas);
    let lastWidth = initialSize.width;
    let lastHeight = initialSize.height;
    renderer.setSize(lastWidth, lastHeight, false);

    const scene = new Scene();

    // Studio IBL PBR via RoomEnvironment + PMREMGenerator
    const pmremGenerator = new PMREMGenerator(renderer);
    const roomEnv = new RoomEnvironment();
    const envRenderTarget = pmremGenerator.fromScene(roomEnv, 0.04);
    scene.environment = envRenderTarget.texture;
    roomEnv.dispose();

    const camera = new PerspectiveCamera(38, lastWidth / lastHeight, 0.1, 80);
    camera.position.set(0, 2.25, 6.4);

    // Pencahayaan studio 3-titik untuk menonjolkan logam, kaca, HDPE, dan karung
    const hemiLight = new HemisphereLight(0xf8fafc, 0x1e293b, 0.85);
    const ambientLight = new AmbientLight(0xffffff, 0.35);

    const keyLight = new DirectionalLight(0xfff5e6, 1.9);
    keyLight.position.set(5, 8, 6);

    const rimLight = new DirectionalLight(0x93c5fd, 1.25);
    rimLight.position.set(-6, 5, -5);

    const accentPoint = new PointLight(PKT_PALETTE.orange, 2.2, 16, 1.5);
    accentPoint.position.set(2.5, 3.2, 3.5);

    scene.add(hemiLight, ambientLight, keyLight, rimLight, accentPoint);

    // 1. Partikel atmosfer ringan
    const ambientParticles = buildAmbientParticles(tier === 'high' ? 280 : 120);
    scene.add(ambientParticles.points);

    // 2. Panggung Showcase 3D (diposisikan ke sisi terbuka viewport agar tidak tertindih kartu)
    const showcaseAnchor = new Group();
    showcaseAnchor.visible = false;
    scene.add(showcaseAnchor);

    const turntable = new Group();
    showcaseAnchor.add(turntable);

    const pedestal = buildShowcasePedestal();
    turntable.add(pedestal.group);

    // Bangun seluruh 5 model material + 1 drone ALEX
    const materialEntries = {
        ZSP: buildZspSparepart(),
        ZRM: buildZrmCargoShip(),
        ZPM: buildZpmPackagingSacks(),
        ZSM: buildZsmIbcTank(),
        ZFP: buildZfpNpkPelangiSack(npkTextureUrl),
    };

    const materialHolder = new Group();
    turntable.add(materialHolder);

    MATERIAL_CODES.forEach((code) => {
        const entry = materialEntries[code];
        entry.group.visible = code === 'ZSP';
        entry.group.scale.setScalar(code === 'ZSP' ? 1 : 0.001);
        materialHolder.add(entry.group);
    });

    const alexEntry = buildAlexDrone();
    alexEntry.group.visible = false;
    alexEntry.group.scale.setScalar(0.001);
    turntable.add(alexEntry.group);

    // State interaksi & animasi
    /** @type {'ambient' | 'materials' | 'alex'} */
    let showcaseMode = 'ambient';
    let activeMaterialCode = 'ZSP';
    let targetShowcaseScale = 0;
    let currentShowcaseScale = 0;

    let orbitYaw = 0;
    let orbitPitch = 0.08;
    let targetOrbitYaw = 0;
    let targetOrbitPitch = 0.08;

    let pointerX = 0;
    let pointerY = 0;
    let smoothPointerX = 0;
    let smoothPointerY = 0;

    let desiredDim = 0;
    let currentDim = 0;

    const lookAtVec = new Vector3(0, 0.9, 0);

    let rafId = null;
    let running = false;
    let isPageHidden = document.hidden;
    let lastTimestamp = 0;
    let elapsed = 0;
    let resizeTimer = null;
    let disposed = false;

    function updateStageAnchorPlacement() {
        const isDesktop = lastWidth >= 1024;
        if (showcaseMode === 'materials') {
            // Desktop: kanan terbuka (x = +1.38); Mobile: bagian atas terbuka (x = 0, y = +0.15)
            showcaseAnchor.position.set(isDesktop ? 1.38 : 0, isDesktop ? -0.95 : -0.45, 0);
        } else if (showcaseMode === 'alex') {
            showcaseAnchor.position.set(isDesktop ? 1.48 : 0, isDesktop ? -0.82 : -0.4, 0);
        } else {
            showcaseAnchor.position.set(0, -1.2, 0);
        }
    }

    function applyDimStyle(amount) {
        const clamped = Math.max(0, Math.min(1, amount));
        canvas.style.opacity = String(1 - clamped * 0.78);
    }

    function renderLoop(timestamp) {
        if (!running || disposed) {
            return;
        }
        rafId = window.requestAnimationFrame(renderLoop);

        if (isPageHidden) {
            return;
        }

        const dt = lastTimestamp ? Math.min(0.05, (timestamp - lastTimestamp) / 1000) : 0.016;
        lastTimestamp = timestamp;
        elapsed += dt;

        // Smooth pointer & orbit
        smoothPointerX += (pointerX - smoothPointerX) * 0.07;
        smoothPointerY += (pointerY - smoothPointerY) * 0.07;
        orbitYaw += (targetOrbitYaw - orbitYaw) * 0.12;
        orbitPitch += (targetOrbitPitch - orbitPitch) * 0.12;

        // Dim smoothing
        if (Math.abs(desiredDim - currentDim) > 0.002) {
            currentDim += (desiredDim - currentDim) * 0.12;
            applyDimStyle(currentDim);
        }

        // Partikel atmosfer lembut selalu aktif
        ambientParticles.update(elapsed);

        // Transisi skala panggung showcase (0 saat ambient, 1 saat materials/alex)
        targetShowcaseScale = showcaseMode === 'ambient' ? 0 : 1;
        currentShowcaseScale += (targetShowcaseScale - currentShowcaseScale) * 0.11;

        const showStage = currentShowcaseScale > 0.015;
        showcaseAnchor.visible = showStage;

        if (showStage) {
            const aspect = lastWidth / Math.max(lastHeight, 1);
            const responsiveBaseScale = lastWidth >= 1024 ? 1.0 : Math.min(0.84, Math.max(0.54, aspect * 1.12));
            showcaseAnchor.scale.setScalar(currentShowcaseScale * responsiveBaseScale);
            updateStageAnchorPlacement();

            // Putaran otomatis halus + offset drag-to-orbit + sedikit parallax pointer
            turntable.rotation.y = elapsed * 0.34 + orbitYaw + smoothPointerX * 0.18;
            turntable.rotation.x = orbitPitch + smoothPointerY * 0.08;

            const showMaterials = showcaseMode === 'materials';
            const showAlex = showcaseMode === 'alex';

            pedestal.group.visible = showMaterials;

            MATERIAL_CODES.forEach((code) => {
                const entry = materialEntries[code];
                const targetS = showMaterials && code === activeMaterialCode ? 1 : 0;
                const nextS = entry.group.scale.x + (targetS - entry.group.scale.x) * 0.14;
                if (nextS < 0.01) {
                    entry.group.visible = false;
                    entry.group.scale.setScalar(0.001);
                } else {
                    entry.group.visible = true;
                    entry.group.scale.setScalar(nextS);
                    entry.update(elapsed);
                }
            });

            const alexTargetS = showAlex ? 1 : 0;
            const nextAlexS = alexEntry.group.scale.x + (alexTargetS - alexEntry.group.scale.x) * 0.14;
            if (nextAlexS < 0.01) {
                alexEntry.group.visible = false;
                alexEntry.group.scale.setScalar(0.001);
            } else {
                alexEntry.group.visible = true;
                alexEntry.group.scale.setScalar(nextAlexS);
                alexEntry.update(elapsed);
            }
        }

        // Kamera ringan mengikuti pointer & menyesuaikan jarak pada layar sempit
        const aspect = lastWidth / Math.max(lastHeight, 1);
        camera.position.x = smoothPointerX * 0.25;
        camera.position.y = 2.18 + smoothPointerY * 0.16;
        camera.position.z = lastWidth >= 1024 ? 6.35 : Math.max(7.2, 4.1 / Math.max(aspect, 0.42));
        lookAtVec.set(0, 0.15, 0);
        camera.lookAt(lookAtVec);

        renderer.render(scene, camera);
    }

    function handleResize() {
        if (disposed) {
            return;
        }
        const { width, height } = getStageSize(canvas);
        if (width === lastWidth && height === lastHeight) {
            return;
        }
        lastWidth = width;
        lastHeight = height;
        camera.aspect = width / height;
        camera.updateProjectionMatrix();
        renderer.setSize(width, height, false);
        updateStageAnchorPlacement();
    }

    const onWindowResize = () => {
        if (resizeTimer) {
            window.clearTimeout(resizeTimer);
        }
        resizeTimer = window.setTimeout(handleResize, 120);
    };

    const onVisibilityChange = () => {
        isPageHidden = document.hidden;
        if (!isPageHidden) {
            lastTimestamp = 0;
        }
    };

    const onContextLost = (event) => {
        event.preventDefault();
        running = false;
        if (rafId !== null) {
            window.cancelAnimationFrame(rafId);
            rafId = null;
        }
        if (onContextLostCallback) {
            onContextLostCallback();
        }
    };

    window.addEventListener('resize', onWindowResize, { passive: true });
    document.addEventListener('visibilitychange', onVisibilityChange);
    canvas.addEventListener('webglcontextlost', onContextLost, false);

    return {
        start() {
            if (disposed || running) {
                return;
            }
            running = true;
            lastTimestamp = 0;
            rafId = window.requestAnimationFrame(renderLoop);
        },
        setChapter(chapterIndex) {
            if (chapterIndex === 5) {
                showcaseMode = 'materials';
            } else if (chapterIndex === 6) {
                showcaseMode = 'alex';
            } else {
                showcaseMode = 'ambient';
            }
            updateStageAnchorPlacement();
        },
        setShowcaseMode(mode) {
            if (mode === 'materials' || mode === 'alex' || mode === 'ambient') {
                showcaseMode = mode;
                updateStageAnchorPlacement();
            }
        },
        highlightMaterial(code) {
            if (code && MATERIAL_CODES.includes(code)) {
                activeMaterialCode = code;
            }
        },
        addOrbitDelta(dx, dy) {
            targetOrbitYaw += (Number(dx) || 0) * 0.0085;
            targetOrbitPitch = Math.max(-0.42, Math.min(0.55, targetOrbitPitch + (Number(dy) || 0) * 0.0055));
        },
        setPointer(nx, ny) {
            pointerX = Math.max(-1, Math.min(1, Number(nx) || 0));
            pointerY = Math.max(-1, Math.min(1, Number(ny) || 0));
        },
        setTheme(darkFlag) {
            isDark = Boolean(darkFlag);
            renderer.toneMappingExposure = isDark ? 1.18 : 1.08;
        },
        setDim(amount) {
            desiredDim = Math.max(0, Math.min(1, Number(amount) || 0));
        },
        dispose() {
            if (disposed) {
                return;
            }
            disposed = true;
            running = false;

            if (rafId !== null) {
                window.cancelAnimationFrame(rafId);
                rafId = null;
            }
            if (resizeTimer) {
                window.clearTimeout(resizeTimer);
                resizeTimer = null;
            }

            window.removeEventListener('resize', onWindowResize);
            document.removeEventListener('visibilitychange', onVisibilityChange);
            canvas.removeEventListener('webglcontextlost', onContextLost);

            // Bersihkan tekstur khusus (termasuk npk-pelangi.png) & deduplikasi dispose agar bebas kebocoran
            MATERIAL_CODES.forEach((code) => {
                if (typeof materialEntries[code].dispose === 'function') {
                    materialEntries[code].dispose();
                }
            });
            if (typeof alexEntry.dispose === 'function') {
                alexEntry.dispose();
            }

            const geometries = new Set();
            const materials = new Set();
            const textures = new Set();

            scene.traverse((obj) => {
                if (obj.geometry && typeof obj.geometry.dispose === 'function') {
                    geometries.add(obj.geometry);
                }
                if (obj.material) {
                    const mats = Array.isArray(obj.material) ? obj.material : [obj.material];
                    mats.forEach((mat) => {
                        if (mat && typeof mat.dispose === 'function') {
                            materials.add(mat);
                            if (mat.map && typeof mat.map.dispose === 'function') {
                                textures.add(mat.map);
                            }
                        }
                    });
                }
            });

            textures.forEach((tex) => tex.dispose());
            materials.forEach((mat) => mat.dispose());
            geometries.forEach((geo) => geo.dispose());

            scene.environment = null;
            scene.clear();
            envRenderTarget.dispose();
            pmremGenerator.dispose();
            renderer.forceContextLoss();
            renderer.dispose();
            canvas.style.opacity = '';
        },
    };
}
