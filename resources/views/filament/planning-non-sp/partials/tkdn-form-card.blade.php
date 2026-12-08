<div class="rounded-2xl border border-[#F47920]/40 bg-slate-50/70 dark:bg-white/[0.03] p-4 space-y-3 text-xs">
    <div class="flex items-center justify-between">
        <strong class="text-sm text-[#10141A] dark:text-white">Formulir Identifikasi Kebutuhan Barang (Form TKDN)</strong>
        <button type="button" wire:click="$set('showTkdnForm', false)" class="text-slate-500 hover:text-[#F47920] font-semibold cursor-pointer">Tutup</button>
    </div>
    <p class="text-[11.5px] text-slate-500 dark:text-slate-400">
        Kolom Manufacture, Ref Pencatatan, TKDN, BMP, Kategori, dan TKDN Minimum terisi otomatis dari form terakhir material yang sama. Periksa kembali ke web P3DN Kemenperin lalu pastikan tanggal pengecekannya.
    </p>
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <label class="space-y-1">
            <span class="font-semibold text-slate-500">Nama Pengadaan</span>
            <input type="text" wire:model="tkdnForm.procurement_name" class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-900 px-3 py-1.5 text-xs" />
        </label>
        <label class="space-y-1">
            <span class="font-semibold text-slate-500">Unit Kerja Peminta</span>
            <input type="text" wire:model="tkdnForm.requesting_unit_name" class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-900 px-3 py-1.5 text-xs" />
        </label>
        <label class="space-y-1">
            <span class="font-semibold text-slate-500">Estimasi Kebutuhan Barang</span>
            <input type="text" wire:model="tkdnForm.estimated_need_label" class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-900 px-3 py-1.5 text-xs" />
        </label>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-[11px] text-left">
            <thead class="text-slate-500 border-b border-black/[0.06] dark:border-white/[0.08]">
                <tr>
                    <th class="py-1.5">Material</th>
                    <th class="py-1.5">Manufacture</th>
                    <th class="py-1.5">Ref P3DN</th>
                    <th class="py-1.5">TKDN</th>
                    <th class="py-1.5">BMP</th>
                    <th class="py-1.5">Tgl Cek</th>
                    <th class="py-1.5">Kategori</th>
                    <th class="py-1.5">Min</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-black/[0.05] dark:divide-white/[0.06]">
                @foreach (($tkdnForm['items'] ?? []) as $idx => $it)
                    <tr>
                        <td class="py-2 pr-2 font-semibold">{{ $it['code'] ?? '' }}<br>{{ $it['name'] ?? '' }}</td>
                        <td class="py-2 pr-1"><input type="text" wire:model="tkdnForm.items.{{ $idx }}.manuf" class="w-32 rounded-lg border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-900 px-2 py-1 text-[11px]" /></td>
                        <td class="py-2 pr-1"><input type="text" wire:model="tkdnForm.items.{{ $idx }}.ref" class="w-28 rounded-lg border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-900 px-2 py-1 text-[11px]" /></td>
                        <td class="py-2 pr-1"><input type="text" wire:model="tkdnForm.items.{{ $idx }}.tkdn" class="w-20 rounded-lg border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-900 px-2 py-1 text-[11px]" /></td>
                        <td class="py-2 pr-1"><input type="text" wire:model="tkdnForm.items.{{ $idx }}.bmp" class="w-14 rounded-lg border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-900 px-2 py-1 text-[11px]" /></td>
                        <td class="py-2 pr-1"><input type="text" wire:model="tkdnForm.items.{{ $idx }}.cek" class="w-24 rounded-lg border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-900 px-2 py-1 text-[11px]" /></td>
                        <td class="py-2 pr-1"><input type="text" wire:model="tkdnForm.items.{{ $idx }}.kat" class="w-28 rounded-lg border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-900 px-2 py-1 text-[11px]" /></td>
                        <td class="py-2"><input type="text" wire:model="tkdnForm.items.{{ $idx }}.min" class="w-16 rounded-lg border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-900 px-2 py-1 text-[11px]" /></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <label class="block space-y-1">
        <span class="font-semibold text-slate-500">Keterangan</span>
        <input type="text" wire:model="tkdnForm.notes" class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-900 px-3 py-1.5 text-xs" />
    </label>

    <div class="flex items-center gap-2 pt-1">
        <button type="button" wire:click="saveTkdnForm" class="px-4 py-2 rounded-full bg-[#F47920] hover:bg-[#d96512] text-white font-bold cursor-pointer">
            Terbitkan Form TKDN &amp; Ambil Nomor Urut
        </button>
        <button type="button" wire:click="$set('showTkdnForm', false)" class="px-4 py-2 rounded-full border border-slate-300 dark:border-white/15 text-slate-600 dark:text-slate-300 font-semibold cursor-pointer">
            Batal
        </button>
    </div>
</div>
