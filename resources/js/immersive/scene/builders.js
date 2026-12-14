/**
 * Pembuat Model 3D Arsitektur Pabrik, Gudang, Kendaraan & Material Nyata PT Pupuk Kalimantan Timur
 *
 * Menggantikan bentuk kubus abstrak dengan struktur industri nyata yang terinspirasi
 * langsung dari kompleks pabrik & pergudangan PKT Bontang:
 * - Menara distilasi/prilling bertingkat lengkap dengan catwalk, pipa, tangki silo & flare stack
 * - 3 bangunan unit PP&P nyata (Gedung Perencanaan, Hangar Receiving + Truk, Gudang + Forklift)
 * - Konveyor roller industri 5 stasiun dengan palet kayu & muatan terikat
 * - 5 objek fisik SAP MTART berbeda bentuk (Roda Gigi ZSP, Drum Kimia ZRM, Tumpukan Karung ZPM,
 *   Manifold Pipa & Tabung ZSM, Silo & Karung Pupuk ZFP)
 * - Kontainer ISO, tiang lampu industri, rak pipa, dan menara telemetri ALEX
 */
import {
    AdditiveBlending,
    BoxGeometry,
    BufferAttribute,
    BufferGeometry,
    CanvasTexture,
    CatmullRomCurve3,
    Color,
    ConeGeometry,
    CylinderGeometry,
    DoubleSide,
    ExtrudeGeometry,
    Group,
    IcosahedronGeometry,
    InstancedMesh,
    LatheGeometry,
    Mesh,
    MeshPhysicalMaterial,
    MeshStandardMaterial,
    Object3D,
    PlaneGeometry,
    Points,
    PointsMaterial,
    RepeatWrapping,
    RingGeometry,
    Shape,
    SphereGeometry,
    SRGBColorSpace,
    TorusGeometry,
    TubeGeometry,
    Vector2,
    Vector3,
} from 'three';

export const PKT_COLORS = {
    blue: 0x0054a6,
    blueDeep: 0x083462,
    blueBright: 0x3b82f6,
    orange: 0xf47920,
    orangeGlow: 0xff9a3c,
    emerald: 0x059669,
    emeraldBright: 0x10b981,
    violet: 0x7c3aed,
    amber: 0xd97706,
    steelLight: 0xd8e0ea,
    steelMid: 0x94a3b8,
    steelDark: 0x334155,
    steelDeep: 0x1e293b,
    concrete: 0xcbd5e1,
    asphaltDark: 0x18212e,
    asphaltLight: 0x475569,
    wood: 0xb07d4f,
};

/* =========================================================
   Tekstur Prosedural (Seng Gelombang, Kaca Kantor, Papan Nama, Jalan)
   ========================================================= */

function createParticleTexture() {
    const size = 64;
    const canvas = document.createElement('canvas');
    canvas.width = size;
    canvas.height = size;
    const ctx = canvas.getContext('2d');
    if (ctx) {
        const grad = ctx.createRadialGradient(size / 2, size / 2, 0, size / 2, size / 2, size / 2);
        grad.addColorStop(0, 'rgba(255,255,255,1)');
        grad.addColorStop(0.4, 'rgba(255,255,255,0.65)');
        grad.addColorStop(0.75, 'rgba(255,255,255,0.16)');
        grad.addColorStop(1, 'rgba(255,255,255,0)');
        ctx.fillStyle = grad;
        ctx.fillRect(0, 0, size, size);
    }
    const tex = new CanvasTexture(canvas);
    tex.colorSpace = SRGBColorSpace;
    return tex;
}

function createCorrugatedTexture(baseHex, ribHex, repeatX = 4, repeatY = 2) {
    const canvas = document.createElement('canvas');
    canvas.width = 128;
    canvas.height = 128;
    const ctx = canvas.getContext('2d');
    if (ctx) {
        ctx.fillStyle = baseHex;
        ctx.fillRect(0, 0, 128, 128);
        for (let x = 0; x < 128; x += 8) {
            ctx.fillStyle = ribHex;
            ctx.fillRect(x, 0, 3, 128);
            ctx.fillStyle = 'rgba(255,255,255,0.12)';
            ctx.fillRect(x + 3, 0, 1, 128);
        }
    }
    const tex = new CanvasTexture(canvas);
    tex.wrapS = RepeatWrapping;
    tex.wrapT = RepeatWrapping;
    tex.repeat.set(repeatX, repeatY);
    tex.colorSpace = SRGBColorSpace;
    return tex;
}

function createOfficeFacadeTexture(isDark) {
    const canvas = document.createElement('canvas');
    canvas.width = 256;
    canvas.height = 256;
    const ctx = canvas.getContext('2d');
    if (ctx) {
        ctx.fillStyle = isDark ? '#0f2238' : '#1e3a5f';
        ctx.fillRect(0, 0, 256, 256);

        // Baris jendela kaca kantor
        const cols = 6;
        const rows = 5;
        const padX = 10;
        const padY = 12;
        const w = (256 - padX * (cols + 1)) / cols;
        const h = (256 - padY * (rows + 1)) / rows;

        for (let r = 0; r < rows; r++) {
            for (let c = 0; c < cols; c++) {
                const lit = (r * 7 + c * 3) % 4 !== 0;
                ctx.fillStyle = lit
                    ? isDark
                        ? '#93c5fd'
                        : '#bae6fd'
                    : isDark
                      ? '#1e3a5f'
                      : '#3b82f6';
                ctx.fillRect(padX + c * (w + padX), padY + r * (h + padY), w, h);
                ctx.fillStyle = 'rgba(255,255,255,0.28)';
                ctx.fillRect(padX + c * (w + padX), padY + r * (h + padY), w, 4);
            }
        }
    }
    const tex = new CanvasTexture(canvas);
    tex.colorSpace = SRGBColorSpace;
    return tex;
}

function createSignboardTexture(title, subtitle, accentHex, bgHex = '#0D223C') {
    const canvas = document.createElement('canvas');
    canvas.width = 512;
    canvas.height = 128;
    const ctx = canvas.getContext('2d');
    if (ctx) {
        ctx.fillStyle = bgHex;
        ctx.fillRect(0, 0, 512, 128);

        ctx.fillStyle = accentHex;
        ctx.fillRect(0, 0, 512, 12);
        ctx.fillRect(0, 116, 512, 12);

        ctx.fillStyle = '#FFFFFF';
        ctx.font = '800 44px "Plus Jakarta Sans", system-ui, sans-serif';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText(title, 256, subtitle ? 52 : 66);

        if (subtitle) {
            ctx.fillStyle = '#E2E8F0';
            ctx.font = '600 20px "Plus Jakarta Sans", system-ui, sans-serif';
            ctx.fillText(subtitle, 256, 94);
        }
    }
    const tex = new CanvasTexture(canvas);
    tex.colorSpace = SRGBColorSpace;
    return tex;
}

function createFertilizerBagTexture(code, label, accentHex) {
    const canvas = document.createElement('canvas');
    canvas.width = 256;
    canvas.height = 320;
    const ctx = canvas.getContext('2d');
    if (ctx) {
        ctx.fillStyle = '#F8FAFC';
        ctx.fillRect(0, 0, 256, 320);

        ctx.fillStyle = '#0054A6';
        ctx.fillRect(0, 0, 256, 68);
        ctx.fillStyle = accentHex;
        ctx.fillRect(0, 68, 256, 18);

        ctx.fillStyle = '#FFFFFF';
        ctx.font = '800 26px "Plus Jakarta Sans", system-ui, sans-serif';
        ctx.textAlign = 'center';
        ctx.fillText('PUPUK KALTIM', 128, 42);

        ctx.fillStyle = '#0F172A';
        ctx.font = '900 54px "Plus Jakarta Sans", system-ui, sans-serif';
        ctx.fillText(code, 128, 162);

        ctx.fillStyle = '#475569';
        ctx.font = '700 22px "Plus Jakarta Sans", system-ui, sans-serif';
        ctx.fillText(label, 128, 208);

        ctx.fillStyle = '#0054A6';
        ctx.font = '700 20px "Plus Jakarta Sans", system-ui, sans-serif';
        ctx.fillText('NETTO 50 KG', 128, 272);
    }
    const tex = new CanvasTexture(canvas);
    tex.colorSpace = SRGBColorSpace;
    return tex;
}

