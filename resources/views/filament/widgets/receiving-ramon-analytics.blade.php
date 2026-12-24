<x-filament-widgets::widget>
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#0054A6] dark:text-[#83A2DB] block">Laporan Ramon D3</span>
                <h3 class="text-base font-extrabold text-[#10141A] dark:text-white">
                    SLA Receiving, Vendor Management (VPR) &amp; Penurunan Non-Stock / ND
                </h3>
            </div>
            <span class="text-xs text-slate-500 dark:text-slate-400">
                {{ $ramonData['snapshot']?->label ?? 'Baseline Ramon D3' }}
            </span>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
            <div class="lg:col-span-6">
                <x-ramon.widget-card widget-key="rec_sla_receiving" :ramon-data="$ramonData" key-suffix="rec" />
            </div>
            <div class="lg:col-span-6">
                <x-ramon.widget-card widget-key="rec_vendor_vpr" :ramon-data="$ramonData" key-suffix="rec" />
            </div>
            <div class="lg:col-span-12">
                <x-ramon.widget-card widget-key="rec_nonstock_concern" :ramon-data="$ramonData" key-suffix="rec" />
            </div>
        </div>
    </div>
</x-filament-widgets::widget>
