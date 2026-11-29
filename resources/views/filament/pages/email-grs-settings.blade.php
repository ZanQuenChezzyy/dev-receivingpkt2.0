<x-filament-panels::page>
    @php
        $zimbraStatus = $this->getZimbraStatus();
        $placeholders = $this->getPlaceholders();
        $isZimbraReady = $zimbraStatus['configured'] && $zimbraStatus['enabled'];
    @endphp

    <div class="space-y-4">
        {{-- Bento Card Utama: Status Koneksi Zimbra & Mode Pengiriman --}}
        <div class="pkt-bento-card relative rounded-[24px] bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] shadow-xs overflow-hidden p-4 sm:p-5 space-y-4">
            {{-- Subtle Corporate Ambient Glow & PKT Watermark --}}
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
            <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                <div class="flex flex-col min-w-0 gap-0.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-[0.14em] text-[#0054A6] dark:text-[#83A2DB]">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#F47920]"></span>
                            Penerimaan Jasa / Invoice
                        </span>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 dark:bg-white/[0.07] text-slate-600 dark:text-slate-300">
                            Integrasi Zimbra SOAP
                        </span>
                    </div>
                    <h3 class="text-base sm:text-lg font-extrabold tracking-tight text-[#10141A] dark:text-white leading-snug">
                        Status Server &amp; Mode Pengiriman Email
                    </h3>
                </div>

                @if ($zimbraStatus['test_mode_unsaved'])
                    <div class="inline-flex items-center gap-1.5 self-start sm:self-auto px-3 py-1 rounded-full text-[11px] font-semibold bg-amber-500/12 dark:bg-amber-500/15 text-amber-800 dark:text-amber-300 border border-amber-500/25">
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 shrink-0"></span>
                        <span>Perubahan mode uji coba belum disimpan</span>
                    </div>
                @endif
            </div>

            {{-- 2 Kartu Bento Status --}}
            <div class="relative z-10 grid grid-cols-1 gap-3 lg:grid-cols-2">
                {{-- Kartu 1: Server Zimbra PKT --}}
                <div class="rounded-2xl p-4 bg-slate-50/90 dark:bg-white/[0.03] border border-black/[0.05] dark:border-white/[0.07] flex flex-col justify-between gap-3">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-start gap-3 min-w-0">
                            <span class="w-9 h-9 rounded-xl bg-[#0054A6]/12 dark:bg-[#83A2DB]/15 text-[#0054A6] dark:text-[#93C5FD] inline-flex items-center justify-center shrink-0 mt-0.5">
                                <x-heroicon-m-server-stack class="w-4 h-4" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-[11px] font-bold uppercase tracking-[0.1em] text-slate-500 dark:text-slate-400">
                                    Server Zimbra PKT
                                </p>
                                <p class="mt-0.5 text-sm font-bold text-[#10141A] dark:text-white truncate">
                                    {{ $zimbraStatus['username'] ?: 'Akun belum dikonfigurasi' }}
                                </p>
                            </div>
                        </div>

                        @if ($isZimbraReady)
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-500/12 dark:bg-emerald-500/18 border border-emerald-500/25 px-2.5 py-1 text-[11px] font-bold text-emerald-700 dark:text-emerald-300 shrink-0">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                Siap Digunakan
                            </span>
                        @elseif (! $zimbraStatus['configured'])
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-500/12 dark:bg-rose-500/18 border border-rose-500/25 px-2.5 py-1 text-[11px] font-bold text-rose-700 dark:text-rose-300 shrink-0">
                                <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                Kredensial Belum Diisi
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-500/14 dark:bg-amber-500/18 border border-amber-500/25 px-2.5 py-1 text-[11px] font-bold text-amber-800 dark:text-amber-300 shrink-0">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                ZIMBRA_ENABLED=false
                            </span>
                        @endif
                    </div>

                    <div class="pt-2.5 border-t border-black/[0.05] dark:border-white/[0.06] flex items-center justify-between gap-2 text-[11px]">
                        <span class="text-slate-500 dark:text-slate-400 shrink-0">Endpoint</span>
                        <span class="font-mono font-medium text-slate-700 dark:text-slate-200 truncate">{{ $zimbraStatus['base_url'] }}</span>
                    </div>
                </div>

                {{-- Kartu 2: Mode Tujuan Pengiriman --}}
                <div @class([
                    'rounded-2xl p-4 border flex flex-col justify-between gap-3 transition-colors duration-200',
                    'bg-amber-50/85 dark:bg-amber-500/[0.08] border-amber-500/30' => $zimbraStatus['test_mode_enabled'],
                    'bg-slate-50/90 dark:bg-white/[0.03] border-black/[0.05] dark:border-white/[0.07]' => ! $zimbraStatus['test_mode_enabled'],
                ])>
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-start gap-3 min-w-0">
                            <span @class([
                                'w-9 h-9 rounded-xl inline-flex items-center justify-center shrink-0 mt-0.5',
                                'bg-amber-500/15 text-amber-700 dark:text-amber-300' => $zimbraStatus['test_mode_enabled'],
                                'bg-[#F47920]/12 dark:bg-[#F47920]/20 text-[#F47920] dark:text-orange-300' => ! $zimbraStatus['test_mode_enabled'],
                            ])>
                                @if ($zimbraStatus['test_mode_enabled'])
                                    <x-heroicon-m-beaker class="w-4 h-4" />
                                @else
                                    <x-heroicon-m-paper-airplane class="w-4 h-4" />
                                @endif
                            </span>
                            <div class="min-w-0">
                                <p @class([
                                    'text-[11px] font-bold uppercase tracking-[0.1em]',
                                    'text-amber-800 dark:text-amber-300' => $zimbraStatus['test_mode_enabled'],
                                    'text-slate-500 dark:text-slate-400' => ! $zimbraStatus['test_mode_enabled'],
                                ])>
                                    Mode Tujuan Pengiriman
                                </p>
                                <p @class([
                                    'mt-0.5 text-sm font-bold',
                                    'text-amber-950 dark:text-amber-200' => $zimbraStatus['test_mode_enabled'],
                                    'text-[#10141A] dark:text-white' => ! $zimbraStatus['test_mode_enabled'],
                                ])>
                                    {{ $zimbraStatus['test_mode_enabled'] ? 'Mode Uji Coba Aktif' : 'Mode Normal (Langsung ke Vendor)' }}
                                </p>
                            </div>
                        </div>

                        <span @class([
                            'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-bold border shrink-0',
                            'bg-amber-500/15 text-amber-900 border-amber-500/30 dark:text-amber-200' => $zimbraStatus['test_mode_enabled'],
                            'bg-[#0054A6]/10 text-[#0054A6] border-[#0054A6]/20 dark:bg-[#83A2DB]/15 dark:text-[#93C5FD] dark:border-[#83A2DB]/25' => ! $zimbraStatus['test_mode_enabled'],
                        ])>
                            <span @class([
                                'w-1.5 h-1.5 rounded-full',
                                'bg-amber-500' => $zimbraStatus['test_mode_enabled'],
                                'bg-[#0054A6] dark:bg-[#93C5FD]' => ! $zimbraStatus['test_mode_enabled'],
                            ])></span>
                            {{ $zimbraStatus['test_mode_enabled'] ? 'Uji Coba' : 'Produksi' }}
                        </span>
                    </div>

                    <div @class([
                        'pt-2.5 border-t text-[11px] leading-relaxed',
                        'border-amber-500/20 text-amber-900 dark:text-amber-200/90' => $zimbraStatus['test_mode_enabled'],
                        'border-black/[0.05] dark:border-white/[0.06] text-slate-500 dark:text-slate-400' => ! $zimbraStatus['test_mode_enabled'],
                    ])>
                        @if ($zimbraStatus['test_mode_enabled'])
                            @if ($zimbraStatus['test_override_to'])
                                Seluruh email sementara dialihkan ke:
                                <span class="font-mono font-bold">{{ $zimbraStatus['test_override_to'] }}</span>
                            @else
                                Silakan isi alamat email tujuan uji coba di bawah lalu simpan.
                            @endif
                        @else
                            Email dikirim ke alamat email vendor yang tercatat pada Invoice Barang / Data Vendor.
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- Form Editor Template --}}
        <form wire:submit="save" class="space-y-4">
            {{ $this->form }}

            {{-- Footer Action Bar Bento --}}
            <div class="rounded-[24px] bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] p-4 sm:px-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-xs">
                <div class="text-xs text-slate-500 dark:text-slate-400">
                    Perubahan template dan pengaturan akan langsung berlaku pada pengiriman email GRS/RDTV berikutnya.
                </div>
                <div class="flex items-center justify-end gap-2 shrink-0">
                    <x-filament::button type="submit" color="primary" icon="heroicon-o-check">
                        Simpan Template &amp; Pengaturan
                    </x-filament::button>
                </div>
            </div>
        </form>

        {{-- Panduan Variabel Dinamis Siap Salin (Bento Card) --}}
        <div
            class="rounded-[24px] bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] p-4 sm:p-5 shadow-xs space-y-4"
            x-data="{
                copiedToken: null,
                copyToken(token) {
                    navigator.clipboard.writeText(token);
                    this.copiedToken = token;
                    setTimeout(() => {
                        if (this.copiedToken === token) {
                            this.copiedToken = null;
                        }
                    }, 1500);
                }
            }"
        >
            <div class="flex items-start gap-3">
                <span class="w-9 h-9 rounded-xl bg-[#F47920]/12 dark:bg-[#F47920]/20 text-[#F47920] dark:text-orange-300 inline-flex items-center justify-center shrink-0 mt-0.5">
                    <x-heroicon-m-code-bracket class="w-4 h-4" />
                </span>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="text-sm sm:text-base font-extrabold tracking-tight text-[#10141A] dark:text-white">
                            Panduan Variabel Dinamis
                        </h3>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 dark:bg-white/[0.07] text-slate-600 dark:text-slate-300">
                            Klik untuk menyalin
                        </span>
                    </div>
                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                        Tempelkan kode variabel di bawah ini pada Subjek atau Isi Surat agar otomatis terisi sesuai data Invoice Barang yang sedang diverifikasi.
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($placeholders as $token => $label)
                    <button
                        type="button"
                        @click="copyToken('{{ $token }}')"
                        class="group flex items-center justify-between gap-2.5 rounded-2xl border border-black/[0.05] dark:border-white/[0.07] bg-slate-50/90 dark:bg-white/[0.03] px-3.5 py-2.5 text-left transition-all duration-150 hover:border-[#F47920]/50 hover:bg-[#F47920]/[0.04] dark:hover:border-[#F47920]/50 dark:hover:bg-[#F47920]/10 cursor-pointer"
                    >
                        <div class="min-w-0">
                            <div class="font-mono text-xs font-bold text-[#F47920] dark:text-orange-300">
                                {{ $token }}
                            </div>
                            <div class="truncate text-[11px] text-slate-600 dark:text-slate-300 mt-0.5">
                                {{ $label }}
                            </div>
                        </div>
                        <span
                            class="shrink-0 rounded-lg px-2.5 py-1 text-[10px] font-bold transition-colors"
                            :class="copiedToken === '{{ $token }}'
                                ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300'
                                : 'bg-white dark:bg-white/[0.07] text-slate-600 dark:text-slate-300 border border-black/[0.06] dark:border-white/[0.08] group-hover:border-[#F47920]/40 group-hover:text-[#F47920]'"
                            x-text="copiedToken === '{{ $token }}' ? 'Disalin' : 'Salin'"
                        ></span>
                    </button>
                @endforeach
            </div>
        </div>
    </div>
</x-filament-panels::page>
