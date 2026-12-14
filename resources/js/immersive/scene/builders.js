/**
 * Pembuat Objek 3D Prosedural untuk Dunia Logistik Departemen PP&P PKT
 *
 * Seluruh geometri dan tekstur dibangun secara prosedural (tanpa file GLTF berat)
 * agar ukuran bundle tetap kecil dan waktu muat cepat.
 */
import {
    AdditiveBlending,
    BoxGeometry,
    BufferAttribute,
    BufferGeometry,
    CanvasTexture,
    CatmullRomCurve3,
    Color,
    CylinderGeometry,
    DoubleSide,
    EdgesGeometry,
    GridHelper,
    Group,
    IcosahedronGeometry,
    InstancedMesh,
    LineBasicMaterial,
    LineSegments,
    Mesh,
    MeshPhysicalMaterial,
    MeshStandardMaterial,
    Object3D,
    PlaneGeometry,
    Points,
    PointsMaterial,
    RingGeometry,
    SphereGeometry,
    SRGBColorSpace,
    TorusGeometry,
    TubeGeometry,
    Vector3,
} from 'three';

export const PKT_COLORS = {
    blue: 0x0054a6,
    blueBright: 0x3b82f6,
    orange: 0xf47920,
    orangeSoft: 0xfb923c,
    emerald: 0x059669,
    emeraldBright: 0x10b981,
    violet: 0x7c3aed,
    amber: 0xd97706,
    slateLight: 0xd5dce6,
    slateMid: 0x94a3b8,
    slateDark: 0x1e293b,
};

/**
 * Buat tekstur lingkaran cahaya lembut untuk sistem partikel.
 *
 * @returns {CanvasTexture}
 */
function createParticleTexture() {
    const size = 64;
    const canvas = document.createElement('canvas');
    canvas.width = size;
    canvas.height = size;
    const ctx = canvas.getContext('2d');

    if (ctx) {
        const grad = ctx.createRadialGradient(size / 2, size / 2, 0, size / 2, size / 2, size / 2);
        grad.addColorStop(0, 'rgba(255, 255, 255, 1)');
        grad.addColorStop(0.35, 'rgba(255, 255, 255, 0.72)');
        grad.addColorStop(0.7, 'rgba(255, 255, 255, 0.16)');
        grad.addColorStop(1, 'rgba(255, 255, 255, 0)');
        ctx.fillStyle = grad;
        ctx.fillRect(0, 0, size, size);
    }

    const texture = new CanvasTexture(canvas);
    texture.colorSpace = SRGBColorSpace;
    return texture;
}

/**
 * Buat tekstur label peti SAP MTART (ZSP, ZRM, ZPM, ZSM, ZFP).
 *
 * @param {string} code
 * @param {string} subtitle
 * @param {string} accentHex
 * @returns {CanvasTexture}
 */
function createMaterialBadgeTexture(code, subtitle, accentHex) {
    const canvas = document.createElement('canvas');
    canvas.width = 256;
    canvas.height = 256;
    const ctx = canvas.getContext('2d');

    if (ctx) {
        ctx.fillStyle = '#141B26';
        ctx.fillRect(0, 0, 256, 256);

        // Bingkai teknis halus
        ctx.strokeStyle = accentHex;
        ctx.lineWidth = 8;
        ctx.strokeRect(12, 12, 232, 232);

        // Strip aksen atas
        ctx.fillStyle = accentHex;
        ctx.fillRect(24, 24, 208, 16);

        // Kode MTART
        ctx.fillStyle = '#FFFFFF';
        ctx.font = '800 64px "Plus Jakarta Sans", system-ui, sans-serif';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText(code, 128, 124);

        // Subjudul
        ctx.fillStyle = '#CBD5E1';
        ctx.font = '600 18px "Plus Jakarta Sans", system-ui, sans-serif';
        ctx.fillText(subtitle, 128, 178);

        // Garis kode batang minimalis
        ctx.fillStyle = 'rgba(255,255,255,0.45)';
        const bars = [4, 2, 6, 3, 2, 5, 3, 4, 2, 6, 2, 4, 3, 5];
        let x = 56;
        bars.forEach((w) => {
            ctx.fillRect(x, 206, w, 18);
            x += w + 6;
        });
    }

    const texture = new CanvasTexture(canvas);
    texture.colorSpace = SRGBColorSpace;
    return texture;
}

