<!-- 2. PUSAT LAYANAN, GERBANG 3 UNIT, ALUR BISNIS, STRUKTUR & PEDOMAN KERJA DEPT. PP&P -->
<section id="unit-ppp" class="relative z-10 py-16 px-5 md:px-12 lg:px-24">
    <div class="container mx-auto max-w-7xl space-y-14">
        {{-- A. Header & Gerbang 3 Unit Kerja Departemen PP&P --}}
        <div>
            <div class="text-center max-w-3xl mx-auto mb-10">
                <span class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-[#0054A6]/10 dark:bg-[#0054A6]/25 border border-[#0054A6]/20 text-[#0054A6] dark:text-sky-300 text-xs font-bold tracking-wider uppercase mb-3">
                    {{ __('Satu Pintu Layanan • Departemen PP&P') }}
                </span>
                <h2 class="text-2xl sm:text-3xl md:text-4xl font-extrabold text-slate-900 dark:text-white tracking-tight mb-3">
                    {{ __('Layanan Terpadu 3 Unit Departemen PP&P') }}
                </h2>
                <p class="text-sm sm:text-base text-slate-600 dark:text-slate-300">
                    {{ __('Akses layanan mandiri bagi unit kerja peminta dan rekanan vendor, serta pintu masuk portal kerja internal dengan satu akun terpusat.') }}
                </p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                {{-- Unit 01: Perencanaan --}}
                <div class="glass-panel p-6 sm:p-7 rounded-3xl border border-[#0054A6]/25 dark:border-sky-400/20 flex flex-col justify-between gap-5 relative overflow-hidden group hover:shadow-xl transition-all duration-300">
                    <div class="pointer-events-none absolute -top-12 -right-12 w-36 h-36 rounded-full bg-[#0054A6]/12 blur-2xl group-hover:scale-125 transition-transform duration-500"></div>
                    <div class="relative z-10 space-y-3.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider bg-[#0054A6]/10 text-[#0054A6] dark:text-sky-300 border border-[#0054A6]/20">
                                {{ __('Unit 01 • Perencanaan') }}
                            </span>
                            <span class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-300 bg-emerald-500/10 px-2.5 py-0.5 rounded-full">
                                {{ __('Non-SP Aktif') }}
                            </span>
                        </div>

                        <div class="pt-0.5">
                            {!! \App\Support\UnitBrandCatalog::renderBrandMark(\App\Support\UnitBrandCatalog::UNIT_PERENCANAAN, 'sm') !!}
                        </div>
                        <h3 class="sr-only">{{ __('Perencanaan') }}</h3>

                        <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                            {{ __('Perencanaan Non-Sparepart & Jasa (evaluasi stok 6 komoditas & ROP, Pusat PR & OE, monitoring MR/SR & PR-U PI, Klarifikasi User) serta Perencanaan Sparepart.') }}
                        </p>

                        <div class="flex flex-wrap gap-1.5 pt-1">
                            <span class="px-2.5 py-1 rounded-lg text-[10.5px] font-semibold bg-slate-100 dark:bg-white/[0.06] text-slate-600 dark:text-slate-300">Perencanaan Sparepart</span>
                            <span class="px-2.5 py-1 rounded-lg text-[10.5px] font-semibold bg-[#0054A6]/10 dark:bg-sky-500/15 text-[#0054A6] dark:text-sky-300">Perencanaan Non-SP &amp; Jasa</span>
                        </div>

                        <div class="text-[11px] text-slate-500 dark:text-slate-400 font-mono">
                            SOP: P-TEKNIK-02 &middot; P-TEKNIK-03 &middot; EX P-SMA-23
                        </div>
                    </div>

                    <div class="relative z-10 flex flex-col gap-2 pt-3 border-t border-slate-200/70 dark:border-white/10">
                        <a href="{{ route('frontend.planning.clarifications') }}"
                            class="inline-flex items-center justify-between px-4 py-2.5 rounded-xl bg-slate-900/5 dark:bg-white/5 hover:bg-[#0054A6] text-slate-800 dark:text-white hover:text-white text-xs font-bold transition-colors">
                            <span>{{ __('Klarifikasi User Departemen') }}</span>
                            <span>&rarr;</span>
                        </a>
                        <a href="{{ url('/perencanaan-non-sp') }}"
                            class="inline-flex items-center justify-between px-4 py-2.5 rounded-xl border border-slate-200 dark:border-white/10 hover:border-[#0054A6] text-slate-700 dark:text-slate-200 text-xs font-semibold transition-colors">
                            <span>{{ __('Portal Internal Non-SP & Jasa') }}</span>
                            <span>&rarr;</span>
                        </a>
                    </div>
                </div>

                {{-- Unit 02: Penerimaan (Receiving) --}}
                <div class="glass-panel p-6 sm:p-7 rounded-3xl border border-[#F47920]/35 dark:border-[#F47920]/25 flex flex-col justify-between gap-5 relative overflow-hidden group hover:shadow-xl transition-all duration-300">
                    <div class="pointer-events-none absolute -top-12 -right-12 w-36 h-36 rounded-full bg-[#F47920]/14 blur-2xl group-hover:scale-125 transition-transform duration-500"></div>
                    <div class="relative z-10 space-y-3.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider bg-[#F47920]/10 text-[#F47920] border border-[#F47920]/25">
                                {{ __('Unit 02 • Penerimaan') }}
                            </span>
                            <span class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-300 bg-emerald-500/10 px-2.5 py-0.5 rounded-full">
                                {{ __('Aktif Penuh') }}
                            </span>
                        </div>

                        <div class="pt-0.5">
                            {!! \App\Support\UnitBrandCatalog::renderBrandMark(\App\Support\UnitBrandCatalog::UNIT_RECEIVING, 'sm') !!}
                        </div>
                        <h3 class="sr-only">{{ __('Penerimaan (Receiving)') }}</h3>

                        <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                            {{ __('Penerimaan fisik barang sesuai PO, koordinasi QC (ISTEK 2 / Lab COA & PPE), penerbitan GRS/RDTV, pelacakan PO vendor mandiri, Invoicing Barang (Mitraku), serta Service Acceptance (SA) Jasa.') }}
                        </p>

                        <div class="flex flex-wrap gap-1.5 pt-1">
                            <span class="px-2.5 py-1 rounded-lg text-[10.5px] font-semibold bg-[#F47920]/10 text-[#F47920] dark:text-orange-300">Penerimaan Barang</span>
                            <span class="px-2.5 py-1 rounded-lg text-[10.5px] font-semibold bg-slate-100 dark:bg-white/[0.06] text-slate-600 dark:text-slate-300">Invoicing Barang</span>
                            <span class="px-2.5 py-1 rounded-lg text-[10.5px] font-semibold bg-slate-100 dark:bg-white/[0.06] text-slate-600 dark:text-slate-300">SA Jasa</span>
                        </div>

                        <div class="text-[11px] text-slate-500 dark:text-slate-400 font-mono">
                            SOP: P-TEKNIK-08 &middot; P-TEKNIK-09
                        </div>
                    </div>

                    <div class="relative z-10 flex flex-col gap-2 pt-3 border-t border-slate-200/70 dark:border-white/10">
                        <div class="grid grid-cols-2 gap-2">
                            <a href="{{ route('frontend.vendor.tracking') }}" wire:navigate
                                class="inline-flex items-center justify-center px-3 py-2.5 rounded-xl bg-slate-900/5 dark:bg-white/5 hover:bg-[#F47920] text-slate-800 dark:text-white hover:text-white text-xs font-bold transition-colors text-center">
                                {{ __('Lacak PO Vendor') }}
                            </a>
                            <a href="{{ route('frontend.mir.create') }}" wire:navigate
                                class="inline-flex items-center justify-center px-3 py-2.5 rounded-xl bg-slate-900/5 dark:bg-white/5 hover:bg-[#F47920] text-slate-800 dark:text-white hover:text-white text-xs font-bold transition-colors text-center">
                                {{ __('Pengambilan Barang (MIR)') }}
                            </a>
                        </div>
                        <a href="{{ url('/receiving') }}"
                            class="inline-flex items-center justify-between px-4 py-2.5 rounded-xl border border-slate-200 dark:border-white/10 hover:border-[#F47920] text-slate-700 dark:text-slate-200 text-xs font-semibold transition-colors">
                            <span>{{ __('Portal Internal Receiving') }}</span>
                            <span>&rarr;</span>
                        </a>
                    </div>
                </div>

                {{-- Unit 03: Pergudangan --}}
                <div class="glass-panel p-6 sm:p-7 rounded-3xl border border-emerald-500/25 dark:border-emerald-400/20 flex flex-col justify-between gap-5 relative overflow-hidden group hover:shadow-xl transition-all duration-300">
                    <div class="pointer-events-none absolute -top-12 -right-12 w-36 h-36 rounded-full bg-emerald-500/12 blur-2xl group-hover:scale-125 transition-transform duration-500"></div>
                    <div class="relative z-10 space-y-3.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 border border-emerald-500/20">
                                {{ __('Unit 03 • Pergudangan') }}
                            </span>
                            <span class="text-[11px] font-semibold text-slate-600 dark:text-slate-300 bg-slate-200/70 dark:bg-white/10 px-2.5 py-0.5 rounded-full">
                                {{ __('Katalog & Transmittal') }}
                            </span>
                        </div>

                        <div class="pt-0.5">
                            {!! \App\Support\UnitBrandCatalog::renderBrandMark(\App\Support\UnitBrandCatalog::UNIT_PERGUDANGAN, 'sm') !!}
                        </div>
                        <h3 class="sr-only">{{ __('Pergudangan') }}</h3>

                        <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                            {{ __('Penerimaan & penempatan material lolos QC/GRS ke gudang penyimpanan, pembaruan stok SAP, pelayanan reservasi & Good Issued (GI) ke user, serta peminjaman material antar Anper/PI.') }}
                        </p>

                        <div class="flex flex-wrap gap-1.5 pt-1">
                            <span class="px-2.5 py-1 rounded-lg text-[10.5px] font-semibold bg-emerald-500/10 text-emerald-700 dark:text-emerald-300">Gudang Sparepart</span>
                            <span class="px-2.5 py-1 rounded-lg text-[10.5px] font-semibold bg-slate-100 dark:bg-white/[0.06] text-slate-600 dark:text-slate-300">Gudang Bahan Baku &amp; Penolong</span>
                        </div>

                        <div class="text-[11px] text-slate-500 dark:text-slate-400 font-mono">
                            SOP: PKT-TEKNIK-10 &middot; P-TEKNIK-23 &middot; P-DAN-07
                        </div>
                    </div>

                    <div class="relative z-10 flex flex-col gap-2 pt-3 border-t border-slate-200/70 dark:border-white/10">
                        <a href="{{ route('frontend.list-material') }}" wire:navigate
                            class="inline-flex items-center justify-between px-4 py-2.5 rounded-xl bg-slate-900/5 dark:bg-white/5 hover:bg-emerald-600 text-slate-800 dark:text-white hover:text-white text-xs font-bold transition-colors">
                            <span>{{ __('Daftar PD & Non-Stock') }}</span>
                            <span>&rarr;</span>
                        </a>
                        <span class="px-4 py-2 rounded-xl border border-dashed border-slate-300 dark:border-white/15 text-[11px] font-medium text-slate-500 dark:text-slate-400">
                            {{ __('Portal Reservasi & Gudang — Tahap Pengembangan Berikutnya') }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        {{-- B. Rantai Proses Bisnis End-to-End Manajemen Logistik PKT (Slide 8) --}}
        <div class="glass-panel rounded-3xl border border-black/[0.06] dark:border-white/10 p-6 sm:p-7">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-5">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#0054A6] dark:text-sky-300">
                        {{ __('Proses Bisnis Manajemen Logistik PKT') }}
                    </span>
                    <h3 class="text-lg sm:text-xl font-extrabold text-slate-900 dark:text-white tracking-tight">
                        {{ __('Rantai Kerja Terintegrasi: Planning to Storage & Pembayaran') }}
                    </h3>
                </div>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold bg-[#F47920]/10 text-[#F47920] border border-[#F47920]/20 shrink-0 self-start sm:self-center">
                    {{ __('Lintas Unit PP&P • Pengadaan • Inspeksi • Keuangan') }}
                </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <div class="rounded-2xl p-4 bg-[#0054A6]/[0.06] dark:bg-[#0054A6]/15 border border-[#0054A6]/20">
                    <div class="text-[10px] font-extrabold uppercase tracking-wider text-[#0054A6] dark:text-sky-300">Tahap 01 &bull; Perencanaan</div>
                    <div class="mt-1 text-sm font-bold text-slate-900 dark:text-white">Purchase Requisition</div>
                    <p class="mt-1 text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                        MR/SR User &rarr; Reorder Level Report, Review Spesifikasi, Kalkulasi OE/Qty/ETA &rarr; Terbit PR.
                    </p>
                </div>

                <div class="rounded-2xl p-4 bg-amber-500/[0.07] dark:bg-amber-500/10 border border-amber-500/20">
                    <div class="text-[10px] font-extrabold uppercase tracking-wider text-amber-700 dark:text-amber-300">Tahap 02 &bull; Pengadaan</div>
                    <div class="mt-1 text-sm font-bold text-slate-900 dark:text-white">Tender, PO &amp; Expediting</div>
                    <p class="mt-1 text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                        Proses Tender PKT / PI &rarr; Penerbitan Purchase Order (PO) &rarr; Eksekusi Jasa / Pengiriman Barang.
                    </p>
                </div>

                <div class="rounded-2xl p-4 bg-[#F47920]/[0.07] dark:bg-[#F47920]/12 border border-[#F47920]/25">
                    <div class="text-[10px] font-extrabold uppercase tracking-wider text-[#F47920] dark:text-orange-300">Tahap 03 &bull; Receiving</div>
                    <div class="mt-1 text-sm font-bold text-slate-900 dark:text-white">Penerimaan &amp; QC / GRS</div>
                    <p class="mt-1 text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                        Goods Receipt (103) &rarr; Uji QC ISTEK 2 / Lab &amp; PPE &rarr; Terbit GRS (105) atau RDTV.
                    </p>
                </div>

                <div class="rounded-2xl p-4 bg-emerald-500/[0.07] dark:bg-emerald-500/12 border border-emerald-500/25">
                    <div class="text-[10px] font-extrabold uppercase tracking-wider text-emerald-700 dark:text-emerald-300">Tahap 04 &bull; Pergudangan</div>
                    <div class="mt-1 text-sm font-bold text-slate-900 dark:text-white">Penyimpanan &amp; Pengeluaran</div>
                    <p class="mt-1 text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                        Input &amp; Update Stok SAP &rarr; Penempatan Gudang &rarr; Reservasi, Good Issued &amp; Penyerahan Material.
                    </p>
                </div>

                <div class="rounded-2xl p-4 bg-slate-100/90 dark:bg-white/[0.04] border border-black/[0.06] dark:border-white/10">
                    <div class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500 dark:text-slate-400">Tahap 05 &bull; Tagihan &amp; Evaluasi</div>
                    <div class="mt-1 text-sm font-bold text-slate-900 dark:text-white">Invoice, SA &amp; VPR</div>
                    <p class="mt-1 text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                        Invoicing Barang / Service Acceptance &rarr; Pembayaran Keuangan &rarr; Evaluasi Kinerja Rekanan (VPR).
                    </p>
                </div>
            </div>
        </div>

        {{-- C. Ringkasan Alur Proses Bisnis Interaktif 3 Unit & Fungsi Pendukung (Slides 9–16) --}}
        <div id="proses-ppnp" x-data="{ unitTab: 'perencanaan' }" class="glass-panel rounded-3xl border border-black/[0.06] dark:border-white/10 p-6 sm:p-8 space-y-6">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#F47920]">
                        {{ __('Proses Bisnis Dept. PP&P • Maret 2026') }}
                    </span>
                    <h3 class="text-xl sm:text-2xl font-extrabold text-slate-900 dark:text-white tracking-tight">
                        {{ __('Rincian Alur Kerja per Unit & Fungsi Pendukung') }}
                    </h3>
                </div>

                <div class="flex flex-wrap gap-1.5 p-1 rounded-2xl bg-slate-100/90 dark:bg-white/[0.05] border border-black/[0.05] dark:border-white/10">
                    <button type="button" @click="unitTab = 'perencanaan'"
                        :class="unitTab === 'perencanaan' ? 'bg-[#0054A6] text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white'"
                        class="px-3.5 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer">
                        01. Perencanaan
                    </button>
                    <button type="button" @click="unitTab = 'receiving'"
                        :class="unitTab === 'receiving' ? 'bg-[#F47920] text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white'"
                        class="px-3.5 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer">
                        02. Receiving
                    </button>
                    <button type="button" @click="unitTab = 'pergudangan'"
                        :class="unitTab === 'pergudangan' ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white'"
                        class="px-3.5 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer">
                        03. Pergudangan
                    </button>
                    <button type="button" @click="unitTab = 'pendukung'"
                        :class="unitTab === 'pendukung' ? 'bg-slate-800 dark:bg-white text-white dark:text-slate-900 shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white'"
                        class="px-3.5 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer">
                        ISM &amp; Vendor Management
                    </button>
                </div>
            </div>

            {{-- Tab 1: Perencanaan (Slides 9-12) --}}
            <div x-show="unitTab === 'perencanaan'" x-transition.opacity class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-5 gap-3">
                    <div class="rounded-2xl p-4 bg-white/80 dark:bg-white/[0.03] border border-black/[0.06] dark:border-white/10">
                        <span class="text-[10px] font-extrabold text-[#0054A6] dark:text-sky-300 uppercase">Langkah 1</span>
                        <h4 class="text-sm font-bold text-slate-900 dark:text-white mt-1">Penerimaan Kebutuhan</h4>
                        <p class="text-xs text-slate-600 dark:text-slate-300 mt-1 leading-relaxed">Masukan dari MR/SR User, Material Code Request (MCR), Surat, atau Material Management Meeting.</p>
                    </div>
                    <div class="rounded-2xl p-4 bg-white/80 dark:bg-white/[0.03] border border-black/[0.06] dark:border-white/10">
                        <span class="text-[10px] font-extrabold text-[#0054A6] dark:text-sky-300 uppercase">Langkah 2</span>
                        <h4 class="text-sm font-bold text-slate-900 dark:text-white mt-1">Evaluasi Stok &amp; HPS/OE</h4>
                        <p class="text-xs text-slate-600 dark:text-slate-300 mt-1 leading-relaxed">Evaluasi kelengkapan dokumen, spesifikasi, level stok (BOH/BOO/ROP), ketersediaan anggaran, dan penyusunan HPS/OE.</p>
                    </div>
                    <div class="rounded-2xl p-4 bg-white/80 dark:bg-white/[0.03] border border-black/[0.06] dark:border-white/10">
                        <span class="text-[10px] font-extrabold text-[#0054A6] dark:text-sky-300 uppercase">Langkah 3</span>
                        <h4 class="text-sm font-bold text-slate-900 dark:text-white mt-1">Evaluasi Scope of Supply</h4>
                        <p class="text-xs text-slate-600 dark:text-slate-300 mt-1 leading-relaxed">Penentuan jalur <strong>Desentralisasi PKT</strong> atau <strong>Sentralisasi Pupuk Indonesia (PI)</strong> untuk barang Stock, Non-Stock, dan Jasa.</p>
                    </div>
                    <div class="rounded-2xl p-4 bg-white/80 dark:bg-white/[0.03] border border-black/[0.06] dark:border-white/10">
                        <span class="text-[10px] font-extrabold text-[#0054A6] dark:text-sky-300 uppercase">Langkah 4</span>
                        <h4 class="text-sm font-bold text-slate-900 dark:text-white mt-1">Penerbitan &amp; Rilis PR</h4>
                        <p class="text-xs text-slate-600 dark:text-slate-300 mt-1 leading-relaxed">Review 4 titik (Spek, OE, Teks PR, TKDN &gt; Rp1M), persetujuan AVP/VP, rilis SAP, dan distribusi ke Pengadaan.</p>
                    </div>
                    <div class="rounded-2xl p-4 bg-white/80 dark:bg-white/[0.03] border border-black/[0.06] dark:border-white/10">
                        <span class="text-[10px] font-extrabold text-[#0054A6] dark:text-sky-300 uppercase">Langkah 5</span>
                        <h4 class="text-sm font-bold text-slate-900 dark:text-white mt-1">Klarifikasi Teknis/Komersil</h4>
                        <p class="text-xs text-slate-600 dark:text-slate-300 mt-1 leading-relaxed">Koordinasi klarifikasi antara Pengadaan, User Departemen, dan Reviewer hingga revisi PR/HPS bila diperlukan.</p>
                    </div>
                </div>
                <div class="rounded-2xl px-4 py-3 bg-[#0054A6]/[0.07] dark:bg-[#0054A6]/20 border border-[#0054A6]/20 flex flex-wrap items-center justify-between gap-3 text-xs text-slate-700 dark:text-slate-200">
                    <span><strong>Sentralisasi Pupuk Indonesia (PI):</strong> Mencakup proses Procure-to-Pay Barang Stock, Non-Stock, dan Jasa dengan konfirmasi komitmen pengadaan Anper maks. 1 hari kerja.</span>
                    <a href="{{ url('/perencanaan-non-sp') }}" class="font-bold text-[#0054A6] dark:text-sky-300 hover:underline shrink-0">Buka Portal Perencanaan Non-SP &rarr;</a>
                </div>
            </div>

            {{-- Tab 2: Receiving (Slide 13) --}}
            <div x-show="unitTab === 'receiving'" x-cloak style="display: none;" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="rounded-2xl p-4 bg-white/80 dark:bg-white/[0.03] border border-[#F47920]/25">
                        <span class="text-[10px] font-extrabold text-[#F47920] uppercase">Pilar 1 &bull; Barang &amp; Mutu</span>
                        <h4 class="text-sm font-bold text-slate-900 dark:text-white mt-1">Penerimaan Fisik, QC, GRS &amp; RDTV</h4>
                        <p class="text-xs text-slate-600 dark:text-slate-300 mt-1 leading-relaxed">Pemeriksaan kesesuaian PO &amp; lampiran vendor, uji QC Sparepart (ISTEK 2) atau Uji Lab COA &amp; PPE (Chemical/Bahan Baku), penerbitan GRS ke Gudang atau RDTV penolakan.</p>
                    </div>
                    <div class="rounded-2xl p-4 bg-white/80 dark:bg-white/[0.03] border border-[#0054A6]/25">
                        <span class="text-[10px] font-extrabold text-[#0054A6] dark:text-sky-300 uppercase">Pilar 2 &bull; Tagihan Material</span>
                        <h4 class="text-sm font-bold text-slate-900 dark:text-white mt-1">Invoicing Barang (16 Berkas &amp; Mitraku)</h4>
                        <p class="text-xs text-slate-600 dark:text-slate-300 mt-1 leading-relaxed">Penyampaian GRS ke penyedia, verifikasi 16 kelengkapan berkas penagihan sebelum tanggal 20, input &amp; approval Mitraku hingga pembayaran di Keuangan PKT.</p>
                    </div>
                    <div class="rounded-2xl p-4 bg-white/80 dark:bg-white/[0.03] border border-teal-500/25">
                        <span class="text-[10px] font-extrabold text-teal-700 dark:text-teal-300 uppercase">Pilar 3 &bull; Pekerjaan Jasa</span>
                        <h4 class="text-sm font-bold text-slate-900 dark:text-white mt-1">Penerimaan &amp; Service Acceptance (SA)</h4>
                        <p class="text-xs text-slate-600 dark:text-slate-300 mt-1 leading-relaxed">Verifikasi berkas jasa (BAPP, SIK, BATE, Order Kerja, Invoice) dan input SAP hingga terbit Service Acceptance (SA).</p>
                    </div>
                </div>
                <div class="rounded-2xl px-4 py-3 bg-[#F47920]/[0.08] border border-[#F47920]/25 flex flex-wrap items-center justify-between gap-3 text-xs text-slate-700 dark:text-slate-200">
                    <span>Seluruh flowchart interaktif 7-swimlane, alur klarifikasi RDTV, dan checklist 16 berkas penagihan Receiving tersedia lengkap di bawah.</span>
                    <div class="flex items-center gap-3 shrink-0">
                        <a href="{{ route('frontend.vendor.tracking') }}" wire:navigate class="font-bold text-[#F47920] hover:underline">Lacak PO Vendor &rarr;</a>
                        @auth
                            <a href="#alur-proses" class="font-bold text-[#0054A6] dark:text-sky-300 hover:underline">Lihat Flowchart Lengkap &darr;</a>
                        @endauth
                    </div>
                </div>
            </div>

            {{-- Tab 3: Pergudangan (Slide 14) --}}
            <div x-show="unitTab === 'pergudangan'" x-cloak style="display: none;" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="rounded-2xl p-4 bg-white/80 dark:bg-white/[0.03] border border-[#F47920]/25">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#F47920]/12 text-[#F47920]">Alur 1 &bull; Penerimaan Barang</span>
                    <h4 class="text-sm font-bold text-slate-900 dark:text-white mt-2">Serah Terima Receiving &rarr; Gudang</h4>
                    <ol class="mt-2 space-y-1 text-xs text-slate-600 dark:text-slate-300 list-decimal list-inside leading-relaxed">
                        <li>Material masuk dari Receiving beserta pemeriksaan kelengkapan dokumen.</li>
                        <li>Input sistem SAP &amp; pembaruan stok sistem secara akurat.</li>
                        <li>Penempatan fisik material di rak/lokasi gudang penyimpanan.</li>
                    </ol>
                </div>

                <div class="rounded-2xl p-4 bg-white/80 dark:bg-white/[0.03] border border-emerald-500/25">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/12 text-emerald-700 dark:text-emerald-300">Alur 2 &bull; Gudang ke User</span>
                    <h4 class="text-sm font-bold text-slate-900 dark:text-white mt-2">Reservasi &amp; Pengeluaran Material</h4>
                    <ol class="mt-2 space-y-1 text-xs text-slate-600 dark:text-slate-300 list-decimal list-inside leading-relaxed">
                        <li>User mengajukan permintaan material dan membuat nomor Reservasi.</li>
                        <li>Gudang menerima permintaan reservasi &amp; memproses Good Issued di SAP.</li>
                        <li>Pengambilan dan penyerahan fisik material kepada unit kerja peminta.</li>
                    </ol>
                </div>

                <div class="rounded-2xl p-4 bg-white/80 dark:bg-white/[0.03] border border-[#0054A6]/25">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#0054A6]/12 text-[#0054A6] dark:text-sky-300">Alur 3 &bull; Gudang ke Anper / PI</span>
                    <h4 class="text-sm font-bold text-slate-900 dark:text-white mt-2">Peminjaman Material Antar Anak Perusahaan</h4>
                    <ol class="mt-2 space-y-1 text-xs text-slate-600 dark:text-slate-300 list-decimal list-inside leading-relaxed">
                        <li>Anper / PI mengajukan permohonan peminjaman material (P-TEKNIK-12 / P-TEKNIK-04).</li>
                        <li>Gudang memeriksa ketersediaan stok aktual pada sistem.</li>
                        <li>Jika tersedia dilakukan pengambilan &amp; penyerahan; jika tidak tersedia diterbitkan surat balasan.</li>
                    </ol>
                </div>
            </div>

            {{-- Tab 4: ISM & Vendor Management (Slides 15-16) --}}
            <div x-show="unitTab === 'pendukung'" x-cloak style="display: none;" class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                <div class="rounded-2xl p-5 bg-white/80 dark:bg-white/[0.03] border border-[#0054A6]/25 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#0054A6] dark:text-sky-300">Fungsi Pendukung 01</span>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#0054A6]/10 text-[#0054A6] dark:text-sky-300">ISM</span>
                    </div>
                    <h4 class="text-base font-extrabold text-slate-900 dark:text-white">Identifikasi &amp; Standarisasi Material</h4>
                    <ul class="space-y-1.5 text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                        <li>&bull; <strong>Permintaan Item Baru (MCR):</strong> Kataloging material hingga penerbitan Material Code bersama Pupuk Indonesia.</li>
                        <li>&bull; <strong>Identifikasi Material (PIM) &amp; Duplikasi:</strong> Verifikasi master data, konsolidasi fisik &amp; kode material, serta penghapusan kode tidak terpakai.</li>
                        <li>&bull; <strong>Evaluasi Spesifikasi Draft PR:</strong> Revisi spesifikasi master data dan klarifikasi teknis hasil tender barang stock.</li>
                        <li>&bull; <strong>Evaluasi Strategi Material:</strong> Pembahasan Stock Holding Policy dan penentuan MRP Type.</li>
                    </ul>
                </div>

                <div class="rounded-2xl p-5 bg-white/80 dark:bg-white/[0.03] border border-[#F47920]/25 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#F47920]">Fungsi Pendukung 02</span>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#F47920]/10 text-[#F47920]">PKT-TEKNIK-16</span>
                    </div>
                    <h4 class="text-base font-extrabold text-slate-900 dark:text-white">Vendor Management</h4>
                    <ul class="space-y-1.5 text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                        <li>&bull; Verifikasi pendaftaran rekanan baru, pembaruan data, &amp; migrasi E-Procurement ke ProcureX.</li>
                        <li>&bull; Pengelolaan data rekanan, fasilitasi presentasi/pengenalan produk ke user, dan <em>Due Diligence</em> Bahan Baku, Batubara, Jasa &amp; Sparepart.</li>
                        <li>&bull; Evaluasi Penilaian Rekanan (VPR) via SAP/ProcureX, Coaching rekanan, Survei CSI, Vendor Gathering, dan Compliance.</li>
                    </ul>
                    <div class="pt-2 border-t border-black/[0.05] dark:border-white/10 flex flex-wrap items-center gap-3 text-[11px] font-semibold text-slate-700 dark:text-slate-200">
                        <span>Email: <a href="mailto:vendormgm@pupukkaltim.com" class="text-[#0054A6] dark:text-sky-300 hover:underline">vendormgm@pupukkaltim.com</a></span>
                        <span>&bull;</span>
                        <span>Call Center: <strong>0811-5802-572</strong></span>
                    </div>
                </div>
            </div>
        </div>

        {{-- D. Struktur Organisasi (SKD No. 55/DIR/X.24) & Pedoman Kerja Dept. PP&P (Slides 4 & 6) --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            {{-- Struktur Organisasi (7 cols) --}}
            <div class="lg:col-span-7 glass-panel rounded-3xl border border-black/[0.06] dark:border-white/10 p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="text-[10.5px] font-bold uppercase tracking-wider text-[#0054A6] dark:text-sky-300">SKD No. 55/DIR/X.24</span>
                        <h3 class="text-lg font-extrabold text-slate-900 dark:text-white">Struktur Organisasi Departemen PP&amp;P</h3>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-[10.5px] font-bold bg-slate-100 dark:bg-white/10 text-slate-600 dark:text-slate-300">
                        Kompartemen Manajemen Logistik
                    </span>
                </div>

                <div class="rounded-2xl p-3.5 bg-gradient-to-r from-[#0054A6] to-[#0B67C2] text-white flex flex-wrap items-center justify-between gap-2 shadow-sm">
                    <div>
                        <div class="text-[10px] uppercase tracking-wider text-sky-200 font-bold">Pimpinan Departemen</div>
                        <div class="text-sm font-extrabold">VP Perencanaan, Penerimaan &amp; Pergudangan</div>
                    </div>
                    <span class="px-3 py-1 rounded-full bg-white/15 text-xs font-bold">5 Bagian AVP + 4 Fungsi Pendukung</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                    <div class="rounded-2xl p-3 bg-white/80 dark:bg-white/[0.03] border border-[#0054A6]/20">
                        <div class="text-[10px] font-bold uppercase text-[#0054A6] dark:text-sky-300">Perencanaan</div>
                        <div class="text-xs font-bold text-slate-900 dark:text-white mt-0.5">AVP Perencanaan Spareparts</div>
                    </div>
                    <div class="rounded-2xl p-3 bg-white/80 dark:bg-white/[0.03] border border-[#0054A6]/20">
                        <div class="text-[10px] font-bold uppercase text-[#0054A6] dark:text-sky-300">Perencanaan</div>
                        <div class="text-xs font-bold text-slate-900 dark:text-white mt-0.5">AVP Perencanaan Non Spareparts &amp; Jasa</div>
                    </div>
                    <div class="rounded-2xl p-3 bg-white/80 dark:bg-white/[0.03] border border-[#F47920]/25">
                        <div class="text-[10px] font-bold uppercase text-[#F47920]">Penerimaan</div>
                        <div class="text-xs font-bold text-slate-900 dark:text-white mt-0.5">AVP Receiving</div>
                    </div>
                    <div class="rounded-2xl p-3 bg-white/80 dark:bg-white/[0.03] border border-emerald-500/25">
                        <div class="text-[10px] font-bold uppercase text-emerald-700 dark:text-emerald-300">Pergudangan</div>
                        <div class="text-xs font-bold text-slate-900 dark:text-white mt-0.5">AVP Pergudangan Spareparts</div>
                    </div>
                    <div class="rounded-2xl p-3 bg-white/80 dark:bg-white/[0.03] border border-emerald-500/25">
                        <div class="text-[10px] font-bold uppercase text-emerald-700 dark:text-emerald-300">Pergudangan</div>
                        <div class="text-xs font-bold text-slate-900 dark:text-white mt-0.5">AVP Pergudangan Bahan Baku &amp; Penolong</div>
                    </div>
                    <div class="rounded-2xl p-3 bg-slate-50 dark:bg-white/[0.03] border border-black/[0.06] dark:border-white/10">
                        <div class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">Pendukung VP</div>
                        <div class="text-xs font-semibold text-slate-700 dark:text-slate-200 mt-0.5">Sekretaris, Administrasi, ISM &amp; Vendor Management</div>
                    </div>
                </div>
            </div>

            {{-- Pedoman Kerja (5 cols) --}}
            <div class="lg:col-span-5 glass-panel rounded-3xl border border-black/[0.06] dark:border-white/10 p-6 space-y-4">
                <div>
                    <span class="text-[10.5px] font-bold uppercase tracking-wider text-[#F47920]">SK DIR 67/DIR/XII.24</span>
                    <h3 class="text-lg font-extrabold text-slate-900 dark:text-white">Pedoman Kerja Dept. PP&amp;P</h3>
                </div>

                <div class="space-y-2.5 text-xs">
                    <div class="rounded-xl p-3 bg-white/80 dark:bg-white/[0.03] border border-black/[0.05] dark:border-white/10">
                        <div class="font-bold text-[#0054A6] dark:text-sky-300 mb-1">Perencanaan &amp; Inventori</div>
                        <p class="text-slate-600 dark:text-slate-300 leading-relaxed">
                            <span class="font-mono font-semibold">P-TEKNIK-02</span> (Pengadaan Barang) &middot;
                            <span class="font-mono font-semibold">P-TEKNIK-03</span> (Pengadaan Jasa) &middot;
                            <span class="font-mono font-semibold">EX P-SMA-23</span> (ABC Analysis &amp; Inventory) &middot;
                            <span class="font-mono font-semibold">DRAFT</span> (MR &amp; MCR)
                        </p>
                    </div>
                    <div class="rounded-xl p-3 bg-white/80 dark:bg-white/[0.03] border border-black/[0.05] dark:border-white/10">
                        <div class="font-bold text-[#F47920] mb-1">Penerimaan (Receiving)</div>
                        <p class="text-slate-600 dark:text-slate-300 leading-relaxed">
                            <span class="font-mono font-semibold">P-TEKNIK-08</span> (Penerimaan Non Raw Material) &middot;
                            <span class="font-mono font-semibold">P-TEKNIK-09</span> (Penerimaan Raw Material)
                        </p>
                    </div>
                    <div class="rounded-xl p-3 bg-white/80 dark:bg-white/[0.03] border border-black/[0.05] dark:border-white/10">
                        <div class="font-bold text-emerald-700 dark:text-emerald-300 mb-1">Pergudangan &amp; Rekanan</div>
                        <p class="text-slate-600 dark:text-slate-300 leading-relaxed">
                            <span class="font-mono font-semibold">PKT-TEKNIK-10</span> &amp; <span class="font-mono font-semibold">P-TEKNIK-23</span> (Pengeluaran Barang) &middot;
                            <span class="font-mono font-semibold">P-TEKNIK-04 / 12</span> (Peminjaman Pihak Ketiga) &middot;
                            <span class="font-mono font-semibold">P-DAN-07</span> (Refurbishment) &middot;
                            <span class="font-mono font-semibold">PKT-TEKNIK-16</span> (Evaluasi Rekanan)
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
