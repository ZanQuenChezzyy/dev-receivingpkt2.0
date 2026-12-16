/**
 * Scene Controller WebGL Three.js PBR — Panggung 5 Material SAP (ZSP–ZFP + npk-pelangi.png) & Otak Robot AI ALEX
 *
 * Berjalan secara transparan (alpha: true) di atas 7 diorama HD & kanvas video terbang drone #alpine-flight:
 *  - Mode 'ambient' (Bab 0–4): partikel atmosfer halus tanpa menutupi visual diorama/video HD.
 *  - Mode 'materials' (Bab 5): panggung pedestal PBR interaktif 5 Tipe Material SAP (drag-to-orbit).
 *  - Mode 'alex' (Bab 6): panggung PBR interaktif 3D Otak Robot AI & Jaringan Saraf ALEX.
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
    buildAlexAiBrain,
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
        size: 0.04,
        transparent: true,
        opacity: 0.34,
        depthWrite: false,
    });

    const points = new Points(geo, mat);
    return {
        points,
        update(elapsed) {
            points.rotation.y = elapsed * 0.016;
            points.position.y = Math.sin(elapsed * 0.25) * 0.14;
        },
    };
}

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
 * Buat SceneController PBR transparan di atas panggung diorama/video HD.
 *
 * @param {HTMLCanvasElement} canvas
 * @param {{ tier: 'low' | 'high', isDark: boolean, npkTextureUrl?: string, onContextLost?: () => void }} opts
 */