/**
 * Lantai koridor logistik dan grid arsitektural.
 *
 * @param {boolean} isDark
 */
export function buildGround(isDark) {
    const group = new Group();
    group.name = 'GroundDeck';

    const planeGeo = new PlaneGeometry(160, 180);
    const planeMat = new MeshStandardMaterial({
        color: isDark ? 0x0f1621 : 0xdce3ec,
        roughness: 0.85,
        metalness: 0.15,
    });
    const plane = new Mesh(planeGeo, planeMat);
    plane.rotation.x = -Math.PI / 2;
    plane.position.set(0, -0.02, -36);
    plane.receiveShadow = true;
    group.add(plane);

    const grid = new GridHelper(
        140,
        56,
        isDark ? 0x1e3a5f : 0x94a3b8,
        isDark ? 0x162234 : 0xcbd5e1
    );
    grid.position.set(0, 0, -36);
    if (Array.isArray(grid.material)) {
        grid.material.forEach((m) => {
            m.transparent = true;
            m.opacity = isDark ? 0.35 : 0.48;
        });
    } else {
        grid.material.transparent = true;
        grid.material.opacity = isDark ? 0.35 : 0.48;
    }
    group.add(grid);

    // Jalur koridor utama berkilau halus
    const laneGeo = new PlaneGeometry(9, 130);
    const laneMat = new MeshStandardMaterial({
        color: isDark ? 0x132033 : 0xeef2f7,
        roughness: 0.4,
        metalness: 0.35,
    });
    const lane = new Mesh(laneGeo, laneMat);
    lane.rotation.x = -Math.PI / 2;
    lane.position.set(0, 0.01, -34);
    lane.receiveShadow = true;
    group.add(lane);

    return {
        group,
        planeMat,
        laneMat,
        grid,
        setTheme(dark) {
            planeMat.color.setHex(dark ? 0x0f1621 : 0xdce3ec);
            laneMat.color.setHex(dark ? 0x132033 : 0xeef2f7);
            if (Array.isArray(grid.material)) {
                grid.material.forEach((m) => {
                    m.opacity = dark ? 0.35 : 0.48;
                });
            } else {
                grid.material.opacity = dark ? 0.35 : 0.48;
            }
        },
    };
}

/**
 * Monumen Ring Logistik PKT untuk Bab 0 (Hero).
 */
