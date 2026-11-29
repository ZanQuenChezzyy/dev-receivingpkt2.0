<div x-data="{ tab: 'GRS' }" class="space-y-4">
    <div class="inline-flex flex-wrap items-center gap-1 p-1 rounded-2xl bg-slate-100/90 dark:bg-white/[0.04] border border-black/[0.06] dark:border-white/[0.08]">
        <button
            type="button"
            @click="tab = 'GRS'"
            class="rounded-xl px-3.5 py-1.5 text-xs font-bold transition-all duration-150 cursor-pointer"
            :class="tab === 'GRS'
                ? 'bg-[#F47920] text-white shadow-xs'
                : 'text-slate-600 hover:text-[#10141A] hover:bg-white/80 dark:text-slate-300 dark:hover:text-white dark:hover:bg-white/[0.06]'"
        >
            Pratinjau GRS (105/101)
        </button>
        <button
            type="button"
            @click="tab = 'RDTV'"
            class="rounded-xl px-3.5 py-1.5 text-xs font-bold transition-all duration-150 cursor-pointer"
            :class="tab === 'RDTV'
                ? 'bg-rose-600 text-white shadow-xs'
                : 'text-slate-600 hover:text-[#10141A] hover:bg-white/80 dark:text-slate-300 dark:hover:text-white dark:hover:bg-white/[0.06]'"
        >
            Pratinjau RDTV (124)
        </button>
    </div>

    {{-- Preview GRS --}}
    <div x-show="tab === 'GRS'" class="space-y-3">
        <div class="rounded-2xl border border-black/[0.06] dark:border-white/[0.08] bg-slate-50/90 dark:bg-white/[0.03] px-4 py-3.5 text-xs space-y-1.5">
            <div><span class="font-semibold text-slate-500 dark:text-slate-400">Pengirim:</span> <span class="font-bold text-[#10141A] dark:text-white">{{ $senderName ?? 'receiving jasa' }}</span> @if (filled($senderAddress ?? null)) <span class="font-mono text-slate-500 dark:text-slate-400">&lt;{{ $senderAddress }}&gt;</span> @endif</div>
            <div><span class="font-semibold text-slate-500 dark:text-slate-400">Subjek:</span> <span class="font-bold text-[#10141A] dark:text-white">{{ $grsPreview['subject'] }}</span></div>
            <div><span class="font-semibold text-slate-500 dark:text-slate-400">CC:</span> <span class="font-mono text-slate-700 dark:text-slate-200">{{ filled($ccEmails ?? null) ? $ccEmails : '(Tanpa CC)' }}</span></div>
            <div class="pt-1 flex flex-wrap items-center gap-2">
                <span class="font-semibold text-slate-500 dark:text-slate-400">Lampiran (2 PDF):</span>
                <span class="inline-flex items-center rounded-lg bg-[#0054A6]/10 dark:bg-[#83A2DB]/15 border border-[#0054A6]/20 px-2.5 py-0.5 font-mono text-[11px] font-semibold text-[#0054A6] dark:text-[#93C5FD]">GRS_5007712345.pdf</span>
                <span class="inline-flex items-center rounded-lg bg-emerald-500/12 border border-emerald-500/20 px-2.5 py-0.5 font-mono text-[11px] font-semibold text-emerald-700 dark:text-emerald-300">Verifikasi_GRS_5007712345.pdf</span>
            </div>
        </div>
        <div class="overflow-hidden rounded-2xl border border-black/[0.08] dark:border-white/[0.08] bg-[#eef3f9]" style="color-scheme: light;">
            <iframe
                srcdoc="{{ $grsPreview['wrapped_html'] }}"
                class="h-[460px] sm:h-[560px] w-full border-0 bg-[#eef3f9]"
                style="color-scheme: light; background-color: #eef3f9;"
                sandbox="allow-same-origin"
            ></iframe>
        </div>
    </div>

    {{-- Preview RDTV --}}
    <div x-show="tab === 'RDTV'" x-cloak class="space-y-3">
        <div class="rounded-2xl border border-black/[0.06] dark:border-white/[0.08] bg-slate-50/90 dark:bg-white/[0.03] px-4 py-3.5 text-xs space-y-1.5">
            <div><span class="font-semibold text-slate-500 dark:text-slate-400">Pengirim:</span> <span class="font-bold text-[#10141A] dark:text-white">{{ $senderName ?? 'receiving jasa' }}</span> @if (filled($senderAddress ?? null)) <span class="font-mono text-slate-500 dark:text-slate-400">&lt;{{ $senderAddress }}&gt;</span> @endif</div>
            <div><span class="font-semibold text-slate-500 dark:text-slate-400">Subjek:</span> <span class="font-bold text-[#10141A] dark:text-white">{{ $rdtvPreview['subject'] }}</span></div>
            <div><span class="font-semibold text-slate-500 dark:text-slate-400">CC:</span> <span class="font-mono text-slate-700 dark:text-slate-200">{{ filled($ccEmails ?? null) ? $ccEmails : '(Tanpa CC)' }}</span></div>
            <div class="pt-1 flex flex-wrap items-center gap-2">
                <span class="font-semibold text-slate-500 dark:text-slate-400">Lampiran (2 PDF):</span>
                <span class="inline-flex items-center rounded-lg bg-rose-500/12 border border-rose-500/20 px-2.5 py-0.5 font-mono text-[11px] font-semibold text-rose-700 dark:text-rose-300">RDTV_5007798765.pdf</span>
                <span class="inline-flex items-center rounded-lg bg-rose-500/12 border border-rose-500/20 px-2.5 py-0.5 font-mono text-[11px] font-semibold text-rose-700 dark:text-rose-300">Verifikasi_RDTV_5007798765.pdf</span>
            </div>
        </div>
        <div class="overflow-hidden rounded-2xl border border-black/[0.08] dark:border-white/[0.08] bg-[#eef3f9]" style="color-scheme: light;">
            <iframe
                srcdoc="{{ $rdtvPreview['wrapped_html'] }}"
                class="h-[460px] sm:h-[560px] w-full border-0 bg-[#eef3f9]"
                style="color-scheme: light; background-color: #eef3f9;"
                sandbox="allow-same-origin"
            ></iframe>
        </div>
    </div>
</div>
