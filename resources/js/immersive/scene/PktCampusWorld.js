/**
 * Dunia 3D Terpadu Kompleks Pabrik & 5 Gedung Departemen PP&P — PT Pupuk Kalimantan Timur
 *
 * Merakit satu dunia 3D berkesinambungan bergaya diorama arsitektural Lampiran 4:
 *  - Laut pesisir Bontang, dermaga konveyor laut & kapal muatan curah (bulk carrier)
 *  - Inti pabrik PKT: Menara Prilling Urea kembar, 3 Cooling Tower hiperboloid, Gudang Curah A-frame,
 *    Gugus Tangki Putih-Oranye, Hanggar Quonset bergaris biru-putih, dan pipe rack
 *  - 5 Gedung Utama sesuai foto referensi:
 *    1. Gedung Perencanaan PP&P (perencanaan.jpg)
 *    2. Gedung Pengadaan & Kontrak
 *    3. Gedung Receiving & QC PP&P (Gedung Receiving.webp)
 *    4. Gedung Pergudangan Sparepart Pintu 3 & 4 (pergudangan.webp)
 *    5. Gedung Invoicing Mitraku & Evaluasi
 */
import {
    BoxGeometry,
    ConeGeometry,
    CylinderGeometry,
    ExtrudeGeometry,
    Group,
    LatheGeometry,
    Mesh,
    MeshPhysicalMaterial,
    MeshStandardMaterial,
    PlaneGeometry,
    Shape,
    SphereGeometry,
    Vector2,
    Vector3,
} from 'three';
import { buildZrmCargoShip } from './ShowcaseModels.js';

/**
 * Titik jangkar 3D nyata untuk proyeksi pin bangunan .alpine-tag dan light trace #alpine-trace.
 * Kunci sesuai teks/slug pin pada immersive-stage.blade.php.
 */
export const CAMPUS_PIN_ANCHORS = {
    'MENARA PRILLING UREA': new Vector3(-5.5, 20.5, -14),
    'DERMAGA & KONVEYOR LAUT': new Vector3(-22, 6.5, 27),
    'ZONA GUDANG & TANGKI': new Vector3(35, 9.2, -4),
    'GEDUNG PERENCANAAN · 3 LANTAI': new Vector3(-16, 7.6, 6),
    'KANAL MR/SR & PR SAP': new Vector3(-16, 2.8, 12.2),
    'SENTRAL PENGADAAN & PO': new Vector3(10, 8.2, 6),
    'TENDER & KONTRAK PKT': new Vector3(10, 3.0, 11.4),
    'PINTU ROL RECEIVING': new Vector3(26.5, 4.4, 10.5),
    'INSPEKSI FISIK & QC 103/105': new Vector3(22.5, 2.4, 14.2),
    'PINTU 3 · GUDANG SP 1/2': new Vector3(28.5, 4.2, -13.0),
    'PINTU 4 · GUDANG SP 3 & SLOC': new Vector3(28.5, 4.2, -7.2),
    'VERIFIKASI 16 BERKAS MITRAKU & SA': new Vector3(10, 9.8, -24),
    'EVALUASI VPR & CSI REKANAN': new Vector3(10, 3.2, -17.5),
    PRILLING_TRACE_TOP: new Vector3(6.8, 18.8, -15.5),
    PRILLING_TRACE_BOTTOM: new Vector3(6.8, 0.5, -15.5),
};

function enableShadow(mesh, cast = true, receive = true) {
    mesh.castShadow = cast;
    mesh.receiveShadow = receive;
    return mesh;
}

/**
 * Pohon arsitektural bergaya diorama Lampiran 4 (rapi, bersih, low-noise).
 */
function buildTree(x, z, scale = 1, mats) {
    const g = new Group();
    g.position.set(x, 0, z);
    const trunk = enableShadow(new Mesh(new CylinderGeometry(0.14 * scale, 0.2 * scale, 1.3 * scale, 8), mats.trunk));
    trunk.position.y = 0.65 * scale;
    const foliage1 = enableShadow(new Mesh(new ConeGeometry(0.95 * scale, 2.3 * scale, 7), mats.foliage));
    foliage1.position.y = 2.1 * scale;
    const foliage2 = enableShadow(new Mesh(new SphereGeometry(0.68 * scale, 10, 8), mats.foliageLight));
    foliage2.position.set(0.12 * scale, 1.85 * scale, 0.08 * scale);
    g.add(trunk, foliage1, foliage2);
    return g;
}

/**
 * Mobil dinas sederhana bergaya diorama arsitektural.
 */
function buildCar(x, z, rotY, colorHex, mats) {
    const g = new Group();
    g.position.set(x, 0, z);
    g.rotation.y = rotY;
    const bodyMat = new MeshStandardMaterial({ color: colorHex, metalness: 0.45, roughness: 0.3 });
    const body = enableShadow(new Mesh(new BoxGeometry(1.15, 0.42, 2.35), bodyMat));
    body.position.y = 0.36;
    const cabin = enableShadow(new Mesh(new BoxGeometry(0.98, 0.36, 1.25), mats.darkGlass));
    cabin.position.set(0, 0.72, -0.1);
    const wheelGeo = new CylinderGeometry(0.18, 0.18, 0.14, 10);
    wheelGeo.rotateZ(Math.PI * 0.5);
    [
        [-0.56, 0.18, 0.72],
        [0.56, 0.18, 0.72],
        [-0.56, 0.18, -0.72],
        [0.56, 0.18, -0.72],
    ].forEach(([wx, wy, wz]) => {
        const w = new Mesh(wheelGeo, mats.tire);
        w.position.set(wx, wy, wz);
        g.add(w);
    });
    g.add(body, cabin);
    return g;
}

/**
 * Truk boks pengiriman rekanan di apron Gedung Receiving.
 */