export function buildHeroLandmark() {
    const group = new Group();
    group.name = 'HeroLandmark';
    group.position.set(0, 3.65, 1.4);

    const outerRing = new Mesh(
        new TorusGeometry(4.1, 0.14, 20, 80),
        new MeshStandardMaterial({
            color: PKT_COLORS.blue,
            emissive: PKT_COLORS.blue,
            emissiveIntensity: 0.42,
            roughness: 0.22,
            metalness: 0.78,
        })
    );
    group.add(outerRing);

    const innerRing = new Mesh(
        new TorusGeometry(2.95, 0.11, 16, 72),
        new MeshStandardMaterial({
            color: PKT_COLORS.orange,
            emissive: PKT_COLORS.orange,
            emissiveIntensity: 0.62,
            roughness: 0.22,
            metalness: 0.72,
        })
    );
    innerRing.rotation.x = Math.PI * 0.25;
    group.add(innerRing);

    const haloRing = new Mesh(
        new RingGeometry(4.55, 4.72, 72),
        new MeshStandardMaterial({
            color: PKT_COLORS.blueBright,
            emissive: PKT_COLORS.blueBright,
            emissiveIntensity: 0.32,
            side: DoubleSide,
            transparent: true,
            opacity: 0.5,
        })
    );
    group.add(haloRing);

    // Inti kubus logistik di tengah ring
    const coreGeo = new BoxGeometry(1.75, 1.75, 1.75);
    const coreMesh = new Mesh(
        coreGeo,
        new MeshPhysicalMaterial({
            color: PKT_COLORS.blue,
            emissive: PKT_COLORS.blue,
            emissiveIntensity: 0.26,
            roughness: 0.2,
            metalness: 0.65,
            clearcoat: 0.65,
        })
    );
    const coreEdges = new LineSegments(
        new EdgesGeometry(coreGeo),
        new LineBasicMaterial({ color: PKT_COLORS.orange, transparent: true, opacity: 0.9 })
    );
    coreMesh.add(coreEdges);
    group.add(coreMesh);

    // 3 satelit kubus kecil mengorbit ring (Perencanaan, Receiving, Pergudangan)
    const satGeo = new BoxGeometry(0.46, 0.46, 0.46);
    const satColors = [PKT_COLORS.blueBright, PKT_COLORS.orange, PKT_COLORS.emeraldBright];
    const satellites = satColors.map((hex) => {
        const sat = new Mesh(
            satGeo,
            new MeshStandardMaterial({
                color: hex,
                emissive: hex,
                emissiveIntensity: 0.55,
                roughness: 0.25,
                metalness: 0.6,
            })
        );
        group.add(sat);
        return sat;
    });

    return {
        group,
        update(elapsed) {
            outerRing.rotation.z = elapsed * 0.18;
            outerRing.rotation.y = Math.sin(elapsed * 0.35) * 0.3;
            innerRing.rotation.x = Math.PI * 0.25 + elapsed * 0.32;
            innerRing.rotation.y = -elapsed * 0.24;
            coreMesh.rotation.y = elapsed * 0.42;
            coreMesh.rotation.x = Math.sin(elapsed * 0.55) * 0.25;
            coreMesh.position.y = Math.sin(elapsed * 1.1) * 0.2;
            haloRing.rotation.z = -elapsed * 0.08;

            satellites.forEach((sat, idx) => {
                const angle = elapsed * 0.52 + idx * ((Math.PI * 2) / 3);
                sat.position.set(
                    Math.cos(angle) * 4.9,
                    Math.sin(angle * 1.3) * 1.15,
                    Math.sin(angle) * 2.2
                );
                sat.rotation.x = elapsed * 0.8 + idx;
                sat.rotation.y = elapsed * 0.6;
            });
        },
    };
}

/**
 * Tumpukan peti gudang menggunakan InstancedMesh di sisi kiri & kanan koridor.
 *
 * @param {number} count
 * @param {boolean} isDark
 */
export function buildCrateStacks(count, isDark) {
    const geo = new BoxGeometry(1.6, 1.2, 1.6);
    const mat = new MeshStandardMaterial({
        color: isDark ? 0x1e293b : 0xcbd5e1,
        roughness: 0.55,
        metalness: 0.35,
    });

    const mesh = new InstancedMesh(geo, mat, count);
    mesh.name = 'WarehouseCrateStacks';
    mesh.castShadow = false;
    mesh.receiveShadow = true;

    const dummy = new Object3D();
    const color = new Color();
    const palette = [PKT_COLORS.blue, PKT_COLORS.orange, PKT_COLORS.emerald, 0x334155, 0x475569];

    for (let i = 0; i < count; i++) {
        const side = i % 2 === 0 ? -1 : 1;
        const aisleCol = Math.floor(i / 2) % 3;
        const row = Math.floor(i / 6);
        const stackLayer = i % 3;

        const x = side * (11.5 + aisleCol * 3.1 + (row % 2) * 0.4);
        const y = 0.6 + stackLayer * 1.26;
        const z = 4 - row * 4.2;

        dummy.position.set(x, y, z);
        dummy.rotation.set(0, ((i * 17) % 7) * 0.05 - 0.15, 0);
        const s = 0.85 + ((i * 13) % 5) * 0.08;
        dummy.scale.set(s, 0.88 + (stackLayer === 0 ? 0.18 : 0), s);
        dummy.updateMatrix();
        mesh.setMatrixAt(i, dummy.matrix);

        const accentIdx = i % 9 === 0 ? 1 : i % 7 === 0 ? 0 : i % 11 === 0 ? 2 : isDark ? 3 : 4;
        color.setHex(palette[accentIdx]);
        mesh.setColorAt(i, color);
    }

    mesh.instanceMatrix.needsUpdate = true;
    if (mesh.instanceColor) {
        mesh.instanceColor.needsUpdate = true;
    }

    return {
        mesh,
        setTheme(dark) {
            mat.color.setHex(dark ? 0x283548 : 0xd8e0eb);
        },
    };
}