function createRoadTexture(isDark) {
    const canvas = document.createElement('canvas');
    canvas.width = 256;
    canvas.height = 512;
    const ctx = canvas.getContext('2d');
    if (ctx) {
        ctx.fillStyle = isDark ? '#151E2B' : '#4B5563';
        ctx.fillRect(0, 0, 256, 512);

        // Bahu jalan / garis tepi putih
        ctx.fillStyle = isDark ? 'rgba(226,232,240,0.45)' : 'rgba(255,255,255,0.75)';
        ctx.fillRect(14, 0, 6, 512);
        ctx.fillRect(236, 0, 6, 512);

        // Garis tengah putus-putus kuning/oranye keselamatan industri
        ctx.fillStyle = '#F59E0B';
        for (let y = 16; y < 512; y += 72) {
            ctx.fillRect(124, y, 8, 38);
        }
    }
    const tex = new CanvasTexture(canvas);
    tex.wrapS = RepeatWrapping;
    tex.wrapT = RepeatWrapping;
    tex.repeat.set(1, 14);
    tex.colorSpace = SRGBColorSpace;
    return tex;
}

/**
 * Buat atap pelana (gable roof) segitiga menggunakan ExtrudeGeometry.
 */
function createGableRoof(width, height, depth, material) {
    const shape = new Shape();
    shape.moveTo(-width / 2, 0);
    shape.lineTo(0, height);
    shape.lineTo(width / 2, 0);
    shape.closePath();

    const geo = new ExtrudeGeometry(shape, {
        depth,
        bevelEnabled: false,
    });
    geo.translate(0, 0, -depth / 2);

    const mesh = new Mesh(geo, material);
    mesh.castShadow = true;
    mesh.receiveShadow = true;
    return mesh;
}

/**
 * Helper membuat Truk Pengiriman Logistik 3D (kepala kabin, kaca, roda, bak kargo).
 */
function createLogisticsTruck(accentColor = PKT_COLORS.orange) {
    const truck = new Group();

    const bodyMat = new MeshStandardMaterial({ color: 0xf1f5f9, roughness: 0.35, metalness: 0.25 });
    const cabMat = new MeshStandardMaterial({ color: accentColor, roughness: 0.32, metalness: 0.35 });
    const glassMat = new MeshPhysicalMaterial({ color: 0x0f172a, roughness: 0.1, metalness: 0.6, clearcoat: 0.8 });
    const tireMat = new MeshStandardMaterial({ color: 0x111827, roughness: 0.85, metalness: 0.1 });
    const rimMat = new MeshStandardMaterial({ color: 0xcbd5e1, roughness: 0.3, metalness: 0.8 });

    // Sasis
    const chassis = new Mesh(new BoxGeometry(1.4, 0.22, 4.4), new MeshStandardMaterial({ color: 0x1e293b }));
    chassis.position.set(0, 0.42, 0);
    truck.add(chassis);

    // Kabin depan
    const cab = new Mesh(new BoxGeometry(1.36, 1.15, 1.25), cabMat);
    cab.position.set(0, 1.05, 1.55);
    cab.castShadow = true;
    truck.add(cab);

    // Kaca depan kabin
    const windshield = new Mesh(new BoxGeometry(1.22, 0.46, 0.08), glassMat);
    windshield.position.set(0, 1.25, 2.18);
    truck.add(windshield);

    // Lampu depan menyala
    const headLightMat = new MeshStandardMaterial({
        color: 0xfef3c7,
        emissive: 0xfde68a,
        emissiveIntensity: 1.2,
    });
    [-0.45, 0.45].forEach((x) => {
        const lamp = new Mesh(new BoxGeometry(0.24, 0.14, 0.06), headLightMat);
        lamp.position.set(x, 0.72, 2.2);
        truck.add(lamp);
    });

    // Bak kargo tertutup dengan strip biru PKT
    const cargo = new Mesh(new BoxGeometry(1.44, 1.45, 2.9), bodyMat);
    cargo.position.set(0, 1.26, -0.65);
    cargo.castShadow = true;
    truck.add(cargo);

    const stripe = new Mesh(
        new BoxGeometry(1.48, 0.22, 2.86),
        new MeshStandardMaterial({ color: PKT_COLORS.blue, roughness: 0.35 })
    );
    stripe.position.set(0, 1.15, -0.65);
    truck.add(stripe);

    // 6 Roda
    const wheelGeo = new CylinderGeometry(0.34, 0.34, 0.24, 16);
    wheelGeo.rotateZ(Math.PI / 2);
    const rimGeo = new CylinderGeometry(0.16, 0.16, 0.26, 12);
    rimGeo.rotateZ(Math.PI / 2);

    const axleZ = [1.45, -0.75, -1.55];
    axleZ.forEach((z) => {
        [-0.72, 0.72].forEach((x) => {
            const tire = new Mesh(wheelGeo, tireMat);
            tire.position.set(x, 0.34, z);
            const rim = new Mesh(rimGeo, rimMat);
            rim.position.set(x, 0.34, z);
            truck.add(tire, rim);
        });
    });

    return truck;
}

/**
 * Helper membuat Forklift Gudang 3D (bodi oranye, tiang mast, garpu, sangkar pengaman, palet).
 */
function createForklift() {
    const forklift = new Group();
    const bodyMat = new MeshStandardMaterial({ color: PKT_COLORS.orange, roughness: 0.35, metalness: 0.35 });
    const darkMat = new MeshStandardMaterial({ color: 0x1e293b, roughness: 0.55, metalness: 0.6 });
    const tireMat = new MeshStandardMaterial({ color: 0x0f172a, roughness: 0.9 });

    // Bodi utama & counterweight
    const body = new Mesh(new BoxGeometry(0.92, 0.62, 1.35), bodyMat);
    body.position.set(0, 0.48, -0.15);
    body.castShadow = true;
    forklift.add(body);

    // Atap sangkar pelindung operator
    const roof = new Mesh(new BoxGeometry(0.86, 0.08, 0.95), darkMat);
    roof.position.set(0, 1.48, -0.2);
    forklift.add(roof);

    [
        [-0.38, -0.6],
        [0.38, -0.6],
        [-0.38, 0.22],
        [0.38, 0.22],
    ].forEach(([x, z]) => {
        const post = new Mesh(new CylinderGeometry(0.035, 0.035, 0.74, 8), darkMat);
        post.position.set(x, 1.12, z);
        forklift.add(post);
    });

    // Tiang mast ganda di depan
    [-0.28, 0.28].forEach((x) => {
        const mast = new Mesh(new BoxGeometry(0.08, 1.85, 0.1), darkMat);
        mast.position.set(x, 1.05, 0.62);
        forklift.add(mast);
    });

    // Garpu (forks) + palet muatan kecil
    [-0.22, 0.22].forEach((x) => {
        const fork = new Mesh(new BoxGeometry(0.08, 0.05, 0.85), darkMat);
        fork.position.set(x, 0.26, 1.05);
        forklift.add(fork);
    });

    const pallet = new Mesh(
        new BoxGeometry(0.95, 0.12, 0.85),
        new MeshStandardMaterial({ color: PKT_COLORS.wood, roughness: 0.8 })
    );
    pallet.position.set(0, 0.35, 1.12);
    forklift.add(pallet);

    const cargo = new Mesh(
        new BoxGeometry(0.82, 0.62, 0.72),
        new MeshStandardMaterial({ color: PKT_COLORS.emerald, roughness: 0.45 })
    );
    cargo.position.set(0, 0.72, 1.12);
    forklift.add(cargo);

    // 4 Roda
    const wheelGeo = new CylinderGeometry(0.22, 0.22, 0.16, 14);
    wheelGeo.rotateZ(Math.PI / 2);
    [
        [-0.48, 0.38],
        [0.48, 0.38],
        [-0.46, -0.58],
        [0.46, -0.58],
    ].forEach(([x, z]) => {
        const wheel = new Mesh(wheelGeo, tireMat);
        wheel.position.set(x, 0.22, z);
        forklift.add(wheel);
    });

    // Lampu strobo kuning di atap
    const beacon = new Mesh(
        new CylinderGeometry(0.06, 0.07, 0.12, 12),
        new MeshStandardMaterial({ color: 0xf59e0b, emissive: 0xf59e0b, emissiveIntensity: 1.3 })
    );
    beacon.position.set(0, 1.58, -0.2);
    forklift.add(beacon);

    return forklift;
}

/* =========================================================
   1. Lantai Area Pabrik & Jalan Aspal Logistik
   ========================================================= */