function buildDeliveryTruck(x, z, rotY, mats) {
    const g = new Group();
    g.position.set(x, 0, z);
    g.rotation.y = rotY;

    const cargo = enableShadow(new Mesh(new BoxGeometry(2.1, 2.05, 4.6), mats.truckBox));
    cargo.position.set(0, 1.58, -0.65);
    const cab = enableShadow(new Mesh(new BoxGeometry(2.0, 1.55, 1.65), mats.whitePanel));
    cab.position.set(0, 1.28, 2.55);
    const windshield = new Mesh(new BoxGeometry(1.72, 0.62, 0.08), mats.darkGlass);
    windshield.position.set(0, 1.56, 3.38);
    const bumper = new Mesh(new BoxGeometry(2.05, 0.32, 0.2), mats.steelDark);
    bumper.position.set(0, 0.56, 3.4);
    const chassis = new Mesh(new BoxGeometry(1.7, 0.35, 5.8), mats.steelDark);
    chassis.position.set(0, 0.52, 0.15);

    const wheelGeo = new CylinderGeometry(0.38, 0.38, 0.28, 12);
    wheelGeo.rotateZ(Math.PI * 0.5);
    [
        [-0.95, 0.38, 2.45],
        [0.95, 0.38, 2.45],
        [-0.95, 0.38, -1.35],
        [0.95, 0.38, -1.35],
        [-0.95, 0.38, -2.25],
        [0.95, 0.38, -2.25],
    ].forEach(([wx, wy, wz]) => {
        const w = enableShadow(new Mesh(wheelGeo, mats.tire));
        w.position.set(wx, wy, wz);
        g.add(w);
    });

    g.add(cargo, cab, windshield, bumper, chassis);
    return g;
}

/**
 * Forklift oranye-navy di halaman Gedung Pergudangan (pergudangan.webp).
 */
function buildForklift(x, z, rotY, mats) {
    const g = new Group();
    g.position.set(x, 0, z);
    g.rotation.y = rotY;

    const body = enableShadow(new Mesh(new BoxGeometry(1.15, 0.85, 1.85), mats.pktOrange));
    body.position.set(0, 0.68, -0.1);
    const counter = enableShadow(new Mesh(new BoxGeometry(1.18, 0.68, 0.58), mats.steelDark));
    counter.position.set(0, 0.62, -1.05);
    const roof = enableShadow(new Mesh(new BoxGeometry(1.06, 0.08, 1.15), mats.steelDark));
    roof.position.set(0, 1.86, -0.15);
    [
        [-0.48, 1.4, -0.64],
        [0.48, 1.4, -0.64],
        [-0.48, 1.4, 0.34],
        [0.48, 1.4, 0.34],
    ].forEach(([px, py, pz]) => {
        const post = new Mesh(new CylinderGeometry(0.035, 0.035, 0.92, 6), mats.steelDark);
        post.position.set(px, py, pz);
        g.add(post);
    });

    // Tiang garpu & bilah garpu
    [-0.3, 0.3].forEach((mx) => {
        const mast = enableShadow(new Mesh(new BoxGeometry(0.1, 2.25, 0.12), mats.steelDark));
        mast.position.set(mx, 1.25, 0.92);
        const fork = new Mesh(new BoxGeometry(0.11, 0.06, 1.05), mats.steelDark);
        fork.position.set(mx, 0.24, 1.45);
        g.add(mast, fork);
    });

    const wheelGeo = new CylinderGeometry(0.28, 0.28, 0.22, 10);
    wheelGeo.rotateZ(Math.PI * 0.5);
    [
        [-0.6, 0.28, 0.55],
        [0.6, 0.28, 0.55],
        [-0.56, 0.24, -0.78],
        [0.56, 0.24, -0.78],
    ].forEach(([wx, wy, wz]) => {
        const w = new Mesh(wheelGeo, mats.tire);
        w.position.set(wx, wy, wz);
        g.add(w);
    });

    g.add(body, counter, roof);
    return g;
}

/**
 * 1. Gedung Perencanaan PP&P — sesuai referensi perencanaan.jpg
 *    (3 lantai grid putih + curtain wall kaca gelap, kanopi 2 pilar, pagar keliling putih & pepohonan)
 */