/**
 * 3 Menara Unit Kerja PP&P (Perencanaan, Receiving, Pergudangan) — Bab 1 (#unit-ppp).
 */
export function buildUnitTowers() {
    const group = new Group();
    group.name = 'UnitTowers';

    const specs = [
        { key: 'perencanaan', x: -6.4, z: -15.5, height: 5.4, color: PKT_COLORS.blue },
        { key: 'receiving', x: 0, z: -17.5, height: 6.8, color: PKT_COLORS.orange },
        { key: 'pergudangan', x: 6.4, z: -15.5, height: 5.8, color: PKT_COLORS.emerald },
    ];

    /** @type {Array<{ group: Group, ring: Mesh, beaconMat: MeshStandardMaterial }>} */
    const towers = [];

    specs.forEach((spec) => {
        const towerGroup = new Group();
        towerGroup.position.set(spec.x, 0, spec.z);

        // Alas podium
        const base = new Mesh(
            new CylinderGeometry(2.15, 2.45, 0.45, 24),
            new MeshStandardMaterial({ color: 0x1e293b, roughness: 0.45, metalness: 0.6 })
        );
        base.position.y = 0.225;
        towerGroup.add(base);

        // 4 tingkat bangunan modular
        const tiers = 4;
        const tierHeight = spec.height / tiers;
        for (let t = 0; t < tiers; t++) {
            const w = 2.1 - t * 0.2;
            const tierGeo = new BoxGeometry(w, tierHeight * 0.82, w);
            const tierMat = new MeshPhysicalMaterial({
                color: spec.color,
                emissive: spec.color,
                emissiveIntensity: 0.14 + t * 0.04,
                roughness: 0.3,
                metalness: 0.55,
                clearcoat: 0.4,
            });
            const tier = new Mesh(tierGeo, tierMat);
            tier.position.y = 0.45 + tierHeight * (t + 0.5);
            tier.castShadow = true;
            tier.receiveShadow = true;
            towerGroup.add(tier);
        }

        // Cincin puncak yang berputar
        const beaconMat = new MeshStandardMaterial({
            color: spec.color,
            emissive: spec.color,
            emissiveIntensity: 0.8,
            roughness: 0.2,
            metalness: 0.8,
        });
        const ring = new Mesh(new TorusGeometry(1.35, 0.06, 12, 48), beaconMat);
        ring.rotation.x = Math.PI / 2;
        ring.position.y = spec.height + 0.95;
        towerGroup.add(ring);

        group.add(towerGroup);
        towers.push({ group: towerGroup, ring, beaconMat });
    });

    // Jalur lengkung koneksi antar 3 unit
    const linkCurveA = new CatmullRomCurve3([
        new Vector3(-6.4, 5.8, -15.5),
        new Vector3(-3.2, 7.8, -16.8),
        new Vector3(0, 7.2, -17.5),
    ]);
    const linkCurveB = new CatmullRomCurve3([
        new Vector3(0, 7.2, -17.5),
        new Vector3(3.2, 7.8, -16.8),
        new Vector3(6.4, 6.2, -15.5),
    ]);

    const linkMat = new MeshStandardMaterial({
        color: PKT_COLORS.orange,
        emissive: PKT_COLORS.orange,
        emissiveIntensity: 0.6,
        transparent: true,
        opacity: 0.75,
    });
    group.add(new Mesh(new TubeGeometry(linkCurveA, 32, 0.045, 8, false), linkMat));
    group.add(new Mesh(new TubeGeometry(linkCurveB, 32, 0.045, 8, false), linkMat));

    return {
        group,
        update(elapsed, chapterProgress) {
            towers.forEach((t, idx) => {
                t.ring.rotation.z = elapsed * (0.45 + idx * 0.12);
                t.ring.position.y = specs[idx].height + 0.95 + Math.sin(elapsed * 1.4 + idx) * 0.14;
                t.beaconMat.emissiveIntensity = 0.65 + Math.sin(elapsed * 2 + idx) * 0.25 + chapterProgress * 0.25;
            });
        },
    };
}