export function buildGround(isDark) {
    const group = new Group();
    group.name = 'IndustrialGround';

    const groundMat = new MeshStandardMaterial({
        color: isDark ? 0x101824 : 0xd5dde8,
        roughness: 0.9,
        metalness: 0.08,
    });
    const ground = new Mesh(new PlaneGeometry(220, 220), groundMat);
    ground.rotation.x = -Math.PI / 2;
    ground.position.set(0, -0.02, -38);
    ground.receiveShadow = true;
    group.add(ground);

    // Jalan logistik utama beraspal dengan marka jalan
    const roadTex = createRoadTexture(isDark);
    const roadMat = new MeshStandardMaterial({
        map: roadTex,
        roughness: 0.82,
        metalness: 0.1,
    });
    const road = new Mesh(new PlaneGeometry(8.5, 140), roadMat);
    road.rotation.x = -Math.PI / 2;
    road.position.set(0, 0.01, -36);
    road.receiveShadow = true;
    group.add(road);

    // Trotoar beton tepi jalan
    const curbMat = new MeshStandardMaterial({
        color: isDark ? 0x263447 : 0x94a3b8,
        roughness: 0.7,
    });
    [-4.55, 4.55].forEach((x) => {
        const curb = new Mesh(new BoxGeometry(0.55, 0.14, 140), curbMat);
        curb.position.set(x, 0.07, -36);
        curb.receiveShadow = true;
        group.add(curb);
    });

    // Lapangan beton (apron) di area pabrik & gudang
    const apronMat = new MeshStandardMaterial({
        color: isDark ? 0x172233 : 0xe2e8f0,
        roughness: 0.85,
    });
    const apron = new Mesh(new PlaneGeometry(46, 30), apronMat);
    apron.rotation.x = -Math.PI / 2;
    apron.position.set(0, 0.004, -8);
    apron.receiveShadow = true;
    group.add(apron);

    return {
        group,
        setTheme(dark) {
            groundMat.color.setHex(dark ? 0x101824 : 0xd5dde8);
            curbMat.color.setHex(dark ? 0x263447 : 0x94a3b8);
            apronMat.color.setHex(dark ? 0x172233 : 0xe2e8f0);
            const newTex = createRoadTexture(dark);
            if (roadMat.map) {
                roadMat.map.dispose();
            }
            roadMat.map = newTex;
            roadMat.needsUpdate = true;
        },
    };
}

/* =========================================================
   2. Bab 0 (Hero): Kompleks Pabrik & Gudang Pupuk Kalimantan Timur
      (Menara Distilasi/Prilling, Tangki Silo, Flare Stack, Gudang Beratap Pelana)
   ========================================================= */
