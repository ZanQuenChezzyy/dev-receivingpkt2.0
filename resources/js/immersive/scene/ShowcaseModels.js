/**
 * Pembuat 6 Model 3D PBR HD Interaktif untuk Panggung Showcase Beranda PKT:
 *  1. ZSP — 3D Sparepart (Roda Gigi Heliks, Ball Bearing Terbuka, Katup Flensa)
 *  2. ZRM — 3D Kapal Muatan (Bulk Carrier Cargo Ship + Derek Dek + Anjungan)
 *  3. ZPM — 3D Karung (Palet Kayu + Tumpukan Karung Kosong + 1-Ton FIBC Jumbo Bag)
 *  4. ZSM — 3D IBC Tank 1000L (Tangki HDPE Semi-Transparan + Rangka Pipa Baja Galvanis)
 *  5. ZFP — 3D Karung Pupuk NPK Pelangi 50 Kg (Pillowed Mesh bertekstur resmi npk-pelangi.png)
 *  6. ALEX — 3D Quad-Drone Inspeksi & Inti Telemetri Logistik PKT
 */
import {
    BoxGeometry,
    CylinderGeometry,
    DoubleSide,
    ExtrudeGeometry,
    Group,
    LatheGeometry,
    Mesh,
    MeshPhysicalMaterial,
    MeshStandardMaterial,
    Path,
    PlaneGeometry,
    Shape,
    SphereGeometry,
    SRGBColorSpace,
    TextureLoader,
    TorusGeometry,
    Vector2,
} from 'three';

export const PKT_PALETTE = {
    navy: 0x0054a6,
    navyDeep: 0x0a2e5c,
    blueBright: 0x60a5fa,
    orange: 0xf47920,
    steel: 0xcbd5e1,
    steelDark: 0x334155,
    chrome: 0xe2e8f0,
    brass: 0xd9a036,
    hullRed: 0x9b2c2c,
    wood: 0xb98b56,
    woodDark: 0x8f6638,
    creamSack: 0xf4f1e8,
    chemicalTeal: 0x0ea5a8,
    capRed: 0xdc2626,
    cyanGlow: 0x38bdf8,
};

/**
 * Buat Shape roda gigi industri bergigi presisi dengan lubang poros tengah.
 *
 * @param {number} teeth
 * @param {number} innerR
 * @param {number} outerR
 * @param {number} boreR
 * @returns {Shape}
 */
function createGearShape(teeth, innerR, outerR, boreR) {
    const shape = new Shape();
    const step = (Math.PI * 2) / teeth;

    for (let i = 0; i < teeth; i++) {
        const a0 = i * step;
        const a1 = a0 + step * 0.22;
        const a2 = a0 + step * 0.34;
        const a3 = a0 + step * 0.62;
        const a4 = a0 + step * 0.74;

        const pts = [
            [Math.cos(a0) * innerR, Math.sin(a0) * innerR],
            [Math.cos(a1) * innerR, Math.sin(a1) * innerR],
            [Math.cos(a2) * outerR, Math.sin(a2) * outerR],
            [Math.cos(a3) * outerR, Math.sin(a3) * outerR],
            [Math.cos(a4) * innerR, Math.sin(a4) * innerR],
        ];

        pts.forEach(([x, y], idx) => {
            if (i === 0 && idx === 0) {
                shape.moveTo(x, y);
            } else {
                shape.lineTo(x, y);
            }
        });
    }
    shape.closePath();

    const bore = new Path();
    bore.absarc(0, 0, boreR, 0, Math.PI * 2, true);
    shape.holes.push(bore);

    // 5 lubang peringan bobot di sekitar hub
    const holeDist = (innerR + boreR) * 0.52;
    const holeR = Math.max(0.08, (innerR - boreR) * 0.22);
    for (let h = 0; h < 5; h++) {
        const ang = (h / 5) * Math.PI * 2;
        const hole = new Path();
        hole.absarc(Math.cos(ang) * holeDist, Math.sin(ang) * holeDist, holeR, 0, Math.PI * 2, true);
        shape.holes.push(hole);
    }

    return shape;
}

/**
 * 1. ZSP — 3D Sparepart (Roda Gigi Baja, Ball Bearing Terbuka & Katup Flensa Industri)
 */