/**
 * Jalur konveyor 5 stasiun proses bisnis & peti bergerak — Bab 2 (#alur-kerja-ppp).
 *
 * @param {number} stations
 */
export function buildConveyor(stations = 5) {
    const group = new Group();
    group.name = 'BusinessConveyor';

    const controlPoints = [
        new Vector3(-11, 1.35, -28.5),
        new Vector3(-5.5, 1.65, -30.8),
        new Vector3(0, 1.85, -31.5),
        new Vector3(5.5, 1.65, -30.8),
        new Vector3(11, 1.35, -28.5),
    ];
    const curve = new CatmullRomCurve3(controlPoints);

    // Rel utama konveyor
    const trackMesh = new Mesh(
        new TubeGeometry(curve, 64, 0.16, 12, false),
        new MeshStandardMaterial({
            color: 0x334155,
            roughness: 0.35,
            metalness: 0.8,
        })
    );
    group.add(trackMesh);

    // Jalur cahaya tipis di atas rel
    const glowRail = new Mesh(
        new TubeGeometry(curve, 64, 0.045, 8, false),
        new MeshStandardMaterial({
            color: PKT_COLORS.orange,
            emissive: PKT_COLORS.orange,
            emissiveIntensity: 0.7,
        })
    );
    glowRail.position.y = 0.18;
    group.add(glowRail);

    const stationColors = [
        PKT_COLORS.blue,
        0x64748b,
        PKT_COLORS.orange,
        PKT_COLORS.emerald,
        PKT_COLORS.blueBright,
    ];

    /** @type {Array<{ halo: Mesh, mat: MeshStandardMaterial, t: number }>} */
    const stationNodes = [];

    for (let i = 0; i < stations; i++) {
        const t = stations > 1 ? i / (stations - 1) : 0.5;
        const pos = curve.getPointAt(t);

        // Pilar penyangga
        const pillar = new Mesh(
            new CylinderGeometry(0.14, 0.22, pos.y, 12),
            new MeshStandardMaterial({ color: 0x1e293b, roughness: 0.5, metalness: 0.7 })
        );
        pillar.position.set(pos.x, pos.y / 2, pos.z);
        group.add(pillar);

        // Cincin stasiun
        const sColor = stationColors[i % stationColors.length];
        const haloMat = new MeshStandardMaterial({
            color: sColor,
            emissive: sColor,
            emissiveIntensity: 0.4,
            roughness: 0.25,
            metalness: 0.75,
        });
        const halo = new Mesh(new TorusGeometry(0.95, 0.055, 12, 36), haloMat);
        halo.position.set(pos.x, pos.y + 0.85, pos.z);
        group.add(halo);

        stationNodes.push({ halo, mat: haloMat, t });
    }

    // Peti material utama yang berjalan di atas konveyor mengikuti scroll
    const crateGroup = new Group();
    const crateGeo = new BoxGeometry(1.15, 0.9, 1.15);
    const crateBody = new Mesh(
        crateGeo,
        new MeshPhysicalMaterial({
            color: PKT_COLORS.orange,
            emissive: PKT_COLORS.orange,
            emissiveIntensity: 0.35,
            roughness: 0.25,
            metalness: 0.4,
            clearcoat: 0.5,
        })
    );
    const crateFrame = new LineSegments(
        new EdgesGeometry(crateGeo),
        new LineBasicMaterial({ color: 0xffffff, transparent: true, opacity: 0.75 })
    );
    crateBody.add(crateFrame);
    crateGroup.add(crateBody);
    group.add(crateGroup);

    const tangent = new Vector3();

    return {
        group,
        curve,
        crateGroup,
        update(elapsed, progress) {
            const clamped = Math.max(0, Math.min(1, progress));
            const pt = curve.getPointAt(clamped);
            curve.getTangentAt(clamped, tangent);

            crateGroup.position.set(pt.x, pt.y + 0.65 + Math.sin(elapsed * 2.4) * 0.06, pt.z);
            crateGroup.rotation.y = Math.atan2(tangent.x, tangent.z);

            stationNodes.forEach((node, idx) => {
                const dist = Math.abs(clamped - node.t);
                const active = Math.max(0, 1 - dist * 4.5);
                node.mat.emissiveIntensity = 0.25 + active * 1.15;
                node.halo.rotation.y = elapsed * (0.35 + idx * 0.08);
                const scale = 1 + active * 0.16;
                node.halo.scale.set(scale, scale, scale);
            });
        },
    };
}

