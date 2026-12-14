/**
 * Rig Kamera Terbang Drone Kontinu (CatmullRomCurve3) + Atmosfer Siang-Senja-Malam
 * + Proyeksi Pin Bangunan 3D-ke-Layar untuk Dunia 3D Kompleks PKT Bontang
 *
 * Seluruh perpindahan kamera berjalan murni dalam satu ruang 3D berkesinambungan
 * tanpa fade atau pergantian gambar, dengan sedikit banking drone alami saat berbelok.
 */
import { CatmullRomCurve3, Color, Vector3 } from 'three';

/**
 * Titik kontrol perjalanan drone [t, pos[x,y,z], lookAt[x,y,z], fov]
 * Setiap stop diseimbangkan dengan kartu edge-docked agar gedung utama tampil utuh di ruang terbuka.
 */
const FLIGHT_STOPS = [
    // 0.00: Hero Drone Overview Kompleks Pabrik PKT tepi laut (kartu kiri, kompleks tengah-kanan)
    { t: 0.0, pos: [-32, 24.5, 54], look: [-7, 4.5, 1], fov: 44 },
    // 0.72: Menukik turun melewati dermaga konveyor & kapal menuju jalan kawasan
    { t: 0.72, pos: [-29, 14.5, 36], look: [-15, 3.8, 7], fov: 43 },
    // 1.48: Unit 1 — Gedung Perencanaan PP&P (kartu kiri, gedung 3 lantai di kanan)
    { t: 1.48, pos: [-22.5, 8.0, 22.0], look: [-19.8, 3.0, 6.0], fov: 41 },
    // 2.00: Meluncur di atas jalan utama kawasan menuju zona timur
    { t: 2.0, pos: [-2.0, 9.2, 24.0], look: [18.0, 3.2, 10.0], fov: 42 },
    // 2.48: Unit 2 — Gedung Receiving & QC pintu rol biru muda + truk (kartu kanan, gedung di kiri)
    { t: 2.48, pos: [12.5, 7.6, 21.5], look: [36.8, 2.7, 13.5], fov: 41 },
    // 2.98: Menyapu ke utara menyusuri jalan akses gudang
    { t: 2.98, pos: [11.5, 8.8, 8.0], look: [34.0, 3.0, -3.0], fov: 42 },
    // 3.45: Unit 3 — Gedung Pergudangan Pintu 3 & 4 + forklift (kartu kiri, gedung di kanan)
    { t: 3.45, pos: [13.5, 7.8, -0.5], look: [32.0, 3.0, -14.2], fov: 41 },
    // 3.95: Mengorbit mulus melintasi taman tengah kembali ke zona kantor
    { t: 3.95, pos: [0.0, 10.2, 16.5], look: [-12.0, 3.4, 6.0], fov: 42 },
    // 4.40: Alur 1/5 — Gedung Perencanaan sudut kanopi & fasad kaca (kartu kiri, gedung di kanan)
    { t: 4.4, pos: [-10.8, 6.6, 20.4], look: [-19.2, 2.8, 6.0], fov: 40 },
    // 5.32: Alur 2/5 — Gedung Pengadaan & Kontrak (kartu kanan, gedung di kiri)
    { t: 5.32, pos: [6.8, 7.0, 21.8], look: [13.8, 3.0, 6.0], fov: 40 },
    // 6.22: Alur 3/5 — Gedung Receiving apron bongkar muat rendah (kartu kanan, gedung di kiri)
    { t: 6.22, pos: [14.8, 5.8, 18.8], look: [36.2, 2.5, 13.0], fov: 40 },
    // 7.12: Alur 4/5 — Gedung Pergudangan Pintu 3 & 4 sudut rendah (kartu kiri, gedung di kanan)
    { t: 7.12, pos: [15.4, 6.2, -2.6], look: [32.2, 2.8, -13.6], fov: 40 },
    // 8.02: Alur 5/5 — Gedung Invoicing & Evaluasi suasana golden hour (kartu kiri, gedung di kanan)
    { t: 8.02, pos: [-4.8, 8.2, -9.2], look: [5.4, 3.6, -24.5], fov: 41 },
    // 8.95: Naik ke panorama senja/malam untuk panggung 3D 5 Tipe Material
    { t: 8.95, pos: [-18.0, 17.5, 36.0], look: [2.0, 4.5, -8.0], fov: 42 },
    // 10.00: Penutup malam menghadap Menara Prilling menyala + panggung Drone ALEX
    { t: 10.0, pos: [-8.0, 16.0, 41.0], look: [4.5, 5.5, -14.0], fov: 42 },
];

const SKY_DAY = new Color(0x638ab0);
const SKY_GOLDEN = new Color(0x4b5c7d);
const SKY_TWILIGHT = new Color(0x0d1b38);