export function buildPktPlantComplex(isDark) {
    const group = new Group();
    group.name = 'PktPlantComplex';

    const steelMat = new MeshStandardMaterial({
        color: isDark ? 0x64748b : 0xb8c4d4,
        roughness: 0.36,
        metalness: 0.72,
    });
    const tankWhiteMat = new MeshStandardMaterial({
        color: isDark ? 0xcbd5e1 : 0xf1f5f9,
        roughness: 0.32,
        metalness: 0.38,
    });
    const darkSteelMat = new MeshStandardMaterial({
        color: 0x1e293b,
        roughness: 0.45,
        metalness: 0.75,
    });
    const blueBandMat = new MeshStandardMaterial({
        color: PKT_COLORS.blue,
        roughness: 0.35,
        metalness: 0.35,
    });
    const orangeBandMat = new MeshStandardMaterial({
        color: PKT_COLORS.orange,
        emissive: PKT_COLORS.orange,
        emissiveIntensity: 0.25,
        roughness: 0.35,
        metalness: 0.35,
    });

    // --- A. Menara Distilasi / Reaktor Pabrik Amoniak & Urea (Kiri-Tengah) ---
    const plantGroup = new Group();
    plantGroup.position.set(-7.8, 0, -2.5);

    const buildDistillationColumn = (x, z, radius, height) => {
        const col = new Group();
        col.position.set(x, 0, z);

        // Pondasi beton
        const plinth = new Mesh(new CylinderGeometry(radius * 1.35, radius * 1.45, 0.8, 20), darkSteelMat);
        plinth.position.y = 0.4;
        col.add(plinth);

        // Badan menara silinder baja
        const body = new Mesh(new CylinderGeometry(radius, radius * 1.04, height, 24), steelMat);
        body.position.y = 0.8 + height / 2;
        body.castShadow = true;
        body.receiveShadow = true;
        col.add(body);

        // Kubah atas
        const dome = new Mesh(new SphereGeometry(radius, 20, 12, 0, Math.PI * 2, 0, Math.PI / 2), steelMat);
        dome.position.y = 0.8 + height;
        col.add(dome);

        // Platform catwalk melingkar + pagar pengaman bertingkat
        const levels = Math.max(3, Math.floor(height / 2.2));
        for (let i = 1; i <= levels; i++) {
            const y = 0.8 + (height / (levels + 0.4)) * i;
            const deck = new Mesh(new CylinderGeometry(radius + 0.58, radius + 0.58, 0.1, 20), darkSteelMat);
            deck.position.y = y;
            col.add(deck);

            const rail = new Mesh(new TorusGeometry(radius + 0.56, 0.035, 8, 28), orangeBandMat);
            rail.rotation.x = Math.PI / 2;
            rail.position.y = y + 0.32;
            col.add(rail);
        }

        // Pipa vertikal di sisi menara
        const riser = new Mesh(new CylinderGeometry(0.11, 0.11, height * 0.92, 10), blueBandMat);
        riser.position.set(radius + 0.25, 0.8 + height * 0.46, 0);
        col.add(riser);

        // Lampu suar keselamatan merah/oranye di puncak
        const beacon = new Mesh(
            new SphereGeometry(0.18, 12, 12),
            new MeshStandardMaterial({ color: 0xff5a1f, emissive: 0xff5a1f, emissiveIntensity: 1.8 })
        );
        beacon.position.y = 0.8 + height + radius + 0.35;
        col.add(beacon);

        return col;
    };

    plantGroup.add(buildDistillationColumn(0, 0, 1.05, 11.2));
    plantGroup.add(buildDistillationColumn(-2.6, 1.2, 0.72, 8.2));
    plantGroup.add(buildDistillationColumn(2.1, -1.6, 0.65, 6.8));

    // Rak pipa (pipe rack) industrial penghubung menara & tangki
    const rackCurve = new CatmullRomCurve3([
        new Vector3(-4.5, 2.4, 2.8),
        new Vector3(0, 2.4, 0),
        new Vector3(4.5, 2.4, -2.5),
    ]);
    [-0.25, 0, 0.25].forEach((offsetY, idx) => {
        const pipe = new Mesh(
            new TubeGeometry(rackCurve, 24, 0.12, 10, false),
            idx === 1 ? orangeBandMat : steelMat
        );
        pipe.position.y = offsetY;
        plantGroup.add(pipe);
    });

    group.add(plantGroup);

    // --- B. Tangki Penyimpanan Silinder (Ammonia / Chemical Silos) di Sisi Kiri Depan ---
    const buildStorageTank = (x, z, radius, height) => {
        const tank = new Group();
        tank.position.set(x, 0, z);

        const body = new Mesh(new CylinderGeometry(radius, radius, height, 28), tankWhiteMat);
        body.position.y = height / 2;
        body.castShadow = true;
        body.receiveShadow = true;
        tank.add(body);

        const roof = new Mesh(new ConeGeometry(radius * 1.03, height * 0.26, 28), steelMat);
        roof.position.y = height + (height * 0.26) / 2;
        tank.add(roof);

        // Strip identitas PKT Biru & Oranye melingkar di dinding tangki
        const bStripe = new Mesh(new CylinderGeometry(radius + 0.03, radius + 0.03, 0.34, 28), blueBandMat);
        bStripe.position.y = height * 0.68;
        tank.add(bStripe);

        const oStripe = new Mesh(new CylinderGeometry(radius + 0.03, radius + 0.03, 0.18, 28), orangeBandMat);
        oStripe.position.y = height * 0.56;
        tank.add(oStripe);

        return tank;
    };

    group.add(buildStorageTank(-12.2, 4.2, 2.05, 3.3));
    group.add(buildStorageTank(-14.6, 0.8, 1.65, 2.9));

    // --- C. Menara Flare Stack Lattice di Kanan Belakang + Api Menyala ---
    const flareGroup = new Group();
    flareGroup.position.set(10.5, 0, -4.5);

    const flareHeight = 13.0;
    const flarePipe = new Mesh(new CylinderGeometry(0.18, 0.28, flareHeight, 12), darkSteelMat);
    flarePipe.position.y = flareHeight / 2;
    flareGroup.add(flarePipe);

    // 4 kaki struktur rangka menara flare
    [
        [-0.75, -0.75],
        [0.75, -0.75],
        [-0.75, 0.75],
        [0.75, 0.75],
    ].forEach(([lx, lz]) => {
        const legCurve = new CatmullRomCurve3([
            new Vector3(lx * 1.3, 0, lz * 1.3),
            new Vector3(lx * 0.4, flareHeight * 0.85, lz * 0.4),
        ]);
        flareGroup.add(new Mesh(new TubeGeometry(legCurve, 8, 0.06, 6, false), steelMat));
    });

    // Ring penyangga rangka bertingkat
    for (let h = 2; h <= 10; h += 2.2) {
        const r = 1.15 - (h / flareHeight) * 0.75;
        const brace = new Mesh(new TorusGeometry(r, 0.04, 6, 4), steelMat);
        brace.rotation.x = Math.PI / 2;
        brace.rotation.z = Math.PI / 4;
        brace.position.y = h;
        flareGroup.add(brace);
    }

    // Nyala api flare
    const flameMat = new MeshStandardMaterial({
        color: 0xffb703,
        emissive: 0xff6b00,
        emissiveIntensity: 2.2,
        transparent: true,
        opacity: 0.92,
    });
    const flame = new Mesh(new ConeGeometry(0.42, 1.45, 12), flameMat);
    flame.position.y = flareHeight + 0.72;
    flareGroup.add(flame);

    group.add(flareGroup);

    // --- D. Gedung Gudang Beratap Pelana (Corrugated Steel Warehouse) di Kanan Depan ---
    const warehouseGroup = new Group();
    warehouseGroup.position.set(8.6, 0, 3.2);
    warehouseGroup.rotation.y = -0.22;

    const wallTex = createCorrugatedTexture(isDark ? '#334155' : '#CBD5E1', isDark ? '#1E293B' : '#94A3B8', 6, 2);
    const roofTex = createCorrugatedTexture(isDark ? '#1E293B' : '#64748B', isDark ? '#0F172A' : '#475569', 6, 3);

    const wallMat = new MeshStandardMaterial({ map: wallTex, roughness: 0.55, metalness: 0.4 });
    const roofMat = new MeshStandardMaterial({ map: roofTex, roughness: 0.45, metalness: 0.5 });

    const whBody = new Mesh(new BoxGeometry(7.6, 3.4, 10.2), wallMat);
    whBody.position.y = 1.7;
    whBody.castShadow = true;
    whBody.receiveShadow = true;
    warehouseGroup.add(whBody);

    const whRoof = createGableRoof(8.1, 1.85, 10.6, roofMat);
    whRoof.position.y = 3.4;
    warehouseGroup.add(whRoof);

    // Strip biru & oranye di fasad gudang
    const whFascia = new Mesh(new BoxGeometry(7.72, 0.32, 10.32), blueBandMat);
    whFascia.position.y = 3.24;
    warehouseGroup.add(whFascia);

    // 3 Pintu roller shutter gudang di sisi menghadap jalan
    for (let i = -1; i <= 1; i++) {
        const door = new Mesh(new BoxGeometry(0.14, 2.2, 2.0), darkSteelMat);
        door.position.set(-3.82, 1.1, i * 3.1);
        warehouseGroup.add(door);

        const canopy = new Mesh(new BoxGeometry(0.95, 0.1, 2.4), orangeBandMat);
        canopy.position.set(-4.2, 2.35, i * 3.1);
        warehouseGroup.add(canopy);
    }

    // Papan nama "PUPUK KALTIM · DEPT. PP&P" di atas fasad depan gudang
    const signTex = createSignboardTexture('PUPUK KALTIM', 'DEPARTEMEN PP&P · BONTANG', '#F47920');
    const signBoard = new Mesh(
        new BoxGeometry(5.8, 1.25, 0.16),
        new MeshStandardMaterial({ map: signTex, roughness: 0.3, metalness: 0.2 })
    );
    signBoard.position.set(0, 4.4, 5.25);
    warehouseGroup.add(signBoard);

    group.add(warehouseGroup);

    // --- E. Kepulan Uap Pabrik Halus (Animated Steam Puffs) ---
    const steamMat = new MeshStandardMaterial({
        color: isDark ? 0x94a3b8 : 0xffffff,
        transparent: true,
        opacity: isDark ? 0.22 : 0.42,
        roughness: 1,
    });
    const steamPuffs = [];
    for (let i = 0; i < 8; i++) {
        const puff = new Mesh(new SphereGeometry(0.55 + (i % 3) * 0.2, 12, 10), steamMat);
        puff.userData = {
            originX: -7.8 + (i % 2 === 0 ? 0 : -2.6),
            originY: i % 2 === 0 ? 12.2 : 9.2,
            originZ: i % 2 === 0 ? -2.5 : -1.3,
            phase: (i / 8) * Math.PI * 2,
        };
        group.add(puff);
        steamPuffs.push(puff);
    }

    // Truk logistik di jalan utama menuju area pabrik
    const heroTruck = createLogisticsTruck(PKT_COLORS.orange);
    heroTruck.position.set(1.8, 0, 5.2);
    heroTruck.rotation.y = Math.PI;
    group.add(heroTruck);

    return {
        group,
        update(elapsed) {
            // Api flare berkedip alami
            const flicker = 0.85 + Math.sin(elapsed * 14) * 0.12 + Math.cos(elapsed * 23) * 0.08;
            flame.scale.set(0.92 + Math.sin(elapsed * 9) * 0.1, flicker, 0.92 + Math.cos(elapsed * 11) * 0.1);
            flameMat.emissiveIntensity = 1.9 + Math.sin(elapsed * 16) * 0.4;

            // Kepulan uap pabrik naik perlahan dan memudar
            steamPuffs.forEach((puff) => {
                const cycle = ((elapsed * 0.28 + puff.userData.phase) % 1 + 1) % 1;
                puff.position.set(
                    puff.userData.originX + cycle * 2.2,
                    puff.userData.originY + cycle * 3.8,
                    puff.userData.originZ - cycle * 1.1
                );
                const s = 0.45 + cycle * 1.65;
                puff.scale.set(s, s * 0.78, s);
            });

            // Truk melaju pelan di jalan masuk logistik
            const truckLoop = ((elapsed * 0.055) % 1);
            heroTruck.position.z = 8.5 - truckLoop * 18;
        },
        setTheme(dark) {
            steelMat.color.setHex(dark ? 0x64748b : 0xb8c4d4);
            tankWhiteMat.color.setHex(dark ? 0xcbd5e1 : 0xf1f5f9);
            steamMat.color.setHex(dark ? 0x94a3b8 : 0xffffff);
            steamMat.opacity = dark ? 0.22 : 0.42;
        },
    };
}

/* =========================================================
   3. Bab 1 (#unit-ppp): 3 Bangunan Nyata Unit Kerja Departemen PP&P
      - Kiri: Gedung Perencanaan (kaca kantor biru PKT)
      - Tengah: Hangar Receiving (kanopi oranye + truk merapat di loading dock)
      - Kanan: Gudang Penyimpanan (atap pelana + rak + forklift)
   ========================================================= */
