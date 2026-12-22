@php
    $hubUser = auth()->user();
    $hubPortalService = app(\App\Services\PortalAccessService::class);
    $canAccessPlanning = $hubUser instanceof \App\Models\User && $hubPortalService->canAccessPanel($hubUser, \App\Services\PortalAccessService::PANEL_PLANNING_NON_SP);
    $canAccessReceiving = $hubUser instanceof \App\Models\User && $hubPortalService->canAccessPanel($hubUser, \App\Services\PortalAccessService::PANEL_RECEIVING);
    $canAccessWarehouseSparepart = $hubUser instanceof \App\Models\User && $hubPortalService->canAccessPanel($hubUser, \App\Services\PortalAccessService::PANEL_WAREHOUSE_SPAREPART);

    $planningPortalUrl = $canAccessPlanning ? url('/perencanaan-non-sp') : url('/portal/login');
    $receivingPortalUrl = $canAccessReceiving ? url('/receiving') : url('/portal/login');
    $warehouseSparepartPortalUrl = $canAccessWarehouseSparepart ? url('/pergudangan-sparepart') : url('/portal/login');

    $org = \App\Support\DepartmentStructureCatalog::get();
    $showOfficialNames = (bool) ($org['show_official_names'] ?? false);
    $canManageOrgStructure = $hubUser instanceof \App\Models\User
        && \App\Filament\Pages\DepartmentStructureSettings::canAccess();
    $manageOrgStructureUrl = $canAccessReceiving
        ? url('/receiving/pengaturan-struktur-ppp')
        : url('/perencanaan-non-sp/pengaturan-struktur-ppp');

    $perencanaanAvpCount = count($org['units']['perencanaan'] ?? []);
    $receivingAvpCount = count($org['units']['receiving'] ?? []);
    $pergudanganAvpCount = count($org['units']['pergudangan'] ?? []);

    $businessFlowStops = [
        [
            'stop' => 'flow-1',
            'k' => 1,
            't' => '4.40',
            'side' => 'left',
            'num' => '01',
            'rail' => 'PERENCANAAN',
            'stat' => '1 / 5',
            'statLabel' => 'MR/SR & PR',
            'image' => '01-gedung-perencanaan.webp',
            'building' => __('Gedung Perencanaan PP&P'),
            'title' => __('Perencanaan'),
            'summary' => __('MR/SR, ROP, spesifikasi teknis, HPS/OE, dan penerbitan PR.'),
            'dot' => 'bg-[#0054A6]',
            'accent' => 'text-[#0054A6] dark:text-[#93C5FD]',
            'steps' => [
                ['Identifikasi Kebutuhan', 'Analisis ROP & stok gudang atau penerimaan MR/SR dari unit kerja peminta.'],
                ['Verifikasi & Spesifikasi', 'Pengecekan spesifikasi teknis, kode material ISM, dan kelengkapan dokumen user.'],
                ['HPS/OE & Penerbitan PR', 'Penyusunan estimasi harga (OE) serta rilis Purchase Requisition ke Pengadaan PKT atau PI.'],
                ['Klarifikasi Teknis & Biaya', 'Koordinasi surat klarifikasi antara Pengadaan, Perencanaan PP&P, dan User Departemen.'],
            ],
        ],
        [
            'stop' => 'flow-2',
            'k' => 2,
            't' => '5.32',
            'side' => 'right',
            'num' => '02',
            'rail' => 'PENGADAAN',
            'stat' => '2 / 5',
            'statLabel' => 'TENDER & PO',
            'image' => '02-gedung-pengadaan.webp',
            'building' => __('Gedung Pengadaan & Kontrak'),
            'title' => __('Pengadaan'),
            'summary' => __('Tender, negosiasi, penerbitan PO/kontrak, dan expediting pengiriman rekanan.'),
            'dot' => 'bg-slate-600 dark:bg-slate-400',
            'accent' => 'text-slate-700 dark:text-slate-200',
            'steps' => [
                ['Proses Tender & ProcureX', 'Pemilihan metode pengadaan serta undangan penawaran rekanan terkualifikasi.'],
                ['Evaluasi Teknis & Negosiasi', 'Klarifikasi spesifikasi bersama Perencanaan & User hingga kesepakatan harga terbaik.'],
                ['Penerbitan PO / Kontrak', 'Rilis Purchase Order atau Surat Perjanjian Kerja di SAP dengan jadwal kirim terikat.'],
                ['Expediting Kedatangan', 'Pemantauan progres produksi dan jadwal pengiriman barang rekanan menuju Receiving.'],
            ],
        ],
        [
            'stop' => 'flow-3',
            'k' => 3,
            't' => '6.22',
            'side' => 'right',
            'num' => '03',
            'rail' => 'PENERIMAAN',
            'stat' => '3 / 5',
            'statLabel' => 'DO · QC · GRS',
            'image' => '03-gedung-receiving.webp',
            'building' => __('Gedung Receiving & QC'),
            'title' => __('Penerimaan'),
            'summary' => __('Cek fisik & dokumen PO, QC ISTEK 2/Lab/PPE, penerbitan GRS & RDTV.'),
            'dot' => 'bg-[#F47920]',
            'accent' => 'text-[#F47920] dark:text-orange-300',
            'steps' => [
                ['Penerimaan Fisik & DO', 'Verifikasi barang datang sesuai PO dan pencatatan MIGO SAP 103 di pos Receiving.'],
                ['Quality Control (QC)', 'Pengajuan inspeksi sparepart ke ISTEK 2 serta uji Lab/COA & evaluasi PPE untuk bahan kimia.'],
                ['GRS / RDTV & Transmittal', 'Penerbitan GRS (SAP 105) untuk barang lolos QC, atau RDTV bila ditolak, lalu serah terima ke Gudang.'],
                ['Sinkronisasi Transmittal', 'Pemindaian QR kirim Receiving dan validasi penerimaan fisik di gudang tujuan.'],
            ],
        ],
        [
            'stop' => 'flow-4',
            'k' => 4,
            't' => '7.12',
            'side' => 'left',
            'num' => '04',
            'rail' => 'PERGUDANGAN',
            'stat' => '4 / 5',
            'statLabel' => 'SLOC · MIR',
            'image' => '04-gedung-pergudangan.webp',
            'building' => __('Gedung Pergudangan Pintu 3 & 4'),
            'title' => __('Pergudangan'),
            'summary' => __('Penyimpanan SAP lintas 6 SLoc, reservasi material, dan Good Issued (MIR).'),
            'dot' => 'bg-emerald-600',
            'accent' => 'text-emerald-700 dark:text-emerald-300',
            'steps' => [
                ['Penerimaan & Penyimpanan', 'Penempatan material lolos GRS ke gudang spareparts, bahan baku, atau laydown sesuai lokasi rak.'],
                ['Reservasi & Validasi Stok', 'Verifikasi reservasi SAP atau permohonan MIR dari unit peminta terhadap ketersediaan BOH.'],
                ['Good Issued & Distribusi', 'Serah terima fisik barang kepada unit kerja lengkap dengan bukti pengeluaran tercatat.'],
                ['Peminjaman & Refurbishment', 'Pengelolaan peminjaman material Anak Perusahaan/PI serta proses perbaikan material (refurbishment).'],
            ],
        ],
        [
            'stop' => 'flow-5',
            'k' => 5,
            't' => '8.02',
            'side' => 'left',
            'num' => '05',
            'rail' => 'INVOICING',
            'stat' => '5 / 5',
            'statLabel' => 'MITRAKU & SA',
            'image' => '05-gedung-invoicing.webp',
            'building' => __('Gedung Invoicing & Evaluasi'),
            'title' => __('Invoicing & Evaluasi'),
            'summary' => __('Mitraku barang, SA jasa, pembayaran Keuangan PKT, serta evaluasi VPR/CSI.'),
            'dot' => 'bg-[#0054A6]',
            'accent' => 'text-[#0054A6] dark:text-[#93C5FD]',
            'steps' => [
                ['Verifikasi 16 Berkas Barang', 'Pemeriksaan kelengkapan dokumen penagihan rekanan sebelum tanggal 20 setiap bulan.'],
                ['Input Mitraku & SA Jasa', 'Pencatatan tagihan barang di sistem Mitraku serta penerbitan Service Acceptance (SA) jasa di SAP.'],
                ['Pembayaran Keuangan PKT', 'Penerusan berkas tervalidasi ke unit Keuangan untuk proses penyelesaian pembayaran.'],
                ['Evaluasi VPR & CSI', 'Penilaian kinerja rekanan (Vendor Performance Rating) dan survei kepuasan layanan.'],
            ],
        ],
    ];