export function buildGedungPerencanaan(textures, mats) {
    const g = new Group();
    g.position.set(-16, 0, 6);

    // Lahan halaman beton berpagar
    const pad = enableShadow(new Mesh(new BoxGeometry(20, 0.16, 15.5), mats.paving), false, true);
    pad.position.set(0, 0.08, 0.8);
    g.add(pad);

    // Plint beton gelap lantai dasar
    const plinth = enableShadow(new Mesh(new BoxGeometry(14.2, 1.5, 9.2), mats.concreteDark));
    plinth.position.set(0, 0.82, -0.5);
    g.add(plinth);

    // Badan utama 3 lantai fasad panel putih grid
    const mainBody = enableShadow(new Mesh(new BoxGeometry(14.2, 4.9, 9.2), mats.whiteGrid));
    mainBody.position.set(0, 3.95, -0.5);
    g.add(mainBody);

    // Parapet atap datar dengan cekungan tipis
    const roofCap = enableShadow(new Mesh(new BoxGeometry(14.4, 0.35, 9.4), mats.whitePanel));
    roofCap.position.set(0, 6.5, -0.5);
    const roofInset = new Mesh(new BoxGeometry(13.2, 0.14, 8.2), mats.roofGray);
    roofInset.position.set(0, 6.66, -0.5);
    g.add(roofCap, roofInset);

    // Tirai kaca gelap besar pada fasad depan & kedua sisi (persis perencanaan.jpg)
    const frontGlass = new Mesh(new BoxGeometry(9.6, 3.6, 0.16), mats.officeGlass);
    frontGlass.position.set(-0.6, 4.25, 4.14);
    g.add(frontGlass);

    // Dua pilaster jendela vertikal khas di sebelah kanan dan kiri fasad depan
    [-6.15, 5.15, 6.2].forEach((px) => {
        const frame = enableShadow(new Mesh(new BoxGeometry(0.75, 3.9, 0.28), mats.whitePanel));
        frame.position.set(px, 4.2, 4.18);
        const strip = new Mesh(new BoxGeometry(0.55, 3.6, 0.32), mats.officeGlass);
        strip.position.set(px, 4.2, 4.2);
        g.add(frame, strip);
    });

    // Kaca lantai dasar
    const groundGlass = new Mesh(new BoxGeometry(8.8, 1.05, 0.14), mats.officeGlass);
    groundGlass.position.set(-1.1, 1.05, 4.14);
    g.add(groundGlass);

    // Kaca sisi kanan & kiri
    [-7.14, 7.14].forEach((sx) => {
        const sideGlass = new Mesh(new BoxGeometry(0.16, 3.55, 5.6), mats.officeGlass);
        sideGlass.position.set(sx, 4.25, -0.5);
        g.add(sideGlass);
    });

    // Kanopi pintu masuk depan dengan 2 pilar putih (persis perencanaan.jpg)
    const canopyTop = enableShadow(new Mesh(new BoxGeometry(4.4, 0.28, 2.3), mats.whitePanel));
    canopyTop.position.set(0.6, 2.42, 5.25);
    [-1.15, 2.35].forEach((cx) => {
        const pillar = enableShadow(new Mesh(new BoxGeometry(0.28, 2.35, 0.28), mats.whitePanel));
        pillar.position.set(cx, 1.22, 6.05);
        g.add(pillar);
    });
    const lobbyDoor = new Mesh(new BoxGeometry(2.6, 2.1, 0.14), mats.darkGlass);
    lobbyDoor.position.set(0.6, 1.15, 4.15);
    g.add(canopyTop, lobbyDoor);

    // Taman rumput & deretan semak hijau di kiri-kanan jalur masuk
    [-4.6, 4.8].forEach((lx) => {
        const lawn = new Mesh(new BoxGeometry(5.6, 0.1, 2.2), mats.grass);
        lawn.position.set(lx, 0.18, 5.5);
        g.add(lawn);
    });
    [-6.6, -5.0, -3.4, 3.2, 4.7, 6.2].forEach((tx, idx) => {
        g.add(buildTree(tx, 5.4 + (idx % 2) * 0.25, 0.72, mats));
    });

    // Pagar keliling putih dengan pilar-pilar rapi (persis perencanaan.jpg)
    for (let i = -3; i <= 3; i++) {
        const post = enableShadow(new Mesh(new BoxGeometry(0.24, 1.15, 0.24), mats.whitePanel));
        post.position.set(9.4, 0.65, -4.5 + (i + 3) * 1.9);
        g.add(post);
    }
    const fenceRail = new Mesh(new BoxGeometry(0.1, 0.78, 11.6), mats.fenceWhite);
    fenceRail.position.set(9.4, 0.6, 1.2);
    g.add(fenceRail);

    // Mobil dinas terparkir rapi di halaman
    g.add(buildCar(-6.5, 9.2, Math.PI * 0.5, 0xe2e8f0, mats));
    g.add(buildCar(-3.2, 9.2, Math.PI * 0.5, 0x334155, mats));

    return g;
}

/**
 * 2. Gedung Pengadaan & Kontrak (Procurement Center)
 */
export function buildGedungPengadaan(textures, mats) {
    const g = new Group();
    g.position.set(10, 0, 6);

    const plaza = enableShadow(new Mesh(new BoxGeometry(18.5, 0.16, 15.5), mats.paving), false, true);
    plaza.position.set(0, 0.08, 0.8);
    g.add(plaza);

    const body = enableShadow(new Mesh(new BoxGeometry(13.0, 6.2, 8.6), mats.whiteGrid));
    body.position.set(0, 3.2, -0.8);
    g.add(body);

    // Atrium tengah menjorok beraksen biru tua PKT
    const atriumFrame = enableShadow(new Mesh(new BoxGeometry(4.2, 6.8, 1.6), mats.pktNavy));
    atriumFrame.position.set(0, 3.5, 3.8);
    const atriumGlass = new Mesh(new BoxGeometry(3.5, 6.1, 1.72), mats.officeGlass);
    atriumGlass.position.set(0, 3.5, 3.84);
    g.add(atriumFrame, atriumGlass);

    // Pita jendela sayap kiri & kanan
    [-4.2, 4.2].forEach((wx) => {
        const wingGlass = new Mesh(new BoxGeometry(3.8, 4.6, 0.16), mats.officeGlass);
        wingGlass.position.set(wx, 3.5, 3.55);
        g.add(wingGlass);
    });

    // Kanopi oranye PKT di pintu utama
    const orangeCanopy = enableShadow(new Mesh(new BoxGeometry(4.6, 0.28, 2.0), mats.pktOrange));
    orangeCanopy.position.set(0, 2.15, 5.2);
    g.add(orangeCanopy);

    // Unit HVAC atap
    [-3.5, 3.2].forEach((hx) => {
        const hvac = enableShadow(new Mesh(new BoxGeometry(2.1, 0.75, 1.6), mats.steelLight));
        hvac.position.set(hx, 6.65, -0.8);
        g.add(hvac);
    });

    // Area parkir & pepohonan
    const park = new Mesh(new PlaneGeometry(10.5, 5.4), mats.parking);
    park.rotation.x = -Math.PI * 0.5;
    park.position.set(0, 0.18, 8.2);
    g.add(park);

    g.add(buildCar(-3.2, 7.6, 0, 0xf8fafc, mats));
    g.add(buildCar(-1.0, 7.6, 0, 0x1d4ed8, mats));
    g.add(buildCar(2.6, 7.6, 0, 0xf8fafc, mats));
    g.add(buildTree(-7.6, 5.6, 0.9, mats));
    g.add(buildTree(7.6, 5.6, 0.9, mats));

    return g;
}

/**
 * 3. Gedung Receiving & QC PP&P — sesuai referensi Gedung Receiving.webp
 *    (Gudang pelana: dinding bawah beton, dinding atas gelombang putih, atap gelap, pintu rol lebar biru muda + truk)
 */