export function buildUnitBuildings(isDark) {
    const group = new Group();
    group.name = 'UnitBuildings';

    const darkSteelMat = new MeshStandardMaterial({ color: 0x1e293b, roughness: 0.45, metalness: 0.7 });
    const concreteMat = new MeshStandardMaterial({ color: isDark ? 0x334155 : 0xe2e8f0, roughness: 0.7 });

    // --- 1. GEDUNG PERENCANAAN (Kiri) ---
    const planningGroup = new Group();
    planningGroup.position.set(-7.6, 0, -16.8);

    const facadeTex = createOfficeFacadeTexture(isDark);
    const officeMat = new MeshStandardMaterial({
        map: facadeTex,
        roughness: 0.25,
        metalness: 0.55,
    });
    const officeBody = new Mesh(new BoxGeometry(4.4, 5.2, 3.8), officeMat);
    officeBody.position.y = 2.6;
    officeBody.castShadow = true;
    planningGroup.add(officeBody);

    const officeCrown = new Mesh(
        new BoxGeometry(4.65, 0.45, 4.05),
        new MeshStandardMaterial({ color: PKT_COLORS.blue, roughness: 0.35 })
    );
    officeCrown.position.y = 5.35;
    planningGroup.add(officeCrown);

    // Antena / menara komunikasi perencanaan di atap
    const mast = new Mesh(new CylinderGeometry(0.06, 0.1, 1.8, 10), darkSteelMat);
    mast.position.set(1.2, 6.4, 0);
    planningGroup.add(mast);

    const planSign = new Mesh(
        new BoxGeometry(3.8, 0.85, 0.14),
        new MeshStandardMaterial({ map: createSignboardTexture('PERENCANAAN', 'MR · OE · PR', '#3B82F6') })
    );
    planSign.position.set(0, 6.05, 1.98);
    planningGroup.add(planSign);
    group.add(planningGroup);

    // --- 2. HANGAR RECEIVING (Tengah) + Truk Pengiriman ---
    const receivingGroup = new Group();
    receivingGroup.position.set(0, 0, -19.2);

    const recWallTex = createCorrugatedTexture(isDark ? '#334155' : '#CBD5E1', isDark ? '#1E293B' : '#94A3B8', 5, 2);
    const recBody = new Mesh(
        new BoxGeometry(6.8, 3.8, 4.6),
        new MeshStandardMaterial({ map: recWallTex, roughness: 0.5, metalness: 0.4 })
    );
    recBody.position.y = 1.9;
    recBody.castShadow = true;
    receivingGroup.add(recBody);

    const recRoof = createGableRoof(
        7.3,
        1.5,
        5.0,
        new MeshStandardMaterial({ color: isDark ? 0x1e293b : 0x475569, roughness: 0.45, metalness: 0.5 })
    );
    recRoof.position.y = 3.8;
    receivingGroup.add(recRoof);

    // Kanopi oranye luas di depan pintu dock Receiving
    const canopy = new Mesh(
        new BoxGeometry(6.8, 0.22, 2.2),
        new MeshStandardMaterial({ color: PKT_COLORS.orange, roughness: 0.35, metalness: 0.35 })
    );
    canopy.position.set(0, 2.95, 3.2);
    receivingGroup.add(canopy);

    // 3 Pintu dock + tiang penyangga kanopi
    [-2.0, 0, 2.0].forEach((x) => {
        const bay = new Mesh(new BoxGeometry(1.45, 2.2, 0.12), darkSteelMat);
        bay.position.set(x, 1.1, 2.34);
        receivingGroup.add(bay);
    });
    [-3.1, 3.1].forEach((x) => {
        const post = new Mesh(new CylinderGeometry(0.1, 0.1, 2.95, 10), darkSteelMat);
        post.position.set(x, 1.48, 4.1);
        receivingGroup.add(post);
    });

    // Papan nama RECEIVING
    const recSign = new Mesh(
        new BoxGeometry(4.4, 0.92, 0.14),
        new MeshStandardMaterial({ map: createSignboardTexture('RECEIVING', 'DO · QC · GRS', '#F47920') })
    );
    recSign.position.set(0, 4.55, 2.55);
    receivingGroup.add(recSign);

    // Truk merapat di loading dock Receiving
    const dockTruck = createLogisticsTruck(PKT_COLORS.orange);
    dockTruck.position.set(-1.3, 0, 4.8);
    dockTruck.rotation.y = 0.08;
    receivingGroup.add(dockTruck);

    group.add(receivingGroup);

    // --- 3. GUDANG PENYIMPANAN / PERGUDANGAN (Kanan) + Forklift ---
    const warehouseGroup = new Group();
    warehouseGroup.position.set(7.6, 0, -16.8);

    const whBody = new Mesh(new BoxGeometry(5.8, 4.0, 4.8), concreteMat);
    whBody.position.y = 2.0;
    whBody.castShadow = true;
    warehouseGroup.add(whBody);

    const whRoof = createGableRoof(
        6.2,
        1.55,
        5.2,
        new MeshStandardMaterial({ color: PKT_COLORS.emerald, roughness: 0.45, metalness: 0.4 })
    );
    whRoof.position.y = 4.0;
    warehouseGroup.add(whRoof);

    // Pintu gudang besar + rak terlihat di dalam
    const bayOpening = new Mesh(new BoxGeometry(2.6, 2.6, 0.12), darkSteelMat);
    bayOpening.position.set(0, 1.3, 2.42);
    warehouseGroup.add(bayOpening);

    const whSign = new Mesh(
        new BoxGeometry(4.3, 0.9, 0.14),
        new MeshStandardMaterial({ map: createSignboardTexture('PERGUDANGAN', 'STORAGE · MIR', '#10B981') })
    );
    whSign.position.set(0, 4.65, 2.62);
    warehouseGroup.add(whSign);

    // Forklift sedang mengangkat palet di depan gudang
    const forklift = createForklift();
    forklift.position.set(0.8, 0, 4.1);
    forklift.rotation.y = -0.55;
    warehouseGroup.add(forklift);

    group.add(warehouseGroup);

    // Jembatan pipa & pulsa alur data antar 3 gedung
    const bridgeCurve = new CatmullRomCurve3([
        new Vector3(-7.6, 4.4, -16.8),
        new Vector3(-3.8, 5.2, -18.4),
        new Vector3(0, 4.6, -19.2),
        new Vector3(3.8, 5.2, -18.4),
        new Vector3(7.6, 4.4, -16.8),
    ]);
    const bridgeTube = new Mesh(
        new TubeGeometry(bridgeCurve, 48, 0.08, 8, false),
        new MeshStandardMaterial({ color: PKT_COLORS.orange, emissive: PKT_COLORS.orange, emissiveIntensity: 0.55 })
    );
    group.add(bridgeTube);

    const pulseSphere = new Mesh(
        new SphereGeometry(0.24, 14, 14),
        new MeshStandardMaterial({ color: 0xffffff, emissive: PKT_COLORS.orangeGlow, emissiveIntensity: 1.6 })
    );
    group.add(pulseSphere);

    return {
        group,
        update(elapsed, progress) {
            const t = ((elapsed * 0.22 + progress * 0.5) % 1 + 1) % 1;
            const pt = bridgeCurve.getPointAt(t);
            pulseSphere.position.copy(pt);
            forklift.position.z = 4.0 + Math.sin(elapsed * 0.9) * 0.35;
        },
        setTheme(dark) {
            concreteMat.color.setHex(dark ? 0x334155 : 0xe2e8f0);
            const newFacade = createOfficeFacadeTexture(dark);
            if (officeMat.map) {
                officeMat.map.dispose();
            }
            officeMat.map = newFacade;
            officeMat.needsUpdate = true;
        },
    };
}

/* =========================================================
   4. Bab 2 (#alur-kerja-ppp): Konveyor Roller Industri & 5 Gerbang Stasiun
   ========================================================= */