/**
 * Gerbang Pemindai QR & Verifikasi Receiving — Bab 3 (#fitur-layanan, khusus user login).
 */
export function buildScannerGate() {
    const group = new Group();
    group.name = 'ReceivingScannerGate';
    group.position.set(0, 0, -45);

    const frameMat = new MeshStandardMaterial({
        color: 0x1e293b,
        roughness: 0.35,
        metalness: 0.8,
    });

    const leftPost = new Mesh(new BoxGeometry(0.55, 5.4, 0.9), frameMat);
    leftPost.position.set(-4.2, 2.7, 0);
    group.add(leftPost);

    const rightPost = new Mesh(new BoxGeometry(0.55, 5.4, 0.9), frameMat);
    rightPost.position.set(4.2, 2.7, 0);
    group.add(rightPost);

    const topBeam = new Mesh(new BoxGeometry(9.0, 0.55, 0.95), frameMat);
    topBeam.position.set(0, 5.4, 0);
    group.add(topBeam);

    // Strip LED pemindai pada bingkai gerbang
    const ledMat = new MeshStandardMaterial({
        color: PKT_COLORS.blueBright,
        emissive: PKT_COLORS.blueBright,
        emissiveIntensity: 0.85,
    });
    const topLed = new Mesh(new BoxGeometry(7.8, 0.1, 0.15), ledMat);
    topLed.position.set(0, 5.08, 0.45);
    group.add(topLed);

    // Bidang laser pemindai bergerak naik-turun
    const scanBeamMat = new MeshStandardMaterial({
        color: PKT_COLORS.orange,
        emissive: PKT_COLORS.orange,
        emissiveIntensity: 0.9,
        transparent: true,
        opacity: 0.32,
        side: DoubleSide,
    });
    const scanBeam = new Mesh(new PlaneGeometry(7.8, 0.14), scanBeamMat);
    scanBeam.position.set(0, 2.5, 0);
    group.add(scanBeam);

    return {
        group,
        update(elapsed) {
            scanBeam.position.y = 2.6 + Math.sin(elapsed * 2.1) * 1.9;
            scanBeamMat.opacity = 0.22 + Math.abs(Math.cos(elapsed * 2.1)) * 0.25;
        },
    };
}

/**
 * 5 Peti Klasifikasi SAP MTART (ZSP, ZRM, ZPM, ZSM, ZFP) — Bab 5 (#tipe-material).
 */
