/**
 * Scene Controller WebGL Three.js PBR — Dunia 3D Drone Kontinu Kompleks PKT + Panggung 5 Material & ALEX
 *
 * - Merender satu dunia 3D utuh berkesinambungan (PktCampusWorld + CampusTextures + DroneCameraRig)
 *   sehingga kamera benar-benar terbang seperti drone dari panorama udara pabrik menyusuri 5 gedung
 *   tanpa ada perpindahan atau crossfade gambar 2D.
 * - Memproyeksikan pin bangunan .alpine-tag dan garis cahaya #alpine-trace langsung dari koordinat 3D nyata.
 * - Menampilkan panggung 3D PBR interaktif (drag-to-orbit) untuk 5 Tipe Material (ZSP–ZFP + npk-pelangi.png)
 *   dan Drone Inspeksi ALEX di depan latar twilight kompleks PKT.
 */
import {
    ACESFilmicToneMapping,
    AmbientLight,
    BufferAttribute,
    BufferGeometry,
    CylinderGeometry,
    DirectionalLight,
    FogExp2,
    Group,
    HemisphereLight,
    Mesh,
    MeshStandardMaterial,
    PCFSoftShadowMap,
    PerspectiveCamera,
    PMREMGenerator,
    PointLight,
    Points,
    PointsMaterial,
    Scene,
    SRGBColorSpace,
    TorusGeometry,
    WebGLRenderer,
} from 'three';
import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';
import { createCampusTextures } from './CampusTextures.js';
import { createDroneCameraRig, projectWorldPoint } from './DroneCameraRig.js';
import { buildPktCampusWorld, CAMPUS_PIN_ANCHORS } from './PktCampusWorld.js';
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

function parseTagWindows(tagEl) {
    const raw = tagEl.getAttribute('data-windows');
    if (!raw) {
        return [];
    }
    return raw
        .split(',')
        .map((seg) => seg.split('-').map((n) => Number(n.trim())))
        .filter((pair) => pair.length === 2 && !Number.isNaN(pair[0]) && !Number.isNaN(pair[1]));
}

function easeQuad(x) {
    const t = Math.max(0, Math.min(1, x));
    return t < 0.5 ? 2 * t * t : 1 - Math.pow(-2 * t + 2, 2) / 2;
}

/**
 * Bangun partikel atmosfer halus di udara kawasan pabrik.
 *
 * @param {number} count
 */
function buildAmbientParticles(count) {
    const positions = new Float32Array(count * 3);
    for (let i = 0; i < count; i++) {
        positions[i * 3] = (Math.random() - 0.5) * 110 + 6;
        positions[i * 3 + 1] = Math.random() * 26 + 2;
        positions[i * 3 + 2] = (Math.random() - 0.5) * 90 + 4;
    }

    const geo = new BufferGeometry();
    geo.setAttribute('position', new BufferAttribute(positions, 3));
    const mat = new PointsMaterial({
        color: 0xe0f2fe,
        size: 0.14,
        transparent: true,
        opacity: 0.32,
        depthWrite: false,
    });

    const points = new Points(geo, mat);
    return {
        points,
        update(elapsed) {
            points.rotation.y = elapsed * 0.008;
        },
    };
}