export function buildConveyor(stations = 5) {
    const group = new Group();
    group.name = 'IndustrialConveyor';

    const controlPoints = [
        new Vector3(-11.5, 1.35, -29.2),
        new Vector3(-5.75, 1.55, -31.0),
        new Vector3(0, 1.65, -31.6),
        new Vector3(5.75, 1.55, -31.0),
        new Vector3(11.5, 1.35, -29.2),
    ];
    const curve = new CatmullRomCurve3(controlPoints);

    const steelMat = new MeshStandardMaterial({ color: 0x334155, roughness: 0.38, metalness: 0.8 });
    const rollerMat = new MeshStandardMaterial({ color: 0xcbd5e1, roughness: 0.25, metalness: 0.85 });

    // Rel samping kiri & kanan konveyor
    [-0.55, 0.55].forEach((offsetZ) => {
        const rail = new Mesh(new TubeGeometry(curve, 56, 0.085, 8, false), steelMat);
        rail.position.z = offsetZ;
        group.add(rail);
    });

    // Roller baja melintang di sepanjang jalur konveyor
    const rollerGeo = new CylinderGeometry(0.065, 0.065, 1.08, 10);
    rollerGeo.rotateX(Math.PI / 2);
    const tangent = new Vector3();

    for (let i = 0; i <= 42; i++) {
        const t = i / 42;
        const p = curve.getPointAt(t);
        curve.getTangentAt(t, tangent);
        const roller = new Mesh(rollerGeo, rollerMat);
        roller.position.copy(p);
        roller.rotation.y = Math.atan2(tangent.x, tangent.z) - Math.PI / 2;
        group.add(roller);
    }

    // 5 Gerbang Gantry Stasiun Proses (Perencanaan -> Pengadaan -> Penerimaan -> Pergudangan -> Invoicing)
    const stationDefs = [
        { label: '01 PERENCANAAN', color: PKT_COLORS.blue, hex: '#0054A6' },
        { label: '02 PENGADAAN', color: 0x475569, hex: '#475569' },
        { label: '03 PENERIMAAN', color: PKT_COLORS.orange, hex: '#F47920' },
        { label: '04 PERGUDANGAN', color: PKT_COLORS.emerald, hex: '#059669' },
        { label: '05 INVOICING', color: PKT_COLORS.blueBright, hex: '#3B82F6' },
    ];

    /** @type {Array<{ beaconMat: MeshStandardMaterial, t: number }>} */
    const stationBeacons = [];

    for (let i = 0; i < stations; i++) {
        const t = stations > 1 ? i / (stations - 1) : 0.5;
        const pos = curve.getPointAt(t);
        const def = stationDefs[i % stationDefs.length];

        const arch = new Group();
        arch.position.set(pos.x, 0, pos.z);

        // Dua tiang gantry + palang atas
        [-0.95, 0.95].forEach((zOff) => {
            const post = new Mesh(new BoxGeometry(0.16, pos.y + 2.35, 0.16), steelMat);
            post.position.set(0, (pos.y + 2.35) / 2, zOff);
            arch.add(post);
        });

        const beam = new Mesh(new BoxGeometry(0.2, 0.22, 2.1), steelMat);
        beam.position.set(0, pos.y + 2.35, 0);
        arch.add(beam);

        // Lampu indikator stasiun menyala saat palet melintas
        const beaconMat = new MeshStandardMaterial({
            color: def.color,
            emissive: def.color,
            emissiveIntensity: 0.45,
        });
        const beacon = new Mesh(new BoxGeometry(0.28, 0.18, 1.5), beaconMat);
        beacon.position.set(0, pos.y + 2.18, 0);
        arch.add(beacon);

        // Papan label stasiun
        const sign = new Mesh(
            new BoxGeometry(2.4, 0.52, 0.08),
            new MeshStandardMaterial({ map: createSignboardTexture(def.label, '', def.hex) })
        );
        sign.position.set(0, pos.y + 2.8, 0);
        arch.add(sign);

        group.add(arch);
        stationBeacons.push({ beaconMat, t });
    }

    // Palet Kayu + Peti Kargo Industri Bertali Pengikat yang Melaju Mengikuti Scroll
    const palletGroup = new Group();

    const woodMat = new MeshStandardMaterial({ color: PKT_COLORS.wood, roughness: 0.85 });
    const palletBase = new Mesh(new BoxGeometry(1.25, 0.14, 1.05), woodMat);
    palletBase.position.y = 0.07;
    palletGroup.add(palletBase);

    const cargoBox = new Mesh(
        new BoxGeometry(1.05, 0.82, 0.88),
        new MeshStandardMaterial({ color: PKT_COLORS.orange, roughness: 0.35, metalness: 0.25 })
    );
    cargoBox.position.y = 0.55;
    cargoBox.castShadow = true;
    palletGroup.add(cargoBox);

    // Tali pengikat (strapping) biru
    [-0.28, 0.28].forEach((x) => {
        const strap = new Mesh(
            new BoxGeometry(0.06, 0.86, 0.91),
            new MeshStandardMaterial({ color: PKT_COLORS.blue })
        );
        strap.position.set(x, 0.55, 0);
        palletGroup.add(strap);
    });

    group.add(palletGroup);

    return {
        group,
        curve,
        update(elapsed, progress) {
            const clamped = Math.max(0, Math.min(1, progress));
            const pt = curve.getPointAt(clamped);
            curve.getTangentAt(clamped, tangent);

            palletGroup.position.set(pt.x, pt.y + 0.08, pt.z);
            palletGroup.rotation.y = Math.atan2(tangent.x, tangent.z) - Math.PI / 2;

            stationBeacons.forEach((node) => {
                const dist = Math.abs(clamped - node.t);
                const active = Math.max(0, 1 - dist * 4.2);
                node.beaconMat.emissiveIntensity = 0.35 + active * 1.4;
            });
        },
    };
}

/* =========================================================
   5. Bab 3 (#fitur-layanan, user login): Gerbang Pemindai QR Receiving + Truk
   ========================================================= */
export function buildScannerGate() {
    const group = new Group();
    group.name = 'ReceivingCheckpointGate';
    group.position.set(0, 0, -45.5);

    const steelMat = new MeshStandardMaterial({ color: 0x1e293b, roughness: 0.38, metalness: 0.78 });
    const blueMat = new MeshStandardMaterial({ color: PKT_COLORS.blue, roughness: 0.35 });

    // Portal gantry baja
    [-4.3, 4.3].forEach((x) => {
        const post = new Mesh(new BoxGeometry(0.6, 5.2, 1.0), steelMat);
        post.position.set(x, 2.6, 0);
        group.add(post);
    });

    const header = new Mesh(new BoxGeometry(9.4, 0.85, 1.1), blueMat);
    header.position.set(0, 5.3, 0);
    group.add(header);

    const gateSign = new Mesh(
        new BoxGeometry(6.2, 0.78, 0.14),
        new MeshStandardMaterial({ map: createSignboardTexture('PINTU RECEIVING · QR 103', '', '#F47920') })
    );
    gateSign.position.set(0, 5.32, 0.58);
    group.add(gateSign);

    // Tirai laser pemindai QR bergerak naik-turun
    const scanBeamMat = new MeshStandardMaterial({
        color: PKT_COLORS.orange,
        emissive: PKT_COLORS.orange,
        emissiveIntensity: 1.0,
        transparent: true,
        opacity: 0.34,
        side: DoubleSide,
    });
    const scanBeam = new Mesh(new PlaneGeometry(7.9, 0.16), scanBeamMat);
    scanBeam.position.set(0, 2.6, 0);
    group.add(scanBeam);

    // Truk melewati pos pemeriksaan
    const gateTruck = createLogisticsTruck(PKT_COLORS.blue);
    gateTruck.position.set(0, 0, 1.2);
    gateTruck.rotation.y = Math.PI;
    group.add(gateTruck);

    return {
        group,
        update(elapsed) {
            scanBeam.position.y = 2.5 + Math.sin(elapsed * 2.2) * 1.8;
            scanBeamMat.opacity = 0.22 + Math.abs(Math.cos(elapsed * 2.2)) * 0.26;
        },
    };
}

/* =========================================================
   6. Bab 5 (#tipe-material): 5 Model Fisik Nyata SAP MTART
      - ZSP: Roda Gigi & Katup Industri (Sparepart)
      - ZRM: Sepasang Drum Bahan Baku Kimia 200L (Raw Material)
      - ZPM: Tumpukan Karung Pupuk 50kg di Atas Palet (Packaging)
      - ZSM: Tabung Silinder & Manifold Pipa Utilitas (Support)
      - ZFP: Silo & Karung Produk Akhir Pupuk Kaltim (Finish Product)
   ========================================================= */
function buildGearModel(color) {
    const g = new Group();
    const metalMat = new MeshStandardMaterial({
        color,
        emissive: color,
        emissiveIntensity: 0.22,
        roughness: 0.26,
        metalness: 0.78,
    });
    const hubMat = new MeshStandardMaterial({ color: 0xe2e8f0, roughness: 0.25, metalness: 0.85 });

    // Piringan utama roda gigi
    const disc = new Mesh(new CylinderGeometry(0.92, 0.92, 0.34, 28), metalMat);
    disc.rotation.x = Math.PI / 2;
    g.add(disc);

    // 12 gigi roda (gear teeth)
    const toothGeo = new BoxGeometry(0.24, 0.26, 0.32);
    for (let i = 0; i < 12; i++) {
        const angle = (i / 12) * Math.PI * 2;
        const tooth = new Mesh(toothGeo, metalMat);
        tooth.position.set(Math.cos(angle) * 1.0, Math.sin(angle) * 1.0, 0);
        tooth.rotation.z = angle;
        g.add(tooth);
    }

    // Poros tengah & flange
    const shaft = new Mesh(new CylinderGeometry(0.36, 0.36, 0.72, 20), hubMat);
    shaft.rotation.x = Math.PI / 2;
    g.add(shaft);

    const innerRing = new Mesh(new TorusGeometry(0.62, 0.06, 10, 28), hubMat);
    innerRing.position.z = 0.18;
    g.add(innerRing);

    return { model: g, primaryMat: metalMat };
}

