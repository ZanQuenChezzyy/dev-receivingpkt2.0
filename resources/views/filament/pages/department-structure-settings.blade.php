<x-filament-panels::page>
    <div class="space-y-4">
        <div class="pkt-bento-card relative rounded-[24px] bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] shadow-xs overflow-hidden p-4 sm:p-5">
            <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_0%_0%,rgba(0,84,166,0.07),transparent_48%),radial-gradient(circle_at_100%_100%,rgba(244,121,32,0.08),transparent_48%)] dark:bg-[radial-gradient(circle_at_0%_0%,rgba(0,84,166,0.18),transparent_52%),radial-gradient(circle_at_100%_100%,rgba(244,121,32,0.14),transparent_48%)]"></div>

            <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="space-y-1">
                    <span class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-[0.14em] text-[#0054A6] dark:text-[#83A2DB]">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#F47920]"></span>
                        Tata Kelola Beranda PP&amp;P
                    </span>
                    <h3 class="text-base sm:text-lg font-extrabold tracking-tight text-[#10141A] dark:text-white">
                        Struktur Dinamis &amp; Siap Mutasi Jabatan
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed max-w-2xl">
                        Seluruh informasi kompartemen, nomor SKD, susunan AVP per unit, hingga fungsi pendukung pada tab Struktur Organisasi di halaman Beranda dikelola dari sini tanpa perlu mengubah kode aplikasi.
                    </p>
                </div>

                @php
                    $showNames = (bool) ($this->data['show_official_names'] ?? false);
                @endphp
                <span @class([
                    'inline-flex items-center gap-1.5 self-start sm:self-center px-3 py-1 rounded-full text-xs font-bold border shrink-0',
                    'bg-emerald-500/12 text-emerald-700 dark:text-emerald-300 border-emerald-500/25' => ! $showNames,
                    'bg-[#0054A6]/10 text-[#0054A6] dark:text-[#93C5FD] border-[#0054A6]/25' => $showNames,
                ])>
                    <span @class([
                        'w-1.5 h-1.5 rounded-full',
                        'bg-emerald-500' => ! $showNames,
                        'bg-[#0054A6] dark:bg-[#93C5FD]' => $showNames,
                    ])></span>
                    {{ $showNames ? 'Mode: Jabatan + Nama Pejabat' : 'Mode: Jabatan Saja (Bawaan)' }}
                </span>
            </div>
        </div>

        <form wire:submit="save" class="space-y-4">
            {{ $this->form }}

            <div class="rounded-[24px] bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] p-4 sm:px-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-xs">
                <div class="text-xs text-slate-500 dark:text-slate-400">
                    Perubahan yang disimpan langsung diperbarui pada tab Struktur Organisasi di halaman Beranda (/).
                </div>
                <div class="flex items-center justify-end gap-2 shrink-0">
                    <x-filament::button type="submit" color="primary" icon="heroicon-o-check">
                        Simpan Struktur Organisasi
                    </x-filament::button>
                </div>
            </div>
        </form>
    </div>
</x-filament-panels::page>