export function createLogisticsScene(canvas, opts) {
    const tier = opts?.tier === 'high' ? 'high' : 'low';
    const onContextLostCallback = typeof opts?.onContextLost === 'function' ? opts.onContextLost : null;
    const npkTextureUrl = opts?.npkTextureUrl || '/images/materials/npk-pelangi.png';
    const homeStage = opts?.homeStage instanceof HTMLElement ? opts.homeStage : canvas.parentElement;
    const materialsPad = opts?.materialsPad instanceof HTMLElement ? opts.materialsPad : null;
    const alexPad = opts?.alexPad instanceof HTMLElement ? opts.alexPad : null;
    let isDark = Boolean(opts?.isDark);

    const renderer = new WebGLRenderer({
        canvas,
        antialias: true,
        alpha: true,
        powerPreference: 'high-performance',
    });

    const maxDpr = tier === 'high' ? 2 : 1.75;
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

    const pmremGenerator = new PMREMGenerator(renderer);
    const roomEnv = new RoomEnvironment();
    const envRenderTarget = pmremGenerator.fromScene(roomEnv, 0.04);
    scene.environment = envRenderTarget.texture;
    roomEnv.dispose();

    const camera = new PerspectiveCamera(38, lastWidth / lastHeight, 0.1, 80);
    camera.position.set(0, 2.25, 6.4);

    const hemiLight = new HemisphereLight(0xf8fafc, 0x1e293b, 0.85);
    const ambientLight = new AmbientLight(0xffffff, 0.35);

    const keyLight = new DirectionalLight(0xfff5e6, 1.9);
    keyLight.position.set(5, 8, 6);

    const rimLight = new DirectionalLight(0x93c5fd, 1.25);
    rimLight.position.set(-6, 5, -5);

    const accentPoint = new PointLight(PKT_PALETTE.orange, 2.2, 16, 1.5);
    accentPoint.position.set(2.5, 3.2, 3.5);

    scene.add(hemiLight, ambientLight, keyLight, rimLight, accentPoint);

    const ambientParticles = buildAmbientParticles(tier === 'high' ? 220 : 100);
    scene.add(ambientParticles.points);

    const showcaseAnchor = new Group();
    showcaseAnchor.visible = false;
    scene.add(showcaseAnchor);

    const turntable = new Group();
    showcaseAnchor.add(turntable);

    const pedestal = buildShowcasePedestal();
    turntable.add(pedestal.group);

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

    const alexEntry = buildAlexAiBrain();
    alexEntry.group.visible = false;
    alexEntry.group.scale.setScalar(0.001);
    turntable.add(alexEntry.group);

    /** @type {'ambient' | 'materials' | 'alex'} */
    let showcaseMode = 'ambient';
    let activeMaterialCode = 'ZSP';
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

    let activeHost = homeStage;
    let resizeObserver = null;
    let padVisibilityObserver = null;
    const padVisibility = {
        materials: 0,
        alex: 0,
    };

    function isDockedInPad() {
        return activeHost !== null && activeHost !== homeStage;
    }

    function applyShowcaseMode(mode) {
        if (mode !== 'materials' && mode !== 'alex' && mode !== 'ambient') {
            return;
        }
        showcaseMode = mode;
        syncCanvasHost(showcaseMode);
        updateStageAnchorPlacement();
        applyDimStyle(currentDim);
    }

    function syncShowcaseByVisibility() {
        if (!materialsPad && !alexPad) {
            return;
        }
        const mVis = padVisibility.materials;
        const aVis = padVisibility.alex;
        if (mVis >= 0.04 || aVis >= 0.04) {
            const preferred = aVis > mVis ? 'alex' : 'materials';
            if (showcaseMode !== preferred) {
                applyShowcaseMode(preferred);
            }
        } else if (showcaseMode !== 'ambient') {
            applyShowcaseMode('ambient');
        }
    }

    function syncCanvasHost(mode) {
        let nextHost = homeStage;
        if (mode === 'materials' && materialsPad) {
            nextHost = materialsPad;
        } else if (mode === 'alex' && alexPad) {
            nextHost = alexPad;
        }

        if (nextHost && nextHost !== activeHost) {
            activeHost = nextHost;
            if (nextHost === homeStage) {
                nextHost.appendChild(canvas);
            } else {
                nextHost.insertBefore(canvas, nextHost.firstChild);
            }
            if (resizeObserver) {
                resizeObserver.disconnect();
                resizeObserver.observe(nextHost);
            }
            handleResize();
        }
    }

    function updateStageAnchorPlacement() {
        if (isDockedInPad()) {
            if (showcaseMode === 'materials') {
                showcaseAnchor.position.set(0, -0.68, 0);
            } else if (showcaseMode === 'alex') {
                showcaseAnchor.position.set(0, -0.32, 0);
            } else {
                showcaseAnchor.position.set(0, -0.8, 0);
            }
            return;
        }

        const isDesktop = lastWidth >= 1024;
        if (showcaseMode === 'materials') {
            showcaseAnchor.position.set(isDesktop ? 1.38 : 0, isDesktop ? -0.95 : -0.45, 0);
        } else if (showcaseMode === 'alex') {
            showcaseAnchor.position.set(isDesktop ? 1.48 : 0, isDesktop ? -0.82 : -0.4, 0);
        } else {
            showcaseAnchor.position.set(0, -1.2, 0);
        }
    }

    function applyDimStyle(amount) {
        if (isDockedInPad()) {
            canvas.style.opacity = '1';
            return;
        }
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

        smoothPointerX += (pointerX - smoothPointerX) * 0.07;
        smoothPointerY += (pointerY - smoothPointerY) * 0.07;
        orbitYaw += (targetOrbitYaw - orbitYaw) * 0.12;
        orbitPitch += (targetOrbitPitch - orbitPitch) * 0.12;

        if (Math.abs(desiredDim - currentDim) > 0.002) {
            currentDim += (desiredDim - currentDim) * 0.12;
            applyDimStyle(currentDim);
        }

        ambientParticles.points.visible = !isDockedInPad();
        if (ambientParticles.points.visible) {
            ambientParticles.update(elapsed);
        }

        const targetShowcaseScale = showcaseMode === 'ambient' ? 0 : 1;
        currentShowcaseScale += (targetShowcaseScale - currentShowcaseScale) * 0.14;

        const showStage = currentShowcaseScale > 0.015;
        showcaseAnchor.visible = showStage;

        if (showStage) {
            const aspect = lastWidth / Math.max(lastHeight, 1);
            const responsiveBaseScale = isDockedInPad()
                ? Math.min(1.06, Math.max(0.76, aspect * 0.96))
                : lastWidth >= 1024
                  ? 1.0
                  : Math.min(0.84, Math.max(0.54, aspect * 1.12));
            showcaseAnchor.scale.setScalar(currentShowcaseScale * responsiveBaseScale);
            updateStageAnchorPlacement();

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

        const aspect = lastWidth / Math.max(lastHeight, 1);
        if (isDockedInPad()) {
            camera.position.x = smoothPointerX * 0.22;
            camera.position.y = 1.92 + smoothPointerY * 0.14;
            camera.position.z = Math.max(5.55, 5.1 / Math.max(aspect, 0.72));
            lookAtVec.set(0, 0.28, 0);
        } else {
            camera.position.x = smoothPointerX * 0.25;
            camera.position.y = 2.18 + smoothPointerY * 0.16;
            camera.position.z = lastWidth >= 1024 ? 6.35 : Math.max(7.2, 4.1 / Math.max(aspect, 0.42));
            lookAtVec.set(0, 0.15, 0);
        }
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

    if (typeof window.ResizeObserver === 'function') {
        resizeObserver = new window.ResizeObserver(() => handleResize());
        if (activeHost) {
            resizeObserver.observe(activeHost);
        }
    }

    if (typeof window.IntersectionObserver === 'function' && (materialsPad || alexPad)) {
        padVisibilityObserver = new window.IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    const ratio = entry.isIntersecting ? entry.intersectionRatio : 0;
                    if (entry.target === materialsPad) {
                        padVisibility.materials = ratio;
                    } else if (entry.target === alexPad) {
                        padVisibility.alex = ratio;
                    }
                });
                syncShowcaseByVisibility();
            },
            { threshold: [0, 0.05, 0.15, 0.3, 0.5, 0.75, 1] }
        );
        if (materialsPad) {
            padVisibilityObserver.observe(materialsPad);
        }
        if (alexPad) {
            padVisibilityObserver.observe(alexPad);
        }
    }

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
            let nextMode = 'ambient';
            if (chapterIndex === 5) {
                nextMode = 'materials';
            } else if (chapterIndex === 6) {
                nextMode = 'alex';
            }

            // Hormati visibilitas kartu showcase yang benar-benar tampil di layar (penting di mobile)
            if (padVisibilityObserver) {
                if (nextMode === 'alex' && padVisibility.materials > padVisibility.alex + 0.04) {
                    nextMode = 'materials';
                } else if (nextMode === 'materials' && padVisibility.alex > padVisibility.materials + 0.04) {
                    nextMode = 'alex';
                } else if (nextMode === 'ambient' && (padVisibility.materials >= 0.05 || padVisibility.alex >= 0.05)) {
                    nextMode = padVisibility.alex > padVisibility.materials ? 'alex' : 'materials';
                }
            }

            applyShowcaseMode(nextMode);
        },
        setShowcaseMode(mode, force = false) {
            if (mode !== 'materials' && mode !== 'alex' && mode !== 'ambient') {
                return;
            }
            let nextMode = mode;
            if (!force && padVisibilityObserver) {
                if (nextMode === 'alex' && padVisibility.materials > padVisibility.alex + 0.04) {
                    nextMode = 'materials';
                } else if (nextMode === 'materials' && padVisibility.alex > padVisibility.materials + 0.04) {
                    nextMode = 'alex';
                } else if (nextMode === 'ambient' && (padVisibility.materials >= 0.05 || padVisibility.alex >= 0.05)) {
                    nextMode = padVisibility.alex > padVisibility.materials ? 'alex' : 'materials';
                }
            }
            applyShowcaseMode(nextMode);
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

            if (resizeObserver) {
                resizeObserver.disconnect();
                resizeObserver = null;
            }
            if (padVisibilityObserver) {
                padVisibilityObserver.disconnect();
                padVisibilityObserver = null;
            }
            if (homeStage && canvas.parentElement !== homeStage) {
                homeStage.appendChild(canvas);
            }

            window.removeEventListener('resize', onWindowResize);
            document.removeEventListener('visibilitychange', onVisibilityChange);
            canvas.removeEventListener('webglcontextlost', onContextLost);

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
            // Sembunyikan kanvas sebelum forceContextLoss agar Chromium tidak mengecat permukaan putih pekat
            canvas.style.opacity = '0';
            canvas.style.visibility = 'hidden';
            renderer.forceContextLoss();
            renderer.dispose();
        },
    };
}