export function buildMaterialCrates() {
    const group = new Group();
    group.name = 'MaterialCrates';
    group.position.set(0, 0, -60);

    const defs = [
        { code: 'ZSP', subtitle: 'SPAREPART', color: PKT_COLORS.orange, hex: '#F47920', x: -6.4, z: 1.4 },
        { code: 'ZRM', subtitle: 'RAW MATERIAL', color: PKT_COLORS.emerald, hex: '#059669', x: -3.2, z: 0.35 },
        { code: 'ZPM', subtitle: 'PACKAGING', color: PKT_COLORS.violet, hex: '#7C3AED', x: 0, z: 0 },
        { code: 'ZSM', subtitle: 'SUPPORT', color: PKT_COLORS.blue, hex: '#0054A6', x: 3.2, z: 0.35 },
        { code: 'ZFP', subtitle: 'FINISH PRODUCT', color: PKT_COLORS.amber, hex: '#D97706', x: 6.4, z: 1.4 },
    ];

    /** @type {Record<string, { group: Group, box: Mesh, bodyMat: MeshStandardMaterial, ring: Mesh, baseY: number, accent: number }>} */
    const cratesByCode = {};
    const crateGeo = new BoxGeometry(1.75, 1.75, 1.75);

    defs.forEach((def) => {
        const holder = new Group();
        holder.position.set(def.x, 2.1, def.z);

        const tex = createMaterialBadgeTexture(def.code, def.subtitle, def.hex);
        const bodyMat = new MeshStandardMaterial({
            map: tex,
            roughness: 0.35,
            metalness: 0.3,
            emissive: def.color,
            emissiveIntensity: 0.12,
        });

        const box = new Mesh(crateGeo, bodyMat);
        box.castShadow = true;
        box.receiveShadow = true;

        const edges = new LineSegments(
            new EdgesGeometry(crateGeo),
            new LineBasicMaterial({ color: def.color, transparent: true, opacity: 0.85 })
        );
        box.add(edges);
        holder.add(box);

        // Cincin alas melayang
        const ring = new Mesh(
            new TorusGeometry(1.22, 0.04, 10, 36),
            new MeshStandardMaterial({
                color: def.color,
                emissive: def.color,
                emissiveIntensity: 0.55,
            })
        );
        ring.rotation.x = Math.PI / 2;
        ring.position.y = -1.25;
        holder.add(ring);

        group.add(holder);
        cratesByCode[def.code] = {
            group: holder,
            box,
            bodyMat,
            ring,
            baseY: 2.1,
            accent: def.color,
        };
    });

    let activeCode = null;

    return {
        group,
        setHighlight(code) {
            activeCode = code;
        },
        update(elapsed, dt) {
            const lerpFactor = Math.min(1, dt * 6);
            Object.entries(cratesByCode).forEach(([code, item], idx) => {
                const isHighlighted = activeCode === code;
                const isOtherDimmed = activeCode !== null && !isHighlighted;

                const targetScale = isHighlighted ? 1.28 : isOtherDimmed ? 0.86 : 1.0;
                const targetY =
                    item.baseY +
                    (isHighlighted ? 0.72 : Math.sin(elapsed * 1.2 + idx * 0.9) * 0.18);
                const targetEmissive = isHighlighted ? 0.55 : isOtherDimmed ? 0.04 : 0.14;

                item.group.scale.x += (targetScale - item.group.scale.x) * lerpFactor;
                item.group.scale.y += (targetScale - item.group.scale.y) * lerpFactor;
                item.group.scale.z += (targetScale - item.group.scale.z) * lerpFactor;
                item.group.position.y += (targetY - item.group.position.y) * lerpFactor;
                item.bodyMat.emissiveIntensity +=
                    (targetEmissive - item.bodyMat.emissiveIntensity) * lerpFactor;

                if (isHighlighted) {
                    // Hadapkan pelan ke depan kamera agar kode MTART terbaca tegas
                    item.box.rotation.y += (0 - item.box.rotation.y) * lerpFactor;
                    item.box.rotation.x += (0.12 - item.box.rotation.x) * lerpFactor;
                } else {
                    item.box.rotation.y = elapsed * 0.35 + idx * 0.6;
                    item.box.rotation.x = Math.sin(elapsed * 0.5 + idx) * 0.12;
                }

                item.ring.rotation.z = elapsed * (isHighlighted ? 1.4 : 0.45);
            });
        },
    };
}

/**
 * Orb Interaktif Asisten ALEX — Bab 6 (Section ALEX, mengarah ke pojok kanan bawah).
 */