export function buildZspSparepart() {
    const group = new Group();

    const steelMat = new MeshStandardMaterial({
        color: PKT_PALETTE.chrome,
        metalness: 0.9,
        roughness: 0.2,
    });
    const darkSteelMat = new MeshStandardMaterial({
        color: PKT_PALETTE.steelDark,
        metalness: 0.85,
        roughness: 0.3,
    });
    const brassMat = new MeshStandardMaterial({
        color: PKT_PALETTE.brass,
        metalness: 0.86,
        roughness: 0.26,
    });
    const navyPaintMat = new MeshStandardMaterial({
        color: PKT_PALETTE.navy,
        metalness: 0.45,
        roughness: 0.32,
    });
    const orangePaintMat = new MeshStandardMaterial({
        color: PKT_PALETTE.orange,
        metalness: 0.35,
        roughness: 0.28,
    });

    // Roda gigi utama (diputar halus)
    const mainGearGeo = new ExtrudeGeometry(createGearShape(18, 0.82, 0.98, 0.26), {
        depth: 0.24,
        bevelEnabled: true,
        bevelThickness: 0.03,
        bevelSize: 0.025,
        bevelSegments: 2,
    });
    mainGearGeo.center();
    const mainGear = new Mesh(mainGearGeo, steelMat);
    mainGear.position.set(-0.32, 0.95, -0.1);
    mainGear.rotation.y = 0.28;
    group.add(mainGear);

    // Pinion roda gigi kecil berpasangan
    const pinionGeo = new ExtrudeGeometry(createGearShape(11, 0.4, 0.52, 0.14), {
        depth: 0.28,
        bevelEnabled: true,
        bevelThickness: 0.025,
        bevelSize: 0.02,
        bevelSegments: 2,
    });
    pinionGeo.center();
    const pinion = new Mesh(pinionGeo, brassMat);
    pinion.position.set(0.66, 1.54, -0.18);
    pinion.rotation.y = 0.28;
    group.add(pinion);

    // Ball bearing terbuka di sisi kiri-depan
    const bearingGroup = new Group();
    bearingGroup.position.set(-0.98, 0.38, 0.58);
    bearingGroup.rotation.set(0.55, 0.4, 0.2);

    const outerRace = new Mesh(new TorusGeometry(0.46, 0.095, 18, 36), steelMat);
    const innerRace = new Mesh(new TorusGeometry(0.24, 0.075, 16, 32), darkSteelMat);
    const cageRing = new Mesh(new TorusGeometry(0.35, 0.03, 12, 32), brassMat);
    bearingGroup.add(outerRace, innerRace, cageRing);

    const ballGeo = new SphereGeometry(0.072, 16, 14);
    for (let i = 0; i < 10; i++) {
        const a = (i / 10) * Math.PI * 2;
        const ball = new Mesh(ballGeo, steelMat);
        ball.position.set(Math.cos(a) * 0.35, Math.sin(a) * 0.35, 0);
        bearingGroup.add(ball);
    }
    group.add(bearingGroup);

    // Katup flensa industri (Flanged Valve) di kanan-depan
    const valveGroup = new Group();
    valveGroup.position.set(0.76, 0.55, 0.48);
    valveGroup.rotation.y = -0.35;

    const valveBody = new Mesh(new CylinderGeometry(0.26, 0.26, 0.92, 24), navyPaintMat);
    valveBody.rotation.z = Math.PI * 0.5;
    valveGroup.add(valveBody);

    const valveChamber = new Mesh(new SphereGeometry(0.34, 24, 18), navyPaintMat);
    valveGroup.add(valveChamber);

    // Dua flensa + baut
    const flangeGeo = new CylinderGeometry(0.44, 0.44, 0.08, 24);
    const boltGeo = new CylinderGeometry(0.032, 0.032, 0.12, 6);
    [-0.46, 0.46].forEach((fx) => {
        const flange = new Mesh(flangeGeo, steelMat);
        flange.rotation.z = Math.PI * 0.5;
        flange.position.x = fx;
        valveGroup.add(flange);

        for (let b = 0; b < 6; b++) {
            const ba = (b / 6) * Math.PI * 2;
            const bolt = new Mesh(boltGeo, darkSteelMat);
            bolt.rotation.z = Math.PI * 0.5;
            bolt.position.set(fx, Math.cos(ba) * 0.34, Math.sin(ba) * 0.34);
            valveGroup.add(bolt);
        }
    });

    // Bonnet + poros + handwheel oranye PKT
    const bonnet = new Mesh(new CylinderGeometry(0.18, 0.24, 0.36, 20), navyPaintMat);
    bonnet.position.y = 0.32;
    const stem = new Mesh(new CylinderGeometry(0.055, 0.055, 0.44, 16), steelMat);
    stem.position.y = 0.64;

    const wheelGroup = new Group();
    wheelGroup.position.y = 0.84;
    const wheelRim = new Mesh(new TorusGeometry(0.32, 0.042, 14, 32), orangePaintMat);
    wheelRim.rotation.x = Math.PI * 0.5;
    wheelGroup.add(wheelRim);
    for (let s = 0; s < 4; s++) {
        const spoke = new Mesh(new CylinderGeometry(0.022, 0.022, 0.6, 10), orangePaintMat);
        spoke.rotation.z = Math.PI * 0.5;
        spoke.rotation.y = (s / 4) * Math.PI;
        wheelGroup.add(spoke);
    }
    const hubCap = new Mesh(new CylinderGeometry(0.08, 0.08, 0.09, 14), darkSteelMat);
    wheelGroup.add(hubCap);

    valveGroup.add(bonnet, stem, wheelGroup);
    group.add(valveGroup);

    return {
        group,
        update(elapsed) {
            mainGear.rotation.z = elapsed * 0.42;
            pinion.rotation.z = -elapsed * 0.68;
            bearingGroup.rotation.z = 0.2 + Math.sin(elapsed * 0.8) * 0.08;
            wheelGroup.rotation.y = Math.sin(elapsed * 0.7) * 0.45;
        },
        dispose() {},
    };
}

/**
 * 2. ZRM — 3D Kapal Muatan Curah (Bulk Carrier Cargo Ship)
 */