function buildChemicalDrumsModel(color) {
    const g = new Group();
    const drumMat = new MeshStandardMaterial({
        color,
        emissive: color,
        emissiveIntensity: 0.18,
        roughness: 0.32,
        metalness: 0.55,
    });
    const ribMat = new MeshStandardMaterial({ color: 0xe2e8f0, roughness: 0.3, metalness: 0.75 });

    const makeDrum = (x, z, scale = 1) => {
        const d = new Group();
        d.position.set(x, 0, z);
        d.scale.setScalar(scale);

        const body = new Mesh(new CylinderGeometry(0.48, 0.48, 1.38, 24), drumMat);
        d.add(body);

        [-0.36, 0, 0.36].forEach((y) => {
            const rib = new Mesh(new TorusGeometry(0.49, 0.03, 8, 24), ribMat);
            rib.rotation.x = Math.PI / 2;
            rib.position.y = y;
            d.add(rib);
        });

        // Tutup bung di atas drum
        const cap = new Mesh(new CylinderGeometry(0.08, 0.08, 0.08, 12), ribMat);
        cap.position.set(0.2, 0.72, 0);
        d.add(cap);

        return d;
    };

    g.add(makeDrum(-0.38, 0.15, 1));
    g.add(makeDrum(0.44, -0.22, 0.88));
    return { model: g, primaryMat: drumMat };
}

function buildPackagingSacksModel(color) {
    const g = new Group();
    const palletMat = new MeshStandardMaterial({ color: PKT_COLORS.wood, roughness: 0.85 });
    const sackMat = new MeshStandardMaterial({
        color,
        emissive: color,
        emissiveIntensity: 0.18,
        roughness: 0.65,
        metalness: 0.1,
    });
    const whiteSackMat = new MeshStandardMaterial({ color: 0xf1f5f9, roughness: 0.7 });

    // Palet kayu dasar
    const pallet = new Mesh(new BoxGeometry(1.65, 0.14, 1.35), palletMat);
    pallet.position.y = -0.62;
    g.add(pallet);

    // Tumpukan karung pupuk membulat 3 lapis (disusun menyilang)
    const sackGeo = new SphereGeometry(0.45, 16, 12);
    sackGeo.scale(1.15, 0.42, 0.72);

    const layers = [
        { y: -0.38, rot: 0, mat: whiteSackMat },
        { y: -0.06, rot: Math.PI / 2, mat: sackMat },
        { y: 0.26, rot: 0, mat: whiteSackMat },
        { y: 0.56, rot: Math.PI / 2, mat: sackMat },
    ];

    layers.forEach((layer) => {
        [-0.36, 0.36].forEach((offset) => {
            const sack = new Mesh(sackGeo, layer.mat);
            sack.position.set(layer.rot === 0 ? offset : 0, layer.y, layer.rot === 0 ? 0 : offset * 0.8);
            sack.rotation.y = layer.rot;
            g.add(sack);
        });
    });

    return { model: g, primaryMat: sackMat };
}

function buildSupportUtilityModel(color) {
    const g = new Group();
    const cylinderMat = new MeshStandardMaterial({
        color,
        emissive: color,
        emissiveIntensity: 0.2,
        roughness: 0.28,
        metalness: 0.68,
    });
    const brassMat = new MeshStandardMaterial({ color: PKT_COLORS.orange, roughness: 0.3, metalness: 0.75 });

    // Tabung utilitas bertekanan (LatheGeometry halus)
    const profile = [
        new Vector2(0, -0.75),
        new Vector2(0.42, -0.75),
        new Vector2(0.42, 0.35),
        new Vector2(0.32, 0.62),
        new Vector2(0.14, 0.76),
        new Vector2(0.14, 0.92),
        new Vector2(0, 0.92),
    ];
    const tank = new Mesh(new LatheGeometry(profile, 24), cylinderMat);
    tank.position.x = -0.35;
    g.add(tank);

    // Pipa manifold + roda katup (handwheel)
    const pipeCurve = new CatmullRomCurve3([
        new Vector3(0.08, -0.55, 0),
        new Vector3(0.55, -0.55, 0),
        new Vector3(0.55, 0.45, 0),
        new Vector3(0.12, 0.45, 0),
    ]);
    const pipe = new Mesh(new TubeGeometry(pipeCurve, 24, 0.12, 12, false), cylinderMat);
    g.add(pipe);

    const valveWheel = new Mesh(new TorusGeometry(0.32, 0.045, 10, 24), brassMat);
    valveWheel.position.set(0.55, 0.02, 0.26);
    g.add(valveWheel);

    return { model: g, primaryMat: cylinderMat };
}

function buildFinishProductModel(color) {
    const g = new Group();
    const bagTex = createFertilizerBagTexture('UREA', 'NPK GRANUL', '#D97706');
    const bagMat = new MeshStandardMaterial({
        map: bagTex,
        emissive: color,
        emissiveIntensity: 0.14,
        roughness: 0.45,
        metalness: 0.1,
    });

    // Karung produk akhir Pupuk Kaltim berdiri
    const bag = new Mesh(new BoxGeometry(1.12, 1.48, 0.46), bagMat);
    bag.position.set(-0.22, 0.05, 0.12);
    bag.rotation.y = 0.18;
    g.add(bag);

    // Silo mini pengantongan + butiran prill pupuk
    const silo = new Mesh(
        new CylinderGeometry(0.36, 0.36, 1.1, 20),
        new MeshStandardMaterial({ color: 0xe2e8f0, roughness: 0.3, metalness: 0.65 })
    );
    silo.position.set(0.58, 0.22, -0.25);
    g.add(silo);

    const hopper = new Mesh(
        new ConeGeometry(0.36, 0.48, 20),
        new MeshStandardMaterial({ color, emissive: color, emissiveIntensity: 0.25, roughness: 0.35 })
    );
    hopper.rotation.x = Math.PI;
    hopper.position.set(0.58, -0.56, -0.25);
    g.add(hopper);

    return { model: g, primaryMat: bagMat };
}