export function buildGedungReceiving(textures, mats) {
    const g = new Group();
    g.position.set(34, 0, 10);
    // Hadapkan fasad pintu rol biru muda ke arah barat-daya (-X) menghadap jalan kawasan
    g.rotation.y = -Math.PI * 0.5;

    // Apron beton luas
    const apron = enableShadow(new Mesh(new BoxGeometry(18.5, 0.16, 22), mats.paving), false, true);
    apron.position.set(0, 0.08, 1.5);
    g.add(apron);

    const w = 10.6;
    const len = 16.0;
    const dadoH = 1.9;
    const wallTopH = 4.6;
    const ridgeH = 6.2;

    // Dinding bawah beton (Concrete Dado)
    const dado = enableShadow(new Mesh(new BoxGeometry(w, dadoH, len), mats.concreteDado));
    dado.position.set(0, dadoH * 0.5 + 0.12, -1.5);
    g.add(dado);

    // Dinding atas gelombang putih berbentuk pelana (Gable Extrude)
    const upperShape = new Shape();
    upperShape.moveTo(-w * 0.5, dadoH);
    upperShape.lineTo(w * 0.5, dadoH);
    upperShape.lineTo(w * 0.5, wallTopH);
    upperShape.lineTo(0, ridgeH);
    upperShape.lineTo(-w * 0.5, wallTopH);
    upperShape.closePath();

    const upperGeo = new ExtrudeGeometry(upperShape, { depth: len, bevelEnabled: false });
    upperGeo.translate(0, 0, -len * 0.5);
    const upperBody = enableShadow(new Mesh(upperGeo, mats.corrugatedWhite));
    upperBody.position.set(0, 0.12, -1.5);
    g.add(upperBody);

    // Dua sisi atap pelana gelap (Dark Slate Corrugated Roof)
    const roofSlopeLen = Math.hypot(w * 0.5 + 0.45, ridgeH - wallTopH + 0.15);
    const roofAngle = Math.atan2(ridgeH - wallTopH, w * 0.5);
    [-1, 1].forEach((side) => {
        const slope = enableShadow(new Mesh(new BoxGeometry(roofSlopeLen, 0.16, len + 0.7), mats.roofDark));
        slope.position.set(side * (w * 0.25 + 0.12), (wallTopH + ridgeH) * 0.5 + 0.18, -1.5);
        slope.rotation.z = -side * roofAngle;
        g.add(slope);
    });

    // Pipa ventilasi atap (persis Gedung Receiving.webp)
    [-2.5, 1.8].forEach((vz) => {
        const vent = enableShadow(new Mesh(new CylinderGeometry(0.08, 0.08, 0.9, 8), mats.steelDark));
        vent.position.set(0.3, ridgeH + 0.55, vz);
        g.add(vent);
    });

    // PINTU ROL LEBAR BIRU MUDA (terangkat sedikit di bawah sehingga tampak area QC)
    const doorFrame = enableShadow(new Mesh(new BoxGeometry(5.6, 4.15, 0.24), mats.steelDark));
    doorFrame.position.set(-0.2, 2.22, len * 0.5 - 1.48);
    const doorInterior = new Mesh(new BoxGeometry(5.1, 3.85, 0.16), mats.darkVoid);
    doorInterior.position.set(-0.2, 2.1, len * 0.5 - 1.44);
    const blueShutter = new Mesh(new BoxGeometry(5.1, 2.85, 0.18), mats.rollerBlue);
    blueShutter.position.set(-0.2, 2.65, len * 0.5 - 1.38);
    g.add(doorFrame, doorInterior, blueShutter);

    // Pintu personel abu-abu di samping kanan pintu rol
    const sideDoor = new Mesh(new BoxGeometry(0.9, 1.75, 0.16), mats.steelLight);
    sideDoor.position.set(3.45, 1.0, len * 0.5 - 1.44);
    g.add(sideDoor);

    // 4 Jendela kecil pada dinding beton samping (persis Gedung Receiving.webp)
    [-6.0, -2.5, 1.0, 4.5].forEach((wz) => {
        const win = new Mesh(new BoxGeometry(0.14, 0.72, 1.15), mats.darkGlass);
        win.position.set(w * 0.5 + 0.04, 1.15, wz);
        g.add(win);
    });

    // Truk pengiriman boks rekanan + palet kayu + meja QC + pos jaga palang
    g.add(buildDeliveryTruck(-2.2, 10.2, 0.28, mats));
    for (let p = 0; p < 3; p++) {
        const crate = enableShadow(new Mesh(new BoxGeometry(1.15, 0.85, 1.15), mats.crateWood));
        crate.position.set(-5.8, 0.58, 7.6 + p * 1.45);
        g.add(crate);
    }

    // Pos cek QR / Keamanan di kanan depan apron
    const booth = enableShadow(new Mesh(new BoxGeometry(2.1, 2.2, 2.1), mats.steelLight));
    booth.position.set(6.2, 1.2, 8.6);
    const boothWin = new Mesh(new BoxGeometry(2.16, 0.85, 1.7), mats.darkGlass);
    boothWin.position.set(6.2, 1.55, 8.6);
    const barrier = new Mesh(new BoxGeometry(3.2, 0.1, 0.1), mats.pktOrange);
    barrier.position.set(3.6, 0.95, 8.6);
    g.add(booth, boothWin, barrier);

    return g;
}

/**
 * 4. Gedung Pergudangan Sparepart PP&P — sesuai referensi pergudangan.webp
 *    (Gudang baja gelombang abu-abu, atap clerestory bertingkat + pita jendela atas, 2 pintu rol putih "3" & "4" + forklift)
 */
