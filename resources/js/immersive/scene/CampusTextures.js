/**
 * Generator Tekstur PBR Prosedural Resolusi Tinggi untuk Dunia 3D Kompleks PKT Bontang
 *
 * Menghasilkan peta albedo, bumpMap, dan emissiveMap tajam bergaya diorama arsitektural
 * Lampiran 4 + detail akurat 3 gedung referensi (Gedung Perencanaan, Receiving, Pergudangan Pintu 3 & 4).
 */
import { CanvasTexture, RepeatWrapping, SRGBColorSpace } from 'three';

/**
 * Buat CanvasTexture dengan konfigurasi pengulangan dan anisotropi tajam.
 *
 * @param {number} width
 * @param {number} height
 * @param {(ctx: CanvasRenderingContext2D, w: number, h: number) => void} drawFn
 * @param {{ srgb?: boolean, repeatX?: number, repeatY?: number, clamp?: boolean }} [opts]
 * @param {Array<CanvasTexture>} registry
 * @returns {CanvasTexture}
 */
function makeTexture(width, height, drawFn, opts = {}, registry = []) {
    const canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;
    const ctx = canvas.getContext('2d');
    if (ctx) {
        drawFn(ctx, width, height);
    }

    const tex = new CanvasTexture(canvas);
    if (opts.srgb !== false) {
        tex.colorSpace = SRGBColorSpace;
    }
    if (!opts.clamp) {
        tex.wrapS = RepeatWrapping;
        tex.wrapT = RepeatWrapping;
    }
    if (opts.repeatX || opts.repeatY) {
        tex.repeat.set(opts.repeatX || 1, opts.repeatY || 1);
    }
    tex.anisotropy = 8;
    tex.needsUpdate = true;
    registry.push(tex);
    return tex;
}

/**
 * Bangun seluruh kumpulan tekstur PBR kampus PKT dengan fungsi dispose() penuh.
 */