export function buildZrmCargoShip() {
    const group = new Group();

    const hullNavyMat = new MeshStandardMaterial({
        color: PKT_PALETTE.navyDeep,
        metalness: 0.38,
        roughness: 0.38,
    });
    const hullRedMat = new MeshStandardMaterial({
        color: PKT_PALETTE.hullRed,
        metalness: 0.28,
        roughness: 0.46,
    });
    const deckMat = new MeshStandardMaterial({
        color: 0x475569,
        metalness: 0.3,
        roughness: 0.58,
    });
    const whiteMat = new MeshStandardMaterial({
        color: 0xf8fafc,
        metalness: 0.15,
        roughness: 0.32,
    });
    const glassMat = new MeshStandardMaterial({
        color: 0x0f172a,
        metalness: 0.85,
        roughness: 0.1,
    });
    const craneOrangeMat = new MeshStandardMaterial({
        color: PKT_PALETTE.orange,
        metalness: 0.4,
        roughness: 0.34,
    });
    const hatchMat = new MeshStandardMaterial({
        color: 0x94a3b8,
        metalness: 0.45,
        roughness: 0.45,
    });
    const waterMat = new MeshPhysicalMaterial({
        color: 0x0c4a6e,
        roughness: 0.16,
        metalness: 0.14,
        clearcoat: 0.85,
        clearcoatRoughness: 0.12,
        transparent: true,
        opacity: 0.86,
    });

    // Plint air tenang berbentuk cakram
    const waterDisc = new Mesh(new CylinderGeometry(1.88, 1.94, 0.14, 48), waterMat);
    waterDisc.position.y = 0.08;
    group.add(waterDisc);

    const waveRing = new Mesh(
        new TorusGeometry(1.52, 0.018, 10, 48),
        new MeshStandardMaterial({
            color: 0x7dd3fc,
            emissive: 0x38bdf8,
            emissiveIntensity: 0.45,
            roughness: 0.3,
        })
    );
    waveRing.rotation.x = Math.PI * 0.5;
    waveRing.position.y = 0.16;
    group.add(waveRing);

    const ship = new Group();
    ship.position.y = 0.22;
    group.add(ship);

    // Profil lambung kapal (tampak atas -> diekstrusi vertikal)
    const hullShape = new Shape();
    hullShape.moveTo(-1.45, -0.36);
    hullShape.lineTo(0.88, -0.38);
    hullShape.quadraticCurveTo(1.36, -0.3, 1.62, 0);
    hullShape.quadraticCurveTo(1.36, 0.3, 0.88, 0.38);
    hullShape.lineTo(-1.45, 0.36);
    hullShape.quadraticCurveTo(-1.6, 0.2, -1.6, 0);
    hullShape.quadraticCurveTo(-1.6, -0.2, -1.45, -0.36);

    const lowerHullGeo = new ExtrudeGeometry(hullShape, {
        depth: 0.16,
        bevelEnabled: true,
        bevelThickness: 0.03,
        bevelSize: 0.02,
        bevelSegments: 2,
    });
    lowerHullGeo.rotateX(Math.PI * 0.5);
    const lowerHull = new Mesh(lowerHullGeo, hullRedMat);
    lowerHull.position.y = 0.16;
    ship.add(lowerHull);

    const upperHullGeo = new ExtrudeGeometry(hullShape, {
        depth: 0.32,
        bevelEnabled: true,
        bevelThickness: 0.02,
        bevelSize: 0.015,
        bevelSegments: 2,
    });
    upperHullGeo.rotateX(Math.PI * 0.5);
    const upperHull = new Mesh(upperHullGeo, hullNavyMat);
    upperHull.position.y = 0.46;
    ship.add(upperHull);

    // Dek utama
    const deck = new Mesh(new BoxGeometry(2.48, 0.04, 0.68), deckMat);
    deck.position.set(-0.18, 0.48, 0);
    ship.add(deck);

    // 4 Palka Muatan Curah (Bulk Holds)
    const holdPositions = [-0.52, -0.02, 0.48, 0.94];
    holdPositions.forEach((hx) => {
        const coaming = new Mesh(new BoxGeometry(0.38, 0.12, 0.46), hatchMat);
        coaming.position.set(hx, 0.55, 0);
        const lid = new Mesh(new BoxGeometry(0.34, 0.045, 0.42), whiteMat);
        lid.position.set(hx, 0.62, 0);
        ship.add(coaming, lid);
    });

    // 3 Derek Kargo Dek (Deck Cranes)
    [-0.27, 0.23, 0.71].forEach((cx) => {
        const pedestal = new Mesh(new CylinderGeometry(0.055, 0.075, 0.28, 12), craneOrangeMat);
        pedestal.position.set(cx, 0.64, 0);
        const cab = new Mesh(new BoxGeometry(0.11, 0.12, 0.11), craneOrangeMat);
        cab.position.set(cx, 0.82, 0);
        const boom = new Mesh(new BoxGeometry(0.56, 0.045, 0.045), craneOrangeMat);
        boom.position.set(cx + 0.22, 0.98, 0);
        boom.rotation.z = 0.48;
        ship.add(pedestal, cab, boom);
    });

    // Anjungan Kemudi Buritan (Aft Superstructure)
    const cabin1 = new Mesh(new BoxGeometry(0.52, 0.34, 0.56), whiteMat);
    cabin1.position.set(-1.14, 0.66, 0);
    const cabin2 = new Mesh(new BoxGeometry(0.4, 0.24, 0.48), whiteMat);
    cabin2.position.set(-1.16, 0.95, 0);
    const bridge = new Mesh(new BoxGeometry(0.28, 0.16, 0.64), whiteMat);
    bridge.position.set(-1.12, 1.15, 0);
    const bridgeWin = new Mesh(new BoxGeometry(0.29, 0.07, 0.58), glassMat);
    bridgeWin.position.set(-1.11, 1.16, 0);

    // Cerobong Asap (Funnel) Biru-Oranye PKT
    const funnelBase = new Mesh(new CylinderGeometry(0.09, 0.12, 0.34, 16), hullNavyMat);
    funnelBase.position.set(-1.32, 1.16, 0);
    const funnelBand = new Mesh(new CylinderGeometry(0.098, 0.104, 0.09, 16), craneOrangeMat);
    funnelBand.position.set(-1.32, 1.24, 0);

    // Tiang radar
    const mast = new Mesh(new CylinderGeometry(0.015, 0.025, 0.42, 8), whiteMat);
    mast.position.set(-1.12, 1.42, 0);
    const radarBar = new Mesh(new BoxGeometry(0.03, 0.025, 0.24), craneOrangeMat);
    radarBar.position.set(-1.12, 1.56, 0);

    ship.add(cabin1, cabin2, bridge, bridgeWin, funnelBase, funnelBand, mast, radarBar);

    return {
        group,
        update(elapsed) {
            ship.position.y = 0.22 + Math.sin(elapsed * 1.45) * 0.035;
            ship.rotation.z = Math.sin(elapsed * 1.1) * 0.022;
            ship.rotation.x = Math.cos(elapsed * 0.9) * 0.018;
            radarBar.rotation.y = elapsed * 2.4;
        },
        dispose() {},
    };
}