const FOG_DAY = new Color(0x88aac9);
const FOG_GOLDEN = new Color(0x6c687c);
const FOG_TWILIGHT = new Color(0x0f1f3f);

const SUN_DAY = new Color(0xfff5e4);
const SUN_GOLDEN = new Color(0xffb46b);
const SUN_TWILIGHT = new Color(0x93c5fd);

const HEMI_SKY_DAY = new Color(0xe0f2fe);
const HEMI_SKY_TWILIGHT = new Color(0x3b82f6);
const HEMI_GROUND_DAY = new Color(0x475569);
const HEMI_GROUND_TWILIGHT = new Color(0x0b1426);

function clamp(v, min, max) {
    return Math.max(min, Math.min(max, v));
}

function smoothstep(edge0, edge1, x) {
    const t = clamp((x - edge0) / Math.max(0.0001, edge1 - edge0), 0, 1);
    return t * t * (3 - 2 * t);
}

/**
 * Konversi waktu timeline t (0..10) ke parameter kurva u (0..1) berbasis segmen stop
 * agar setiap stop jatuh tepat di titik kontrol kurvanya.
 *
 * @param {number} t
 * @returns {{ u: number, fov: number }}
 */
function mapTimelineToSplineU(t) {
    const clampedT = clamp(t, 0, 10);
    const maxIdx = FLIGHT_STOPS.length - 1;

    for (let i = 0; i < maxIdx; i++) {
        const a = FLIGHT_STOPS[i];
        const b = FLIGHT_STOPS[i + 1];
        if (clampedT >= a.t && clampedT <= b.t) {
            const local = (clampedT - a.t) / Math.max(0.0001, b.t - a.t);
            const u = (i + local) / maxIdx;
            const fov = a.fov + (b.fov - a.fov) * local;
            return { u, fov };
        }
    }

    return { u: 1, fov: FLIGHT_STOPS[maxIdx].fov };
}

/**
 * Proyeksikan titik 3D dunia (Vector3) ke koordinat layar (px) dengan batas aman navbar & tepi layar.
 *
 * @param {Vector3} worldVec
 * @param {import('three').PerspectiveCamera} camera
 * @param {number} viewportW
 * @param {number} viewportH
 * @param {number} [tagWidth=160]
 * @returns {{ x: number, y: number, rawX: number, rawY: number, visible: boolean }}
 */
export function projectWorldPoint(worldVec, camera, viewportW, viewportH, tagWidth = 160) {
    const projected = worldVec.clone().project(camera);
    const inFront = projected.z >= -1 && projected.z <= 1;

    const rawX = (projected.x * 0.5 + 0.5) * viewportW;
    const rawY = (-projected.y * 0.5 + 0.5) * viewportH;

    const halfW = Math.max(36, (tagWidth || 160) * 0.5);
    const minX = Math.min(viewportW * 0.5, halfW + 12);
    const maxX = Math.max(viewportW * 0.5, viewportW - halfW - 12);

    const visible = inFront && rawX >= -40 && rawX <= viewportW + 40 && rawY >= 56 && rawY <= viewportH + 40;

    return {
        x: clamp(rawX, minX, maxX),
        y: clamp(rawY, 136, viewportH - 44),
        rawX,
        rawY,
        visible,
    };
}

/**
 * Buat DroneCameraRig kontinu di atas dua spline CatmullRomCurve3.
 */