export function createCampusTextures() {
    /** @type {Array<CanvasTexture>} */
    const created = [];

    // 1. Kisi kaca curtain-wall gelap (Gedung Perencanaan & Gedung Invoicing)
    const curtainWallGlass = makeTexture(
        512,
        512,
        (ctx, w, h) => {
            const grad = ctx.createLinearGradient(0, 0, 0, h);
            grad.addColorStop(0, '#1e3554');
            grad.addColorStop(0.45, '#2b476b');
            grad.addColorStop(1, '#162740');
            ctx.fillStyle = grad;
            ctx.fillRect(0, 0, w, h);

            const cols = 12;
            const rows = 8;
            const cw = w / cols;
            const ch = h / rows;

            for (let r = 0; r < rows; r++) {
                for (let c = 0; c < cols; c++) {
                    const shade = ((r * 7 + c * 13) % 5) * 6;
                    ctx.fillStyle = `rgb(${24 + shade}, ${46 + shade}, ${74 + shade})`;
                    ctx.fillRect(c * cw + 3, r * ch + 4, cw - 6, ch - 8);

                    // Kilau langit diagonal lembut di setiap panel kaca
                    ctx.fillStyle = 'rgba(186, 230, 253, 0.11)';
                    ctx.beginPath();
                    ctx.moveTo(c * cw + 3, r * ch + 4);
                    ctx.lineTo(c * cw + cw * 0.65, r * ch + 4);
                    ctx.lineTo(c * cw + 3, r * ch + ch * 0.65);
                    ctx.closePath();
                    ctx.fill();
                }
            }

            // Mullion aluminium gelap
            ctx.fillStyle = '#0f172a';
            for (let c = 0; c <= cols; c++) {
                ctx.fillRect(c * cw - 2, 0, 4, h);
            }
            for (let r = 0; r <= rows; r++) {
                ctx.fillRect(0, r * ch - 3, w, 6);
            }
        },
        { srgb: true },
        created
    );

    // Emissive map jendela kantor hangat untuk fase senja/malam
    const curtainWallEmissive = makeTexture(
        512,
        512,
        (ctx, w, h) => {
            ctx.fillStyle = '#000000';
            ctx.fillRect(0, 0, w, h);

            const cols = 12;
            const rows = 8;
            const cw = w / cols;
            const ch = h / rows;

            for (let r = 0; r < rows; r++) {
                for (let c = 0; c < cols; c++) {
                    const hash = (r * 17 + c * 31) % 11;
                    if (hash < 7) {
                        const warm = hash % 2 === 0 ? '#ffd79a' : '#ffbe6b';
                        ctx.fillStyle = warm;
                        ctx.fillRect(c * cw + 4, r * ch + 6, cw - 8, ch - 12);
                    }
                }
            }
        },
        { srgb: true },
        created
    );

    // 2. Panel fasad putih grid arsitektural (Gedung Perencanaan)
    const whiteFacadePanels = makeTexture(
        512,
        512,
        (ctx, w, h) => {
            ctx.fillStyle = '#eef2f7';
            ctx.fillRect(0, 0, w, h);

            const cols = 8;
            const rows = 8;
            const cw = w / cols;
            const ch = h / rows;

            for (let r = 0; r < rows; r++) {
                for (let c = 0; c < cols; c++) {
                    const tone = 236 + ((r * 3 + c * 5) % 4) * 3;
                    ctx.fillStyle = `rgb(${tone}, ${tone + 2}, ${tone + 6})`;
                    ctx.fillRect(c * cw + 1, r * ch + 1, cw - 2, ch - 2);
                }
            }

            ctx.strokeStyle = '#cbd5e1';
            ctx.lineWidth = 2;
            for (let c = 0; c <= cols; c++) {
                ctx.beginPath();
                ctx.moveTo(c * cw, 0);
                ctx.lineTo(c * cw, h);
                ctx.stroke();
            }
            for (let r = 0; r <= rows; r++) {
                ctx.beginPath();
                ctx.moveTo(0, r * ch);
                ctx.lineTo(w, r * ch);
                ctx.stroke();
            }
        },
        { srgb: true },
        created
    );

    // 3. Bump map baja bergelombang vertikal (untuk Gedung Receiving & Pergudangan)
    const corrugatedBump = makeTexture(
        256,
        256,
        (ctx, w, h) => {
            const ribs = 24;
            for (let x = 0; x < w; x++) {
                const wave = 0.5 + 0.5 * Math.sin((x / w) * Math.PI * 2 * ribs);
                const g = Math.round(90 + wave * 155);
                ctx.fillStyle = `rgb(${g},${g},${g})`;
                ctx.fillRect(x, 0, 1, h);
            }
        },
        { srgb: false, repeatX: 3, repeatY: 1 },
        created
    );

    // 4. Dinding baja gelombang putih (Gedung Receiving.webp)
    const corrugatedSteelWhite = makeTexture(
        512,
        512,
        (ctx, w, h) => {
            const ribs = 32;
            for (let x = 0; x < w; x++) {
                const wave = 0.5 + 0.5 * Math.sin((x / w) * Math.PI * 2 * ribs);
                const base = Math.round(218 + wave * 32);
                ctx.fillStyle = `rgb(${base}, ${base + 2}, ${Math.min(255, base + 5)})`;
                ctx.fillRect(x, 0, 1, h);
            }
            // Garis sambungan horizontal halus
            ctx.fillStyle = 'rgba(148, 163, 184, 0.25)';
            ctx.fillRect(0, h * 0.5, w, 2);
        },
        { srgb: true, repeatX: 2, repeatY: 1 },
        created
    );

    // 5. Dinding baja gelombang abu-abu baja (pergudangan.webp)
    const corrugatedSteelGray = makeTexture(
        512,
        512,
        (ctx, w, h) => {
            const ribs = 32;
            for (let x = 0; x < w; x++) {
                const wave = 0.5 + 0.5 * Math.sin((x / w) * Math.PI * 2 * ribs);
                const base = Math.round(142 + wave * 34);
                ctx.fillStyle = `rgb(${base}, ${base + 5}, ${base + 14})`;
                ctx.fillRect(x, 0, 1, h);
            }
            ctx.fillStyle = 'rgba(51, 65, 85, 0.22)';
            ctx.fillRect(0, h * 0.5, w, 2);
        },
        { srgb: true, repeatX: 2, repeatY: 1 },
        created
    );

    // 6. Atap baja gelombang gelap (slate-charcoal)
    const corrugatedRoofDark = makeTexture(
        512,
        512,
        (ctx, w, h) => {
            const ribs = 28;
            for (let x = 0; x < w; x++) {
                const wave = 0.5 + 0.5 * Math.sin((x / w) * Math.PI * 2 * ribs);
                const base = Math.round(68 + wave * 26);
                ctx.fillStyle = `rgb(${base}, ${base + 6}, ${base + 14})`;
                ctx.fillRect(x, 0, 1, h);
            }
        },
        { srgb: true, repeatX: 3, repeatY: 2 },
        created
    );

    // 7. Dinding beton bawah (Concrete Dado — Gedung Receiving & Plinth Perencanaan)
    const concreteDado = makeTexture(
        256,
        256,
        (ctx, w, h) => {
            ctx.fillStyle = '#a3a8ae';
            ctx.fillRect(0, 0, w, h);
            for (let i = 0; i < 1800; i++) {
                const x = (i * 73) % w;
                const y = (i * 137) % h;
                const s = 148 + ((i * 29) % 30);
                ctx.fillStyle = `rgba(${s}, ${s + 2}, ${s + 3}, 0.25)`;
                ctx.fillRect(x, y, 4, 4);
            }
            ctx.strokeStyle = 'rgba(100, 116, 139, 0.28)';
            ctx.lineWidth = 2;
            ctx.beginPath();
            ctx.moveTo(0, h * 0.5);
            ctx.lineTo(w, h * 0.5);
            ctx.stroke();
        },
        { srgb: true, repeatX: 3, repeatY: 1 },
        created
    );

    // 8. Pintu rol industri biru muda (Gedung Receiving.webp)
    const rollerDoorBlue = makeTexture(
        512,
        512,
        (ctx, w, h) => {
            const slats = 34;
            const sh = h / slats;
            for (let r = 0; r < slats; r++) {
                const y = r * sh;
                const g = ctx.createLinearGradient(0, y, 0, y + sh);
                g.addColorStop(0, '#9fc0d8');
                g.addColorStop(0.45, '#86adc9');
                g.addColorStop(1, '#688ea9');
                ctx.fillStyle = g;
                ctx.fillRect(0, y, w, sh);
            }
            ctx.strokeStyle = '#334155';
            ctx.lineWidth = 10;
            ctx.strokeRect(5, 5, w - 10, h - 10);
        },
        { srgb: true, clamp: true },
        created
    );

    // 9. Pintu sectional putih dengan 2 baris kaca jendela (pergudangan.webp)
    const sectionalDoorWhite = makeTexture(
        512,
        512,
        (ctx, w, h) => {
            ctx.fillStyle = '#eceff3';
            ctx.fillRect(0, 0, w, h);

            const panels = 6;
            const ph = h / panels;
            for (let p = 0; p < panels; p++) {
                const y = p * ph;
                ctx.fillStyle = p % 2 === 0 ? '#f1f5f9' : '#e6ebf1';
                ctx.fillRect(8, y + 3, w - 16, ph - 6);
                ctx.fillStyle = '#cbd5e1';
                ctx.fillRect(0, y, w, 3);
            }

            // Dua baris panel kaca gelap (baris ke-2 dan ke-3 dari atas, persis pergudangan.webp)
            [1, 2].forEach((rowIdx) => {
                const y = rowIdx * ph + ph * 0.22;
                const wh = ph * 0.56;
                const winCount = 4;
                const gap = 16;
                const totalW = w - gap * (winCount + 1) - 16;
                const ww = totalW / winCount;
                for (let i = 0; i < winCount; i++) {
                    const x = 8 + gap + i * (ww + gap);
                    ctx.fillStyle = '#334155';
                    ctx.fillRect(x - 3, y - 3, ww + 6, wh + 6);
                    ctx.fillStyle = '#475569';
                    ctx.fillRect(x, y, ww, wh);
                }
            });

            ctx.strokeStyle = '#64748b';
            ctx.lineWidth = 10;
            ctx.strokeRect(5, 5, w - 10, h - 10);
        },
        { srgb: true, clamp: true },
        created
    );

    // 10. Jendela clerestory gelap multi-pane (pergudangan.webp)
    const clerestoryWindows = makeTexture(
        512,
        128,
        (ctx, w, h) => {
            ctx.fillStyle = '#334155';
            ctx.fillRect(0, 0, w, h);
            const cols = 10;
            const rows = 2;
            const cw = w / cols;
            const ch = h / rows;
            for (let r = 0; r < rows; r++) {
                for (let c = 0; c < cols; c++) {
                    ctx.fillStyle = '#52657c';
                    ctx.fillRect(c * cw + 3, r * ch + 3, cw - 6, ch - 6);
                    ctx.fillStyle = 'rgba(226, 232, 240, 0.14)';
                    ctx.fillRect(c * cw + 3, r * ch + 3, cw - 6, (ch - 6) * 0.4);
                }
            }
        },
        { srgb: true },
        created
    );

    // 11. Plakat Nomor Pintu "3" dan "4" (pergudangan.webp)
    function makeBayPlaque(label) {
        return makeTexture(
            128,
            128,
            (ctx, w, h) => {
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, w, h);
                ctx.strokeStyle = '#334155';
                ctx.lineWidth = 8;
                ctx.strokeRect(4, 4, w - 8, h - 8);
                ctx.fillStyle = '#0f172a';
                ctx.font = '900 84px system-ui, -apple-system, sans-serif';
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                ctx.fillText(label, w * 0.5, h * 0.54);
            },
            { srgb: true, clamp: true },
            created
        );
    }
    const bayPlaque3 = makeBayPlaque('3');
    const bayPlaque4 = makeBayPlaque('4');

    // 12. Dinding tangki putih-oranye PKT (Lampiran 4)
    const tankWallPkt = makeTexture(
        512,
        256,
        (ctx, w, h) => {
            ctx.fillStyle = '#f1f5f9';
            ctx.fillRect(0, 0, w, h);

            // Pita oranye khas Lampiran 4 di bawah & atas
            ctx.fillStyle = '#f47920';
            ctx.fillRect(0, h * 0.78, w, h * 0.18);
            ctx.fillRect(0, h * 0.06, w, h * 0.06);

            // Garis sambungan pelat baja tipis
            ctx.strokeStyle = 'rgba(148, 163, 184, 0.35)';
            ctx.lineWidth = 2;
            for (let x = 0; x < w; x += 64) {
                ctx.beginPath();
                ctx.moveTo(x, 0);
                ctx.lineTo(x, h);
                ctx.stroke();
            }
            ctx.beginPath();
            ctx.moveTo(0, h * 0.45);
            ctx.lineTo(w, h * 0.45);
            ctx.stroke();
        },
        { srgb: true },
        created
    );

    // 13. Atap hanggar Quonset bergaris biru-putih (Lampiran 4)
    const quonsetRoofStriped = makeTexture(
        512,
        256,
        (ctx, w, h) => {
            const stripes = 8;
            const sw = w / stripes;
            for (let i = 0; i < stripes; i++) {
                ctx.fillStyle = i % 2 === 0 ? '#eef2f6' : '#1e467a';
                ctx.fillRect(i * sw, 0, sw, h);
            }
        },
        { srgb: true },
        created
    );

    // 14. Jalan aspal kawasan industri dengan garis marka
    const asphaltRoad = makeTexture(
        256,
        512,
        (ctx, w, h) => {
            ctx.fillStyle = '#475569';
            ctx.fillRect(0, 0, w, h);

            // Tepi bahu jalan putih tipis
            ctx.fillStyle = 'rgba(241, 245, 249, 0.65)';
            ctx.fillRect(14, 0, 6, h);
            ctx.fillRect(w - 20, 0, 6, h);

            // Garis putus-putus tengah
            ctx.fillStyle = 'rgba(248, 250, 252, 0.85)';
            for (let y = 16; y < h; y += 96) {
                ctx.fillRect(w * 0.5 - 4, y, 8, 48);
            }
        },
        { srgb: true, repeatX: 1, repeatY: 6 },
        created
    );

    // 15. Area parkir bergaris rapi
    const parkingLot = makeTexture(
        512,
        512,
        (ctx, w, h) => {
            ctx.fillStyle = '#64748b';
            ctx.fillRect(0, 0, w, h);
            ctx.fillStyle = 'rgba(248, 250, 252, 0.78)';
            const bays = 8;
            const bw = w / bays;
            for (let i = 0; i <= bays; i++) {
                ctx.fillRect(i * bw - 2, 16, 4, h * 0.42);
                ctx.fillRect(i * bw - 2, h * 0.58, 4, h * 0.38);
            }
            ctx.fillRect(0, h * 0.5 - 3, w, 6);
        },
        { srgb: true },
        created
    );

    // 16. Bump map riak permukaan laut Bontang
    const waterBump = makeTexture(
        256,
        256,
        (ctx, w, h) => {
            ctx.fillStyle = '#808080';
            ctx.fillRect(0, 0, w, h);
            for (let y = 0; y < h; y += 2) {
                for (let x = 0; x < w; x += 2) {
                    const v =
                        Math.sin((x / w) * Math.PI * 10 + (y / h) * Math.PI * 4) * 0.5 +
                        Math.cos((y / h) * Math.PI * 14 - (x / w) * Math.PI * 6) * 0.5;
                    const g = Math.round(128 + v * 58);
                    ctx.fillStyle = `rgb(${g},${g},${g})`;
                    ctx.fillRect(x, y, 2, 2);
                }
            }
        },
        { srgb: false, repeatX: 14, repeatY: 14 },
        created
    );

    return {
        curtainWallGlass,
        curtainWallEmissive,
        whiteFacadePanels,
        corrugatedBump,
        corrugatedSteelWhite,
        corrugatedSteelGray,
        corrugatedRoofDark,
        concreteDado,
        rollerDoorBlue,
        sectionalDoorWhite,
        clerestoryWindows,
        bayPlaque3,
        bayPlaque4,
        tankWallPkt,
        quonsetRoofStriped,
        asphaltRoad,
        parkingLot,
        waterBump,
        dispose() {
            created.forEach((tex) => tex.dispose());
            created.length = 0;
        },
    };
}