/**
 * Buat mesh karung 3D melengkung realistis (pillowed sack) tanpa tampilan kotak kaku.
 *
 * @param {number} width
 * @param {number} height
 * @param {number} depth
 * @param {number} [segX=24]
 * @param {number} [segY=32]
 * @param {number} [segZ=10]
 * @returns {BoxGeometry}
 */
function createPillowedSackGeometry(width, height, depth, segX = 24, segY = 32, segZ = 10) {
    const geo = new BoxGeometry(width, height, depth, segX, segY, segZ);
    const pos = geo.attributes.position;
    const halfW = width * 0.5;
    const halfH = height * 0.5;
    const halfD = depth * 0.5;

    for (let i = 0; i < pos.count; i++) {
        let x = pos.getX(i);
        let y = pos.getY(i);
        let z = pos.getZ(i);

        const nx = x / halfW; // -1..1
        const ny = y / halfH; // -1..1
        const nz = z / halfD; // -1..1

        const u = Math.max(0, Math.min(1, (nx + 1) * 0.5));
        const v = Math.max(0, Math.min(1, (ny + 1) * 0.5));

        const sinU = Math.max(0, Math.sin(u * Math.PI));
        const sinV = Math.max(0, Math.sin(v * Math.PI));

        // Perut karung menggembung di tengah, pipih terjahit rapat di bibir atas & bawah
        const belly = sinU * sinV;
        const verticalPinch = Math.pow(sinV, 0.55);
        const horizontalSoft = 0.28 + 0.72 * Math.pow(sinU, 0.45);

        z = nz * halfD * (0.14 + 0.86 * verticalPinch * horizontalSoft) + Math.sign(nz || 1) * belly * halfD * 0.26;

        // Sedikit "kuping" sudut karung di bagian atas/bawah + pinggang halus
        const earFlare = 1 + Math.pow(Math.abs(ny), 3) * 0.065 - Math.sin(v * Math.PI) * 0.03;
        x *= earFlare;

        pos.setXYZ(i, x, y, z);
    }

    geo.computeVertexNormals();
    return geo;
}

/**
 * 3. ZPM — 3D Karung Kemasan & FIBC Jumbo Bag di Atas Palet Kayu
 */
export function buildZpmPackagingSacks() {
    const group = new Group();

    const woodMat = new MeshStandardMaterial({ color: PKT_PALETTE.wood, roughness: 0.78, metalness: 0.05 });
    const woodDarkMat = new MeshStandardMaterial({ color: PKT_PALETTE.woodDark, roughness: 0.84, metalness: 0.05 });
    const wovenMat = new MeshStandardMaterial({ color: PKT_PALETTE.creamSack, roughness: 0.72, metalness: 0.04 });
    const bandBlueMat = new MeshStandardMaterial({ color: PKT_PALETTE.navy, roughness: 0.45, metalness: 0.1 });
    const strapOrangeMat = new MeshStandardMaterial({ color: PKT_PALETTE.orange, roughness: 0.45, metalness: 0.1 });

    // Palet kayu berbilah
    const palletGroup = new Group();
    palletGroup.position.y = 0.14;
    for (let i = -2; i <= 2; i++) {
        const plank = new Mesh(new BoxGeometry(2.15, 0.045, 0.26), woodMat);
        plank.position.set(0, 0.1, i * 0.34);
        palletGroup.add(plank);
    }
    [-0.92, 0, 0.92].forEach((sx) => {
        const stringer = new Mesh(new BoxGeometry(0.14, 0.16, 1.66), woodDarkMat);
        stringer.position.set(sx, 0, 0);
        palletGroup.add(stringer);
    });
    [-0.72, 0, 0.72].forEach((sz) => {
        const runner = new Mesh(new BoxGeometry(2.15, 0.04, 0.16), woodDarkMat);
        runner.position.set(0, -0.09, sz);
        palletGroup.add(runner);
    });
    group.add(palletGroup);

    // Tumpukan 4 karung kemasan pipih terlipat rapi di sisi kiri palet
    const flatSackGeo = createPillowedSackGeometry(0.92, 0.24, 0.64, 16, 10, 12);
    for (let layer = 0; layer < 4; layer++) {
        const sack = new Mesh(flatSackGeo, wovenMat);
        sack.position.set(-0.48, 0.38 + layer * 0.22, (layer % 2 === 0 ? 0.03 : -0.03));
        sack.rotation.y = (layer % 2 === 0 ? 0.06 : -0.08);
        group.add(sack);

        const stripe = new Mesh(new BoxGeometry(0.94, 0.045, 0.66), layer % 2 === 0 ? bandBlueMat : strapOrangeMat);
        stripe.position.set(sack.position.x, sack.position.y, sack.position.z);
        stripe.rotation.y = sack.rotation.y;
        group.add(stripe);
    }

    // Hero 1-Ton FIBC Jumbo Bag di sisi kanan palet
    const jumboGroup = new Group();
    jumboGroup.position.set(0.5, 0.9, 0.02);

    const jumboBodyGeo = createPillowedSackGeometry(0.98, 1.22, 0.96, 20, 20, 20);
    const jumboBody = new Mesh(jumboBodyGeo, wovenMat);
    jumboGroup.add(jumboBody);

    // Corong isi atas (Fill Spout)
    const spout = new Mesh(new CylinderGeometry(0.16, 0.24, 0.28, 18), wovenMat);
    spout.position.y = 0.68;
    const spoutTie = new Mesh(new TorusGeometry(0.18, 0.025, 10, 24), strapOrangeMat);
    spoutTie.rotation.x = Math.PI * 0.5;
    spoutTie.position.y = 0.72;
    jumboGroup.add(spout, spoutTie);

    // 4 Tali Angkat (Lifting Loops) biru PKT di keempat sudut atas
    const loopGeo = new TorusGeometry(0.14, 0.026, 10, 22, Math.PI * 1.15);
    [
        [-0.38, 0.56, -0.38, Math.PI * 0.25],
        [0.38, 0.56, -0.38, -Math.PI * 0.25],
        [-0.38, 0.56, 0.38, -Math.PI * 0.25],
        [0.38, 0.56, 0.38, Math.PI * 0.25],
    ].forEach(([lx, ly, lz, rotY]) => {
        const loop = new Mesh(loopGeo, bandBlueMat);
        loop.position.set(lx, ly, lz);
        loop.rotation.y = rotY;
        jumboGroup.add(loop);
    });

    // Label dokumen kantong depan
    const pouch = new Mesh(new BoxGeometry(0.36, 0.24, 0.03), bandBlueMat);
    pouch.position.set(0, 0.1, 0.52);
    jumboGroup.add(pouch);

    group.add(jumboGroup);

    return {
        group,
        update(elapsed) {
            group.position.y = Math.sin(elapsed * 1.2) * 0.025;
        },
        dispose() {},
    };
}