@endphp

<!-- 1. TIGA UNIT KERJA & FUNGSI PENDUKUNG DEPARTEMEN PP&P (SOROTAN 1-PER-1 GEDUNG PADA MODE 3D) -->
<section id="unit-ppp" data-scene-chapter="1" data-scene-title="{{ __('3 Unit PP&P') }}" class="relative z-10 py-6 sm:py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-5">

        <!-- Editorial Section Banner -->
        <div x-reveal class="alpine-section-banner flex flex-col sm:flex-row sm:items-end justify-between gap-3">
            <div>
                <span class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-[0.14em] text-[#0054A6] dark:text-[#93C5FD]">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#F47920]"></span>
                    {{ __('Departemen PP&P') }}
                </span>
                <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-[#10141A] dark:text-white mt-1">
                    {{ __('Tiga Unit Kerja & Fungsi Pendukung') }}
                </h2>
            </div>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 max-w-md sm:text-right leading-relaxed">
                {{ __('Seluruh fungsi logistik material dan jasa terhubung dari perencanaan kebutuhan, penerimaan dan QC, hingga penyimpanan gudang.') }}
            </p>
        </div>

        <!-- 3 Unit Kerja: Waypoint 1-per-1 Gedung pada Mode 3D, Grid 3 Kolom pada Mode Ringan -->
        <div class="alpine-unit-flow-grid">

            <!-- Stop 1: Gedung Perencanaan PP&P (Kartu Kiri, Gedung di Kanan) -->
            <div
                data-alpine-stop="unit-perencanaan"
                data-stop-k="1"
                data-stop-t="1.48"
                data-stop-eyebrow="TIGA UNIT KERJA · 01/03"
                data-stop-word="UNIT"
                data-stop-num="01"
                data-stop-rail="PERENCANAAN"
                data-stop-stat="{{ $perencanaanAvpCount }} AVP"
                data-stop-stat-label="PERENCANAAN"
                class="alpine-waypoint alpine-waypoint-left"
            >
                <article x-reveal="{ delay: 0 }" x-tilt="{ max: 6 }" class="alpine-dock-card pkt-bento-card relative overflow-hidden p-6 flex flex-col justify-between gap-5">
                    <div class="pointer-events-none absolute inset-x-0 top-0 h-1 bg-[#0054A6]"></div>

                    <div class="space-y-4">
                        <div class="alpine-light-preview overflow-hidden rounded-2xl border border-black/[0.06] dark:border-white/[0.08] aspect-[16/9]">
                            <img src="{{ asset('images/immersive/01-gedung-perencanaan.webp') }}" alt="{{ __('Gedung Perencanaan PP&P') }}" loading="lazy" class="w-full h-full object-cover">
                        </div>

                        <div class="flex items-center justify-between gap-3 pt-1 min-h-[2.25rem]">
                            {!! \App\Support\UnitBrandCatalog::renderBrandMark(\App\Support\UnitBrandCatalog::UNIT_PERENCANAAN, 'sm') !!}
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#0054A6]/10 dark:bg-[#83A2DB]/15 text-[#0054A6] dark:text-[#93C5FD] tabular-nums">
                                {{ $perencanaanAvpCount }} AVP
                            </span>
                        </div>

                        <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-slate-500 dark:text-slate-400">
                            {{ __('Gedung 01/03 · Gedung Perencanaan PP&P') }}
                        </p>

                        <p class="text-[13px] text-slate-600 dark:text-slate-300 leading-relaxed">
                            {{ __('Menyusun perencanaan kebutuhan material dan jasa mulai dari analisis stok, verifikasi MR/SR, penyusunan spesifikasi dan HPS/OE, penerbitan PR, hingga klarifikasi teknis dengan user.') }}
                        </p>

                        <div class="space-y-2">
                            <div class="pkt-bento-tile px-3.5 py-2.5">
                                <span class="block text-xs font-bold text-[#10141A] dark:text-white">{{ __('Perencanaan Spareparts') }}</span>
                                <span class="block text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">{{ __('ROP, ABC Analysis, MR/MCR & PR Suku Cadang') }}</span>
                            </div>
                            <div class="pkt-bento-tile px-3.5 py-2.5">
                                <span class="block text-xs font-bold text-[#10141A] dark:text-white">{{ __('Perencanaan Non-Spareparts & Jasa') }}</span>
                                <span class="block text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">{{ __('PR Komoditas & Jasa, HPS/OE, Desentralisasi PKT & Sentralisasi PI') }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-black/[0.06] dark:border-white/[0.08] flex items-center justify-between gap-3">
                        <a
                            href="{{ $planningPortalUrl }}"
                            class="inline-flex items-center gap-1.5 text-xs font-bold text-[#0054A6] dark:text-[#93C5FD] hover:text-[#F47920] transition-colors"
                        >
                            <span>{{ __('Buka Portal Perencanaan') }}</span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                        <a
                            href="{{ route('frontend.planning.clarifications') }}"
                            class="inline-flex items-center px-3 py-1.5 rounded-full text-[11px] font-semibold bg-slate-100 dark:bg-white/[0.06] text-slate-700 dark:text-slate-200 hover:bg-[#0054A6]/12 hover:text-[#0054A6] dark:hover:text-[#93C5FD] transition-colors"
                        >
                            {{ __('Klarifikasi User') }}
                        </a>
                    </div>
                </article>
            </div>

            <!-- Stop 2: Gedung Receiving PP&P (Kartu Kanan, Gedung di Kiri) -->
            <div
                data-alpine-stop="unit-receiving"
                data-stop-k="3"
                data-stop-t="2.48"
                data-stop-eyebrow="TIGA UNIT KERJA · 02/03"
                data-stop-word="UNIT"
                data-stop-num="02"
                data-stop-rail="RECEIVING"
                data-stop-stat="{{ $receivingAvpCount }} AVP"
                data-stop-stat-label="RECEIVING"
                class="alpine-waypoint alpine-waypoint-right"
            >
                <article x-reveal="{ delay: 60 }" x-tilt="{ max: 6 }" class="alpine-dock-card pkt-bento-card relative overflow-hidden p-6 flex flex-col justify-between gap-5">
                    <div class="pointer-events-none absolute inset-x-0 top-0 h-1 bg-[#F47920]"></div>

                    <div class="space-y-4">
                        <div class="alpine-light-preview overflow-hidden rounded-2xl border border-black/[0.06] dark:border-white/[0.08] aspect-[16/9]">
                            <img src="{{ asset('images/immersive/03-gedung-receiving.webp') }}" alt="{{ __('Gedung Receiving PP&P') }}" loading="lazy" class="w-full h-full object-cover">
                        </div>

                        <div class="flex items-center justify-between gap-3 pt-1 min-h-[2.25rem]">
                            {!! \App\Support\UnitBrandCatalog::renderBrandMark(\App\Support\UnitBrandCatalog::UNIT_RECEIVING, 'sm') !!}
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#F47920]/12 text-[#C95B0C] dark:text-orange-300 tabular-nums">
                                {{ $receivingAvpCount }} AVP
                            </span>
                        </div>

                        <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-slate-500 dark:text-slate-400">
                            {{ __('Gedung 02/03 · Gedung Receiving & QC') }}
                        </p>

                        <p class="text-[13px] text-slate-600 dark:text-slate-300 leading-relaxed">
                            {{ __('Melaksanakan penerimaan fisik barang dan dokumen sesuai PO, pengajuan QC ke ISTEK 2, Lab, dan PPE, penerbitan GRS atau RDTV, invoicing barang via Mitraku, serta Service Acceptance (SA) jasa.') }}
                        </p>

                        <div class="space-y-2">
                            <div class="pkt-bento-tile px-3.5 py-2.5">
                                <span class="block text-xs font-bold text-[#10141A] dark:text-white">{{ __('Penerimaan & Pengendalian Mutu') }}</span>
                                <span class="block text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">{{ __('MIGO SAP 103, QC ISTEK 2 / Lab / PPE, GRS 105 & RDTV') }}</span>
                            </div>
                            <div class="pkt-bento-tile px-3.5 py-2.5">
                                <span class="block text-xs font-bold text-[#10141A] dark:text-white">{{ __('Invoicing Barang & Penerimaan Jasa') }}</span>
                                <span class="block text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">{{ __('Verifikasi 16 berkas penagihan Mitraku & Service Acceptance SAP') }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-black/[0.06] dark:border-white/[0.08] flex items-center justify-between gap-3">
                        <a
                            href="{{ $receivingPortalUrl }}"
                            class="inline-flex items-center gap-1.5 text-xs font-bold text-[#F47920] dark:text-orange-300 hover:opacity-80 transition-opacity"
                        >
                            <span>{{ __('Buka Portal Receiving') }}</span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                        <a
                            href="{{ route('frontend.vendor.tracking') }}"
                            wire:navigate
                            class="inline-flex items-center px-3 py-1.5 rounded-full text-[11px] font-semibold bg-slate-100 dark:bg-white/[0.06] text-slate-700 dark:text-slate-200 hover:bg-[#F47920]/12 hover:text-[#F47920] transition-colors"
                        >
                            {{ __('Lacak PO Vendor') }}
                        </a>
                    </div>
                </article>
            </div>

            <!-- Stop 3: Gedung Pergudangan PP&P (Kartu Kiri, Gedung Pintu 3 & 4 di Kanan) -->
            <div
                data-alpine-stop="unit-pergudangan"
                data-stop-k="4"
                data-stop-t="3.45"
                data-stop-eyebrow="TIGA UNIT KERJA · 03/03"
                data-stop-word="UNIT"
                data-stop-num="03"
                data-stop-rail="PERGUDANGAN"
                data-stop-stat="{{ $pergudanganAvpCount }} AVP"
                data-stop-stat-label="PERGUDANGAN"
                class="alpine-waypoint alpine-waypoint-left"
            >
                <article x-reveal="{ delay: 120 }" x-tilt="{ max: 6 }" class="alpine-dock-card pkt-bento-card relative overflow-hidden p-6 flex flex-col justify-between gap-5">
                    <div class="pointer-events-none absolute inset-x-0 top-0 h-1 bg-emerald-600 dark:bg-emerald-500"></div>

                    <div class="space-y-4">
                        <div class="alpine-light-preview overflow-hidden rounded-2xl border border-black/[0.06] dark:border-white/[0.08] aspect-[16/9]">
                            <img src="{{ asset('images/immersive/04-gedung-pergudangan.webp') }}" alt="{{ __('Gedung Pergudangan PP&P') }}" loading="lazy" class="w-full h-full object-cover">
                        </div>

                        <div class="flex items-center justify-between gap-3 pt-1 min-h-[2.25rem]">
                            {!! \App\Support\UnitBrandCatalog::renderBrandMark(\App\Support\UnitBrandCatalog::UNIT_PERGUDANGAN, 'sm') !!}
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-500/12 text-emerald-700 dark:text-emerald-300 tabular-nums">
                                {{ $pergudanganAvpCount }} AVP
                            </span>
                        </div>

                        <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-slate-500 dark:text-slate-400">
                            {{ __('Gedung 03/03 · Gedung Pergudangan Sparepart (Pintu 3 & 4)') }}
                        </p>

                        <p class="text-[13px] text-slate-600 dark:text-slate-300 leading-relaxed">
                            {{ __('Mengelola penyimpanan fisik dan administrasi SAP untuk gudang spareparts, bahan baku, dan bahan penolong, layanan reservasi dan Good Issued (MIR), peminjaman pihak ketiga, hingga refurbishment.') }}
                        </p>

                        <div class="space-y-2">
                            <div class="pkt-bento-tile px-3.5 py-2.5">
                                <span class="block text-xs font-bold text-[#10141A] dark:text-white">{{ __('Pergudangan Spareparts') }}</span>
                                <span class="block text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">{{ __('6 SLoc: 3B01, 3B02, 3C01, 3H01, 3B04, 3C02 · Reservasi & Peminjaman') }}</span>
                            </div>
                            <div class="pkt-bento-tile px-3.5 py-2.5">
                                <span class="block text-xs font-bold text-[#10141A] dark:text-white">{{ __('Bahan Baku & Bahan Penolong') }}</span>
                                <span class="block text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">{{ __('Storage Bahan Kimia/Kemasan, Good Issued (MIR) & Refurbishment') }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-black/[0.06] dark:border-white/[0.08] flex items-center justify-between gap-3">
                        <a
                            href="{{ $warehouseSparepartPortalUrl }}"
                            class="inline-flex items-center gap-1.5 text-xs font-bold text-emerald-700 dark:text-emerald-300 hover:text-[#F47920] transition-colors"
                        >
                            <span>{{ __('Buka Portal Pergudangan') }}</span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                        <a
                            href="{{ route('frontend.mir-sparepart.create') }}"
                            wire:navigate
                            class="inline-flex items-center px-3 py-1.5 rounded-full text-[11px] font-semibold bg-slate-100 dark:bg-white/[0.06] text-slate-700 dark:text-slate-200 hover:bg-emerald-500/12 hover:text-emerald-700 dark:hover:text-emerald-300 transition-colors"
                        >
                            {{ __('MIR Sparepart') }}
                        </a>
                    </div>
                </article>
            </div>
        </div>

        <!-- Row 2: 2 Fungsi Pendukung (ISM & Vendor Management) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 pt-2">
            <!-- ISM Card -->
            <div x-reveal="{ delay: 40 }" x-tilt="{ max: 5 }" class="lg:col-span-6 pkt-bento-card p-5 sm:p-6 flex flex-col sm:flex-row sm:items-start gap-4">
                <div class="w-11 h-11 rounded-2xl bg-[#0054A6]/10 dark:bg-[#83A2DB]/15 text-[#0054A6] dark:text-[#93C5FD] inline-flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                    </svg>
                </div>
                <div class="min-w-0 flex-1 space-y-1.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-sm sm:text-base font-extrabold text-[#10141A] dark:text-white">
                            {{ __('Identifikasi & Standarisasi Material (ISM)') }}
                        </h3>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 dark:bg-white/[0.06] text-slate-600 dark:text-slate-300">
                            {{ __('Material Master SAP') }}
                        </span>
                    </div>
                    <p class="text-[13px] text-slate-600 dark:text-slate-300 leading-relaxed">
                        {{ __('Mengelola pembakuan kode material, spesifikasi teknis, dan katalogisasi master item SAP agar data transaksi di Perencanaan, Receiving, dan Pergudangan seragam tanpa duplikasi.') }}
                    </p>
                </div>
            </div>

            <!-- Vendor Management Card -->
            <div x-reveal="{ delay: 110 }" x-tilt="{ max: 5 }" class="lg:col-span-6 pkt-bento-card p-5 sm:p-6 flex flex-col sm:flex-row sm:items-start gap-4">
                <div class="w-11 h-11 rounded-2xl bg-[#F47920]/12 dark:bg-[#F47920]/20 text-[#F47920] dark:text-orange-300 inline-flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </div>
                <div class="min-w-0 flex-1 space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-sm sm:text-base font-extrabold text-[#10141A] dark:text-white">
                            {{ __('Vendor Management') }}
                        </h3>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 dark:bg-white/[0.06] text-slate-600 dark:text-slate-300">
                            {{ __('E-Procurement / ProcureX') }}
                        </span>
                    </div>
                    <p class="text-[13px] text-slate-600 dark:text-slate-300 leading-relaxed">
                        {{ __('Pendaftaran dan kualifikasi rekanan serta evaluasi kinerja vendor (VPR) dan survei kepuasan (CSI) terintegrasi.') }}
                    </p>
                    <div class="flex flex-wrap items-center gap-2 pt-0.5 text-xs">
                        <a href="mailto:vendormgm@pupukkaltim.com" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-100 dark:bg-white/[0.06] font-semibold text-[#0054A6] dark:text-[#93C5FD] hover:bg-[#0054A6]/12 transition-colors">
                            <span>vendormgm@pupukkaltim.com</span>
                        </a>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-100 dark:bg-white/[0.06] font-semibold text-slate-700 dark:text-slate-200 tabular-nums">
                            Call Center: 0811-5802-572
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 2. TATA KELOLA, ALUR BISNIS (1-PER-1 GEDUNG), STRUKTUR ORGANISASI & PEDOMAN KERJA -->
<section id="alur-kerja-ppp" data-scene-chapter="2" data-scene-title="{{ __('Alur Bisnis') }}" class="relative z-10 py-6 sm:py-8">
    <div
        x-data="{
            activePanel: 'alur',
            switchPanel(panel) {
                const section = document.getElementById('alur-kerja-ppp');
                const shouldAnchor = Boolean(
                    section &&
                    document.documentElement.classList.contains('immersive-active') &&
                    section.getBoundingClientRect().top < 40
                );
                this.activePanel = panel;
                this.$nextTick(() => {
                    if (shouldAnchor) {
                        const anchorTop = () => {
                            window.dispatchEvent(new CustomEvent('pkt-immersive:scroll-to', {
                                detail: { target: '#alur-kerja-ppp', immediate: true }
                            }));
                        };
                        anchorTop();
                        window.requestAnimationFrame(anchorTop);
                    }
                    window.dispatchEvent(new CustomEvent('pkt-immersive:refresh'));
                });
            }
        }"
        class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-5"
    >
        <!-- Sticky Top Header + Apple Segmented Switch -->
        <div x-reveal class="alpine-sticky-header alpine-section-banner pkt-bento-card p-5 sm:p-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <span class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-[0.14em] text-[#0054A6] dark:text-[#93C5FD]">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#F47920]"></span>
                    {{ __('Tata Kelola & Proses Bisnis') }}
                </span>
                <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight text-[#10141A] dark:text-white mt-1">
                    {{ __('Alur Kerja, Organisasi & Pedoman Dept. PP&P') }}
                </h2>
            </div>

            <!-- Apple Segmented Switch -->
            <div class="apple-segmented-track self-start lg:self-auto flex-wrap gap-1">
                <button
                    type="button"
                    @click="switchPanel('alur')"
                    :class="activePanel === 'alur' ? 'apple-segmented-item-active' : 'apple-segmented-item-inactive'"
                    class="apple-segmented-item cursor-pointer"
                >
                    {{ __('Alur Bisnis') }}
                </button>
                <button
                    type="button"
                    @click="switchPanel('organisasi')"
                    :class="activePanel === 'organisasi' ? 'apple-segmented-item-active' : 'apple-segmented-item-inactive'"
                    class="apple-segmented-item cursor-pointer"
                >
                    {{ __('Struktur Organisasi') }}
                </button>
                <button
                    type="button"
                    @click="switchPanel('pedoman')"
                    :class="activePanel === 'pedoman' ? 'apple-segmented-item-active' : 'apple-segmented-item-inactive'"
                    class="apple-segmented-item cursor-pointer"
                >
                    {{ __('Pedoman Kerja') }}
                </button>
            </div>
        </div>

        <!-- PANEL 1: 5 TAHAP ALUR BISNIS BERURUTAN 1-PER-1 GEDUNG -->
        <div x-show="activePanel === 'alur'" class="alpine-flow-stack">
            @foreach ($businessFlowStops as $idx => $flow)
                <div
                    data-alpine-stop="{{ $flow['stop'] }}"
                    data-stop-k="{{ $flow['k'] }}"
                    data-stop-t="{{ $flow['t'] }}"
                    data-stop-eyebrow="ALUR BISNIS · {{ $flow['num'] }}/05"
                    data-stop-word="TAHAP"
                    data-stop-num="{{ $flow['num'] }}"
                    data-stop-rail="{{ $flow['rail'] }}"
                    data-stop-stat="{{ $flow['stat'] }}"
                    data-stop-stat-label="{{ $flow['statLabel'] }}"
                    class="alpine-waypoint alpine-flow-item alpine-flow-item--{{ $flow['stop'] }} {{ $flow['side'] === 'right' ? 'alpine-waypoint-right' : 'alpine-waypoint-left' }}"
                >
                    <article x-reveal="{ delay: 40 }" class="alpine-dock-card alpine-flow-card pkt-bento-card relative overflow-hidden p-5 sm:p-6 flex flex-col justify-between gap-4">
                        <div class="alpine-light-accent pointer-events-none absolute inset-x-0 top-0 h-1 {{ $flow['dot'] }}"></div>

                        <div class="alpine-flow-intro space-y-3">
                            <div class="alpine-light-preview overflow-hidden rounded-xl border border-black/[0.06] dark:border-white/[0.08] aspect-[16/9]">
                                <img src="{{ asset('images/immersive/' . $flow['image']) }}" alt="{{ $flow['building'] }}" loading="lazy" class="w-full h-full object-cover">
                            </div>

                            <div class="flex items-center justify-between gap-2">
                                <span class="inline-flex items-center gap-2 text-xs font-extrabold uppercase tracking-[0.12em] {{ $flow['accent'] }}">
                                    <span class="w-2 h-2 rounded-full {{ $flow['dot'] }} shrink-0"></span>
                                    <span>{{ __('Tahap') }} {{ $idx + 1 }}/5 · {{ $flow['title'] }}</span>
                                </span>
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 dark:bg-white/[0.07] text-slate-600 dark:text-slate-300 tabular-nums">
                                    {{ $flow['statLabel'] }}
                                </span>
                            </div>

                            <div>
                                <h3 class="text-base sm:text-lg font-extrabold text-[#10141A] dark:text-white leading-snug">
                                    {{ $flow['building'] }}
                                </h3>
                                <p class="text-xs sm:text-[13px] text-slate-600 dark:text-slate-300 leading-relaxed mt-1">
                                    {{ $flow['summary'] }}
                                </p>
                            </div>
                        </div>

                        <div class="alpine-flow-steps space-y-2 pt-1">
                            @foreach ($flow['steps'] as $stepIdx => [$stepTitle, $stepDesc])
                                <div class="pkt-bento-tile px-3.5 py-2.5 flex items-start gap-2.5">
                                    <span class="w-5 h-5 rounded-full bg-slate-200/80 dark:bg-white/[0.08] text-[10px] font-extrabold text-[#10141A] dark:text-white inline-flex items-center justify-center shrink-0 mt-0.5 tabular-nums">
                                        {{ $stepIdx + 1 }}
                                    </span>
                                    <div class="min-w-0">
                                        <h4 class="text-xs font-bold text-[#10141A] dark:text-white leading-snug">{{ __($stepTitle) }}</h4>
                                        <p class="text-[11px] text-slate-600 dark:text-slate-300 leading-relaxed mt-0.5">{{ __($stepDesc) }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        @if ($flow['stop'] === 'flow-3')
                            @auth
                                <div class="alpine-flow-footer pt-3 border-t border-black/[0.06] dark:border-white/[0.08]">
                                    <a href="#alur-proses" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#F47920] hover:underline">
                                        <span>{{ __('Lihat Diagram Swimlane Detail Receiving (7 Unit & 16 Berkas)') }}</span>
                                        <span aria-hidden="true">&darr;</span>
                                    </a>
                                </div>
                            @endauth
                        @endif
                    </article>
                </div>
            @endforeach
        </div>

        <!-- PANEL 2: STRUKTUR ORGANISASI DINAMIS (BERBASIS JABATAN + DAPAT DIKELOLA DARI DASHBOARD) -->
        <div x-show="activePanel === 'organisasi'" x-cloak class="pkt-bento-card p-6 sm:p-8 space-y-5">
            <!-- VP Top Card -->
            <div class="pkt-bento-tile p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#0054A6] dark:text-[#93C5FD]">
                        {{ $org['compartment'] }}
                    </span>
                    <h3 class="text-base sm:text-lg font-extrabold text-[#10141A] dark:text-white mt-0.5">
                        {{ $org['department_title'] }}
                    </h3>
                    @if ($showOfficialNames && filled($org['vp_name']))
                        <p class="text-xs font-medium text-slate-600 dark:text-slate-300 mt-0.5">
                            {{ $org['vp_name'] }}
                        </p>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-2 self-start sm:self-center">
                    @if (filled($org['skd_number']))
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-[#0054A6]/10 dark:bg-[#83A2DB]/15 text-[#0054A6] dark:text-[#93C5FD]">
                            {{ $org['skd_number'] }}
                        </span>
                    @endif

                    @if ($canManageOrgStructure)
                        <a
                            href="{{ $manageOrgStructureUrl }}"
                            class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-semibold bg-white dark:bg-[#151B24] border border-black/[0.08] dark:border-white/[0.1] text-slate-700 dark:text-slate-200 hover:border-[#F47920]/45 hover:text-[#F47920] transition-colors"
                        >
                            <span>{{ __('Ubah Struktur') }}</span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                    @endif
                </div>
            </div>

            <!-- Susunan AVP Dinamis per 3 Unit -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @foreach ([
                    [
                        'key' => 'perencanaan',
                        'label' => __('Perencanaan'),
                        'dot' => 'bg-[#0054A6]',
                        'text' => 'text-[#0054A6] dark:text-[#93C5FD]',
                    ],
                    [
                        'key' => 'receiving',
                        'label' => __('Penerimaan (Receiving)'),
                        'dot' => 'bg-[#F47920]',
                        'text' => 'text-[#F47920]',
                    ],
                    [
                        'key' => 'pergudangan',
                        'label' => __('Pergudangan'),
                        'dot' => 'bg-emerald-600',
                        'text' => 'text-emerald-700 dark:text-emerald-300',
                    ],
                ] as $unitCol)
                    <div class="space-y-2.5">
                        <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-[0.1em] {{ $unitCol['text'] }} px-1">
                            <span class="w-2 h-2 rounded-full {{ $unitCol['dot'] }}"></span>
                            <span>{{ $unitCol['label'] }}</span>
                        </div>

                        @foreach ($org['units'][$unitCol['key']] ?? [] as $position)
                            <div class="pkt-bento-tile p-3.5 space-y-1">
                                <span class="block text-xs font-bold text-[#10141A] dark:text-white leading-snug">
                                    {{ $position['title'] }}
                                </span>
                                @if ($showOfficialNames && filled($position['official_name']))
                                    <span class="block text-xs font-semibold {{ $unitCol['text'] }}">
                                        {{ $position['official_name'] }}
                                    </span>
                                @endif
                                @if (filled($position['scope']))
                                    <span class="block text-[11px] text-slate-500 dark:text-slate-400 leading-relaxed">
                                        {{ $position['scope'] }}
                                    </span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>

            <!-- Fungsi Pendukung Departemen -->
            <div class="pt-4 border-t border-black/[0.06] dark:border-white/[0.08] flex flex-wrap items-center gap-2">
                <span class="text-xs font-bold text-slate-500 dark:text-slate-400 mr-1">{{ __('Fungsi Pendukung:') }}</span>
                @foreach ($org['support_roles'] ?? [] as $supportRole)
                    <span class="px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 dark:bg-white/[0.06] text-slate-700 dark:text-slate-200">
                        {{ $supportRole }}
                    </span>
                @endforeach
            </div>
        </div>

        <!-- PANEL 3: PEDOMAN KERJA / SOP RESMI (SK DIR 67/DIR/XII.24) -->
        <div x-show="activePanel === 'pedoman'" x-cloak class="pkt-bento-card p-6 sm:p-8 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300">
                    {{ __('Acuan prosedur kerja resmi Departemen Perencanaan, Penerimaan & Pergudangan.') }}
                </p>
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-[#F47920]/12 text-[#C95B0C] dark:text-orange-300">
                    SK DIR 67/DIR/XII.24
                </span>
            </div>

            <div class="overflow-x-auto rounded-2xl border border-black/[0.06] dark:border-white/[0.08]">
                <table class="w-full text-left border-collapse text-xs sm:text-[13px]">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-white/[0.04] border-b border-black/[0.06] dark:border-white/[0.08] text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            <th class="px-4 py-3">{{ __('Unit / Fungsi') }}</th>
                            <th class="px-4 py-3">{{ __('Nomor Pedoman') }}</th>
                            <th class="px-4 py-3">{{ __('Ruang Lingkup') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-black/[0.05] dark:divide-white/[0.06] text-slate-700 dark:text-slate-200">
                        <tr>
                            <td class="px-4 py-3 font-bold text-[#0054A6] dark:text-[#93C5FD] whitespace-nowrap">{{ __('Perencanaan') }}</td>
                            <td class="px-4 py-3 font-mono text-xs whitespace-nowrap">P-TEKNIK-02, P-TEKNIK-03, EX P-SMA-23, DRAFT</td>
                            <td class="px-4 py-3">{{ __('Pengadaan Barang & Jasa, ABC Analysis & Inventory, serta MR & MCR.') }}</td>
                        </tr>
                        <tr>
                            <td class="px-4 py-3 font-bold text-[#F47920] dark:text-orange-300 whitespace-nowrap">{{ __('Receiving') }}</td>
                            <td class="px-4 py-3 font-mono text-xs whitespace-nowrap">P-TEKNIK-08, P-TEKNIK-09</td>
                            <td class="px-4 py-3">{{ __('Penerimaan Non Raw Material (Sparepart & Jasa) dan Penerimaan Raw Material.') }}</td>
                        </tr>
                        <tr>
                            <td class="px-4 py-3 font-bold text-emerald-700 dark:text-emerald-300 whitespace-nowrap">{{ __('Pergudangan') }}</td>
                            <td class="px-4 py-3 font-mono text-xs whitespace-nowrap">PKT-TEKNIK-10, P-TEKNIK-23, P-TEKNIK-04/12, P-DAN-07</td>
                            <td class="px-4 py-3">{{ __('Pengeluaran Barang, Peminjaman Pihak Ketiga / Anper & PI, serta Refurbishment.') }}</td>
                        </tr>
                        <tr>
                            <td class="px-4 py-3 font-bold text-[#10141A] dark:text-white whitespace-nowrap">{{ __('Vendor Management') }}</td>
                            <td class="px-4 py-3 font-mono text-xs whitespace-nowrap">PKT-TEKNIK-16</td>
                            <td class="px-4 py-3">{{ __('Pendaftaran, Kualifikasi, dan Evaluasi Kinerja Rekanan (VPR & CSI).') }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