export function buildGedungPergudangan(textures, mats) {
    const g = new Group();
    g.position.set(36, 0, -10);
    // Hadapkan fasad Pintu 3 & 4 ke arah barat (-X) agar tersorot utuh dari jalan kawasan
    g.rotation.y = -Math.PI * 0.5;

    const apron = enableShadow(new Mesh(new BoxGeometry(20, 0.16, 22), mats.paving), false, true);
    apron.position.set(0, 0.08, 1.0);
    g.add(apron);

    const w = 12.6;
    const len = 15.5;
    // Profil asimetris beratap clerestory bertingkat (persis pergudangan.webp!)
    // Kiri (bay tinggi): x = -6.3..+0.8, tinggi 5.2 -> puncak 7.1
    // Kanan (sayap lebih rendah): x = +0.8..+6.3, turun dari 5.0 ke 3.9, dengan pita jendela clerestory di y = 5.0..6.9 pada x = +0.8!
    const profile = new Shape();
    profile.moveTo(-w * 0.5, 0);
    profile.lineTo(w * 0.5, 0);
    profile.lineTo(w * 0.5, 3.85);
    profile.lineTo(0.8, 5.05);
    profile.lineTo(0.8, 6.95);
    profile.lineTo(-0.4, 7.15);
    profile.lineTo(-w * 0.5, 5.45);
    profile.closePath();

    const bodyGeo = new ExtrudeGeometry(profile, { depth: len, bevelEnabled: false });
    bodyGeo.translate(0, 0, -len * 0.5);
    const body = enableShadow(new Mesh(bodyGeo, mats.corrugatedGray));
    body.position.set(0, 0.12, -1.5);
    g.add(body);

    // Atap atas (bagian tinggi) & atap sayap kanan gelap
    const upperRoof = enableShadow(new Mesh(new BoxGeometry(7.6, 0.18, len + 0.6), mats.roofDark));
    upperRoof.position.set(-2.75, 6.42, -1.5);
    upperRoof.rotation.z = 0.28;
    const lowerRoof = enableShadow(new Mesh(new BoxGeometry(6.0, 0.16, len + 0.6), mats.roofDark));
    lowerRoof.position.set(3.65, 4.55, -1.5);
    lowerRoof.rotation.z = -0.22;
    g.add(upperRoof, lowerRoof);

    // Pita jendela clerestory gelap memanjang di dinding tingkat atas (persis pergudangan.webp)
    const clerestoryBand = new Mesh(new BoxGeometry(0.16, 1.55, len - 0.8), mats.clerestory);
    clerestoryBand.position.set(0.85, 6.02, -1.5);
    g.add(clerestoryBand);

    // Kolom baja vertikal gelap di dinding sayap kanan
    for (let i = 0; i < 6; i++) {
        const col = enableShadow(new Mesh(new BoxGeometry(0.18, 3.85, 0.18), mats.steelDark));
        col.position.set(w * 0.5 + 0.04, 2.05, -8.2 + i * 2.8);
        g.add(col);
    }

    // DUA PINTU SECTIONAL PUTIH BERNOMOR "3" & "4" + JENDELA ATAS DI FASAD DEPAN
    const frontZ = len * 0.5 - 1.46;
    [
        { x: -3.25, plaqueMat: mats.plaque3 },
        { x: 1.45, plaqueMat: mats.plaque4 },
    ].forEach(({ x, plaqueMat }) => {
        const door = new Mesh(new BoxGeometry(3.35, 3.35, 0.18), mats.sectionalDoor);
        door.position.set(x, 1.82, frontZ);

        const upperWin = new Mesh(new BoxGeometry(3.45, 0.95, 0.16), mats.clerestory);
        upperWin.position.set(x, 4.45, frontZ);

        const plaque = new Mesh(new BoxGeometry(0.54, 0.54, 0.12), plaqueMat);
        plaque.position.set(x, 3.74, frontZ + 0.05);

        g.add(door, upperWin, plaque);
    });

    // Pintu personel putih di kanan pintu 4
    const manDoor = new Mesh(new BoxGeometry(0.88, 1.95, 0.16), mats.whitePanel);
    manDoor.position.set(4.55, 1.1, frontZ);
    g.add(manDoor);

    // Garis lajur bay di apron + Forklift oranye PKT + peti sparepart
    [-4.8, -1.5, 1.5, 3.4].forEach((lx) => {
        const line = new Mesh(new BoxGeometry(0.12, 0.03, 5.2), mats.whitePanel);
        line.position.set(lx, 0.18, frontZ + 3.0);
        g.add(line);
    });

    g.add(buildForklift(5.8, frontZ + 2.6, -0.5, mats));
    for (let c = 0; c < 3; c++) {
        const crate = enableShadow(new Mesh(new BoxGeometry(1.05, 0.85, 1.05), mats.crateWood));
        crate.position.set(7.4, 0.58, frontZ + 0.5 + c * 1.2);
        g.add(crate);
    }

    return g;
}

/**
 * 5. Gedung Invoicing Mitraku & Evaluasi Kinerja (4 Lantai + Kolam Refleksi)
 */
export function buildGedungInvoicing(textures, mats) {
    const g = new Group();
    g.position.set(10, 0, -24);

    const plaza = enableShadow(new Mesh(new BoxGeometry(18, 0.16, 15.5), mats.paving), false, true);
    plaza.position.set(0, 0.08, 1.2);
    g.add(plaza);

    const tower = enableShadow(new Mesh(new BoxGeometry(12.2, 8.2, 8.8), mats.whiteGrid));
    tower.position.set(0, 4.2, -0.6);
    g.add(tower);

    const frontGlass = new Mesh(new BoxGeometry(10.8, 6.8, 0.16), mats.officeGlass);
    frontGlass.position.set(0, 4.4, 3.84);
    const backGlass = new Mesh(new BoxGeometry(10.8, 6.8, 0.16), mats.officeGlass);
    backGlass.position.set(0, 4.4, -5.04);
    g.add(frontGlass, backGlass);

    // Sirip vertikal peneduh matahari (Architectural Fins)
    for (let fx = -4.8; fx <= 4.8; fx += 1.6) {
        const fin = enableShadow(new Mesh(new BoxGeometry(0.18, 7.2, 0.55), mats.whitePanel));
        fin.position.set(fx, 4.4, 4.02);
        g.add(fin);
    }

    // Kanopi & kolam refleksi depan
    const canopy = enableShadow(new Mesh(new BoxGeometry(4.2, 0.24, 2.0), mats.pktOrange));
    canopy.position.set(0, 2.25, 4.85);
    const pool = new Mesh(new BoxGeometry(5.6, 0.1, 2.2), mats.poolWater);
    pool.position.set(0, 0.18, 7.2);
    g.add(canopy, pool);

    g.add(buildTree(-6.8, 6.6, 0.95, mats));
    g.add(buildTree(6.8, 6.6, 0.95, mats));

    return g;
}