/**
 * 4. ZSM — 3D IBC Tank 1000L (Tangki HDPE Semi-Transparan + Rangka Pipa Baja Galvanis)
 */
export function buildZsmIbcTank() {
    const group = new Group();

    const steelBaseMat = new MeshStandardMaterial({ color: 0x475569, metalness: 0.78, roughness: 0.34 });
    const galvanizedMat = new MeshStandardMaterial({ color: 0xdbe4ee, metalness: 0.9, roughness: 0.22 });
    const hdpeMat = new MeshPhysicalMaterial({
        color: 0xf1f5f9,
        roughness: 0.24,
        metalness: 0.04,
        clearcoat: 0.55,
        clearcoatRoughness: 0.22,
        transparent: true,
        opacity: 0.42,
        depthWrite: false,
    });
    const liquidMat = new MeshPhysicalMaterial({
        color: PKT_PALETTE.chemicalTeal,
        emissive: 0x0f766e,
        emissiveIntensity: 0.24,
        roughness: 0.16,
        metalness: 0.06,
        clearcoat: 0.4,
        transparent: true,
        opacity: 0.92,
    });
    const redCapMat = new MeshStandardMaterial({ color: PKT_PALETTE.capRed, roughness: 0.32, metalness: 0.12 });
    const placardMat = new MeshStandardMaterial({ color: 0xffffff, roughness: 0.45, metalness: 0.08 });
    const blueValveMat = new MeshStandardMaterial({ color: PKT_PALETTE.navy, roughness: 0.32, metalness: 0.3 });

    // Palet dasar baja galvanis
    const baseDeck = new Mesh(new BoxGeometry(1.52, 0.1, 1.32), steelBaseMat);
    baseDeck.position.y = 0.24;
    group.add(baseDeck);

    [-0.64, 0, 0.64].forEach((bx) => {
        const foot = new Mesh(new BoxGeometry(0.18, 0.18, 1.28), galvanizedMat);
        foot.position.set(bx, 0.11, 0);
        group.add(foot);
    });

    // Cairan kimia di dalam tangki (75% penuh)
    const liquid = new Mesh(new BoxGeometry(1.24, 0.94, 1.06), liquidMat);
    liquid.position.y = 0.8;
    liquid.renderOrder = 1;
    group.add(liquid);

    // Tangki kubus HDPE semi-transparan
    const tankGeo = createPillowedSackGeometry(1.36, 1.32, 1.16, 12, 12, 12);
    const tank = new Mesh(tankGeo, hdpeMat);
    tank.position.y = 0.96;
    tank.renderOrder = 2;
    group.add(tank);

    // Kerangka kisi pipa baja galvanis (Tubular Steel Cage)
    const cageW = 1.46;
    const cageD = 1.26;
    const pipeR = 0.024;
    const yLevels = [0.36, 0.74, 1.14, 1.56];

    // Ring pipa horizontal 4 tingkat
    yLevels.forEach((y) => {
        const frontBack = new CylinderGeometry(pipeR, pipeR, cageW, 10);
        frontBack.rotateZ(Math.PI * 0.5);
        [-cageD * 0.5, cageD * 0.5].forEach((z) => {
            const bar = new Mesh(frontBack, galvanizedMat);
            bar.position.set(0, y, z);
            group.add(bar);
        });

        const leftRight = new CylinderGeometry(pipeR, pipeR, cageD, 10);
        leftRight.rotateX(Math.PI * 0.5);
        [-cageW * 0.5, cageW * 0.5].forEach((x) => {
            const bar = new Mesh(leftRight, galvanizedMat);
            bar.position.set(x, y, 0);
            group.add(bar);
        });
    });

    // Tiang pipa vertikal sekeliling sangkar
    const vPipeGeo = new CylinderGeometry(pipeR, pipeR, 1.24, 10);
    const xCols = [-0.73, -0.36, 0, 0.36, 0.73];
    const zCols = [-0.63, -0.21, 0.21, 0.63];

    xCols.forEach((x) => {
        [-cageD * 0.5, cageD * 0.5].forEach((z) => {
            const post = new Mesh(vPipeGeo, galvanizedMat);
            post.position.set(x, 0.96, z);
            group.add(post);
        });
    });
    zCols.slice(1, -1).forEach((z) => {
        [-cageW * 0.5, cageW * 0.5].forEach((x) => {
            const post = new Mesh(vPipeGeo, galvanizedMat);
            post.position.set(x, 0.96, z);
            group.add(post);
        });
    });

    // 2 Palang atas pengunci tangki
    [-0.36, 0.36].forEach((tx) => {
        const topBar = new Mesh(new CylinderGeometry(pipeR, pipeR, cageD, 10), galvanizedMat);
        topBar.rotation.x = Math.PI * 0.5;
        topBar.position.set(tx, 1.62, 0);
        group.add(topBar);
    });

    // Tutup atas merah DN150
    const capCollar = new Mesh(new CylinderGeometry(0.22, 0.24, 0.08, 22), hdpeMat);
    capCollar.position.y = 1.64;
    const redCap = new Mesh(new CylinderGeometry(0.2, 0.21, 0.1, 22), redCapMat);
    redCap.position.y = 1.72;
    group.add(capCollar, redCap);

    // Pelat label spesifikasi depan
    const placard = new Mesh(new BoxGeometry(0.64, 0.44, 0.025), placardMat);
    placard.position.set(0, 1.12, cageD * 0.5 + 0.02);
    const placardStripe = new Mesh(new BoxGeometry(0.56, 0.08, 0.03), blueValveMat);
    placardStripe.position.set(0, 1.24, cageD * 0.5 + 0.025);
    group.add(placard, placardStripe);

    // Katup buang bawah (Butterfly Valve) + tuas biru
    const valveSpout = new Mesh(new CylinderGeometry(0.08, 0.08, 0.22, 16), steelBaseMat);
    valveSpout.rotation.x = Math.PI * 0.5;
    valveSpout.position.set(0, 0.44, cageD * 0.5 + 0.08);
    const valveCap = new Mesh(new CylinderGeometry(0.095, 0.095, 0.05, 16), redCapMat);
    valveCap.rotation.x = Math.PI * 0.5;
    valveCap.position.set(0, 0.44, cageD * 0.5 + 0.19);
    const valveHandle = new Mesh(new BoxGeometry(0.24, 0.04, 0.04), blueValveMat);
    valveHandle.position.set(0.08, 0.54, cageD * 0.5 + 0.08);
    group.add(valveSpout, valveCap, valveHandle);

    return {
        group,
        update(elapsed) {
            liquid.position.y = 0.8 + Math.sin(elapsed * 1.9) * 0.015;
            liquid.rotation.z = Math.sin(elapsed * 1.35) * 0.014;
        },
        dispose() {},
    };
}

