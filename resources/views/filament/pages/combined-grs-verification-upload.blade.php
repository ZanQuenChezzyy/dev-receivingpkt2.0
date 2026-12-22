@php
    $config = $this->getPageConfig();
    $uploaderName = auth()->user()?->name;
@endphp

<x-filament-panels::page>
    <style>
        .combined-dropzone {
            border-color: rgba(15, 23, 42, 0.14);
            background-color: rgba(248, 250, 252, 0.85);
        }
        .combined-dropzone:hover {
            border-color: rgba(244, 121, 32, 0.55);
            background-color: rgba(244, 121, 32, 0.04);
        }
        html.dark .combined-dropzone,
        .dark .combined-dropzone {
            border-color: rgba(255, 255, 255, 0.12);
            background-color: rgba(255, 255, 255, 0.025);
        }
        html.dark .combined-dropzone:hover,
        .dark .combined-dropzone:hover {
            border-color: rgba(244, 121, 32, 0.6);
            background-color: rgba(244, 121, 32, 0.07);
        }
        .combined-dropzone.is-dragging {
            border-color: #F47920 !important;
            background-color: rgba(244, 121, 32, 0.09) !important;
        }
        html.dark .combined-dropzone.is-dragging,
        .dark .combined-dropzone.is-dragging {
            border-color: #fb923c !important;
            background-color: rgba(244, 121, 32, 0.15) !important;
        }
    </style>

    <div
        class="space-y-4"
        x-data="combinedGrsVerificationUpload(@js($config))"
        x-init="init()"
    >
        {{-- Bento Card Utama: Pengaturan Sesi & Dropzone --}}
        <div class="pkt-bento-card relative rounded-[24px] bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] shadow-xs overflow-hidden p-4 sm:p-5 space-y-4">
            {{-- Ambient Glow & PKT Watermark --}}
            <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_0%_0%,rgba(0,84,166,0.07),transparent_46%),radial-gradient(circle_at_100%_100%,rgba(244,121,32,0.08),transparent_48%)] dark:bg-[radial-gradient(circle_at_0%_0%,rgba(0,84,166,0.18),transparent_50%),radial-gradient(circle_at_100%_100%,rgba(244,121,32,0.14),transparent_48%)]"></div>
            <div class="pointer-events-none absolute -top-10 -right-10 w-44 h-44 select-none overflow-hidden">
                <img
                    src="{{ asset('images/pattern/pkt-pattern-dark.png') }}"
                    alt=""
                    class="w-full h-full object-contain dark:hidden opacity-[0.06]"
                />
                <img
                    src="{{ asset('images/pattern/pkt-pattern-white.png') }}"
                    alt=""
                    class="w-full h-full object-contain hidden dark:block opacity-[0.05]"
                />
            </div>

            {{-- Header Bar Bento --}}
            <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex flex-col min-w-0 gap-0.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-[0.14em] text-[#0054A6] dark:text-[#83A2DB]">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#F47920]"></span>
                            Penerimaan Jasa / Invoice
                        </span>
                        @if ($uploaderName)
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 dark:bg-white/[0.07] text-slate-600 dark:text-slate-300">
                                <x-heroicon-m-user class="w-3 h-3 text-[#F47920]" />
                                <span>PIC Pengunggah: {{ $uploaderName }}</span>
                            </span>
                        @endif
                    </div>
                    <h3 class="text-base sm:text-lg font-extrabold tracking-tight text-[#10141A] dark:text-white leading-snug">
                        Pengaturan Sesi &amp; Unggah Dokumen
                    </h3>
                </div>

                {{-- Status Konfigurasi Email Pill --}}
                <div class="shrink-0">
                    <template x-if="config.emailTestModeEnabled">
                        <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full text-[11px] font-semibold bg-amber-500/12 dark:bg-amber-500/15 text-amber-800 dark:text-amber-300 border border-amber-500/25">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 shrink-0"></span>
                            <span>Mode Uji Coba:</span>
                            <span class="font-mono font-bold truncate max-w-[200px]" x-text="config.emailTestModeEmail || '(belum diatur)'"></span>
                        </div>
                    </template>
                    <template x-if="!config.emailTestModeEnabled">
                        <div
                            class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full text-[11px] font-semibold border"
                            :class="config.emailAutoSendEnabled
                                ? 'bg-emerald-500/10 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border-emerald-500/25'
                                : 'bg-slate-500/10 dark:bg-white/[0.06] text-slate-600 dark:text-slate-300 border-black/[0.06] dark:border-white/[0.08]'"
                        >
                            <span
                                class="w-1.5 h-1.5 rounded-full shrink-0"
                                :class="config.emailAutoSendEnabled ? 'bg-emerald-500' : 'bg-slate-400'"
                            ></span>
                            <span x-text="config.emailAutoSendEnabled ? 'Email Otomatis: Aktif (Produksi)' : 'Email Otomatis: Nonaktif'"></span>
                        </div>
                    </template>
                </div>
            </div>

            {{-- Baris Pengaturan Sesi (2 Kartu Bento Ringkas) --}}
            <div class="relative z-10 grid grid-cols-1 md:grid-cols-12 gap-3">
                <div class="md:col-span-5 rounded-2xl p-3.5 sm:p-4 bg-slate-50/90 dark:bg-white/[0.03] border border-black/[0.05] dark:border-white/[0.07] space-y-2.5">
                    <div class="flex items-center gap-2">
                        <span class="w-7 h-7 rounded-xl bg-[#0054A6]/12 dark:bg-[#83A2DB]/15 text-[#0054A6] dark:text-[#93C5FD] inline-flex items-center justify-center shrink-0">
                            <x-heroicon-m-calendar-days class="w-4 h-4" />
                        </span>
                        <label for="combined-tx-date" class="text-xs font-bold text-[#10141A] dark:text-white">
                            Tanggal Transaksi GRS / RDTV
                        </label>
                    </div>
                    <input
                        id="combined-tx-date"
                        type="date"
                        x-model="transactionDate"
                        @change="schedulePrecheck()"
                        :disabled="isCommitting"
                        class="w-full rounded-xl border border-black/[0.08] dark:border-white/[0.12] bg-white dark:bg-[#0F141C] px-3 py-2 text-sm font-medium text-[#10141A] dark:text-white focus:border-[#F47920] focus:ring-1 focus:ring-[#F47920] disabled:opacity-60 transition"
                    />
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 leading-relaxed">
                        Digunakan sebagai tanggal batch GRS / RDTV dan referensi default pembuatan Invoice Barang.
                    </p>
                </div>

                <div class="md:col-span-7 rounded-2xl p-3.5 sm:p-4 bg-slate-50/90 dark:bg-white/[0.03] border border-black/[0.05] dark:border-white/[0.07] flex flex-col justify-between gap-2.5">
                    <div class="flex items-center gap-2">
                        <span class="w-7 h-7 rounded-xl bg-[#F47920]/12 dark:bg-[#F47920]/20 text-[#F47920] dark:text-orange-300 inline-flex items-center justify-center shrink-0">
                            <x-heroicon-m-envelope class="w-4 h-4" />
                        </span>
                        <span class="text-xs font-bold text-[#10141A] dark:text-white">
                            Pengiriman Email Otomatis ke Vendor
                        </span>
                    </div>

                    <label class="flex items-start gap-3 rounded-xl border border-black/[0.06] dark:border-white/[0.08] bg-white dark:bg-[#0F141C] px-3.5 py-2.5 cursor-pointer hover:border-[#F47920]/40 transition">
                        <input
                            type="checkbox"
                            x-model="sendEmail"
                            :disabled="isCommitting"
                            class="mt-0.5 h-4 w-4 rounded border-slate-300 dark:border-white/20 text-[#F47920] focus:ring-[#F47920]"
                        />
                        <div class="min-w-0 text-xs">
                            <span class="font-semibold text-[#10141A] dark:text-white block">
                                Kirim email ke vendor untuk dokumen Terverifikasi (2 lampiran lengkap)
                            </span>
                            <span class="text-[11px] text-slate-500 dark:text-slate-400 block mt-0.5">
                                Baris "Slip Saja" tidak mengirim email hingga Surat Verifikasi diunggah di kemudian hari.
                            </span>
                        </div>
                    </label>
                </div>
            </div>

            {{-- Area Dropzone Gabungan --}}
            <div
                class="combined-dropzone relative z-10 rounded-2xl border-2 border-dashed p-6 sm:p-8 text-center transition-all duration-150 cursor-pointer"
                :class="isDragging ? 'is-dragging' : ''"
                @dragover.prevent="isDragging = true"
                @dragleave.prevent="isDragging = false"
                @drop.prevent="handleDrop($event)"
                @click="if (!isCommitting) $refs.fileInput.click()"
            >
                <input
                    type="file"
                    x-ref="fileInput"
                    @change="handleFileSelect($event)"
                    multiple
                    accept="application/pdf"
                    class="hidden"
                />

                <div class="flex flex-col items-center justify-center space-y-3 pointer-events-none">
                    <div class="w-12 h-12 rounded-2xl bg-[#F47920]/12 dark:bg-[#F47920]/20 text-[#F47920] dark:text-orange-300 border border-[#F47920]/20 inline-flex items-center justify-center shadow-2xs">
                        <x-heroicon-o-cloud-arrow-up class="w-6 h-6" />
                    </div>
                    <div class="space-y-1">
                        <p class="text-sm sm:text-base font-bold text-[#10141A] dark:text-white">
                            Pilih atau seret seluruh berkas PDF (Slip GRS/RDTV dan Surat Verifikasi) ke sini
                        </p>
                        <p class="text-xs text-slate-500 dark:text-slate-400 max-w-2xl mx-auto leading-relaxed">
                            Anda dapat mencampur berkas Slip GRS (105/101), Verifikasi GRS, Slip RDTV (124), maupun Verifikasi RDTV sekaligus dalam satu unggahan. Berkas tanpa pasangan tetap dapat diproses.
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center justify-center gap-1.5 pt-0.5">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-white dark:bg-white/[0.06] text-slate-600 dark:text-slate-300 border border-black/[0.06] dark:border-white/[0.08]">Slip GRS (105/101)</span>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-white dark:bg-white/[0.06] text-slate-600 dark:text-slate-300 border border-black/[0.06] dark:border-white/[0.08]">Verifikasi GRS</span>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-white dark:bg-white/[0.06] text-slate-600 dark:text-slate-300 border border-black/[0.06] dark:border-white/[0.08]">Slip RDTV (124)</span>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-white dark:bg-white/[0.06] text-slate-600 dark:text-slate-300 border border-black/[0.06] dark:border-white/[0.08]">Verifikasi RDTV</span>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[#F47920]/10 text-[#F47920] dark:text-orange-300 border border-[#F47920]/20">PDF maks. 25 MB</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Progress Bar Pindai / Precheck / Simpan --}}
        <div
            x-show="isScanning || isPrechecking || isCommitting"
            x-cloak
            class="rounded-[20px] bg-white dark:bg-[#151B24] border border-[#F47920]/30 dark:border-[#F47920]/35 p-4 space-y-2.5 shadow-xs"
        >
            <div class="flex items-center justify-between gap-2 text-xs text-[#10141A] dark:text-white">
                <div class="flex items-center gap-2 min-w-0">
                    <svg class="w-4 h-4 shrink-0 animate-spin text-[#F47920]" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                    </svg>
                    <span class="font-semibold truncate" x-text="activityMessage"></span>
                </div>
                <span class="font-mono font-extrabold text-[#F47920] dark:text-orange-300 tabular-nums shrink-0" x-text="progressPercent + '%'"></span>
            </div>
            <div class="w-full h-2 rounded-full bg-slate-200/80 dark:bg-white/[0.08] overflow-hidden">
                <div
                    class="h-2 rounded-full bg-gradient-to-r from-[#F47920] to-amber-400 transition-all duration-200"
                    :style="'width: ' + progressPercent + '%'"
                ></div>
            </div>
        </div>

        {{-- Ringkasan & Tabel Pemetaan --}}
        <template x-if="files.length > 0">
            <div class="space-y-4">
                {{-- Kartu Ringkasan Bento (6 KPI) --}}
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                    <div class="rounded-2xl p-3.5 bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] shadow-2xs flex flex-col justify-between gap-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 truncate">Total Berkas</span>
                            <span class="w-7 h-7 rounded-xl bg-slate-100 dark:bg-white/[0.07] text-slate-600 dark:text-slate-300 inline-flex items-center justify-center shrink-0">
                                <x-heroicon-m-document-duplicate class="w-3.5 h-3.5" />
                            </span>
                        </div>
                        <div class="text-2xl font-extrabold tracking-tight text-[#10141A] dark:text-white tabular-nums leading-none" x-text="files.length"></div>
                    </div>

                    <div class="rounded-2xl p-3.5 bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] shadow-2xs flex flex-col justify-between gap-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 truncate">Pasangan Lengkap</span>
                            <span class="w-7 h-7 rounded-xl bg-emerald-500/12 dark:bg-emerald-500/18 text-emerald-700 dark:text-emerald-300 inline-flex items-center justify-center shrink-0">
                                <x-heroicon-m-link class="w-3.5 h-3.5" />
                            </span>
                        </div>
                        <div class="text-2xl font-extrabold tracking-tight text-emerald-600 dark:text-emerald-400 tabular-nums leading-none" x-text="countByMode('pair')"></div>
                    </div>

                    <div class="rounded-2xl p-3.5 bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] shadow-2xs flex flex-col justify-between gap-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 truncate">Slip Saja</span>
                            <span class="w-7 h-7 rounded-xl bg-[#0054A6]/12 dark:bg-[#83A2DB]/15 text-[#0054A6] dark:text-[#93C5FD] inline-flex items-center justify-center shrink-0">
                                <x-heroicon-m-document-text class="w-3.5 h-3.5" />
                            </span>
                        </div>
                        <div class="text-2xl font-extrabold tracking-tight text-[#0054A6] dark:text-[#93C5FD] tabular-nums leading-none" x-text="countByMode('slip_only')"></div>
                    </div>

                    <div class="rounded-2xl p-3.5 bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] shadow-2xs flex flex-col justify-between gap-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 truncate">Verifikasi Saja</span>
                            <span class="w-7 h-7 rounded-xl bg-indigo-500/12 dark:bg-indigo-500/18 text-indigo-700 dark:text-indigo-300 inline-flex items-center justify-center shrink-0">
                                <x-heroicon-m-document-check class="w-3.5 h-3.5" />
                            </span>
                        </div>
                        <div class="text-2xl font-extrabold tracking-tight text-indigo-600 dark:text-indigo-400 tabular-nums leading-none" x-text="countByMode('verif_only')"></div>
                    </div>

                    <div class="rounded-2xl p-3.5 bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] shadow-2xs flex flex-col justify-between gap-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 truncate">Perlu Perhatian</span>
                            <span class="w-7 h-7 rounded-xl bg-amber-500/14 dark:bg-amber-500/18 text-amber-700 dark:text-amber-300 inline-flex items-center justify-center shrink-0">
                                <x-heroicon-m-exclamation-triangle class="w-3.5 h-3.5" />
                            </span>
                        </div>
                        <div class="text-2xl font-extrabold tracking-tight text-amber-600 dark:text-amber-400 tabular-nums leading-none" x-text="attentionCount"></div>
                    </div>

                    <div class="rounded-2xl p-3.5 bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] shadow-2xs flex flex-col justify-between gap-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 truncate">Berhasil Disimpan</span>
                            <span class="w-7 h-7 rounded-xl bg-teal-500/12 dark:bg-teal-500/18 text-teal-700 dark:text-teal-300 inline-flex items-center justify-center shrink-0">
                                <x-heroicon-m-check-circle class="w-3.5 h-3.5" />
                            </span>
                        </div>
                        <div class="text-2xl font-extrabold tracking-tight text-teal-600 dark:text-teal-400 tabular-nums leading-none" x-text="successCount"></div>
                    </div>
                </div>

                {{-- Filter Segmented Bento Pill Bar & Toolbar --}}
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                    <div class="inline-flex flex-wrap items-center gap-1 p-1 rounded-2xl bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] shadow-2xs">
                        <template x-for="tab in filterTabs" :key="tab.key">
                            <button
                                type="button"
                                @click="activeFilter = tab.key"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold transition-all duration-150 cursor-pointer"
                                :class="activeFilter === tab.key
                                    ? 'bg-[#F47920] text-white shadow-xs'
                                    : 'text-slate-600 hover:text-[#10141A] hover:bg-slate-100/80 dark:text-slate-300 dark:hover:text-white dark:hover:bg-white/[0.06]'"
                            >
                                <span x-text="tab.label"></span>
                                <span
                                    class="px-1.5 py-0.5 rounded-md text-[10px] font-mono tabular-nums"
                                    :class="activeFilter === tab.key ? 'bg-white/20 text-white' : 'bg-slate-100 dark:bg-white/[0.08] text-slate-600 dark:text-slate-300'"
                                    x-text="getFilterCount(tab.key)"
                                ></span>
                            </button>
                        </template>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            @click="runPrecheck()"
                            :disabled="isScanning || isPrechecking || isCommitting || rows.length === 0"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold border border-black/[0.08] dark:border-white/[0.1] bg-white dark:bg-[#151B24] text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-white/[0.05] disabled:opacity-50 shadow-2xs transition cursor-pointer disabled:cursor-not-allowed"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                            </svg>
                            <span>Validasi Ulang</span>
                        </button>

                        <button
                            type="button"
                            @click="clearAll()"
                            :disabled="isCommitting"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold border border-rose-500/25 bg-rose-500/10 dark:bg-rose-500/15 text-rose-700 dark:text-rose-300 hover:bg-rose-500/15 dark:hover:bg-rose-500/25 disabled:opacity-50 transition cursor-pointer disabled:cursor-not-allowed"
                        >
                            <x-heroicon-m-trash class="w-3.5 h-3.5" />
                            <span>Kosongkan Daftar</span>
                        </button>
                    </div>
                </div>

                {{-- Pemberitahuan Khusus Email Ditahan / Gagal --}}
                <template x-if="emailRetryableCount > 0">
                    <div class="rounded-[20px] border border-amber-500/30 bg-amber-50/90 dark:bg-amber-500/[0.08] p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-2xs">
                        <div class="flex items-start gap-3">
                            <span class="w-8 h-8 rounded-xl bg-amber-500/15 text-amber-700 dark:text-amber-300 inline-flex items-center justify-center shrink-0 mt-0.5">
                                <x-heroicon-m-envelope-open class="w-4 h-4" />
                            </span>
                            <div class="space-y-0.5 text-xs">
                                <div class="font-bold text-amber-900 dark:text-amber-200">
                                    <span x-text="emailRetryableCount"></span> dokumen berhasil disimpan &amp; Terverifikasi, namun pengiriman emailnya ditahan / gagal
                                </div>
                                <p class="text-amber-800/90 dark:text-amber-300/90 leading-relaxed">
                                    Silakan lengkapi atau perbaiki alamat <strong>Email Vendor</strong> pada baris yang ditandai <strong>Email Ditahan / Gagal</strong> di bawah, lalu klik <strong>Simpan &amp; Kirim</strong> per baris atau tombol kirim massal di samping.
                                </p>
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <button
                                type="button"
                                @click="activeFilter = 'email_pending'"
                                class="px-3 py-1.5 rounded-xl text-xs font-bold border border-amber-500/35 bg-white dark:bg-[#151B24] text-amber-900 dark:text-amber-200 hover:bg-amber-100/70 dark:hover:bg-amber-500/15 transition cursor-pointer"
                            >
                                Lihat Daftar (<span x-text="emailRetryableCount"></span>)
                            </button>
                            <button
                                type="button"
                                @click="resendAllSkippedEmails()"
                                :disabled="isCommitting || isResendingBatch"
                                class="px-3.5 py-1.5 rounded-xl text-xs font-bold bg-[#F47920] hover:bg-[#dc6815] text-white disabled:opacity-50 transition cursor-pointer"
                                x-text="isResendingBatch ? 'Mengirim Email...' : ('Kirim Semua Email Tertahan (' + emailRetryableCount + ')')"
                            ></button>
                        </div>
                    </div>
                </template>

                {{-- Berkas Belum Terklasifikasi (jika ada) --}}
                <template x-if="unknownFiles.length > 0">
                    <div class="rounded-[20px] border border-amber-500/30 bg-amber-50/85 dark:bg-amber-500/[0.08] p-4 space-y-3 shadow-2xs">
                        <div class="flex items-start gap-3">
                            <span class="w-8 h-8 rounded-xl bg-amber-500/15 text-amber-700 dark:text-amber-300 inline-flex items-center justify-center shrink-0">
                                <x-heroicon-m-question-mark-circle class="w-4 h-4" />
                            </span>
                            <div>
                                <h3 class="text-xs font-bold uppercase tracking-[0.1em] text-amber-800 dark:text-amber-300">
                                    Berkas Perlu Penentuan Peran (<span x-text="unknownFiles.length"></span>)
                                </h3>
                                <p class="text-xs text-amber-800/85 dark:text-amber-200/80 mt-0.5">
                                    Sistem belum dapat memastikan apakah berkas berikut merupakan Slip GRS/RDTV atau Surat Verifikasi. Pilih peran berkas agar masuk ke tabel pemetaan.
                                </p>
                            </div>
                        </div>

                        <div class="space-y-2">
                            <template x-for="f in unknownFiles" :key="f.id">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 rounded-2xl border border-black/[0.06] dark:border-white/[0.08] bg-white dark:bg-[#151B24] p-3 text-xs">
                                    <div class="min-w-0">
                                        <a
                                            :href="f.objectUrl"
                                            target="_blank"
                                            rel="noopener"
                                            class="font-semibold text-[#0054A6] dark:text-[#93C5FD] hover:underline truncate block"
                                            x-text="f.name"
                                        ></a>
                                        <span class="text-[11px] text-slate-500 dark:text-slate-400" x-text="formatBytes(f.size) + (f.scan_note ? ' • ' + f.scan_note : '')"></span>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                                        <button type="button" @click="setFileRole(f.id, 'grs_slip')" class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white font-semibold hover:bg-emerald-700 cursor-pointer">Slip GRS</button>
                                        <button type="button" @click="setFileRole(f.id, 'verifikasi_grs')" class="px-2.5 py-1 rounded-lg bg-indigo-600 text-white font-semibold hover:bg-indigo-700 cursor-pointer">Verifikasi GRS</button>
                                        <button type="button" @click="setFileRole(f.id, 'rdtv_slip')" class="px-2.5 py-1 rounded-lg bg-rose-600 text-white font-semibold hover:bg-rose-700 cursor-pointer">Slip RDTV</button>
                                        <button type="button" @click="setFileRole(f.id, 'verifikasi_rdtv')" class="px-2.5 py-1 rounded-lg bg-[#F47920] text-white font-semibold hover:bg-[#dc6815] cursor-pointer">Verifikasi RDTV</button>
                                        <button type="button" @click="removeFile(f.id)" class="px-2.5 py-1 rounded-lg border border-black/[0.08] dark:border-white/[0.12] text-slate-600 dark:text-slate-300 hover:text-rose-600 cursor-pointer">Hapus</button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>

                {{-- Tampilan Tabel Desktop (lg+) --}}
                <div class="hidden lg:block rounded-[24px] bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] overflow-hidden shadow-xs">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="border-b border-black/[0.06] dark:border-white/[0.08] bg-slate-50/90 dark:bg-white/[0.03] text-[11px] font-bold uppercase tracking-[0.08em] text-slate-500 dark:text-slate-400">
                                    <th class="py-3.5 pl-4 pr-2 w-10">
                                        <input
                                            type="checkbox"
                                            :checked="allSelectableChecked"
                                            @change="toggleSelectAll($event.target.checked)"
                                            :disabled="isCommitting"
                                            class="h-4 w-4 rounded border-slate-300 dark:border-white/20 text-[#F47920] focus:ring-[#F47920]"
                                            title="Pilih semua baris yang siap diproses"
                                        />
                                    </th>
                                    <th class="py-3.5 px-2.5 w-36">Mode &amp; Jenis</th>
                                    <th class="py-3.5 px-2.5 min-w-[210px]">Berkas Slip GRS/RDTV</th>
                                    <th class="py-3.5 px-2.5 min-w-[230px]">Pasangan Surat Verifikasi</th>
                                    <th class="py-3.5 px-2.5 min-w-[215px]">Nomor Dokumen &amp; PO</th>
                                    <th class="py-3.5 px-2.5 min-w-[230px]">Status Validasi / Hasil</th>
                                    <th class="py-3.5 pl-2 pr-4 w-16 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-black/[0.05] dark:divide-white/[0.06]">
                                <template x-if="filteredRows.length === 0">
                                    <tr>
                                        <td colspan="7" class="py-10 text-center text-slate-500 dark:text-slate-400">
                                            Tidak ada baris pada filter ini.
                                        </td>
                                    </tr>
                                </template>
                                <template x-for="row in filteredRows" :key="row.row_id">
                                    <tr
                                        class="align-top transition"
                                        :class="{
                                            'bg-emerald-500/[0.05] dark:bg-emerald-500/[0.07]': row.commit_status === 'success',
                                            'bg-rose-500/[0.05] dark:bg-rose-500/[0.07]': row.commit_status === 'error' || row.precheck_status === 'blocked',
                                            'hover:bg-slate-50/80 dark:hover:bg-white/[0.025]': row.commit_status === 'idle' && row.precheck_status !== 'blocked'
                                        }"
                                    >
                                        {{-- Checkbox --}}
                                        <td class="py-3.5 pl-4 pr-2">
                                            <input
                                                type="checkbox"
                                                :checked="row.selected"
                                                @change="toggleRowSelection(row.row_id, $event.target.checked)"
                                                :disabled="isCommitting || row.precheck_status === 'blocked' || row.commit_status === 'success'"
                                                class="mt-0.5 h-4 w-4 rounded border-slate-300 dark:border-white/20 text-[#F47920] focus:ring-[#F47920] disabled:opacity-40"
                                            />
                                        </td>

                                        {{-- Mode & Jenis --}}
                                        <td class="py-3.5 px-2.5 space-y-1.5">
                                            <div>
                                                <span
                                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold"
                                                    :class="{
                                                        'bg-emerald-500/12 text-emerald-700 dark:bg-emerald-500/18 dark:text-emerald-300': row.mode === 'pair',
                                                        'bg-[#0054A6]/12 text-[#0054A6] dark:bg-[#83A2DB]/18 dark:text-[#93C5FD]': row.mode === 'slip_only',
                                                        'bg-indigo-500/12 text-indigo-700 dark:bg-indigo-500/18 dark:text-indigo-300': row.mode === 'verif_only',
                                                    }"
                                                    x-text="getModeLabel(row.mode)"
                                                ></span>
                                            </div>
                                            <div class="flex items-center gap-1.5">
                                                <button
                                                    type="button"
                                                    @click="toggleRowJenis(row)"
                                                    :disabled="isCommitting || row.commit_status === 'success'"
                                                    title="Klik untuk mengganti jenis GRS / RDTV"
                                                    class="inline-flex items-center px-2 py-0.5 rounded-lg text-[10px] font-bold border transition cursor-pointer disabled:cursor-default"
                                                    :class="row.jenis === 'RDTV'
                                                        ? 'bg-rose-500/10 text-rose-700 border-rose-500/25 dark:bg-rose-500/15 dark:text-rose-300'
                                                        : 'bg-teal-500/10 text-teal-700 border-teal-500/25 dark:bg-teal-500/15 dark:text-teal-300'"
                                                    x-text="row.jenis === 'RDTV' ? 'RDTV (124)' : 'GRS (105/101)'"
                                                ></button>
                                            </div>
                                            <div class="text-[10px] text-slate-500 dark:text-slate-400 leading-snug" x-text="row.pair_reason"></div>
                                        </td>

                                        {{-- Slip GRS/RDTV --}}
                                        <td class="py-3.5 px-2.5 space-y-1.5">
                                            <template x-if="row.slipFile">
                                                <div class="space-y-1">
                                                    <a
                                                        :href="row.slipFile.objectUrl"
                                                        target="_blank"
                                                        rel="noopener"
                                                        class="font-semibold text-[#10141A] dark:text-white hover:text-[#F47920] dark:hover:text-orange-300 hover:underline break-all block"
                                                        x-text="row.slipFile.name"
                                                    ></a>
                                                    <div class="flex flex-wrap items-center gap-1.5 text-[11px] text-slate-500 dark:text-slate-400">
                                                        <span class="font-mono bg-slate-100 dark:bg-white/[0.07] px-1.5 py-0.5 rounded-md text-[10px]" x-text="row.document_code || '-'"></span>
                                                        <span class="tabular-nums" x-text="formatBytes(row.slipFile.size)"></span>
                                                    </div>
                                                    <template x-if="row.was_auto_renamed && row.original_document_code && row.original_document_code !== row.document_code">
                                                        <div class="inline-flex flex-wrap items-center gap-1 px-2 py-0.5 rounded-lg text-[10px] font-semibold bg-sky-500/10 text-sky-700 dark:bg-sky-500/15 dark:text-sky-300 border border-sky-500/20" :title="row.auto_rename_reason || ''">
                                                            <span>Kode DO disesuaikan:</span>
                                                            <span class="font-mono line-through opacity-70" x-text="row.original_document_code"></span>
                                                            <span>→</span>
                                                            <span class="font-mono font-bold" x-text="row.document_code"></span>
                                                        </div>
                                                    </template>
                                                    <div class="flex items-center gap-2 pt-0.5">
                                                        <button
                                                            type="button"
                                                            x-show="row.commit_status !== 'success'"
                                                            @click="swapSingleFileRole(row.slipFile.id)"
                                                            :disabled="isCommitting"
                                                            class="text-[10px] font-semibold text-slate-500 hover:text-[#F47920] dark:text-slate-400 dark:hover:text-orange-300 underline cursor-pointer"
                                                        >
                                                            Ubah ke Surat Verifikasi
                                                        </button>
                                                    </div>
                                                </div>
                                            </template>
                                            <template x-if="!row.slipFile">
                                                <div class="text-[11px] text-slate-400 dark:text-slate-500 italic">
                                                    Tidak ada Slip di unggahan ini (mencocokkan ke Invoice Barang eksisting).
                                                </div>
                                            </template>
                                        </td>

                                        {{-- Pasangan Surat Verifikasi --}}
                                        <td class="py-3.5 px-2.5 space-y-1.5">
                                            <template x-if="row.slipFile">
                                                <div class="space-y-1.5">
                                                    <select
                                                        :value="row.verifFile ? row.verifFile.id : ''"
                                                        @change="setManualPair(row.slipFile.id, $event.target.value)"
                                                        :disabled="isCommitting || row.commit_status === 'success'"
                                                        class="w-full rounded-xl border border-black/[0.08] dark:border-white/[0.12] bg-slate-50/90 dark:bg-[#0F141C] px-2.5 py-1.5 text-xs text-[#10141A] dark:text-white focus:border-[#F47920] focus:ring-1 focus:ring-[#F47920] disabled:opacity-60"
                                                    >
                                                        <option value="">— Tanpa Verifikasi (Slip Saja) —</option>
                                                        <template x-for="vf in getSelectableVerifsForSlip(row.slipFile.id)" :key="vf.id">
                                                            <option
                                                                :value="vf.id"
                                                                :selected="row.verifFile && row.verifFile.id === vf.id"
                                                                x-text="formatVerifOption(vf)"
                                                            ></option>
                                                        </template>
                                                    </select>

                                                    <template x-if="row.verifFile">
                                                        <div class="flex items-center justify-between gap-2 text-[11px]">
                                                            <a
                                                                :href="row.verifFile.objectUrl"
                                                                target="_blank"
                                                                rel="noopener"
                                                                class="font-medium text-[#0054A6] dark:text-[#93C5FD] hover:underline truncate"
                                                                x-text="'Pratinjau: ' + row.verifFile.name"
                                                            ></a>
                                                            <span class="text-slate-400 tabular-nums shrink-0" x-text="formatBytes(row.verifFile.size)"></span>
                                                        </div>
                                                    </template>
                                                </div>
                                            </template>

                                            <template x-if="!row.slipFile && row.verifFile">
                                                <div class="space-y-1">
                                                    <a
                                                        :href="row.verifFile.objectUrl"
                                                        target="_blank"
                                                        rel="noopener"
                                                        class="font-semibold text-[#10141A] dark:text-white hover:text-[#F47920] dark:hover:text-orange-300 hover:underline break-all block"
                                                        x-text="row.verifFile.name"
                                                    ></a>
                                                    <div class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums" x-text="formatBytes(row.verifFile.size)"></div>
                                                    <button
                                                        type="button"
                                                        x-show="row.commit_status !== 'success'"
                                                        @click="swapSingleFileRole(row.verifFile.id)"
                                                        :disabled="isCommitting"
                                                        class="text-[10px] font-semibold text-slate-500 hover:text-[#F47920] dark:text-slate-400 dark:hover:text-orange-300 underline cursor-pointer"
                                                    >
                                                        Ubah ke Slip GRS/RDTV
                                                    </button>
                                                </div>
                                            </template>
                                        </td>

                                        {{-- Nomor Dokumen, PO, Vendor & Alasan RDTV --}}
                                        <td class="py-3.5 px-2.5 space-y-2">
                                            <div class="grid grid-cols-1 gap-1.5">
                                                <div class="flex items-center gap-1.5 rounded-xl border border-black/[0.06] dark:border-white/[0.09] bg-slate-50/90 dark:bg-[#0F141C] px-2.5 py-1.5 focus-within:border-[#F47920]">
                                                    <span
                                                        class="text-[10px] font-bold uppercase w-10 shrink-0"
                                                        :class="row.jenis === 'RDTV' ? 'text-rose-600 dark:text-rose-400' : 'text-slate-500 dark:text-slate-400'"
                                                        x-text="row.jenis === 'RDTV' ? 'RDTV' : 'GRS'"
                                                    ></span>
                                                    <input
                                                        type="text"
                                                        :value="row.jenis === 'RDTV' ? row.no_rdtv : row.no_grs"
                                                        @input="updateRowDocNumber(row, $event.target.value)"
                                                        :disabled="isCommitting || row.commit_status === 'success'"
                                                        placeholder="500xxxxxxx"
                                                        class="w-full bg-transparent border-0 p-0 text-xs font-mono font-semibold text-[#10141A] dark:text-white focus:ring-0 placeholder-slate-400"
                                                    />
                                                </div>

                                                <div class="flex items-center gap-1.5 rounded-xl border border-black/[0.06] dark:border-white/[0.09] bg-slate-50/90 dark:bg-[#0F141C] px-2.5 py-1.5 focus-within:border-[#F47920]">
                                                    <span class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400 w-10 shrink-0">PO</span>
                                                    <input
                                                        type="text"
                                                        :value="row.no_po"
                                                        @input="updateRowPoNumber(row, $event.target.value)"
                                                        :disabled="isCommitting || row.commit_status === 'success'"
                                                        placeholder="530xxxxxxx"
                                                        class="w-full bg-transparent border-0 p-0 text-xs font-mono text-slate-800 dark:text-slate-200 focus:ring-0 placeholder-slate-400"
                                                    />
                                                </div>
                                            </div>

                                            <div class="text-[11px] text-slate-500 dark:text-slate-400 truncate" x-show="row.vendor_name && row.vendor_name !== '-'">
                                                Vendor: <span class="font-semibold text-slate-700 dark:text-slate-200" x-text="row.vendor_name"></span>
                                            </div>

                                            <template x-if="row.will_auto_create_do && row.mode !== 'verif_only'">
                                                <div class="flex items-center gap-1.5 rounded-xl border border-sky-500/25 bg-sky-500/[0.07] px-2.5 py-1.5">
                                                    <span class="text-[10px] font-bold uppercase text-sky-700 dark:text-sky-400 shrink-0">Lokasi</span>
                                                    <input
                                                        type="text"
                                                        :value="row.lokasi_penerimaan"
                                                        @input="updateRowLokasi(row, $event.target.value)"
                                                        :disabled="isCommitting || row.commit_status === 'success'"
                                                        placeholder="Gudang Banyuwangi..."
                                                        class="w-full bg-transparent border-0 p-0 text-[11px] font-medium text-[#10141A] dark:text-white focus:ring-0 placeholder-sky-500/70"
                                                    />
                                                </div>
                                            </template>

                                            <template x-if="row.jenis === 'RDTV' && row.mode !== 'verif_only'">
                                                <input
                                                    type="text"
                                                    :value="row.reason"
                                                    @input="updateRowReason(row, $event.target.value)"
                                                    :disabled="isCommitting || row.commit_status === 'success'"
                                                    placeholder="Alasan penolakan RDTV (opsional)..."
                                                    class="w-full rounded-xl border border-rose-500/25 bg-rose-500/[0.06] px-2.5 py-1.5 text-[11px] text-[#10141A] dark:text-white placeholder-rose-400 focus:border-rose-500 focus:ring-1 focus:ring-rose-500"
                                                />
                                            </template>
                                        </td>

                                        {{-- Status Validasi / Hasil Commit --}}
                                        <td class="py-3.5 px-2.5 space-y-1.5">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <span
                                                    class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold"
                                                    :class="getRowBadgeClass(row)"
                                                    x-text="getRowBadgeLabel(row)"
                                                ></span>

                                                <template x-if="row.email_status && row.email_status !== 'disabled'">
                                                    <span
                                                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold border"
                                                        :class="getEmailBadgeClass(row.email_status)"
                                                        x-text="getEmailBadgeLabel(row.email_status)"
                                                    ></span>
                                                </template>
                                            </div>

                                            <p
                                                class="text-[11px] leading-relaxed"
                                                :class="{
                                                    'text-emerald-700 dark:text-emerald-300': row.commit_status === 'success' && row.email_status !== 'skipped' && row.email_status !== 'failed',
                                                    'text-amber-700 dark:text-amber-300 font-medium': (row.commit_status === 'success' && (row.email_status === 'skipped' || row.email_status === 'failed')) || (row.commit_status === 'idle' && row.precheck_status === 'warning'),
                                                    'text-rose-700 dark:text-rose-300 font-medium': row.commit_status === 'error' || row.precheck_status === 'blocked',
                                                    'text-slate-600 dark:text-slate-400': row.commit_status === 'idle' && (row.precheck_status === 'ready' || row.precheck_status === 'pending'),
                                                }"
                                                x-text="row.commit_status !== 'idle' ? row.commit_message : row.precheck_message"
                                            ></p>

                                            {{-- Input Email Vendor (sebelum simpan bila email kosong, atau sesudah simpan bila email ditahan/gagal) --}}
                                            <template x-if="(row.mode !== 'slip_only' && row.commit_status === 'idle' && row.precheck_status !== 'pending' && row.precheck_status !== 'blocked' && row.vendor_emails.length === 0) || (row.commit_status === 'success' && (row.email_status === 'skipped' || row.email_status === 'failed'))">
                                                <div class="pt-1 space-y-1.5">
                                                    <div class="flex items-center gap-1.5">
                                                        <input
                                                            type="text"
                                                            :value="row.vendor_email_input"
                                                            @input="updateRowVendorEmail(row, $event.target.value)"
                                                            :disabled="isCommitting || row.is_resending_email"
                                                            placeholder="Isi email vendor (mis. vendor@email.com)..."
                                                            class="w-full rounded-xl border border-amber-500/35 bg-amber-50/70 dark:bg-amber-500/10 px-2.5 py-1.5 text-[11px] text-[#10141A] dark:text-white placeholder-amber-600/70 dark:placeholder-amber-300/60 focus:border-[#F47920] focus:ring-1 focus:ring-[#F47920]"
                                                        />
                                                        <template x-if="row.commit_status === 'success' && row.saved_receipt_id">
                                                            <button
                                                                type="button"
                                                                @click="resendRowEmail(row)"
                                                                :disabled="isCommitting || isResendingBatch || row.is_resending_email"
                                                                class="shrink-0 px-3 py-1.5 rounded-xl text-[11px] font-bold bg-[#F47920] hover:bg-[#dc6815] text-white disabled:opacity-50 transition cursor-pointer"
                                                                x-text="row.is_resending_email ? 'Mengirim...' : 'Simpan & Kirim'"
                                                            ></button>
                                                        </template>
                                                    </div>
                                                </div>
                                            </template>
                                        </td>

                                        {{-- Aksi Hapus Baris --}}
                                        <td class="py-3.5 pl-2 pr-4 text-right">
                                            <button
                                                type="button"
                                                x-show="row.commit_status !== 'committing'"
                                                @click="removeRow(row)"
                                                class="p-1.5 rounded-xl text-slate-400 hover:text-rose-600 hover:bg-rose-500/10 transition cursor-pointer"
                                                title="Hapus baris dari antrean"
                                            >
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                                </svg>
                                            </button>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Tampilan Kartu Mobile (< lg) --}}
                <div class="lg:hidden space-y-3">
                    <template x-if="filteredRows.length === 0">
                        <div class="rounded-[20px] border border-black/[0.06] dark:border-white/[0.08] bg-white dark:bg-[#151B24] p-6 text-center text-xs text-slate-500 dark:text-slate-400">
                            Tidak ada baris pada filter ini.
                        </div>
                    </template>

                    <template x-for="row in filteredRows" :key="row.row_id">
                        <div
                            class="rounded-[20px] border bg-white dark:bg-[#151B24] p-4 space-y-3 text-xs shadow-xs"
                            :class="{
                                'border-emerald-500/35': row.commit_status === 'success',
                                'border-rose-500/35': row.commit_status === 'error' || row.precheck_status === 'blocked',
                                'border-black/[0.06] dark:border-white/[0.08]': row.commit_status === 'idle' && row.precheck_status !== 'blocked'
                            }"
                        >
                            {{-- Header Kartu --}}
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <input
                                        type="checkbox"
                                        :checked="row.selected"
                                        @change="toggleRowSelection(row.row_id, $event.target.checked)"
                                        :disabled="isCommitting || row.precheck_status === 'blocked' || row.commit_status === 'success'"
                                        class="h-4 w-4 rounded border-slate-300 dark:border-white/20 text-[#F47920] focus:ring-[#F47920] disabled:opacity-40"
                                    />
                                    <span
                                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold"
                                        :class="{
                                            'bg-emerald-500/12 text-emerald-700 dark:bg-emerald-500/18 dark:text-emerald-300': row.mode === 'pair',
                                            'bg-[#0054A6]/12 text-[#0054A6] dark:bg-[#83A2DB]/18 dark:text-[#93C5FD]': row.mode === 'slip_only',
                                            'bg-indigo-500/12 text-indigo-700 dark:bg-indigo-500/18 dark:text-indigo-300': row.mode === 'verif_only',
                                        }"
                                        x-text="getModeLabel(row.mode)"
                                    ></span>
                                    <button
                                        type="button"
                                        @click="toggleRowJenis(row)"
                                        :disabled="isCommitting || row.commit_status === 'success'"
                                        class="inline-flex items-center px-2 py-0.5 rounded-lg text-[10px] font-bold border"
                                        :class="row.jenis === 'RDTV'
                                            ? 'bg-rose-500/10 text-rose-700 border-rose-500/25 dark:bg-rose-500/15 dark:text-rose-300'
                                            : 'bg-teal-500/10 text-teal-700 border-teal-500/25 dark:bg-teal-500/15 dark:text-teal-300'"
                                        x-text="row.jenis === 'RDTV' ? 'RDTV (124)' : 'GRS (105/101)'"
                                    ></button>
                                </div>

                                <button
                                    type="button"
                                    x-show="row.commit_status !== 'committing'"
                                    @click="removeRow(row)"
                                    class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-500/10"
                                    title="Hapus baris"
                                >
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>

                            {{-- File Slip & Pasangan --}}
                            <div class="space-y-2 rounded-2xl bg-slate-50/90 dark:bg-white/[0.03] p-3 border border-black/[0.05] dark:border-white/[0.06]">
                                <template x-if="row.slipFile">
                                    <div class="space-y-1">
                                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Slip GRS/RDTV</div>
                                        <a :href="row.slipFile.objectUrl" target="_blank" rel="noopener" class="font-semibold text-[#0054A6] dark:text-[#93C5FD] hover:underline break-all block" x-text="row.slipFile.name"></a>
                                        <template x-if="row.was_auto_renamed && row.original_document_code && row.original_document_code !== row.document_code">
                                            <div class="inline-flex flex-wrap items-center gap-1 px-2 py-0.5 rounded-lg text-[10px] font-semibold bg-sky-500/10 text-sky-700 dark:bg-sky-500/15 dark:text-sky-300 border border-sky-500/20">
                                                <span>Kode DO disesuaikan:</span>
                                                <span class="font-mono line-through opacity-70" x-text="row.original_document_code"></span>
                                                <span>→</span>
                                                <span class="font-mono font-bold" x-text="row.document_code"></span>
                                            </div>
                                        </template>
                                    </div>
                                </template>

                                <template x-if="row.slipFile">
                                    <div class="space-y-1 pt-1">
                                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Pasangan Surat Verifikasi</div>
                                        <select
                                            :value="row.verifFile ? row.verifFile.id : ''"
                                            @change="setManualPair(row.slipFile.id, $event.target.value)"
                                            :disabled="isCommitting || row.commit_status === 'success'"
                                            class="w-full rounded-xl border border-black/[0.08] dark:border-white/[0.12] bg-white dark:bg-[#0F141C] px-2.5 py-1.5 text-xs text-[#10141A] dark:text-white"
                                        >
                                            <option value="">— Tanpa Verifikasi (Slip Saja) —</option>
                                            <template x-for="vf in getSelectableVerifsForSlip(row.slipFile.id)" :key="vf.id">
                                                <option
                                                    :value="vf.id"
                                                    :selected="row.verifFile && row.verifFile.id === vf.id"
                                                    x-text="formatVerifOption(vf)"
                                                ></option>
                                            </template>
                                        </select>
                                    </div>
                                </template>

                                <template x-if="!row.slipFile && row.verifFile">
                                    <div class="space-y-1">
                                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Surat Verifikasi</div>
                                        <a :href="row.verifFile.objectUrl" target="_blank" rel="noopener" class="font-semibold text-[#0054A6] dark:text-[#93C5FD] hover:underline break-all block" x-text="row.verifFile.name"></a>
                                    </div>
                                </template>
                            </div>

                            {{-- Input Nomor --}}
                            <div class="grid grid-cols-2 gap-2">
                                <div class="rounded-xl border border-black/[0.06] dark:border-white/[0.09] bg-slate-50/90 dark:bg-[#0F141C] px-2.5 py-1.5">
                                    <div class="text-[10px] font-bold uppercase text-slate-500" x-text="row.jenis === 'RDTV' ? 'No. RDTV' : 'No. GRS'"></div>
                                    <input
                                        type="text"
                                        :value="row.jenis === 'RDTV' ? row.no_rdtv : row.no_grs"
                                        @input="updateRowDocNumber(row, $event.target.value)"
                                        :disabled="isCommitting || row.commit_status === 'success'"
                                        placeholder="500xxxxxxx"
                                        class="w-full bg-transparent border-0 p-0 text-xs font-mono font-semibold text-[#10141A] dark:text-white focus:ring-0"
                                    />
                                </div>
                                <div class="rounded-xl border border-black/[0.06] dark:border-white/[0.09] bg-slate-50/90 dark:bg-[#0F141C] px-2.5 py-1.5">
                                    <div class="text-[10px] font-bold uppercase text-slate-500">No. PO</div>
                                    <input
                                        type="text"
                                        :value="row.no_po"
                                        @input="updateRowPoNumber(row, $event.target.value)"
                                        :disabled="isCommitting || row.commit_status === 'success'"
                                        placeholder="530xxxxxxx"
                                        class="w-full bg-transparent border-0 p-0 text-xs font-mono text-[#10141A] dark:text-white focus:ring-0"
                                    />
                                </div>
                            </div>

                            <template x-if="row.will_auto_create_do && row.mode !== 'verif_only'">
                                <div class="rounded-xl border border-sky-500/25 bg-sky-500/[0.07] px-2.5 py-1.5">
                                    <div class="text-[10px] font-bold uppercase text-sky-700 dark:text-sky-400">Lokasi Penerimaan (Auto DO)</div>
                                    <input
                                        type="text"
                                        :value="row.lokasi_penerimaan"
                                        @input="updateRowLokasi(row, $event.target.value)"
                                        :disabled="isCommitting || row.commit_status === 'success'"
                                        placeholder="Gudang Banyuwangi..."
                                        class="w-full bg-transparent border-0 p-0 text-xs text-[#10141A] dark:text-white focus:ring-0"
                                    />
                                </div>
                            </template>

                            <template x-if="row.jenis === 'RDTV' && row.mode !== 'verif_only'">
                                <input
                                    type="text"
                                    :value="row.reason"
                                    @input="updateRowReason(row, $event.target.value)"
                                    :disabled="isCommitting || row.commit_status === 'success'"
                                    placeholder="Alasan penolakan RDTV (opsional)..."
                                    class="w-full rounded-xl border border-rose-500/25 bg-rose-500/[0.06] px-3 py-1.5 text-xs text-[#10141A] dark:text-white"
                                />
                            </template>

                            {{-- Status --}}
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold" :class="getRowBadgeClass(row)" x-text="getRowBadgeLabel(row)"></span>
                                <template x-if="row.email_status && row.email_status !== 'disabled'">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold border" :class="getEmailBadgeClass(row.email_status)" x-text="getEmailBadgeLabel(row.email_status)"></span>
                                </template>
                            </div>
                            <p class="text-[11px] text-slate-600 dark:text-slate-300 leading-relaxed" x-text="row.commit_status !== 'idle' ? row.commit_message : row.precheck_message"></p>

                            <template x-if="(row.mode !== 'slip_only' && row.commit_status === 'idle' && row.precheck_status !== 'pending' && row.precheck_status !== 'blocked' && row.vendor_emails.length === 0) || (row.commit_status === 'success' && (row.email_status === 'skipped' || row.email_status === 'failed'))">
                                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 pt-1">
                                    <input
                                        type="text"
                                        :value="row.vendor_email_input"
                                        @input="updateRowVendorEmail(row, $event.target.value)"
                                        :disabled="isCommitting || row.is_resending_email"
                                        placeholder="Isi email vendor (mis. vendor@email.com)..."
                                        class="w-full rounded-xl border border-amber-500/35 bg-amber-50/70 dark:bg-amber-500/10 px-2.5 py-1.5 text-xs text-[#10141A] dark:text-white"
                                    />
                                    <template x-if="row.commit_status === 'success' && row.saved_receipt_id">
                                        <button
                                            type="button"
                                            @click="resendRowEmail(row)"
                                            :disabled="isCommitting || isResendingBatch || row.is_resending_email"
                                            class="shrink-0 px-3 py-1.5 rounded-xl text-xs font-bold bg-[#F47920] hover:bg-[#dc6815] text-white disabled:opacity-50 transition"
                                            x-text="row.is_resending_email ? 'Mengirim...' : 'Simpan & Kirim'"
                                        ></button>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>

                {{-- Footer Action Bar Bento --}}
                <div class="rounded-[24px] bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] p-4 sm:px-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-xs">
                    <div class="text-xs text-slate-600 dark:text-slate-300 space-y-0.5">
                        <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 tabular-nums">
                            <span><span class="font-extrabold text-[#10141A] dark:text-white" x-text="readySelectedCount"></span> baris siap diproses</span>
                            <span x-show="successCount > 0">
                                • <span class="font-bold text-emerald-600 dark:text-emerald-400" x-text="successCount"></span> berhasil disimpan
                            </span>
                            <span x-show="emailSentCount > 0">
                                • <span class="font-bold text-teal-600 dark:text-teal-400" x-text="emailSentCount"></span> email terkirim
                            </span>
                            <span x-show="emailRetryableCount > 0">
                                • <span class="font-bold text-amber-600 dark:text-amber-400" x-text="emailRetryableCount"></span> email ditahan/gagal
                            </span>
                            <span x-show="errorCount > 0">
                                • <span class="font-bold text-rose-600 dark:text-rose-400" x-text="errorCount"></span> gagal
                            </span>
                        </div>
                        <div class="text-[11px] text-slate-500 dark:text-slate-400">
                            Setiap baris disimpan secara atomik. Baris yang emailnya ditahan dapat diisi alamat email vendor lalu dikirim ulang langsung di halaman ini.
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            x-show="emailRetryableCount > 0 && !isCommitting"
                            @click="resendAllSkippedEmails()"
                            :disabled="isResendingBatch"
                            class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl text-xs font-bold border border-amber-500/35 bg-amber-500/15 text-amber-800 dark:text-amber-200 hover:bg-amber-500/25 disabled:opacity-50 transition cursor-pointer"
                        >
                            <span x-text="isResendingBatch ? 'Mengirim Email...' : ('Kirim Email Tertahan (' + emailRetryableCount + ')')"></span>
                        </button>

                        <button
                            type="button"
                            x-show="errorCount > 0 && !isCommitting"
                            @click="retryFailed()"
                            class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl text-xs font-bold border border-rose-500/30 bg-rose-500/12 text-rose-700 dark:text-rose-300 hover:bg-rose-500/20 transition cursor-pointer"
                        >
                            <span>Coba Ulang Gagal (<span x-text="errorCount"></span>)</span>
                        </button>

                        <button
                            type="button"
                            @click="commitSelected()"
                            :disabled="isScanning || isPrechecking || isCommitting || readySelectedCount === 0"
                            class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl text-xs sm:text-sm font-bold text-white bg-[#F47920] hover:bg-[#dc6815] disabled:opacity-50 disabled:cursor-not-allowed shadow-xs transition cursor-pointer"
                        >
                            <svg x-show="isCommitting" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                            </svg>
                            <span x-text="isCommitting ? 'Menyimpan Dokumen...' : ('Proses & Simpan (' + readySelectedCount + ' Baris)')"></span>
                        </button>
                    </div>
                </div>
            </div>
        </template>
    </div>

    <script>
        function combinedGrsVerificationUpload(config) {
            return {
                config,
                transactionDate: config.defaultDate,
                sendEmail: Boolean(config.emailAutoSendEnabled),
                isDragging: false,
                isScanning: false,
                isPrechecking: false,
                isCommitting: false,
                isResendingBatch: false,
                progressPercent: 0,
                activityMessage: '',
                activeFilter: 'all',
                files: [],
                rows: [],
                manualPairs: {},
                manualUnpairedSlips: {},
                rowStates: {},
                fileSeq: 1,
                precheckTimer: null,
                tesseractWorker: null,

                filterTabs: [
                    { key: 'all', label: 'Semua' },
                    { key: 'pair', label: 'Pasangan Lengkap' },
                    { key: 'slip_only', label: 'Slip Saja' },
                    { key: 'verif_only', label: 'Verifikasi Saja' },
                    { key: 'attention', label: 'Perlu Perhatian' },
                    { key: 'email_pending', label: 'Email Ditahan / Gagal' },
                ],

                init() {},

                get unknownFiles() {
                    return this.files.filter(f => f.role === 'unknown' && f.scan_status !== 'pending' && f.scan_status !== 'scanning' && f.scan_status !== 'ocr');
                },

                get filteredRows() {
                    if (this.activeFilter === 'all') return this.rows;
                    if (this.activeFilter === 'attention') {
                        return this.rows.filter(r => r.precheck_status === 'blocked' || r.precheck_status === 'warning' || r.commit_status === 'error' || r.email_status === 'skipped' || r.email_status === 'failed');
                    }
                    if (this.activeFilter === 'email_pending') {
                        return this.rows.filter(r => r.commit_status === 'success' && (r.email_status === 'skipped' || r.email_status === 'failed'));
                    }
                    return this.rows.filter(r => r.mode === this.activeFilter);
                },

                get attentionCount() {
                    return this.unknownFiles.length + this.rows.filter(r => r.precheck_status === 'blocked' || r.precheck_status === 'warning' || r.commit_status === 'error' || r.email_status === 'skipped' || r.email_status === 'failed').length;
                },

                get successCount() {
                    return this.rows.filter(r => r.commit_status === 'success').length;
                },

                get emailSentCount() {
                    return this.rows.filter(r => r.commit_status === 'success' && r.email_status === 'sent').length;
                },

                get emailRetryableCount() {
                    return this.rows.filter(r => r.commit_status === 'success' && (r.email_status === 'skipped' || r.email_status === 'failed')).length;
                },

                get errorCount() {
                    return this.rows.filter(r => r.commit_status === 'error').length;
                },

                get readySelectedCount() {
                    return this.rows.filter(r => r.selected && r.precheck_status !== 'blocked' && r.commit_status !== 'success').length;
                },

                get allSelectableChecked() {
                    const selectable = this.rows.filter(r => r.precheck_status !== 'blocked' && r.commit_status !== 'success');
                    if (selectable.length === 0) return false;
                    return selectable.every(r => r.selected);
                },

                countByMode(mode) {
                    return this.rows.filter(r => r.mode === mode).length;
                },

                getFilterCount(key) {
                    if (key === 'all') return this.rows.length;
                    if (key === 'attention') {
                        return this.rows.filter(r => r.precheck_status === 'blocked' || r.precheck_status === 'warning' || r.commit_status === 'error' || r.email_status === 'skipped' || r.email_status === 'failed').length;
                    }
                    if (key === 'email_pending') {
                        return this.rows.filter(r => r.commit_status === 'success' && (r.email_status === 'skipped' || r.email_status === 'failed')).length;
                    }
                    return this.rows.filter(r => r.mode === key).length;
                },

                formatBytes(bytes) {
                    if (!bytes) return '0 B';
                    const kb = bytes / 1024;
                    if (kb < 1024) return kb.toFixed(1) + ' KB';
                    return (kb / 1024).toFixed(2) + ' MB';
                },

                normalizeNum(val) {
                    return String(val || '').replace(/\s+/g, '').trim().toUpperCase();
                },

                handleDrop(e) {
                    this.isDragging = false;
                    if (this.isCommitting) return;
                    const dropped = Array.from(e.dataTransfer.files || []).filter(f => f.type === 'application/pdf' || f.name.toLowerCase().endsWith('.pdf'));
                    this.addFiles(dropped);
                },

                handleFileSelect(e) {
                    const selected = Array.from(e.target.files || []).filter(f => f.type === 'application/pdf' || f.name.toLowerCase().endsWith('.pdf'));
                    this.addFiles(selected);
                    e.target.value = '';
                },

                addFiles(fileList) {
                    let added = 0;
                    for (const file of fileList) {
                        if (file.size > 25 * 1024 * 1024) {
                            alert('Berkas ' + file.name + ' melebihi batas 25 MB.');
                            continue;
                        }
                        if (this.files.some(f => f.name === file.name && f.size === file.size)) {
                            continue;
                        }

                        const id = 'f_' + (this.fileSeq++);
                        this.files.push({
                            id,
                            file,
                            name: file.name,
                            size: file.size,
                            objectUrl: URL.createObjectURL(file),
                            role: 'unknown',
                            jenis: 'GRS',
                            document_code: file.name.replace(/\.pdf$/i, ''),
                            original_document_code: file.name.replace(/\.pdf$/i, ''),
                            was_auto_renamed: false,
                            auto_rename_reason: '',
                            filename_matches_do: false,
                            no_grs: '',
                            no_rdtv: '',
                            no_gr_103: '',
                            no_po: '',
                            no_do: '',
                            vendor_name: '',
                            lokasi_penerimaan: '',
                            tanggal_penerimaan: '',
                            material_code: '',
                            nama_barang: '',
                            reason: '',
                            needs_ocr: false,
                            confidence: 'low',
                            scan_status: 'pending',
                            scan_note: 'Menunggu pembacaan...',
                        });
                        added++;
                    }

                    if (added > 0) {
                        this.processPendingScans();
                    }
                },

                loadScript(src) {
                    window.__combinedOcrScripts = window.__combinedOcrScripts || {};
                    if (window.__combinedOcrScripts[src]) {
                        return window.__combinedOcrScripts[src];
                    }
                    const existing = Array.from(document.getElementsByTagName('script')).find(s => s.src === src);
                    if (existing && existing.dataset.loaded === '1') {
                        return Promise.resolve();
                    }
                    const promise = new Promise((resolve, reject) => {
                        const s = existing || document.createElement('script');
                        s.addEventListener('load', () => {
                            s.dataset.loaded = '1';
                            resolve();
                        }, { once: true });
                        s.addEventListener('error', (err) => {
                            delete window.__combinedOcrScripts[src];
                            reject(err);
                        }, { once: true });
                        if (!existing) {
                            s.src = src;
                            s.async = true;
                            document.head.appendChild(s);
                        }
                    });
                    window.__combinedOcrScripts[src] = promise;
                    return promise;
                },

                async ensureOcrLibraries() {
                    if (typeof window.pdfjsLib === 'undefined') {
                        await this.loadScript('https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js');
                    }
                    if (window.pdfjsLib && !window.pdfjsLib.GlobalWorkerOptions.workerSrc) {
                        window.pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
                    }
                    if (typeof window.Tesseract === 'undefined') {
                        await this.loadScript('https://cdn.jsdelivr.net/npm/tesseract.js' + '@' + '5/dist/tesseract.min.js');
                    }
                },

                async getTesseractWorker() {
                    await this.ensureOcrLibraries();
                    if (!this.tesseractWorker && typeof window.Tesseract !== 'undefined') {
                        this.activityMessage = 'Menyiapkan pembaca teks gambar (OCR)...';
                        this.tesseractWorker = await window.Tesseract.createWorker('eng', 1, {
                            workerPath: 'https://cdn.jsdelivr.net/npm/tesseract.js' + '@' + '5/dist/worker.min.js',
                            corePath: 'https://cdn.jsdelivr.net/npm/tesseract.js-core' + '@' + '5',
                            langPath: 'https://tessdata.projectnaptha.com/4.0.0_fast',
                        });
                    }
                    return this.tesseractWorker;
                },

                cleanOcrText(raw) {
                    if (!raw) return '';
                    let cleaned = raw
                        .replace(/\r?\n/g, ' ')
                        .replace(/[\(\[]\s*[1Il|!][0Oo][5S]\s*[\)\]]/gi, '(105)')
                        .replace(/[\(\[]\s*[1Il|!][0Oo]3\s*[\)\]]/gi, '(103)')
                        .replace(/[\(\[]\s*[1Il|!][0Oo][1Il|!]\s*[\)\]]/gi, '(101)')
                        .replace(/[\(\[]\s*[1Il|!][2Z][4A]\s*[\)\]]/gi, '(124)');
                    cleaned = cleaned
                        .replace(/([0-9])[Oo]([0-9])/g, '$10$2')
                        .replace(/([0-9])[Oo]([0-9])/g, '$10$2')
                        .replace(/\b[5S]([0Oo])([0Oo])(\d{7})\b/gi, '500$3')
                        .replace(/\b[5S]3(\d{8})\b/gi, '53$1')
                        .replace(/\b(500)\s+(\d{3,4})\s+(\d{3,4})\b/g, '$1$2$3')
                        .replace(/\b([45]\d{2,3})\s+(\d{3})\s+(\d{3,4})\b/g, '$1$2$3');
                    return cleaned;
                },

                extractOcrMetadata(rawText) {
                    const text = this.cleanOcrText(rawText);
                    let docType = null;
                    let role = null;
                    let grs = null;
                    let rdtv = null;
                    let gr103 = null;
                    let po = null;
                    let doNum = null;
                    let lokasi = null;

                    if (!text || text.length < 15) {
                        return { docType, role, grs, rdtv, gr103, po, doNum, lokasi };
                    }

                    const isVerif = /VERIFIKASI\s+PENERIMAAN\s+BARANG|VERIFIKASI\s+PENOLAKAN\s+BARANG|Berita\s+Acara\s+(?:Penerimaan|Penolakan)|Status\s+Penerimaan\s+Barang|Nomor\s*:\s*(?:GRS|RDTV)-|Nomor\s*GR\s*\(\s*(?:101|103)\s*\)|Lokasi\s+Penerimaan|Dokumen\s+ini\s+telah\s+disetujui/i.test(text);
                    const isRdtv = /VERIFIKASI\s+PENOLAKAN\s+BARANG|Return\s+Delivery\s+To\s+Vendor|Berita\s+Acara\s+Penolakan|Nomor\s*RDTV\s*\(?124\)?|RDTV\s*\(?124\)?|Alasan\s+Pengembalian/i.test(text);
                    const isGrs = /VERIFIKASI\s+PENERIMAAN\s+BARANG|Goods\s+Receipt\s+Slip|Berita\s+Acara\s+Penerimaan|Nomor\s*GRS\s*\(?105\)?|GRS\s*\(?105\)?|Nomor\s*GR\s*\(?101\)?|GR\s*\(?101\)?/i.test(text);

                    if (isRdtv) {
                        docType = 'RDTV';
                        role = isVerif ? 'verifikasi_rdtv' : 'rdtv_slip';
                    } else if (isGrs) {
                        docType = 'GRS';
                        role = isVerif ? 'verifikasi_grs' : 'grs_slip';
                    }

                    const mGr103 = text.match(/(?:Nomor\s*GR\s*\(\s*103\s*\)|No\.?\s*GR\s*\(\s*103\s*\)|GR\s*\(\s*103\s*\)|\(103\))[\s:;|—–-]{0,25}(500\d{7})/i);
                    if (mGr103) gr103 = mGr103[1];

                    if (docType === 'RDTV' || !docType) {
                        const mRdtv = text.match(/(?:Nomor\s*RDTV\s*\(?124\)?|RDTV\s*\(?124\)?|\(124\)|No\.?\s*RDTV)[\s:;|—–-]{0,25}(500\d{7})/i);
                        if (mRdtv) {
                            rdtv = mRdtv[1];
                            docType = 'RDTV';
                        }
                    }

                    if (docType !== 'RDTV') {
                        const mSeq101 = text.match(/Nomor\s*PO[\s\S]{0,120}?Nomor\s*GR\s*\(?101\)?[\s\S]{0,260}?([345]\d{9})(?:\s+Tahap(?:\s+[A-Za-z0-9-]+){1,3})?[\s:;|—–-]+(500\d{7})/i);
                        if (mSeq101) {
                            po = mSeq101[1];
                            grs = mSeq101[2];
                            docType = docType || 'GRS';
                        }

                        if (!grs) {
                            const mGrs = text.match(/(?:Nomor\s*GRS\s*\(?105\)?|GRS\s*\(?105\)?|\(105\)|Nomor\s*GR\s*\(?101\)?|No\.?\s*GR\s*\(?101\)?|GR\s*\(?101\)?|\(101\)|No\.?\s*Release\s*GR|No\.?\s*GRS)[\s:;|—–-]{0,25}(500\d{7})/i);
                            if (mGrs) {
                                grs = mGrs[1];
                                docType = docType || 'GRS';
                            }
                        }
                    }

                    const mPoExplicit = text.match(/(?:Nomor\s*PO|No\.?\s*PO|Purchase\s*Order|P\.O\.?)[\s:;|—–-]{0,25}([345]\d{9})/i);
                    if (mPoExplicit && mPoExplicit[1] !== grs && mPoExplicit[1] !== rdtv && mPoExplicit[1] !== gr103) {
                        po = mPoExplicit[1];
                    }

                    if (!grs && !rdtv) {
                        const all500 = [...new Set(Array.from(text.matchAll(/\b(500\d{7})\b/g), m => m[1]))]
                            .filter(n => n !== po && !/^5000\d{6}$/.test(n));
                        const without103 = gr103 ? all500.filter(n => n !== gr103) : all500;
                        const picked = without103.length >= 2 && /103/i.test(text) && /(?:105|101|124)/i.test(text)
                            ? without103[1]
                            : (without103[0] || all500[all500.length - 1] || null);
                        if (picked) {
                            if (docType === 'RDTV') rdtv = picked;
                            else {
                                grs = picked;
                                docType = docType || 'GRS';
                            }
                        }
                    }

                    const activeDoc = rdtv || grs;
                    if (!po) {
                        const mPo = text.match(/\b(53\d{8}|5000\d{6})\b/);
                        if (mPo && mPo[1] !== activeDoc && mPo[1] !== gr103) {
                            po = mPo[1];
                        } else {
                            const poCandidates = [...new Set(Array.from(text.matchAll(/\b([345]\d{9})\b/g), m => m[1]))]
                                .filter(n => n !== activeDoc && n !== gr103);
                            if (poCandidates.length > 0) po = poCandidates[0];
                        }
                    }

                    const mDo = text.match(/Nomor\s*DO(?:\/S[J\]])?[\s:;|—–-]{0,20}([A-Za-z0-9\/-]{4,30})/i)
                        || text.match(/No\.?\s*Surat\s*Jalan[\s:;|—–-]{0,20}([A-Za-z0-9\/-]{4,30})/i);
                    if (mDo && mDo[1] !== '-' && mDo[1] !== po) {
                        doNum = mDo[1];
                    }

                    const mLoc = text.match(/Lokasi\s*Penerimaan[\s:;|—–-]{0,15}([A-Za-z0-9 \-_\/]{3,60}?)(?=\s+(?:Dapat\s*kami|Status|Diajukan|Disetujui)|$)/i);
                    if (mLoc && mLoc[1] && mLoc[1].trim() !== '-') {
                        lokasi = mLoc[1].trim();
                    }

                    return { docType, role, grs, rdtv, gr103, po, doNum, lokasi };
                },

                cropCanvasRegion(sourceCanvas, yStartRatio, yEndRatio) {
                    const sy = Math.floor(sourceCanvas.height * yStartRatio);
                    const sh = Math.max(1, Math.floor(sourceCanvas.height * (yEndRatio - yStartRatio)));
                    const cropped = document.createElement('canvas');
                    cropped.width = sourceCanvas.width;
                    cropped.height = sh;
                    const ctx = cropped.getContext('2d');
                    ctx.fillStyle = '#ffffff';
                    ctx.fillRect(0, 0, cropped.width, cropped.height);
                    ctx.drawImage(sourceCanvas, 0, sy, sourceCanvas.width, sh, 0, 0, cropped.width, sh);
                    return cropped;
                },

                async runClientOcr(fileObj) {
                    await this.ensureOcrLibraries();
                    const arrayBuffer = await fileObj.file.arrayBuffer();
                    const pdf = await window.pdfjsLib.getDocument({ data: arrayBuffer }).promise;
                    const page = await pdf.getPage(1);

                    const textContent = await page.getTextContent();
                    const digitalText = textContent.items.map(t => t.str).join(' ');
                    let detected = this.extractOcrMetadata(digitalText);

                    if ((!detected.grs && !detected.rdtv) || !detected.po || !detected.role) {
                        const worker = await this.getTesseractWorker();
                        if (worker) {
                            const viewport = page.getViewport({ scale: 2.2 });
                            const fullCanvas = document.createElement('canvas');
                            const ctx = fullCanvas.getContext('2d', { willReadFrequently: true });
                            fullCanvas.width = Math.ceil(viewport.width);
                            fullCanvas.height = Math.ceil(viewport.height);
                            ctx.fillStyle = '#ffffff';
                            ctx.fillRect(0, 0, fullCanvas.width, fullCanvas.height);
                            await page.render({ canvasContext: ctx, viewport }).promise;

                            // Tahap 1: Pindai area judul & tabel rincian dokumen (12% - 56% halaman) agar bebas noise header/footer Chrome
                            const metaCanvas = this.cropCanvasRegion(fullCanvas, 0.12, 0.56);
                            const metaRes = await worker.recognize(metaCanvas);
                            const metaDetected = this.extractOcrMetadata(metaRes?.data?.text || '');
                            detected.docType = detected.docType || metaDetected.docType;
                            detected.role = detected.role || metaDetected.role;
                            detected.grs = detected.grs || metaDetected.grs;
                            detected.rdtv = detected.rdtv || metaDetected.rdtv;
                            detected.gr103 = detected.gr103 || metaDetected.gr103;
                            detected.po = detected.po || metaDetected.po;
                            detected.doNum = detected.doNum || metaDetected.doNum;
                            detected.lokasi = detected.lokasi || metaDetected.lokasi;

                            // Tahap 2: Fallback halaman penuh jika nomor dokumen, PO, atau peran belum lengkap
                            if ((!detected.grs && !detected.rdtv) || !detected.po || !detected.role) {
                                const fullRes = await worker.recognize(fullCanvas);
                                const fullDetected = this.extractOcrMetadata(fullRes?.data?.text || '');
                                detected.docType = detected.docType || fullDetected.docType;
                                detected.role = detected.role || fullDetected.role;
                                detected.grs = detected.grs || fullDetected.grs;
                                detected.rdtv = detected.rdtv || fullDetected.rdtv;
                                detected.gr103 = detected.gr103 || fullDetected.gr103;
                                detected.po = detected.po || fullDetected.po;
                                detected.doNum = detected.doNum || fullDetected.doNum;
                                detected.lokasi = detected.lokasi || fullDetected.lokasi;
                            }
                        }
                    }

                    return detected;
                },

                async callInspectEndpoint(fileObj, extraMeta = {}) {
                    const formData = new FormData();
                    formData.append('file', fileObj.file);
                    formData.append('original_name', fileObj.name);
                    Object.entries(extraMeta).forEach(([k, v]) => {
                        if (v !== null && v !== undefined && String(v).trim() !== '') {
                            formData.append(k, String(v).trim());
                        }
                    });

                    const res = await fetch(this.config.inspectUrl, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': this.config.csrfToken,
                            'Accept': 'application/json',
                        },
                        body: formData,
                    });

                    if (!res.ok) {
                        throw new Error('HTTP ' + res.status);
                    }
                    const json = await res.json();
                    return json.data || {};
                },

                applyInspectResult(fileObj, data) {
                    fileObj.role = data.role || 'unknown';
                    fileObj.jenis = data.jenis || 'GRS';
                    fileObj.document_code = data.document_code || fileObj.document_code;
                    fileObj.original_document_code = data.original_document_code || fileObj.original_document_code || fileObj.document_code;
                    fileObj.was_auto_renamed = Boolean(data.was_auto_renamed);
                    fileObj.auto_rename_reason = data.auto_rename_reason || '';
                    fileObj.filename_matches_do = Boolean(data.filename_matches_do);
                    fileObj.no_grs = data.no_grs || '';
                    fileObj.no_rdtv = data.no_rdtv || '';
                    fileObj.no_gr_103 = data.no_gr_103 || '';
                    fileObj.no_po = data.no_po || '';
                    fileObj.no_do = data.no_do || '';
                    fileObj.vendor_name = data.vendor_name || '';
                    fileObj.lokasi_penerimaan = data.lokasi_penerimaan || '';
                    fileObj.tanggal_penerimaan = data.tanggal_penerimaan || '';
                    fileObj.material_code = data.material_code || '';
                    fileObj.nama_barang = data.nama_barang || '';
                    if (data.alasan_penolakan && !fileObj.reason) {
                        fileObj.reason = data.alasan_penolakan;
                    }
                    fileObj.needs_ocr = Boolean(data.needs_ocr);
                    fileObj.confidence = data.confidence || 'low';
                },

                async processPendingScans() {
                    if (this.isScanning) return;
                    this.isScanning = true;

                    try {
                        while (true) {
                            const pending = this.files.filter(f => f.scan_status === 'pending');
                            if (pending.length === 0) break;

                            const total = this.files.length;
                            let doneCount = this.files.filter(f => f.scan_status === 'done' || f.scan_status === 'error').length;

                            for (const fileObj of pending) {
                                fileObj.scan_status = 'scanning';
                                this.activityMessage = 'Membaca berkas: ' + fileObj.name;
                                this.progressPercent = Math.round((doneCount / Math.max(1, total)) * 100);

                                try {
                                    let data = await this.callInspectEndpoint(fileObj);
                                    this.applyInspectResult(fileObj, data);

                                    if (data.needs_ocr || data.role === 'unknown' || (!data.no_grs && !data.no_rdtv) || !data.no_po) {
                                        fileObj.scan_status = 'ocr';
                                        this.activityMessage = 'Memindai teks gambar (OCR): ' + fileObj.name;
                                        try {
                                            const ocrMeta = await this.runClientOcr(fileObj);
                                            if (ocrMeta.docType || ocrMeta.role || ocrMeta.grs || ocrMeta.rdtv || ocrMeta.gr103 || ocrMeta.po || ocrMeta.lokasi) {
                                                data = await this.callInspectEndpoint(fileObj, {
                                                    ocr_done: '1',
                                                    jenis: ocrMeta.docType,
                                                    role: ocrMeta.role,
                                                    no_grs: ocrMeta.grs,
                                                    no_rdtv: ocrMeta.rdtv,
                                                    no_gr_103: ocrMeta.gr103,
                                                    no_po: ocrMeta.po,
                                                    no_do: ocrMeta.doNum,
                                                    lokasi_penerimaan: ocrMeta.lokasi,
                                                });
                                                this.applyInspectResult(fileObj, data);
                                            }
                                        } catch (ocrErr) {
                                            console.warn('OCR fallback warning:', ocrErr);
                                        }
                                    }

                                    fileObj.scan_status = 'done';
                                    fileObj.scan_note = fileObj.role === 'unknown'
                                        ? 'Peran berkas belum terdeteksi otomatis.'
                                        : 'Terbaca';
                                } catch (err) {
                                    console.error('Inspect error:', err);
                                    fileObj.scan_status = 'error';
                                    fileObj.scan_note = 'Gagal membaca berkas di server.';
                                }

                                doneCount++;
                                this.progressPercent = Math.round((doneCount / Math.max(1, total)) * 100);
                            }
                        }
                    } finally {
                        this.isScanning = false;
                        if (this.tesseractWorker) {
                            try { await this.tesseractWorker.terminate(); } catch (e) {}
                            this.tesseractWorker = null;
                        }
                    }

                    this.rebuildMappings();
                    await this.runPrecheck();
                },

                getOrCreateRowState(rowId) {
                    if (!this.rowStates[rowId]) {
                        this.rowStates[rowId] = {
                            selected: true,
                            userToggledSelect: false,
                            precheck_status: 'pending',
                            precheck_message: 'Memeriksa kelayakan dokumen...',
                            target_receipt_id: null,
                            saved_receipt_id: null,
                            will_auto_create_do: false,
                            auto_location_name: '',
                            vendor_name: '-',
                            vendor_emails: [],
                            vendor_email_input: '',
                            is_resending_email: false,
                            resolved_no_po: null,
                            resolved_no_do: null,
                            resolved_document_code: null,
                            original_document_code: null,
                            was_auto_renamed: false,
                            auto_rename_reason: '',
                            commit_status: 'idle',
                            commit_message: '',
                            email_status: null,
                        };
                    }
                    return this.rowStates[rowId];
                },

                rebuildMappings() {
                    const slips = this.files.filter(f => f.role === 'grs_slip' || f.role === 'rdtv_slip');
                    const verifs = this.files.filter(f => f.role === 'verifikasi_grs' || f.role === 'verifikasi_rdtv');
                    const slipMap = Object.fromEntries(slips.map(s => [s.id, s]));
                    const verifMap = Object.fromEntries(verifs.map(v => [v.id, v]));

                    const assignedVerifForSlip = {};
                    const usedVerifs = new Set();
                    const pairReasons = {};

                    // 1. Terapkan pasangan manual terlebih dahulu
                    for (const [slipId, verifId] of Object.entries(this.manualPairs)) {
                        if (slipMap[slipId] && verifMap[verifId] && !usedVerifs.has(verifId)) {
                            assignedVerifForSlip[slipId] = verifId;
                            usedVerifs.add(verifId);
                            pairReasons[slipId] = 'Dipetakan Manual';
                        }
                    }

                    const autoCandidates = () => slips.filter(s => !assignedVerifForSlip[s.id] && !this.manualUnpairedSlips[s.id]);
                    const freeVerifs = () => verifs.filter(v => !usedVerifs.has(v.id));

                    // 2a. Cocokkan persis No. GRS / No. RDTV dengan jenis sama
                    for (const slip of autoCandidates()) {
                        const slipDoc = this.normalizeNum(slip.jenis === 'RDTV' ? slip.no_rdtv : slip.no_grs);
                        if (!slipDoc) continue;

                        const match = freeVerifs().find(v => {
                            if (v.jenis !== slip.jenis) return false;
                            const vDoc = this.normalizeNum(v.jenis === 'RDTV' ? v.no_rdtv : v.no_grs);
                            return vDoc !== '' && vDoc === slipDoc;
                        });

                        if (match) {
                            assignedVerifForSlip[slip.id] = match.id;
                            usedVerifs.add(match.id);
                            pairReasons[slip.id] = 'Otomatis (No. ' + slip.jenis + ')';
                        }
                    }

                    // 2b. Cocokkan persis No. PO + No. DO dengan jenis sama
                    for (const slip of autoCandidates()) {
                        const sPo = this.normalizeNum(slip.no_po);
                        const sDo = this.normalizeNum(slip.no_do);
                        if (!sPo || !sDo) continue;

                        const match = freeVerifs().find(v => {
                            return v.jenis === slip.jenis
                                && this.normalizeNum(v.no_po) === sPo
                                && this.normalizeNum(v.no_do) === sDo;
                        });

                        if (match) {
                            assignedVerifForSlip[slip.id] = match.id;
                            usedVerifs.add(match.id);
                            pairReasons[slip.id] = 'Otomatis (PO + DO)';
                        }
                    }

                    // 2c. Cocokkan PO tunggal yang tidak ambigu (1 slip & 1 verif pada PO+jenis yang sama)
                    const remSlips = autoCandidates();
                    const remVerifs = freeVerifs();
                    for (const slip of remSlips) {
                        const sPo = this.normalizeNum(slip.no_po);
                        if (!sPo) continue;

                        const samePoSlips = remSlips.filter(s => !assignedVerifForSlip[s.id] && s.jenis === slip.jenis && this.normalizeNum(s.no_po) === sPo);
                        const samePoVerifs = remVerifs.filter(v => !usedVerifs.has(v.id) && v.jenis === slip.jenis && this.normalizeNum(v.no_po) === sPo);

                        if (samePoSlips.length === 1 && samePoVerifs.length === 1) {
                            const match = samePoVerifs[0];
                            assignedVerifForSlip[slip.id] = match.id;
                            usedVerifs.add(match.id);
                            pairReasons[slip.id] = 'Otomatis (PO Tunggal)';
                        }
                    }

                    // 3. Bangun array rows untuk tabel
                    const builtRows = [];

                    for (const slip of slips) {
                        const verifId = assignedVerifForSlip[slip.id] || null;
                        const verif = verifId ? verifMap[verifId] : null;
                        const rowId = 'slip_' + slip.id;
                        const st = this.getOrCreateRowState(rowId);

                        const jenis = slip.jenis === 'RDTV' ? 'RDTV' : 'GRS';
                        const noGrs = slip.no_grs || verif?.no_grs || '';
                        const noRdtv = slip.no_rdtv || verif?.no_rdtv || '';
                        const noGr103 = slip.no_gr_103 || verif?.no_gr_103 || '';
                        const noPo = slip.no_po || verif?.no_po || st.resolved_no_po || '';
                        const noDo = slip.no_do || verif?.no_do || st.resolved_no_do || '';
                        const effectiveDocCode = st.resolved_document_code || slip.document_code || '';
                        const originalDocCode = st.original_document_code || slip.original_document_code || slip.document_code || '';
                        const wasAutoRenamed = Boolean(st.was_auto_renamed || slip.was_auto_renamed);
                        const autoRenameReason = st.auto_rename_reason || slip.auto_rename_reason || '';

                        builtRows.push({
                            row_id: rowId,
                            mode: verif ? 'pair' : 'slip_only',
                            jenis,
                            slipFile: slip,
                            verifFile: verif,
                            document_code: effectiveDocCode,
                            original_document_code: originalDocCode,
                            was_auto_renamed: wasAutoRenamed,
                            auto_rename_reason: autoRenameReason,
                            no_grs: noGrs,
                            no_rdtv: noRdtv,
                            no_gr_103: noGr103,
                            no_po: noPo,
                            no_do: noDo,
                            verif_no_grs: verif?.no_grs || '',
                            verif_no_rdtv: verif?.no_rdtv || '',
                            verif_no_gr_103: verif?.no_gr_103 || '',
                            verif_no_po: verif?.no_po || '',
                            lokasi_penerimaan: verif?.lokasi_penerimaan || slip.lokasi_penerimaan || st.auto_location_name || '',
                            tanggal_penerimaan: slip.tanggal_penerimaan || '',
                            material_code: slip.material_code || '',
                            nama_barang: slip.nama_barang || '',
                            will_auto_create_do: Boolean(st.will_auto_create_do),
                            reason: slip.reason || verif?.reason || '',
                            pair_reason: verif ? (pairReasons[slip.id] || 'Dipetakan') : 'Slip Saja — Menunggu Verifikasi',
                            vendor_name: st.vendor_name !== '-' ? st.vendor_name : (slip.vendor_name || verif?.vendor_name || '-'),
                            selected: st.selected,
                            precheck_status: st.precheck_status,
                            precheck_message: st.precheck_message,
                            target_receipt_id: st.target_receipt_id,
                            saved_receipt_id: st.saved_receipt_id,
                            vendor_emails: st.vendor_emails,
                            vendor_email_input: st.vendor_email_input || (st.vendor_emails?.length ? st.vendor_emails.join(', ') : ''),
                            is_resending_email: Boolean(st.is_resending_email),
                            commit_status: st.commit_status,
                            commit_message: st.commit_message,
                            email_status: st.email_status,
                        });
                    }

                    for (const verif of verifs) {
                        if (usedVerifs.has(verif.id)) continue;
                        const rowId = 'verif_' + verif.id;
                        const st = this.getOrCreateRowState(rowId);
                        const jenis = verif.jenis === 'RDTV' ? 'RDTV' : 'GRS';

                        builtRows.push({
                            row_id: rowId,
                            mode: 'verif_only',
                            jenis,
                            slipFile: null,
                            verifFile: verif,
                            document_code: '',
                            no_grs: verif.no_grs || '',
                            no_rdtv: verif.no_rdtv || '',
                            no_po: verif.no_po || st.resolved_no_po || '',
                            no_do: verif.no_do || st.resolved_no_do || '',
                            verif_no_grs: verif.no_grs || '',
                            verif_no_rdtv: verif.no_rdtv || '',
                            verif_no_po: verif.no_po || '',
                            reason: verif.reason || '',
                            pair_reason: 'Verifikasi Saja — Cocokkan ke Invoice Eksisting',
                            vendor_name: st.vendor_name !== '-' ? st.vendor_name : (verif.vendor_name || '-'),
                            selected: st.selected,
                            precheck_status: st.precheck_status,
                            precheck_message: st.precheck_message,
                            target_receipt_id: st.target_receipt_id,
                            saved_receipt_id: st.saved_receipt_id,
                            vendor_emails: st.vendor_emails,
                            vendor_email_input: st.vendor_email_input || (st.vendor_emails?.length ? st.vendor_emails.join(', ') : ''),
                            is_resending_email: Boolean(st.is_resending_email),
                            commit_status: st.commit_status,
                            commit_message: st.commit_message,
                            email_status: st.email_status,
                        });
                    }

                    this.rows = builtRows;
                },

                getSelectableVerifsForSlip(slipId) {
                    const currentVerifId = this.rows.find(r => r.slipFile && r.slipFile.id === slipId)?.verifFile?.id || null;
                    const pairedByOthers = new Set(
                        this.rows
                            .filter(r => r.slipFile && r.slipFile.id !== slipId && r.verifFile)
                            .map(r => r.verifFile.id)
                    );
                    return this.files.filter(f =>
                        (f.role === 'verifikasi_grs' || f.role === 'verifikasi_rdtv')
                        && (f.id === currentVerifId || !pairedByOthers.has(f.id))
                    );
                },

                formatVerifOption(vf) {
                    const num = vf.jenis === 'RDTV' ? vf.no_rdtv : vf.no_grs;
                    const meta = [vf.jenis, num ? '#' + num : null, vf.no_po ? 'PO ' + vf.no_po : null].filter(Boolean).join(' • ');
                    return vf.name + (meta ? ' (' + meta + ')' : '');
                },

                setManualPair(slipId, verifId) {
                    if (!verifId) {
                        delete this.manualPairs[slipId];
                        this.manualUnpairedSlips[slipId] = true;
                    } else {
                        // Lepaskan jika verifId sebelumnya dipasangkan manual ke slip lain
                        for (const [otherSlipId, assignedV] of Object.entries(this.manualPairs)) {
                            if (assignedV === verifId && otherSlipId !== slipId) {
                                delete this.manualPairs[otherSlipId];
                            }
                        }
                        delete this.manualUnpairedSlips[slipId];
                        this.manualPairs[slipId] = verifId;
                    }

                    const st = this.getOrCreateRowState('slip_' + slipId);
                    st.userToggledSelect = false;
                    this.rebuildMappings();
                    this.runPrecheck();
                },

                setFileRole(fileId, newRole) {
                    const f = this.files.find(item => item.id === fileId);
                    if (!f) return;
                    f.role = newRole;
                    f.jenis = newRole.includes('rdtv') ? 'RDTV' : 'GRS';
                    if (f.jenis === 'RDTV' && !f.no_rdtv && f.no_grs) {
                        f.no_rdtv = f.no_grs;
                        f.no_grs = '';
                    } else if (f.jenis === 'GRS' && !f.no_grs && f.no_rdtv) {
                        f.no_grs = f.no_rdtv;
                        f.no_rdtv = '';
                    }
                    this.rebuildMappings();
                    this.runPrecheck();
                },

                swapSingleFileRole(fileId) {
                    const f = this.files.find(item => item.id === fileId);
                    if (!f) return;
                    delete this.manualPairs[fileId];
                    delete this.manualUnpairedSlips[fileId];
                    for (const [sId, vId] of Object.entries(this.manualPairs)) {
                        if (vId === fileId) delete this.manualPairs[sId];
                    }

                    if (f.role === 'grs_slip') f.role = 'verifikasi_grs';
                    else if (f.role === 'verifikasi_grs') f.role = 'grs_slip';
                    else if (f.role === 'rdtv_slip') f.role = 'verifikasi_rdtv';
                    else if (f.role === 'verifikasi_rdtv') f.role = 'rdtv_slip';

                    this.rebuildMappings();
                    this.runPrecheck();
                },

                toggleRowJenis(row) {
                    if (this.isCommitting || row.commit_status === 'success') return;
                    const nextJenis = row.jenis === 'RDTV' ? 'GRS' : 'RDTV';
                    const targets = [row.slipFile, row.verifFile].filter(Boolean);
                    for (const f of targets) {
                        f.jenis = nextJenis;
                        if (f.role === 'grs_slip' || f.role === 'rdtv_slip') {
                            f.role = nextJenis === 'RDTV' ? 'rdtv_slip' : 'grs_slip';
                        } else if (f.role === 'verifikasi_grs' || f.role === 'verifikasi_rdtv') {
                            f.role = nextJenis === 'RDTV' ? 'verifikasi_rdtv' : 'verifikasi_grs';
                        }

                        if (nextJenis === 'RDTV' && !f.no_rdtv && f.no_grs) {
                            f.no_rdtv = f.no_grs;
                            f.no_grs = '';
                        } else if (nextJenis === 'GRS' && !f.no_grs && f.no_rdtv) {
                            f.no_grs = f.no_rdtv;
                            f.no_rdtv = '';
                        }
                    }

                    const st = this.getOrCreateRowState(row.row_id);
                    st.userToggledSelect = false;
                    this.rebuildMappings();
                    this.runPrecheck();
                },

                updateRowDocNumber(row, value) {
                    const clean = String(value || '').trim();
                    const targets = [row.slipFile, row.verifFile].filter(Boolean);
                    for (const f of targets) {
                        if (row.jenis === 'RDTV') f.no_rdtv = clean;
                        else f.no_grs = clean;
                    }
                    if (row.jenis === 'RDTV') row.no_rdtv = clean;
                    else row.no_grs = clean;
                    this.schedulePrecheck();
                },

                updateRowPoNumber(row, value) {
                    const clean = String(value || '').trim();
                    const targets = [row.slipFile, row.verifFile].filter(Boolean);
                    for (const f of targets) {
                        f.no_po = clean;
                    }
                    row.no_po = clean;
                    this.schedulePrecheck();
                },

                updateRowReason(row, value) {
                    if (row.slipFile) row.slipFile.reason = value;
                    row.reason = value;
                },

                updateRowLokasi(row, value) {
                    const clean = String(value || '');
                    if (row.verifFile) row.verifFile.lokasi_penerimaan = clean;
                    if (row.slipFile) row.slipFile.lokasi_penerimaan = clean;
                    row.lokasi_penerimaan = clean;
                    this.schedulePrecheck();
                },

                updateRowVendorEmail(row, value) {
                    const st = this.getOrCreateRowState(row.row_id);
                    st.vendor_email_input = String(value || '');
                    row.vendor_email_input = st.vendor_email_input;
                },

                toggleRowSelection(rowId, checked) {
                    const st = this.getOrCreateRowState(rowId);
                    st.selected = Boolean(checked);
                    st.userToggledSelect = true;
                    const row = this.rows.find(r => r.row_id === rowId);
                    if (row) row.selected = st.selected;
                },

                toggleSelectAll(checked) {
                    for (const row of this.rows) {
                        if (row.precheck_status === 'blocked' || row.commit_status === 'success') continue;
                        const st = this.getOrCreateRowState(row.row_id);
                        st.selected = Boolean(checked);
                        st.userToggledSelect = true;
                        row.selected = st.selected;
                    }
                },

                removeFile(fileId) {
                    const idx = this.files.findIndex(f => f.id === fileId);
                    if (idx !== -1) {
                        try { URL.revokeObjectURL(this.files[idx].objectUrl); } catch (e) {}
                        this.files.splice(idx, 1);
                    }
                    delete this.manualPairs[fileId];
                    delete this.manualUnpairedSlips[fileId];
                    for (const [sId, vId] of Object.entries(this.manualPairs)) {
                        if (vId === fileId) delete this.manualPairs[sId];
                    }
                    this.rebuildMappings();
                    if (this.rows.length > 0) this.runPrecheck();
                },

                removeRow(row) {
                    if (this.isCommitting) return;
                    const idsToRemove = [row.slipFile?.id, row.verifFile?.id].filter(Boolean);
                    for (const id of idsToRemove) {
                        const idx = this.files.findIndex(f => f.id === id);
                        if (idx !== -1) {
                            try { URL.revokeObjectURL(this.files[idx].objectUrl); } catch (e) {}
                            this.files.splice(idx, 1);
                        }
                        delete this.manualPairs[id];
                        delete this.manualUnpairedSlips[id];
                    }
                    delete this.rowStates[row.row_id];
                    this.rebuildMappings();
                    if (this.rows.length > 0) this.runPrecheck();
                },

                clearAll() {
                    if (this.isCommitting) return;
                    for (const f of this.files) {
                        try { URL.revokeObjectURL(f.objectUrl); } catch (e) {}
                    }
                    this.files = [];
                    this.rows = [];
                    this.manualPairs = {};
                    this.manualUnpairedSlips = {};
                    this.rowStates = {};
                    this.activeFilter = 'all';
                    this.progressPercent = 0;
                    this.activityMessage = '';
                },

                schedulePrecheck() {
                    if (this.precheckTimer) clearTimeout(this.precheckTimer);
                    this.precheckTimer = setTimeout(() => {
                        this.runPrecheck();
                    }, 420);
                },

                async runPrecheck() {
                    const checkable = this.rows.filter(r => r.commit_status !== 'success');
                    if (checkable.length === 0) return;

                    this.isPrechecking = true;
                    this.activityMessage = 'Memvalidasi kelayakan DO dan pencocokan Invoice Barang...';
                    this.progressPercent = 50;

                    try {
                        const payloadRows = checkable.map(r => ({
                            row_id: r.row_id,
                            mode: r.mode,
                            jenis: r.jenis,
                            document_code: r.document_code || null,
                            no_grs: r.no_grs || null,
                            no_rdtv: r.no_rdtv || null,
                            no_gr_103: r.no_gr_103 || null,
                            no_po: r.no_po || null,
                            no_do: r.no_do || null,
                            verif_no_grs: r.verifFile?.no_grs || null,
                            verif_no_rdtv: r.verifFile?.no_rdtv || null,
                            verif_no_gr_103: r.verifFile?.no_gr_103 || null,
                            verif_no_po: r.verifFile?.no_po || null,
                            lokasi_penerimaan: r.lokasi_penerimaan || null,
                            tanggal_penerimaan: r.tanggal_penerimaan || null,
                            material_code: r.material_code || null,
                            nama_barang: r.nama_barang || null,
                            vendor_name: r.vendor_name && r.vendor_name !== '-' ? r.vendor_name : null,
                        }));

                        const res = await fetch(this.config.precheckUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': this.config.csrfToken,
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify({
                                transaction_date: this.transactionDate,
                                rows: payloadRows,
                            }),
                        });

                        const json = await res.json();
                        if (res.ok && json.success && Array.isArray(json.results)) {
                            for (const item of json.results) {
                                const st = this.getOrCreateRowState(item.row_id);
                                st.precheck_status = item.status || 'warning';
                                st.precheck_message = item.message || '';
                                st.target_receipt_id = item.target_receipt_id || null;
                                st.will_auto_create_do = Boolean(item.will_auto_create_do);
                                st.auto_location_name = item.auto_location_name || '';
                                st.vendor_name = item.vendor_name || '-';
                                st.vendor_emails = item.vendor_emails || [];
                                st.resolved_no_po = item.resolved_no_po || null;
                                st.resolved_no_do = item.resolved_no_do || null;
                                if (item.resolved_document_code) {
                                    st.resolved_document_code = item.resolved_document_code;
                                }
                                if (item.original_document_code) {
                                    st.original_document_code = item.original_document_code;
                                }
                                st.was_auto_renamed = Boolean(item.was_auto_renamed);
                                st.auto_rename_reason = item.auto_rename_reason || '';

                                if (item.status === 'blocked') {
                                    st.selected = false;
                                } else if (!st.userToggledSelect) {
                                    st.selected = !Boolean(item.already_has_verif);
                                }
                            }
                            this.rebuildMappings();
                        }
                    } catch (err) {
                        console.error('Precheck error:', err);
                    } finally {
                        this.isPrechecking = false;
                        this.progressPercent = 100;
                    }
                },

                async commitRows(targetRows) {
                    if (this.isCommitting || targetRows.length === 0) return;
                    this.isCommitting = true;
                    this.progressPercent = 0;

                    try {
                        for (let i = 0; i < targetRows.length; i++) {
                            const row = targetRows[i];
                            const st = this.getOrCreateRowState(row.row_id);
                            st.commit_status = 'committing';
                            st.commit_message = 'Menyimpan ke server...';
                            row.commit_status = 'committing';
                            row.commit_message = 'Menyimpan ke server...';

                            this.activityMessage = 'Memproses baris ' + (i + 1) + ' dari ' + targetRows.length + ' (' + (row.slipFile?.name || row.verifFile?.name || '') + ')';
                            this.progressPercent = Math.round((i / targetRows.length) * 100);

                            const formData = new FormData();
                            formData.append('mode', row.mode);
                            formData.append('jenis', row.jenis);
                            formData.append('transaction_date', this.transactionDate);
                            formData.append('send_email', this.sendEmail ? '1' : '0');
                            if (row.reason) formData.append('reason', row.reason);
                            if (row.no_grs) formData.append('no_grs', row.no_grs);
                            if (row.no_rdtv) formData.append('no_rdtv', row.no_rdtv);
                            if (row.no_gr_103) formData.append('no_gr_103', row.no_gr_103);
                            if (row.no_po) formData.append('no_po', row.no_po);
                            if (row.no_do) formData.append('no_do', row.no_do);
                            if (row.lokasi_penerimaan) formData.append('lokasi_penerimaan', row.lokasi_penerimaan);
                            if (row.tanggal_penerimaan) formData.append('tanggal_penerimaan', row.tanggal_penerimaan);
                            if (row.vendor_name && row.vendor_name !== '-') formData.append('vendor_name', row.vendor_name);
                            if (row.vendor_email_input && row.vendor_email_input.trim() !== '') formData.append('vendor_email', row.vendor_email_input.trim());
                            if (row.material_code) formData.append('material_code', row.material_code);
                            if (row.nama_barang) formData.append('nama_barang', row.nama_barang);
                            if (row.target_receipt_id) formData.append('target_receipt_id', String(row.target_receipt_id));
                            if (row.slipFile) formData.append('slip_file', row.slipFile.file, row.slipFile.name);
                            if (row.verifFile) formData.append('verif_file', row.verifFile.file, row.verifFile.name);

                            try {
                                const res = await fetch(this.config.commitUrl, {
                                    method: 'POST',
                                    headers: {
                                        'X-CSRF-TOKEN': this.config.csrfToken,
                                        'Accept': 'application/json',
                                    },
                                    body: formData,
                                });

                                const json = await res.json();
                                if (res.ok && json.success) {
                                    st.commit_status = 'success';
                                    st.commit_message = json.message || 'Berhasil disimpan.';
                                    st.email_status = json.email_status || null;
                                    st.saved_receipt_id = json.receipt_id || st.target_receipt_id || null;
                                    if (json.resolved_document_code) {
                                        st.resolved_document_code = json.resolved_document_code;
                                        row.document_code = json.resolved_document_code;
                                    }
                                    if (json.original_document_code) {
                                        st.original_document_code = json.original_document_code;
                                        row.original_document_code = json.original_document_code;
                                    }
                                    if (json.was_auto_renamed !== undefined) {
                                        st.was_auto_renamed = Boolean(json.was_auto_renamed);
                                        row.was_auto_renamed = st.was_auto_renamed;
                                    }
                                    if (json.auto_rename_reason) {
                                        st.auto_rename_reason = json.auto_rename_reason;
                                        row.auto_rename_reason = json.auto_rename_reason;
                                    }
                                    st.selected = false;
                                } else {
                                    st.commit_status = 'error';
                                    st.commit_message = json.message || 'Gagal menyimpan baris ini.';
                                    st.email_status = json.email_status || null;
                                }
                            } catch (err) {
                                console.error('Commit error:', err);
                                st.commit_status = 'error';
                                st.commit_message = 'Gagal menghubungi server saat menyimpan.';
                            }

                            row.commit_status = st.commit_status;
                            row.commit_message = st.commit_message;
                            row.email_status = st.email_status;
                            row.saved_receipt_id = st.saved_receipt_id;
                            row.selected = st.selected;
                        }
                    } finally {
                        this.progressPercent = 100;
                        this.activityMessage = 'Proses penyimpanan selesai.';
                        this.isCommitting = false;
                    }
                },

                async resendRowEmail(row) {
                    const receiptId = row.saved_receipt_id || row.target_receipt_id;
                    if (!receiptId) return;
                    const st = this.getOrCreateRowState(row.row_id);
                    st.is_resending_email = true;
                    row.is_resending_email = true;

                    try {
                        const res = await fetch(this.config.resendEmailUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': this.config.csrfToken,
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify({
                                receipt_id: receiptId,
                                vendor_email: (row.vendor_email_input || '').trim(),
                            }),
                        });

                        const json = await res.json();
                        st.email_status = json.email_status || (res.ok && json.success ? 'sent' : 'failed');
                        st.commit_message = json.message || (res.ok && json.success ? 'Email berhasil dikirim.' : 'Gagal mengirim ulang email.');
                    } catch (err) {
                        console.error('Resend email error:', err);
                        st.email_status = 'failed';
                        st.commit_message = 'Gagal menghubungi server saat mengirim ulang email.';
                    } finally {
                        st.is_resending_email = false;
                        row.is_resending_email = false;
                        row.email_status = st.email_status;
                        row.commit_message = st.commit_message;
                    }
                },

                async resendAllSkippedEmails() {
                    if (this.isResendingBatch || this.isCommitting) return;
                    const targets = this.rows.filter(r => r.commit_status === 'success' && (r.email_status === 'skipped' || r.email_status === 'failed') && (r.saved_receipt_id || r.target_receipt_id));
                    if (targets.length === 0) return;

                    this.isResendingBatch = true;
                    try {
                        for (const row of targets) {
                            await this.resendRowEmail(row);
                        }
                    } finally {
                        this.isResendingBatch = false;
                    }
                },

                async commitSelected() {
                    const targets = this.rows.filter(r => r.selected && r.precheck_status !== 'blocked' && r.commit_status !== 'success');
                    await this.commitRows(targets);
                },

                async retryFailed() {
                    const failed = this.rows.filter(r => r.commit_status === 'error');
                    for (const r of failed) {
                        const st = this.getOrCreateRowState(r.row_id);
                        st.selected = true;
                        r.selected = true;
                    }
                    await this.commitRows(failed);
                },

                getModeLabel(mode) {
                    if (mode === 'pair') return 'Pasangan Lengkap';
                    if (mode === 'slip_only') return 'Slip Saja';
                    return 'Verifikasi Saja';
                },

                getRowBadgeLabel(row) {
                    if (row.commit_status === 'committing') return 'Menyimpan...';
                    if (row.commit_status === 'success') return 'Tersimpan';
                    if (row.commit_status === 'error') return 'Gagal';
                    if (row.precheck_status === 'ready') return 'Siap';
                    if (row.precheck_status === 'warning') return 'Peringatan';
                    if (row.precheck_status === 'blocked') return 'Terkendala';
                    return 'Memeriksa...';
                },

                getRowBadgeClass(row) {
                    if (row.commit_status === 'committing') return 'bg-indigo-500/12 text-indigo-700 dark:bg-indigo-500/18 dark:text-indigo-300';
                    if (row.commit_status === 'success') return 'bg-emerald-500/12 text-emerald-700 dark:bg-emerald-500/18 dark:text-emerald-300';
                    if (row.commit_status === 'error' || row.precheck_status === 'blocked') return 'bg-rose-500/12 text-rose-700 dark:bg-rose-500/18 dark:text-rose-300';
                    if (row.precheck_status === 'warning') return 'bg-amber-500/14 text-amber-800 dark:bg-amber-500/18 dark:text-amber-300';
                    if (row.precheck_status === 'ready') return 'bg-emerald-500/12 text-emerald-700 dark:bg-emerald-500/18 dark:text-emerald-300';
                    return 'bg-slate-500/12 text-slate-600 dark:bg-white/[0.08] dark:text-slate-300';
                },

                getEmailBadgeLabel(status) {
                    if (status === 'sent') return 'Email Terkirim';
                    if (status === 'skipped') return 'Email Ditahan';
                    if (status === 'failed') return 'Email Gagal';
                    if (status === 'waiting_verification') return 'Menunggu Verifikasi';
                    return status;
                },

                getEmailBadgeClass(status) {
                    if (status === 'sent') return 'bg-emerald-500/10 text-emerald-700 border-emerald-500/25 dark:bg-emerald-500/15 dark:text-emerald-300';
                    if (status === 'skipped' || status === 'waiting_verification') return 'bg-amber-500/10 text-amber-800 border-amber-500/25 dark:bg-amber-500/15 dark:text-amber-300';
                    return 'bg-rose-500/10 text-rose-700 border-rose-500/25 dark:bg-rose-500/15 dark:text-rose-300';
                },
            };
        }
    </script>
</x-filament-panels::page>