/**
 * Bangun seluruh dunia 3D Kompleks Pabrik PKT Bontang + 5 Gedung PP&P.
 *
 * @param {ReturnType<import('./CampusTextures.js').createCampusTextures>} textures
 */
export function buildPktCampusWorld(textures) {
    const group = new Group();

    // Kumpulan material PBR terpadu bergaya diorama arsitektural Lampiran 4
    const officeGlassMat = new MeshStandardMaterial({
        map: textures.curtainWallGlass,
        emissiveMap: textures.curtainWallEmissive,
        emissive: 0xffc675,
        emissiveIntensity: 0.12,
        metalness: 0.72,
        roughness: 0.18,
    });

    const beaconMat = new MeshStandardMaterial({
        color: 0xffd180,
        emissive: 0xf47920,
        emissiveIntensity: 0.35,
        roughness: 0.2,
    });

    const oceanMat = new MeshPhysicalMaterial({
        color: 0x3b678c,
        bumpMap: textures.waterBump,
        bumpScale: 0.08,
        roughness: 0.24,
        metalness: 0.18,
        clearcoat: 0.7,
        clearcoatRoughness: 0.2,
    });

    const mats = {
        officeGlass: officeGlassMat,
        darkGlass: new MeshStandardMaterial({ color: 0x1e293b, metalness: 0.85, roughness: 0.12 }),
        darkVoid: new MeshStandardMaterial({ color: 0x0f172a, roughness: 0.9 }),
        whitePanel: new MeshStandardMaterial({ color: 0xf1f5f9, roughness: 0.42, metalness: 0.08 }),
        whiteGrid: new MeshStandardMaterial({ map: textures.whiteFacadePanels, roughness: 0.44, metalness: 0.08 }),
        corrugatedWhite: new MeshStandardMaterial({
            map: textures.corrugatedSteelWhite,
            bumpMap: textures.corrugatedBump,
            bumpScale: 0.04,
            roughness: 0.48,
            metalness: 0.24,
        }),
        corrugatedGray: new MeshStandardMaterial({
            map: textures.corrugatedSteelGray,
            bumpMap: textures.corrugatedBump,
            bumpScale: 0.045,
            roughness: 0.46,
            metalness: 0.42,
        }),
        roofDark: new MeshStandardMaterial({
            map: textures.corrugatedRoofDark,
            bumpMap: textures.corrugatedBump,
            bumpScale: 0.04,
            roughness: 0.56,
            metalness: 0.36,
        }),
        roofGray: new MeshStandardMaterial({ color: 0x94a3b8, roughness: 0.7, metalness: 0.1 }),
        concreteDado: new MeshStandardMaterial({ map: textures.concreteDado, roughness: 0.86, metalness: 0.04 }),
        concreteDark: new MeshStandardMaterial({ color: 0x64748b, roughness: 0.85, metalness: 0.06 }),
        rollerBlue: new MeshStandardMaterial({ map: textures.rollerDoorBlue, roughness: 0.42, metalness: 0.34 }),
        sectionalDoor: new MeshStandardMaterial({ map: textures.sectionalDoorWhite, roughness: 0.38, metalness: 0.18 }),
        clerestory: new MeshStandardMaterial({
            map: textures.clerestoryWindows,
            emissive: 0xffd79a,
            emissiveIntensity: 0.08,
            metalness: 0.6,
            roughness: 0.22,
        }),
        plaque3: new MeshStandardMaterial({ map: textures.bayPlaque3, roughness: 0.4 }),
        plaque4: new MeshStandardMaterial({ map: textures.bayPlaque4, roughness: 0.4 }),
        pktNavy: new MeshStandardMaterial({ color: 0x0054a6, roughness: 0.38, metalness: 0.24 }),
        pktNavyRoof: new MeshStandardMaterial({ color: 0x1e3f6e, roughness: 0.48, metalness: 0.3 }),
        pktOrange: new MeshStandardMaterial({ color: 0xf47920, roughness: 0.34, metalness: 0.22 }),
        tankPkt: new MeshStandardMaterial({ map: textures.tankWallPkt, roughness: 0.38, metalness: 0.25 }),
        quonset: new MeshStandardMaterial({ map: textures.quonsetRoofStriped, roughness: 0.48, metalness: 0.22 }),
        steelLight: new MeshStandardMaterial({ color: 0xcbd5e1, roughness: 0.36, metalness: 0.55 }),
        steelDark: new MeshStandardMaterial({ color: 0x334155, roughness: 0.44, metalness: 0.62 }),
        paving: new MeshStandardMaterial({ color: 0xc7ced6, roughness: 0.84, metalness: 0.04 }),
        road: new MeshStandardMaterial({ map: textures.asphaltRoad, roughness: 0.82, metalness: 0.05 }),
        parking: new MeshStandardMaterial({ map: textures.parkingLot, roughness: 0.82, metalness: 0.05 }),
        grass: new MeshStandardMaterial({ color: 0x5c8f4a, roughness: 0.9, metalness: 0.02 }),
        foliage: new MeshStandardMaterial({ color: 0x3b7338, roughness: 0.85, metalness: 0.02 }),
        foliageLight: new MeshStandardMaterial({ color: 0x4f8d44, roughness: 0.85, metalness: 0.02 }),
        trunk: new MeshStandardMaterial({ color: 0x6b4c35, roughness: 0.92 }),
        tire: new MeshStandardMaterial({ color: 0x1e293b, roughness: 0.9 }),
        truckBox: new MeshStandardMaterial({ color: 0x64748b, roughness: 0.48, metalness: 0.22 }),
        crateWood: new MeshStandardMaterial({ color: 0xc49a6c, roughness: 0.82, metalness: 0.04 }),
        fenceWhite: new MeshStandardMaterial({ color: 0xe2e8f0, roughness: 0.5 }),
        poolWater: new MeshPhysicalMaterial({ color: 0x2563eb, roughness: 0.12, metalness: 0.25, clearcoat: 0.9 }),
        beacon: beaconMat,
    };

    // 1. Laut Bontang luas & Daratan Kompleks Pabrik PKT
    const ocean = new Mesh(new PlaneGeometry(460, 460), oceanMat);
    ocean.rotation.x = -Math.PI * 0.5;
    ocean.position.set(0, -0.45, 40);
    ocean.receiveShadow = true;
    group.add(ocean);

    // Daratan pesisir utama (tanah kompleks + tanggul beton)
    const islandGround = enableShadow(new Mesh(new BoxGeometry(126, 0.8, 96), mats.grass), false, true);
    islandGround.position.set(6, -0.4, -22);
    group.add(islandGround);

    const seawall = enableShadow(new Mesh(new BoxGeometry(127.5, 0.95, 1.4), mats.concreteDado), false, true);
    seawall.position.set(6, -0.35, 25.8);
    group.add(seawall);

    // Latar perbukitan hijau jauh di utara agar cakrawala terasa alami (Lampiran 1-3)
    for (let h = -3; h <= 3; h++) {
        const hill = new Mesh(new SphereGeometry(28 + Math.abs(h) * 4, 18, 12), mats.foliage);
        hill.scale.set(1.6, 0.24, 1.0);
        hill.position.set(h * 34, -2.5, -86 - (h % 2) * 8);
        group.add(hill);
    }

    // Jalan utama kawasan (Timur-Barat & Utara-Selatan)
    const mainAve = enableShadow(new Mesh(new PlaneGeometry(92, 6.2), mats.road), false, true);
    mainAve.rotation.x = -Math.PI * 0.5;
    mainAve.rotation.z = Math.PI * 0.5;
    mainAve.position.set(8, 0.04, 18.8);
    group.add(mainAve);

    const crossAve = enableShadow(new Mesh(new PlaneGeometry(6.2, 54), mats.road), false, true);
    crossAve.rotation.x = -Math.PI * 0.5;
    crossAve.position.set(22.5, 0.05, -5);
    group.add(crossAve);

    // 2. INTI PABRIK PKT (Menara Prilling Kembar, 3 Cooling Tower, Gudang Curah, Tangki, Quonset, Dermaga)
    // Menara Prilling Urea Kembar
    [
        [-5.5, -14, 19.5, 2.55],
        [4.2, -16, 17.8, 2.25],
    ].forEach(([tx, tz, th, tr]) => {
        const tower = enableShadow(new Mesh(new CylinderGeometry(tr, tr * 1.05, th, 28), mats.whitePanel));
        tower.position.set(tx, th * 0.5, tz);
        const collar = enableShadow(new Mesh(new CylinderGeometry(tr * 1.15, tr * 1.15, 0.65, 28), mats.steelLight));
        collar.position.set(tx, th - 0.5, tz);
        const penthouse = enableShadow(new Mesh(new BoxGeometry(tr * 1.35, 1.8, tr * 1.35), mats.steelLight));
        penthouse.position.set(tx, th + 0.9, tz);
        const beacon = new Mesh(new SphereGeometry(0.28, 10, 8), beaconMat);
        beacon.position.set(tx, th + 2.1, tz);
        group.add(tower, collar, penthouse, beacon);
    });

    // 3 Menara Pendingin (Hyperboloid Cooling Towers via LatheGeometry — persis Lampiran 4!)
    const ctPoints = [];
    for (let i = 0; i <= 14; i++) {
        const u = i / 14;
        const y = u * 10.5;
        const r = 2.0 + Math.pow((u - 0.72) * 2.1, 2) * 0.62;
        ctPoints.push(new Vector2(r, y));
    }
    const ctGeo = new LatheGeometry(ctPoints, 28);
    /** @type {Array<{ mesh: Mesh, baseY: number, phase: number }>} */
    const steamPuffs = [];
    const steamMat = new MeshStandardMaterial({
        color: 0xf8fafc,
        transparent: true,
        opacity: 0.42,
        roughness: 1,
    });
    [
        [22, -32],
        [31, -30],
        [40, -32],
    ].forEach(([cx, cz], idx) => {
        const ct = enableShadow(new Mesh(ctGeo, mats.whitePanel));
        ct.position.set(cx, 0, cz);
        const ctRim = new Mesh(new CylinderGeometry(2.15, 2.08, 0.35, 24), mats.pktOrange);
        ctRim.position.set(cx, 10.35, cz);
        group.add(ct, ctRim);

        const puff = new Mesh(new SphereGeometry(1.5, 12, 10), steamMat);
        puff.position.set(cx, 12.2, cz);
        group.add(puff);
        steamPuffs.push({ mesh: puff, baseY: 11.4, phase: idx * 2.1 });
    });

    // Gudang Pupuk Curah A-Frame Besar Beratap Biru Tua (Lampiran 1 & 4)
    const bulkShape = new Shape();
    bulkShape.moveTo(-7.5, 0);
    bulkShape.lineTo(7.5, 0);
    bulkShape.lineTo(7.5, 2.2);
    bulkShape.lineTo(0, 8.6);
    bulkShape.lineTo(-7.5, 2.2);
    bulkShape.closePath();
    const bulkGeo = new ExtrudeGeometry(bulkShape, { depth: 22, bevelEnabled: false });
    bulkGeo.translate(0, 0, -11);
    const bulkHall = enableShadow(new Mesh(bulkGeo, mats.pktNavyRoof));
    bulkHall.position.set(-25, 0, -14);
    group.add(bulkHall);

    // 3 Hanggar Quonset Bergaris Biru-Putih (Signature Lampiran 4)
    const qGeo = new CylinderGeometry(2.6, 2.6, 8.5, 18, 1, false, 0, Math.PI);
    qGeo.rotateZ(Math.PI * 0.5);
    qGeo.rotateY(Math.PI * 0.5);
    [-38, -32, -26].forEach((qx) => {
        const q = enableShadow(new Mesh(qGeo, mats.quonset));
        q.position.set(qx, 0, -32);
        group.add(q);
    });

    // Gugus Tangki Penyimpanan Putih-Oranye PKT (Lampiran 4)
    [
        [-34, 4, 2.8, 4.4],
        [-34, 11, 2.8, 4.4],
        [-28, 7.5, 2.4, 4.0],
        [-28, 14, 2.4, 4.0],
        [48, -16, 2.6, 4.4],
        [48, -8, 2.6, 4.4],
        [48, 2, 2.8, 4.6],
        [48, 10, 2.8, 4.6],
    ].forEach(([tx, tz, tr, th]) => {
        const tank = enableShadow(new Mesh(new CylinderGeometry(tr, tr, th, 24), mats.tankPkt));
        tank.position.set(tx, th * 0.5, tz);
        const dome = enableShadow(new Mesh(new SphereGeometry(tr, 20, 10, 0, Math.PI * 2, 0, Math.PI * 0.36), mats.whitePanel));
        dome.position.set(tx, th - tr * 0.42, tz);
        group.add(tank, dome);
    });

    // Pipe Rack & Jembatan Konveyor Laut (Coastal Sea-Conveyor Jetty — Lampiran 3)
    const conveyorBridge = enableShadow(new Mesh(new BoxGeometry(1.75, 1.4, 34), mats.steelLight));
    conveyorBridge.position.set(-24, 4.6, 13);
    group.add(conveyorBridge);
    for (let pz = 0; pz <= 28; pz += 7) {
        const pier = enableShadow(new Mesh(new CylinderGeometry(0.45, 0.58, 5.2, 10), mats.concreteDado));
        pier.position.set(-24, 2.0, pz);
        group.add(pier);
    }

    // Dermaga & Kapal Muatan Curah (Bulk Carrier) tertambat di laut Bontang
    const pierDeck = enableShadow(new Mesh(new BoxGeometry(18, 0.8, 4.6), mats.concreteDado));
    pierDeck.position.set(-24, 0.65, 31);
    const loaderTower = enableShadow(new Mesh(new BoxGeometry(2.6, 6.2, 2.6), mats.steelLight));
    loaderTower.position.set(-24, 3.8, 30.2);
    const loaderChute = enableShadow(new Mesh(new BoxGeometry(0.8, 0.8, 4.5), mats.pktOrange));
    loaderChute.position.set(-24, 5.6, 33.0);
    loaderChute.rotation.x = 0.25;
    group.add(pierDeck, loaderTower, loaderChute);

    const harborShipEntry = buildZrmCargoShip();
    // Sembunyikan cakram air pedestal dari model showcase agar kapal mengapung langsung di laut Bontang
    if (harborShipEntry.group.children.length >= 2) {
        harborShipEntry.group.children[0].visible = false;
        harborShipEntry.group.children[1].visible = false;
    }
    harborShipEntry.group.scale.setScalar(4.4);
    harborShipEntry.group.position.set(-24, -0.95, 37.5);
    harborShipEntry.group.rotation.y = 0.08;
    group.add(harborShipEntry.group);

    // 3. LIMA GEDUNG UTAMA DEPARTEMEN PP&P
    group.add(
        buildGedungPerencanaan(textures, mats),
        buildGedungPengadaan(textures, mats),
        buildGedungReceiving(textures, mats),
        buildGedungPergudangan(textures, mats),
        buildGedungInvoicing(textures, mats)
    );

    // Pepohonan tepi pantai & pembatas kawasan
    [
        [-38, 22],
        [-30, 22],
        [-14, 22],
        [-4, 22],
        [4, 22],
        [16, 22],
        [28, 22],
        [42, 22],
        [52, 22],
        [-2, -2],
        [20, 14],
        [20, -2],
        [20, -18],
    ].forEach(([tx, tz], idx) => {
        group.add(buildTree(tx, tz, 0.85 + (idx % 3) * 0.14, mats));
    });

    // Lampu jalan kawasan (menyala hangat saat senja/malam)
    for (let lx = -22; lx <= 38; lx += 12) {
        const pole = new Mesh(new CylinderGeometry(0.06, 0.08, 3.6, 6), mats.steelDark);
        pole.position.set(lx, 1.8, 15.6);
        const lamp = new Mesh(new SphereGeometry(0.18, 8, 6), beaconMat);
        lamp.position.set(lx, 3.65, 15.6);
        group.add(pole, lamp);
    }

    return {
        group,
        update(elapsed, twilightFactor = 0) {
            // Riak air laut Bontang bergerak halus
            textures.waterBump.offset.set(elapsed * 0.014, elapsed * 0.009);

            // Kapal kargo bergoyang halus di dermaga
            harborShipEntry.update(elapsed * 0.65);

            // Kepulan uap cooling tower naik perlahan
            steamPuffs.forEach(({ mesh, baseY, phase }) => {
                const cycle = (elapsed * 0.22 + phase) % 1;
                mesh.position.y = baseY + cycle * 4.2;
                const sc = 0.65 + cycle * 1.35;
                mesh.scale.set(sc, sc * 0.8, sc);
                mesh.material.opacity = Math.sin(cycle * Math.PI) * (0.4 - twilightFactor * 0.15);
            });

            // Lampu jendela gedung & suar menara menyala hangat saat memasuki senja & malam
            const tw = Math.max(0, Math.min(1, twilightFactor));
            officeGlassMat.emissiveIntensity = 0.08 + tw * 1.35;
            mats.clerestory.emissiveIntensity = 0.05 + tw * 0.75;
            beaconMat.emissiveIntensity = 0.3 + tw * 1.9;
            oceanMat.color.setHex(tw > 0.55 ? 0x132b4f : tw > 0.25 ? 0x264b73 : 0x3b678c);
        },
        dispose() {
            harborShipEntry.dispose();
        },
    };
}