export function createDroneCameraRig() {
    const posCurve = new CatmullRomCurve3(
        FLIGHT_STOPS.map((s) => new Vector3(s.pos[0], s.pos[1], s.pos[2])),
        false,
        'catmullrom',
        0.42
    );

    const lookCurve = new CatmullRomCurve3(
        FLIGHT_STOPS.map((s) => new Vector3(s.look[0], s.look[1], s.look[2])),
        false,
        'catmullrom',
        0.42
    );

    const currentPos = new Vector3(...FLIGHT_STOPS[0].pos);
    const currentLook = new Vector3(...FLIGHT_STOPS[0].look);
    const targetPos = new Vector3(...FLIGHT_STOPS[0].pos);
    const targetLook = new Vector3(...FLIGHT_STOPS[0].look);
    const prevPos = new Vector3(...FLIGHT_STOPS[0].pos);
    const velocity = new Vector3();
    const forwardVec = new Vector3();
    const rightVec = new Vector3();
    const upAxis = new Vector3(0, 1, 0);

    const tmpSky = new Color();
    const tmpFog = new Color();
    const tmpSun = new Color();
    const tmpHemiSky = new Color();
    const tmpHemiGround = new Color();

    let curT = 0;
    let targetT = 0;
    let currentRoll = 0;

    return {
        setTargetTimeline(t) {
            targetT = clamp(Number(t) || 0, 0, 10);
        },
        getCurrentTimeline() {
            return curT;
        },
        /**
         * Perbarui posisi kamera drone, banking roll, dan atmosfer langit/cahaya setiap frame.
         *
         * @param {import('three').PerspectiveCamera} camera
         * @param {import('three').Scene} scene
         * @param {{ sun: import('three').DirectionalLight, hemi: import('three').HemisphereLight, rim: import('three').DirectionalLight }} lights
         * @param {{ elapsed: number, pointerX: number, pointerY: number, isDark: boolean, isMobile: boolean }} state
         * @returns {{ twilightFactor: number, curT: number }}
         */
        update(camera, scene, lights, state) {
            const dtLerp = 0.085;
            if (Math.abs(targetT - curT) < 0.0005) {
                curT = targetT;
            } else {
                curT += (targetT - curT) * dtLerp;
            }

            const { u, fov } = mapTimelineToSplineU(curT);
            posCurve.getPoint(u, targetPos);
            lookCurve.getPoint(u, targetLook);

            // Napas melayang halus (hover micro-drift) + parallax pointer tipis
            const hoverY = Math.sin(state.elapsed * 0.9) * 0.14;
            const hoverX = Math.cos(state.elapsed * 0.65) * 0.12;
            targetPos.x += hoverX + state.pointerX * 0.65;
            targetPos.y += hoverY + state.pointerY * 0.35;

            // Pada layar portrait sempit, mundurkan sedikit FOV agar gedung tampil penuh
            const desiredFov = state.isMobile ? fov + 9 : fov;

            prevPos.copy(currentPos);
            currentPos.lerp(targetPos, 0.14);
            currentLook.lerp(targetLook, 0.14);

            // Hitung kecepatan lateral untuk efek banking/roll kamera drone yang alami
            velocity.subVectors(currentPos, prevPos);
            forwardVec.subVectors(currentLook, currentPos).normalize();
            rightVec.crossVectors(forwardVec, upAxis).normalize();
            const lateralSpeed = velocity.dot(rightVec);
            const targetRoll = clamp(-lateralSpeed * 0.065, -0.045, 0.045);
            currentRoll += (targetRoll - currentRoll) * 0.1;

            camera.position.copy(currentPos);
            camera.lookAt(currentLook);
            camera.rotateZ(currentRoll);

            if (Math.abs(camera.fov - desiredFov) > 0.05) {
                camera.fov += (desiredFov - camera.fov) * 0.1;
                camera.updateProjectionMatrix();
            }

            // Transisi atmosfer dinamis: Siang Cerah (0..7.0) -> Golden Hour (7.0..8.35) -> Twilight Malam (8.35..10.0)
            const goldenFactor = smoothstep(6.9, 8.05, curT);
            const twilightFactor = smoothstep(8.15, 9.15, curT);
            const darkBias = state.isDark ? 0.18 : 0;
            const effectiveTwilight = clamp(twilightFactor + darkBias * (1 - twilightFactor), 0, 1);

            tmpSky.copy(SKY_DAY).lerp(SKY_GOLDEN, goldenFactor).lerp(SKY_TWILIGHT, effectiveTwilight);
            tmpFog.copy(FOG_DAY).lerp(FOG_GOLDEN, goldenFactor).lerp(FOG_TWILIGHT, effectiveTwilight);
            tmpSun.copy(SUN_DAY).lerp(SUN_GOLDEN, goldenFactor).lerp(SUN_TWILIGHT, effectiveTwilight);
            tmpHemiSky.copy(HEMI_SKY_DAY).lerp(HEMI_SKY_TWILIGHT, effectiveTwilight);
            tmpHemiGround.copy(HEMI_GROUND_DAY).lerp(HEMI_GROUND_TWILIGHT, effectiveTwilight);

            scene.background = tmpSky;
            if (scene.fog) {
                scene.fog.color.copy(tmpFog);
                scene.fog.density = 0.0052 + effectiveTwilight * 0.0018;
            }

            if (lights.sun) {
                lights.sun.color.copy(tmpSun);
                lights.sun.intensity = 2.05 - effectiveTwilight * 1.15;
                // Sudut matahari melandai perlahan saat golden hour
                lights.sun.position.set(
                    -42 + goldenFactor * 16,
                    54 - goldenFactor * 26,
                    38 - goldenFactor * 14
                );
            }

            if (lights.hemi) {
                lights.hemi.color.copy(tmpHemiSky);
                lights.hemi.groundColor.copy(tmpHemiGround);
                lights.hemi.intensity = 1.15 - effectiveTwilight * 0.42;
            }

            if (lights.rim) {
                lights.rim.intensity = 0.6 + effectiveTwilight * 0.85;
            }

            return { twilightFactor: effectiveTwilight, curT };
        },
    };
}