/**
 * 5. ZFP — 3D Karung Pupuk NPK Pelangi 50 Kg bertekstur resmi npk-pelangi.png
 *
 * @param {string} [textureUrl='/images/materials/npk-pelangi.png']
 */
export function buildZfpNpkPelangiSack(textureUrl = '/images/materials/npk-pelangi.png') {
    const group = new Group();
    let disposed = false;
    let loadedTexture = null;

    const sideFabricMat = new MeshStandardMaterial({
        color: 0xf8fafc,
        roughness: 0.62,
        metalness: 0.04,
    });
    const frontFaceMat = new MeshStandardMaterial({
        color: 0xffffff,
        roughness: 0.52,
        metalness: 0.04,
    });
    const backFaceMat = new MeshStandardMaterial({
        color: 0xf8fafc,
        roughness: 0.58,
        metalness: 0.04,
    });
    const seamMat = new MeshStandardMaterial({
        color: 0xe2e8f0,
        roughness: 0.68,
        metalness: 0.05,
    });

    // Multi-material BoxGeometry: [+x, -x, +y, -y, +z (depan), -z (belakang)]
    const sackGeo = createPillowedSackGeometry(1.48, 1.92, 0.56, 26, 34, 12);
    const sackMaterials = [
        sideFabricMat,
        sideFabricMat,
        seamMat,
        seamMat,
        frontFaceMat,
        backFaceMat,
    ];
    const sackMesh = new Mesh(sackGeo, sackMaterials);
    sackMesh.position.set(-0.08, 1.06, 0);
    sackMesh.rotation.y = -0.14;
    group.add(sackMesh);

    // Bibir jahitan atas & bawah karung 50 Kg
    const topCrimp = new Mesh(new BoxGeometry(1.52, 0.06, 0.07), seamMat);
    topCrimp.position.set(-0.08, 2.02, 0);
    topCrimp.rotation.y = -0.14;
    const bottomCrimp = new Mesh(new BoxGeometry(1.52, 0.06, 0.07), seamMat);
    bottomCrimp.position.set(-0.08, 0.1, 0);
    bottomCrimp.rotation.y = -0.14;
    group.add(topCrimp, bottomCrimp);

    // Wadah sampel butiran prill NPK Pelangi warna-warni di kanan depan
    const dishPoints = [
        new Vector2(0, 0),
        new Vector2(0.32, 0),
        new Vector2(0.38, 0.09),
        new Vector2(0.35, 0.11),
        new Vector2(0.28, 0.03),
        new Vector2(0, 0.03),
    ];
    const dish = new Mesh(
        new LatheGeometry(dishPoints, 28),
        new MeshStandardMaterial({ color: 0xe2e8f0, metalness: 0.72, roughness: 0.24 })
    );
    dish.position.set(0.95, 0.08, 0.42);
    group.add(dish);

    const prillGeo = new SphereGeometry(0.042, 10, 8);
    const prillPalette = [
        new MeshStandardMaterial({ color: 0xf47920, roughness: 0.32, metalness: 0.08 }),
        new MeshStandardMaterial({ color: 0x0ea5e9, roughness: 0.32, metalness: 0.08 }),
        new MeshStandardMaterial({ color: 0xf8fafc, roughness: 0.28, metalness: 0.06 }),
        new MeshStandardMaterial({ color: 0x10b981, roughness: 0.34, metalness: 0.08 }),
    ];
    for (let i = 0; i < 24; i++) {
        const ring = i < 8 ? 0.12 : 0.24;
        const ang = (i / (i < 8 ? 8 : 16)) * Math.PI * 2 + i * 0.3;
        const prill = new Mesh(prillGeo, prillPalette[i % prillPalette.length]);
        prill.position.set(
            0.95 + Math.cos(ang) * ring * (0.65 + (i % 3) * 0.18),
            0.14 + (i < 8 ? 0.05 : 0.015),
            0.42 + Math.sin(ang) * ring * (0.65 + (i % 3) * 0.18)
        );
        group.add(prill);
    }

    // Muat tekstur resmi Pupuk NPK Pelangi 16-16-16 secara aman dengan guard disposal
    if (textureUrl) {
        const loader = new TextureLoader();
        loader.load(
            textureUrl,
            (tex) => {
                if (disposed) {
                    tex.dispose();
                    return;
                }
                tex.colorSpace = SRGBColorSpace;
                tex.anisotropy = 8;
                loadedTexture = tex;
                frontFaceMat.map = tex;
                frontFaceMat.needsUpdate = true;
                backFaceMat.map = tex;
                backFaceMat.needsUpdate = true;
            },
            undefined,
            () => {
                // Abaikan bila tekstur gagal dimuat di lingkungan offline
            }
        );
    }

    return {
        group,
        update(elapsed) {
            sackMesh.position.y = 1.06 + Math.sin(elapsed * 1.15) * 0.03;
            topCrimp.position.y = sackMesh.position.y + 0.96;
            bottomCrimp.position.y = sackMesh.position.y - 0.96;
        },
        dispose() {
            disposed = true;
            frontFaceMat.map = null;
            backFaceMat.map = null;
            if (loadedTexture) {
                loadedTexture.dispose();
                loadedTexture = null;
            }
        },
    };
}