export function buildMaterialCrates() {
    const group = new Group();
    group.name = 'MaterialShowcase';
    group.position.set(0, 0, -60);

    const defs = [
        { code: 'ZSP', title: 'ZSP · SPAREPART', color: PKT_COLORS.orange, hex: '#F47920', x: -6.6, z: 1.5, build: buildGearModel },
        { code: 'ZRM', title: 'ZRM · RAW MAT', color: PKT_COLORS.emerald, hex: '#059669', x: -3.3, z: 0.4, build: buildChemicalDrumsModel },
        { code: 'ZPM', title: 'ZPM · PACKAGING', color: PKT_COLORS.violet, hex: '#7C3AED', x: 0, z: 0, build: buildPackagingSacksModel },
        { code: 'ZSM', title: 'ZSM · SUPPORT', color: PKT_COLORS.blue, hex: '#0054A6', x: 3.3, z: 0.4, build: buildSupportUtilityModel },
        { code: 'ZFP', title: 'ZFP · FINISH PROD', color: PKT_COLORS.amber, hex: '#D97706', x: 6.6, z: 1.5, build: buildFinishProductModel },
    ];

    /** @type {Record<string, { group: Group, model: Group, primaryMat: MeshStandardMaterial, ring: Mesh, baseY: number }>} */
    const itemsByCode = {};

    defs.forEach((def) => {
        const holder = new Group();
        holder.position.set(def.x, 2.15, def.z);

        const { model, primaryMat } = def.build(def.color);
        holder.add(model);

        // Alas podium + cincin cahaya berwarna MTART
        const pedestal = new Mesh(
            new CylinderGeometry(1.18, 1.32, 0.22, 28),
            new MeshStandardMaterial({ color: 0x1e293b, roughness: 0.4, metalness: 0.7 })
        );
        pedestal.position.y = -1.18;
        holder.add(pedestal);

        const ring = new Mesh(
            new TorusGeometry(1.26, 0.048, 10, 40),
            new MeshStandardMaterial({
                color: def.color,
                emissive: def.color,
                emissiveIntensity: 0.7,
            })
        );
        ring.rotation.x = Math.PI / 2;
        ring.position.y = -1.04;
        holder.add(ring);

        // Papan label kecil di depan podium
        const badge = new Mesh(
            new BoxGeometry(1.85, 0.42, 0.08),
            new MeshStandardMaterial({ map: createSignboardTexture(def.code, '', def.hex) })
        );
        badge.position.set(0, -1.16, 1.24);
        holder.add(badge);

        group.add(holder);
        itemsByCode[def.code] = {
            group: holder,
            model,
            primaryMat,
            ring,
            baseY: 2.15,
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
            Object.entries(itemsByCode).forEach(([code, item], idx) => {
                const isHighlighted = activeCode === code;
                const isOtherDimmed = activeCode !== null && !isHighlighted;

                const targetScale = isHighlighted ? 1.26 : isOtherDimmed ? 0.86 : 1.0;
                const targetY =
                    item.baseY +
                    (isHighlighted ? 0.65 : Math.sin(elapsed * 1.15 + idx * 0.9) * 0.14);
                const targetEmissive = isHighlighted ? 0.55 : isOtherDimmed ? 0.05 : 0.18;

                item.group.scale.x += (targetScale - item.group.scale.x) * lerpFactor;
                item.group.scale.y += (targetScale - item.group.scale.y) * lerpFactor;
                item.group.scale.z += (targetScale - item.group.scale.z) * lerpFactor;
                item.group.position.y += (targetY - item.group.position.y) * lerpFactor;
                item.primaryMat.emissiveIntensity +=
                    (targetEmissive - item.primaryMat.emissiveIntensity) * lerpFactor;

                item.model.rotation.y = isHighlighted
                    ? item.model.rotation.y + dt * 1.1
                    : elapsed * 0.42 + idx * 0.6;
                item.ring.rotation.z = elapsed * (isHighlighted ? 1.4 : 0.45);
            });
        },
    };
}

/* =========================================================
   7. Latar Area Logistik Samping: Kontainer ISO & Tiang Lampu Industri
   ========================================================= */
export function buildCrateStacks(count, isDark) {
    const group = new Group();
    group.name = 'LogisticsYard';

    const containerTex = createCorrugatedTexture('#FFFFFF', '#CBD5E1', 4, 1);
    const containerGeo = new BoxGeometry(2.2, 2.2, 5.2);
    const containerMat = new MeshStandardMaterial({
        map: containerTex,
        color: 0xffffff,
        roughness: 0.48,
        metalness: 0.35,
    });

    const containerCount = Math.max(16, Math.min(44, Math.floor(count * 0.55)));
    const mesh = new InstancedMesh(containerGeo, containerMat, containerCount);
    mesh.receiveShadow = true;

    const dummy = new Object3D();
    const color = new Color();
    const palette = [PKT_COLORS.blue, PKT_COLORS.orange, PKT_COLORS.emerald, 0x475569, 0x334155];

    for (let i = 0; i < containerCount; i++) {
        const side = i % 2 === 0 ? -1 : 1;
        const row = Math.floor(i / 4);
        const stack = Math.floor(i / 2) % 2;

        const x = side * (13.2 + (row % 2) * 3.0);
        const y = 1.1 + stack * 2.24;
        const z = -12 - row * 6.8;

        dummy.position.set(x, y, z);
        dummy.rotation.set(0, side * 0.04, 0);
        dummy.scale.set(1, 1, 1);
        dummy.updateMatrix();
        mesh.setMatrixAt(i, dummy.matrix);

        color.setHex(palette[i % palette.length]);
        mesh.setColorAt(i, color);
    }

    mesh.instanceMatrix.needsUpdate = true;
    if (mesh.instanceColor) {
        mesh.instanceColor.needsUpdate = true;
    }
    group.add(mesh);

    // Tiang lampu penerangan jalan industri di sepanjang koridor
    const poleMat = new MeshStandardMaterial({ color: 0x334155, roughness: 0.45, metalness: 0.75 });
    const lampMat = new MeshStandardMaterial({
        color: 0xfef3c7,
        emissive: 0xfbbf24,
        emissiveIntensity: isDark ? 1.8 : 0.45,
    });

    for (let z = 6; z >= -72; z -= 13) {
        [-5.6, 5.6].forEach((x) => {
            const pole = new Mesh(new CylinderGeometry(0.07, 0.11, 5.4, 8), poleMat);
            pole.position.set(x, 2.7, z);
            group.add(pole);

            const arm = new Mesh(new BoxGeometry(1.1, 0.08, 0.08), poleMat);
            arm.position.set(x > 0 ? x - 0.5 : x + 0.5, 5.32, z);
            group.add(arm);

            const bulb = new Mesh(new BoxGeometry(0.45, 0.12, 0.22), lampMat);
            bulb.position.set(x > 0 ? x - 0.92 : x + 0.92, 5.24, z);
            group.add(bulb);
        });
    }

    return {
        mesh: group,
        setTheme(dark) {
            lampMat.emissiveIntensity = dark ? 1.8 : 0.45;
        },
    };
}

/* =========================================================
   8. Bab 6: Menara Kendali & Orb Telemetri Asisten ALEX
   ========================================================= */
export function buildAlexOrb() {
    const group = new Group();
    group.name = 'AlexControlHub';
    group.position.set(4.2, 0, -74.5);

    const towerMat = new MeshStandardMaterial({ color: 0x1e293b, roughness: 0.35, metalness: 0.75 });
    const pedestal = new Mesh(new CylinderGeometry(1.5, 2.0, 1.35, 24), towerMat);
    pedestal.position.y = 0.68;
    group.add(pedestal);

    const orbGroup = new Group();
    orbGroup.position.set(0, 3.05, 0);

    const core = new Mesh(
        new SphereGeometry(1.1, 32, 32),
        new MeshPhysicalMaterial({
            color: PKT_COLORS.orange,
            emissive: PKT_COLORS.orange,
            emissiveIntensity: 0.68,
            roughness: 0.18,
            metalness: 0.45,
            clearcoat: 0.9,
        })
    );
    orbGroup.add(core);

    const shell = new Mesh(
        new IcosahedronGeometry(1.68, 1),
        new MeshStandardMaterial({
            color: PKT_COLORS.blueBright,
            emissive: PKT_COLORS.blueBright,
            emissiveIntensity: 0.42,
            wireframe: true,
            transparent: true,
            opacity: 0.58,
        })
    );
    orbGroup.add(shell);

    const ringA = new Mesh(
        new TorusGeometry(2.15, 0.045, 12, 64),
        new MeshStandardMaterial({ color: PKT_COLORS.orangeGlow, emissive: PKT_COLORS.orange, emissiveIntensity: 0.8 })
    );
    ringA.rotation.x = Math.PI * 0.35;
    orbGroup.add(ringA);

    const ringB = new Mesh(
        new TorusGeometry(2.55, 0.035, 12, 64),
        new MeshStandardMaterial({ color: PKT_COLORS.blueBright, emissive: PKT_COLORS.blue, emissiveIntensity: 0.65 })
    );
    ringB.rotation.y = Math.PI * 0.25;
    orbGroup.add(ringB);

    group.add(orbGroup);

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
            orbGroup.position.y = 3.05 + Math.sin(elapsed * 1.15) * 0.2;
        },
    };
}

/* =========================================================
   9. Sistem Partikel Atmosfer Halus
   ========================================================= */
export function buildParticles(count, isDark) {
    const positions = new Float32Array(count * 3);
    const colors = new Float32Array(count * 3);

    const cBlue = new Color(PKT_COLORS.blueBright);
    const cOrange = new Color(PKT_COLORS.orange);
    const cNeutral = new Color(isDark ? 0x94a3b8 : 0x64748b);

    for (let i = 0; i < count; i++) {
        const i3 = i * 3;
        positions[i3] = (Math.random() - 0.5) * 64;
        positions[i3 + 1] = 0.8 + Math.random() * 19;
        positions[i3 + 2] = 20 - Math.random() * 112;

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
        size: isDark ? 0.32 : 0.24,
        map: texture,
        vertexColors: true,
        transparent: true,
        opacity: isDark ? 0.62 : 0.36,
        depthWrite: false,
        blending: isDark ? AdditiveBlending : 1,
    });

    const points = new Points(geometry, material);
    points.name = 'AtmosphereParticles';

    return {
        points,
        update(elapsed) {
            points.rotation.z = Math.sin(elapsed * 0.06) * 0.015;
            points.position.y = Math.sin(elapsed * 0.28) * 0.2;
        },
        setTheme(dark) {
            material.opacity = dark ? 0.62 : 0.36;
            material.size = dark ? 0.32 : 0.24;
            material.blending = dark ? AdditiveBlending : 1;
            material.needsUpdate = true;
        },
    };
}