/**
 * Bangun pedestal pameran industri bercahaya untuk menopang 5 model Material 3D.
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
 * Buat SceneController Dunia 3D Drone Kontinu + Panggung Material & ALEX.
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
        alpha: false,
        powerPreference: 'high-performance',
    });

    const maxDpr = tier === 'high' ? 1.75 : 1.25;
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, maxDpr));
    renderer.toneMapping = ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.08;
    renderer.outputColorSpace = SRGBColorSpace;
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = PCFSoftShadowMap;

    const initialSize = getStageSize(canvas);
    let lastWidth = initialSize.width;
    let lastHeight = initialSize.height;
    renderer.setSize(lastWidth, lastHeight, false);

    const scene = new Scene();
    scene.fog = new FogExp2(0x88aac9, 0.0052);

    // Studio IBL PBR via RoomEnvironment + PMREMGenerator
    const pmremGenerator = new PMREMGenerator(renderer);
    const roomEnv = new RoomEnvironment();
    const envRenderTarget = pmremGenerator.fromScene(roomEnv, 0.04);
    scene.environment = envRenderTarget.texture;
    roomEnv.dispose();

    const camera = new PerspectiveCamera(44, lastWidth / lastHeight, 0.15, 360);
    scene.add(camera);

    // Pencahayaan matahari arsitektural Lampiran 4 dengan soft shadow map
    const hemiLight = new HemisphereLight(0xe0f2fe, 0x475569, 1.15);
    const ambientLight = new AmbientLight(0xffffff, 0.28);

    const sunLight = new DirectionalLight(0xfff5e4, 2.05);
    sunLight.position.set(-42, 54, 38);
    sunLight.castShadow = true;
    const shadowRes = tier === 'high' ? 2048 : 1024;
    sunLight.shadow.mapSize.set(shadowRes, shadowRes);
    sunLight.shadow.camera.near = 5;
    sunLight.shadow.camera.far = 180;
    sunLight.shadow.camera.left = -68;
    sunLight.shadow.camera.right = 68;
    sunLight.shadow.camera.top = 56;
    sunLight.shadow.camera.bottom = -56;
    sunLight.shadow.bias = -0.00045;

    const rimLight = new DirectionalLight(0x93c5fd, 0.65);
    rimLight.position.set(45, 28, -32);

    scene.add(hemiLight, ambientLight, sunLight, rimLight);

    // 1. Dunia 3D Terpadu Kompleks Pabrik PKT Bontang + 5 Gedung PP&P
    const campusTextures = createCampusTextures();
    const campusWorld = buildPktCampusWorld(campusTextures);
    scene.add(campusWorld.group);

    // 2. Rig Kamera Terbang Drone Kontinu (CatmullRomCurve3)
    const droneRig = createDroneCameraRig();

    // 3. Partikel atmosfer halus
    const ambientParticles = buildAmbientParticles(tier === 'high' ? 240 : 100);
    scene.add(ambientParticles.points);

    // 4. Panggung Showcase 3D (menempel di ruang kamera saat Bab 5 Material / Bab 6 ALEX)
    const showcaseAnchor = new Group();
    showcaseAnchor.visible = false;
    camera.add(showcaseAnchor);

    // Cahaya studio lokal di depan panggung showcase agar material & ALEX tetap tajam saat twilight
    const showcaseKeyLight = new PointLight(0xfff7ed, 26, 16, 1.5);
    showcaseKeyLight.position.set(2.2, 3.2, 3.6);
    const showcaseRimLight = new PointLight(0x60a5fa, 14, 14, 1.5);
    showcaseRimLight.position.set(-2.6, 2.4, -1.8);
    showcaseAnchor.add(showcaseKeyLight, showcaseRimLight);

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

    const alexEntry = buildAlexDrone();
    alexEntry.group.visible = false;
    alexEntry.group.scale.setScalar(0.001);
    turntable.add(alexEntry.group);

    // Kumpulkan elemen pin bangunan .alpine-tag & #alpine-trace untuk proyeksi 3D langsung
    const stageEl = canvas.parentElement;
    const traceEl = stageEl ? stageEl.querySelector('#alpine-trace') : null;
    const tagsLayerEl = document.getElementById('alpine-tags-layer') || document.getElementById('alpine-hud');
    /** @type {Array<{ el: HTMLElement, anchor: import('three').Vector3, windows: Array<[number, number]>, width: number }>} */
    const worldTags = [];
    if (tagsLayerEl) {
        tagsLayerEl.querySelectorAll('.alpine-tag').forEach((el) => {
            if (!(el instanceof HTMLElement)) {
                return;
            }
            const labelSpan = el.querySelector('span');
            const key = labelSpan?.textContent?.trim() || '';
            const anchor = CAMPUS_PIN_ANCHORS[key];
            if (!anchor) {
                return;
            }
            worldTags.push({
                el,
                anchor,
                windows: parseTagWindows(el),
                width: Math.max(120, labelSpan?.offsetWidth || 180),
            });
        });
    }

    function refreshTagWidths() {
        worldTags.forEach((tag) => {
            const span = tag.el.querySelector('span');
            if (span instanceof HTMLElement && span.offsetWidth > 0) {
                tag.width = span.offsetWidth;
            }
        });
    }

    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(refreshTagWidths);
    }

    // State interaksi & animasi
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

    let rafId = null;
    let running = false;
    let isPageHidden = document.hidden;
    let lastTimestamp = 0;
    let elapsed = 0;
    let resizeTimer = null;
    let disposed = false;

    function updateStageAnchorPlacement() {
        const isDesktop = lastWidth >= 1024;
        const aspect = lastWidth / Math.max(lastHeight, 1);
        const distZ = isDesktop ? -6.35 : -Math.max(7.2, 4.15 / Math.max(aspect, 0.42));

        if (showcaseMode === 'materials') {
            showcaseAnchor.position.set(isDesktop ? 1.45 : 0, isDesktop ? -1.02 : -0.45, distZ);
        } else if (showcaseMode === 'alex') {
            showcaseAnchor.position.set(isDesktop ? 1.55 : 0, isDesktop ? -0.88 : -0.4, distZ);
        } else {
            showcaseAnchor.position.set(0, -2.5, distZ);
        }
    }

    function applyDimStyle(amount) {
        const clamped = Math.max(0, Math.min(1, amount));
        canvas.style.filter = clamped > 0.01 ? `brightness(${(1 - clamped * 0.58).toFixed(3)})` : '';
    }

    function updateWorldProjectedHud(curT) {
        const hideForDim = currentDim > 0.35;
        const isNarrow = lastWidth / Math.max(lastHeight, 1) < 0.85;

        worldTags.forEach((tag) => {
            const inWindow = tag.windows.some(([start, end]) => curT >= start && curT <= end);
            if (!inWindow || hideForDim) {
                tag.el.classList.remove('is-shown');
                return;
            }

            const pos = projectWorldPoint(tag.anchor, camera, lastWidth, lastHeight, tag.width);
            const offscreenPortrait = isNarrow && (pos.rawX < -24 || pos.rawX > lastWidth + 24);
            if (!pos.visible || offscreenPortrait) {
                tag.el.classList.remove('is-shown');
                return;
            }

            tag.el.style.left = `${pos.x.toFixed(1)}px`;
            tag.el.style.top = `${pos.y.toFixed(1)}px`;
            tag.el.classList.add('is-shown');
        });

        // Garis pendaran cahaya vertikal #alpine-trace langsung menempel pada Menara Prilling 3D kanan
        if (traceEl instanceof HTMLElement) {
            const traceProgress = Math.max(0, Math.min(1, (curT - 9.15) / 0.85));
            if (traceProgress > 0.01 && !hideForDim) {
                const topPt = projectWorldPoint(CAMPUS_PIN_ANCHORS.PRILLING_TRACE_TOP, camera, lastWidth, lastHeight, 24);
                const botPt = projectWorldPoint(
                    CAMPUS_PIN_ANCHORS.PRILLING_TRACE_BOTTOM,
                    camera,
                    lastWidth,
                    lastHeight,
                    24
                );
                if (topPt.visible || botPt.visible) {
                    const h = Math.max(48, botPt.rawY - topPt.rawY);
                    traceEl.style.left = `${Math.max(24, Math.min(lastWidth - 24, topPt.rawX)).toFixed(1)}px`;
                    traceEl.style.top = `${Math.max(64, topPt.rawY).toFixed(1)}px`;
                    traceEl.style.height = `${h.toFixed(1)}px`;
                    traceEl.style.opacity = Math.min(1, traceProgress * 2.4).toFixed(3);
                    traceEl.style.transform = `scaleY(${easeQuad(traceProgress).toFixed(4)})`;
                } else {
                    traceEl.style.opacity = '0';
                    traceEl.style.transform = 'scaleY(0)';
                }
            } else {
                traceEl.style.opacity = '0';
                traceEl.style.transform = 'scaleY(0)';
            }
        }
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

        if (Math.abs(desiredDim - currentDim) > 0.002) {
            currentDim += (desiredDim - currentDim) * 0.12;
            applyDimStyle(currentDim);
        }

        // 1. Gerakkan kamera drone kontinu & transisi atmosfer siang -> senja -> malam
        const { twilightFactor, curT } = droneRig.update(
            camera,
            scene,
            { sun: sunLight, hemi: hemiLight, rim: rimLight },
            {
                elapsed,
                pointerX: smoothPointerX,
                pointerY: smoothPointerY,
                isDark,
                isMobile: lastWidth < 1024,
            }
        );

        // 2. Perbarui animasi dunia pabrik (laut, kapal, uap cooling tower, lampu gedung twilight)
        campusWorld.update(elapsed, twilightFactor);
        ambientParticles.update(elapsed);

        // 3. Panggung Showcase 3D (Bab 5 Material & Bab 6 ALEX) di ruang kamera
        const targetShowcaseScale = showcaseMode === 'ambient' ? 0 : 1;
        currentShowcaseScale += (targetShowcaseScale - currentShowcaseScale) * 0.12;

        const showStage = currentShowcaseScale > 0.015;
        showcaseAnchor.visible = showStage;

        if (showStage) {
            const aspect = lastWidth / Math.max(lastHeight, 1);
            const responsiveBaseScale = lastWidth >= 1024 ? 1.0 : Math.min(0.84, Math.max(0.54, aspect * 1.12));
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

        camera.updateMatrixWorld();
        updateWorldProjectedHud(curT);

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
        refreshTagWidths();
    }

    const onWindowResize = () => {
        if (resizeTimer) {
            window.clearTimeout(resizeTimer);
        }
        resizeTimer = window.setTimeout(handleResize, 100);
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
        if (stageEl) {
            delete stageEl.dataset.droneWorld;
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
            if (stageEl) {
                stageEl.dataset.droneWorld = 'active';
            }
            refreshTagWidths();
            rafId = window.requestAnimationFrame(renderLoop);
        },
        setTimeline(t) {
            droneRig.setTargetTimeline(t);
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
            renderer.toneMappingExposure = isDark ? 1.12 : 1.06;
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

            if (stageEl) {
                delete stageEl.dataset.droneWorld;
            }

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

            worldTags.forEach((tag) => {
                tag.el.classList.remove('is-shown');
            });

            campusWorld.dispose();
            campusTextures.dispose();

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
                            if (mat.bumpMap && typeof mat.bumpMap.dispose === 'function') {
                                textures.add(mat.bumpMap);
                            }
                            if (mat.emissiveMap && typeof mat.emissiveMap.dispose === 'function') {
                                textures.add(mat.emissiveMap);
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
            canvas.style.filter = '';
        },
    };
}