/**
 * 6. ALEX — 3D Autonomous Quad-Drone Inspeksi & Inti Telemetri Logistik PKT
 */
export function buildAlexDrone() {
    const group = new Group();
    const drone = new Group();
    drone.position.y = 1.1;
    group.add(drone);

    const chassisMat = new MeshStandardMaterial({
        color: PKT_PALETTE.navy,
        metalness: 0.62,
        roughness: 0.24,
    });
    const titaniumMat = new MeshStandardMaterial({
        color: 0xdbe4ee,
        metalness: 0.88,
        roughness: 0.2,
    });
    const carbonMat = new MeshStandardMaterial({
        color: 0x1e293b,
        metalness: 0.55,
        roughness: 0.42,
    });
    const orangeAccentMat = new MeshStandardMaterial({
        color: PKT_PALETTE.orange,
        emissive: PKT_PALETTE.orange,
        emissiveIntensity: 0.35,
        metalness: 0.35,
        roughness: 0.28,
    });
    const cyanGlowMat = new MeshStandardMaterial({
        color: PKT_PALETTE.cyanGlow,
        emissive: PKT_PALETTE.cyanGlow,
        emissiveIntensity: 1.4,
        roughness: 0.15,
    });
    const rotorDiscMat = new MeshStandardMaterial({
        color: 0xbae6fd,
        emissive: 0x38bdf8,
        emissiveIntensity: 0.35,
        transparent: true,
        opacity: 0.38,
        side: DoubleSide,
        roughness: 0.2,
    });

    // Badan utama heksagonal aerodinamis
    const bodyMain = new Mesh(new CylinderGeometry(0.46, 0.54, 0.22, 6), chassisMat);
    const bodyTopCap = new Mesh(new CylinderGeometry(0.32, 0.44, 0.12, 6), titaniumMat);
    bodyTopCap.position.y = 0.16;
    const statusStrip = new Mesh(new TorusGeometry(0.44, 0.022, 10, 6), orangeAccentMat);
    statusStrip.rotation.x = Math.PI * 0.5;
    statusStrip.position.y = 0.04;
    const frontVisor = new Mesh(new BoxGeometry(0.38, 0.07, 0.12), cyanGlowMat);
    frontVisor.position.set(0, 0.02, 0.46);
    drone.add(bodyMain, bodyTopCap, statusStrip, frontVisor);

    // 4 Lengan Karbon + Shrouded Rotor Ducts + Rotor Berputar
    /** @type {Array<Mesh>} */
    const rotors = [];
    const armAngles = [Math.PI * 0.25, Math.PI * 0.75, Math.PI * 1.25, Math.PI * 1.75];
    armAngles.forEach((ang) => {
        const dx = Math.cos(ang);
        const dz = Math.sin(ang);

        const arm = new Mesh(new CylinderGeometry(0.036, 0.048, 1.05, 10), carbonMat);
        arm.position.set(dx * 0.52, 0.04, dz * 0.52);
        arm.rotation.z = Math.PI * 0.5;
        arm.rotation.y = -ang;
        drone.add(arm);

        const podX = dx * 1.02;
        const podZ = dz * 1.02;

        const motor = new Mesh(new CylinderGeometry(0.085, 0.095, 0.18, 16), titaniumMat);
        motor.position.set(podX, 0.08, podZ);
        const duct = new Mesh(new TorusGeometry(0.34, 0.032, 12, 28), chassisMat);
        duct.rotation.x = Math.PI * 0.5;
        duct.position.set(podX, 0.16, podZ);
        const ductAccent = new Mesh(new TorusGeometry(0.355, 0.012, 8, 28), orangeAccentMat);
        ductAccent.rotation.x = Math.PI * 0.5;
        ductAccent.position.set(podX, 0.16, podZ);

        const blade = new Mesh(new BoxGeometry(0.58, 0.014, 0.055), titaniumMat);
        blade.position.set(podX, 0.18, podZ);
        const blurDisc = new Mesh(new CylinderGeometry(0.3, 0.3, 0.006, 24), rotorDiscMat);
        blurDisc.position.set(podX, 0.18, podZ);

        drone.add(motor, duct, ductAccent, blade, blurDisc);
        rotors.push(blade);
    });

    // Gimbal Kamera Pemindai QR/PO di bawah badan
    const gimbalMount = new Mesh(new CylinderGeometry(0.11, 0.14, 0.12, 16), carbonMat);
    gimbalMount.position.y = -0.16;
    const cameraHousing = new Mesh(new SphereGeometry(0.17, 20, 16), titaniumMat);
    cameraHousing.position.y = -0.32;
    const lensRing = new Mesh(new CylinderGeometry(0.095, 0.095, 0.1, 18), orangeAccentMat);
    lensRing.rotation.x = Math.PI * 0.5;
    lensRing.position.set(0, -0.32, 0.14);
    const lensGlass = new Mesh(new CylinderGeometry(0.072, 0.072, 0.11, 18), cyanGlowMat);
    lensGlass.rotation.x = Math.PI * 0.5;
    lensGlass.position.set(0, -0.32, 0.15);
    drone.add(gimbalMount, cameraHousing, lensRing, lensGlass);

    // Kaki pendarat ramping
    [-0.28, 0.28].forEach((lx) => {
        const skid = new Mesh(new CylinderGeometry(0.022, 0.022, 0.86, 10), carbonMat);
        skid.rotation.x = Math.PI * 0.5;
        skid.position.set(lx, -0.46, 0);
        const strutF = new Mesh(new CylinderGeometry(0.018, 0.018, 0.38, 8), carbonMat);
        strutF.position.set(lx * 0.88, -0.28, 0.22);
        strutF.rotation.z = lx > 0 ? 0.22 : -0.22;
        const strutB = new Mesh(new CylinderGeometry(0.018, 0.018, 0.38, 8), carbonMat);
        strutB.position.set(lx * 0.88, -0.28, -0.22);
        strutB.rotation.z = lx > 0 ? 0.22 : -0.22;
        drone.add(skid, strutF, strutB);
    });

    // Cincin Telemetri Hologram di sekitar drone
    const ringOuter = new Mesh(
        new TorusGeometry(1.56, 0.016, 10, 64),
        new MeshStandardMaterial({
            color: PKT_PALETTE.cyanGlow,
            emissive: PKT_PALETTE.cyanGlow,
            emissiveIntensity: 0.9,
            transparent: true,
            opacity: 0.72,
        })
    );
    ringOuter.rotation.x = Math.PI * 0.46;
    ringOuter.position.y = 0.72;

    const ringInner = new Mesh(
        new TorusGeometry(1.22, 0.014, 10, 56),
        new MeshStandardMaterial({
            color: PKT_PALETTE.orange,
            emissive: PKT_PALETTE.orange,
            emissiveIntensity: 0.85,
            transparent: true,
            opacity: 0.65,
        })
    );
    ringInner.rotation.x = Math.PI * 0.52;
    ringInner.rotation.y = 0.25;
    ringInner.position.y = 0.56;

    // Piringan proyeksi pemindaian QR bawah
    const scanPlane = new Mesh(
        new PlaneGeometry(0.95, 0.95),
        new MeshStandardMaterial({
            color: PKT_PALETTE.cyanGlow,
            emissive: PKT_PALETTE.cyanGlow,
            emissiveIntensity: 0.45,
            transparent: true,
            opacity: 0.16,
            side: DoubleSide,
        })
    );
    scanPlane.rotation.x = -Math.PI * 0.5;
    scanPlane.position.y = 0.08;

    group.add(ringOuter, ringInner, scanPlane);

    return {
        group,
        update(elapsed) {
            drone.position.y = 1.12 + Math.sin(elapsed * 2.1) * 0.085;
            drone.rotation.z = Math.sin(elapsed * 1.1) * 0.045;
            drone.rotation.x = Math.cos(elapsed * 0.9) * 0.035;
            rotors.forEach((blade, idx) => {
                blade.rotation.y = elapsed * (idx % 2 === 0 ? 28 : -28);
            });
            ringOuter.rotation.z = elapsed * 0.45;
            ringInner.rotation.z = -elapsed * 0.65;
        },
        dispose() {},
    };
}