export function buildAlexOrb() {
    const group = new Group();
    group.name = 'AlexOrb';
    group.position.set(4.2, 2.75, -74.5);

    const core = new Mesh(
        new SphereGeometry(1.15, 32, 32),
        new MeshPhysicalMaterial({
            color: PKT_COLORS.orange,
            emissive: PKT_COLORS.orange,
            emissiveIntensity: 0.65,
            roughness: 0.18,
            metalness: 0.45,
            clearcoat: 0.9,
        })
    );
    group.add(core);

    const shell = new Mesh(
        new IcosahedronGeometry(1.75, 1),
        new MeshStandardMaterial({
            color: PKT_COLORS.blueBright,
            emissive: PKT_COLORS.blueBright,
            emissiveIntensity: 0.4,
            wireframe: true,
            transparent: true,
            opacity: 0.58,
        })
    );
    group.add(shell);

    const ringA = new Mesh(
        new TorusGeometry(2.25, 0.045, 12, 64),
        new MeshStandardMaterial({
            color: PKT_COLORS.orangeSoft,
            emissive: PKT_COLORS.orange,
            emissiveIntensity: 0.75,
        })
    );
    ringA.rotation.x = Math.PI * 0.35;
    group.add(ringA);

    const ringB = new Mesh(
        new TorusGeometry(2.65, 0.035, 12, 64),
        new MeshStandardMaterial({
            color: PKT_COLORS.blueBright,
            emissive: PKT_COLORS.blue,
            emissiveIntensity: 0.65,
        })
    );
    ringB.rotation.y = Math.PI * 0.25;
    group.add(ringB);

    return {
        group,
        update(elapsed) {
            const pulse = 1 + Math.sin(elapsed * 2.2) * 0.055;
            core.scale.set(pulse, pulse, pulse);
            shell.rotation.y = elapsed * 0.28;
            shell.rotation.x = elapsed * 0.16;
            ringA.rotation.z = elapsed * 0.55;
            ringB.rotation.x = elapsed * 0.35;
            ringB.rotation.z = -elapsed * 0.42;
            group.position.y = 2.75 + Math.sin(elapsed * 1.15) * 0.22;
        },
    };
}

/**
 * Sistem Partikel Kedalaman sepanjang koridor 3D.
 *
 * @param {number} count
 * @param {boolean} isDark
 */
export function buildParticles(count, isDark) {
    const positions = new Float32Array(count * 3);
    const colors = new Float32Array(count * 3);

    const cBlue = new Color(PKT_COLORS.blueBright);
    const cOrange = new Color(PKT_COLORS.orange);
    const cNeutral = new Color(isDark ? 0x94a3b8 : 0x475569);

    for (let i = 0; i < count; i++) {
        const i3 = i * 3;
        positions[i3] = (Math.random() - 0.5) * 56;
        positions[i3 + 1] = 0.4 + Math.random() * 18;
        positions[i3 + 2] = 20 - Math.random() * 108;

        const pick = i % 5 === 0 ? cOrange : i % 2 === 0 ? cBlue : cNeutral;
        colors[i3] = pick.r;
        colors[i3 + 1] = pick.g;
        colors[i3 + 2] = pick.b;
    }

    const geometry = new BufferGeometry();
    geometry.setAttribute('position', new BufferAttribute(positions, 3));
    geometry.setAttribute('color', new BufferAttribute(colors, 3));

    const texture = createParticleTexture();
    const material = new PointsMaterial({
        size: isDark ? 0.34 : 0.28,
        map: texture,
        vertexColors: true,
        transparent: true,
        opacity: isDark ? 0.72 : 0.48,
        depthWrite: false,
        blending: isDark ? AdditiveBlending : undefined,
    });

    const points = new Points(geometry, material);
    points.name = 'DepthParticles';

    return {
        points,
        update(elapsed) {
            points.rotation.z = Math.sin(elapsed * 0.08) * 0.02;
            points.position.y = Math.sin(elapsed * 0.3) * 0.25;
        },
        setTheme(dark) {
            material.opacity = dark ? 0.72 : 0.48;
            material.size = dark ? 0.34 : 0.28;
            material.blending = dark ? AdditiveBlending : 1; // NormalBlending = 1
            material.needsUpdate = true;
        },
    };
}
